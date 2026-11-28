BEGIN;

ALTER TABLE qiara.pesanan
    ALTER COLUMN id_penghuni DROP NOT NULL,
    ADD COLUMN sumber text NOT NULL DEFAULT 'Portal',
    ADD COLUMN durasi_bulan integer NOT NULL DEFAULT 1 CHECK (durasi_bulan > 0),
    ADD COLUMN tarif_bulanan numeric(12,2),
    ADD CONSTRAINT pesanan_sumber CHECK (
        (sumber = 'Portal' AND id_penghuni IS NOT NULL AND durasi_bulan = 1 AND tarif_bulanan IS NULL)
        OR (sumber = 'Tamu' AND jenis = 'Booking' AND metode IS NOT NULL AND metode = 'Transfer BCA'
            AND tarif_bulanan IS NOT NULL AND tarif_bulanan > 0 AND nominal = tarif_bulanan * durasi_bulan
            AND (status <> 'Lunas' OR (id_penghuni IS NOT NULL AND id_kontrak IS NOT NULL AND id_pembayaran IS NOT NULL)))
    );

CREATE TABLE qiara.biodata_tamu (
    id_pesanan bigint PRIMARY KEY REFERENCES qiara.pesanan(id) ON DELETE CASCADE,
    nama_lengkap varchar(100) NOT NULL CHECK (length(btrim(nama_lengkap)) > 0),
    nik char(16) NOT NULL CHECK (nik ~ '^[0-9]{16}$'),
    nomor_telepon varchar(15) NOT NULL CHECK (nomor_telepon ~ '^[0-9]{8,15}$'),
    nomor_rekening varchar(30) NOT NULL CHECK (nomor_rekening ~ '^[0-9]{1,30}$')
);
ALTER TABLE qiara.biodata_tamu ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON qiara.biodata_tamu FROM PUBLIC;

CREATE INDEX kontrak_penghuni_status ON public.kontrak_sewa(id_penghuni, status_kontrak);

-- Satu transfer tamu dapat melunasi beberapa tempo bulanan.
CREATE OR REPLACE VIEW qiara.tagihan AS
 SELECT k.id_kontrak,k.id_penghuni,k.id_kamar,k.nominal_pembayaran AS nominal,
 (k.tanggal_mulai + make_interval(months=>n))::date AS tempo,
 CASE WHEN (k.tanggal_mulai+make_interval(months=>n))::date>=k.tanggal_selesai THEN 'Perpanjangan' ELSE 'Sewa' END AS jenis
 FROM public.kontrak_sewa k
 CROSS JOIN LATERAL generate_series(0,
 (extract(year FROM age(k.tanggal_selesai,k.tanggal_mulai))*12+extract(month FROM age(k.tanggal_selesai,k.tanggal_mulai)))::int+2) n
 WHERE k.status_kontrak='Aktif'
 AND (k.tanggal_mulai+make_interval(months=>n))::date <= (now() AT TIME ZONE 'Asia/Jakarta')::date+14
 AND (n=0 OR (k.tanggal_mulai+make_interval(months=>n-1))::date<k.tanggal_selesai)
 AND NOT EXISTS (
    SELECT FROM public.pembayaran b
    LEFT JOIN qiara.pesanan p ON p.id_pembayaran=b.id_pembayaran AND p.sumber='Tamu'
    WHERE b.id_kontrak=k.id_kontrak
      AND date_trunc('month',b.tanggal_jatuh_tempo) <= date_trunc('month',k.tanggal_mulai+make_interval(months=>n))
      AND date_trunc('month',b.tanggal_jatuh_tempo) + make_interval(months=>coalesce(p.durasi_bulan,1))
        > date_trunc('month',k.tanggal_mulai+make_interval(months=>n))
 )
 AND NOT EXISTS (SELECT FROM qiara.pesanan p WHERE p.id_kontrak=k.id_kontrak
    AND p.tempo=(k.tanggal_mulai+make_interval(months=>n))::date AND p.status IN ('Verifikasi','Lunas'));

CREATE FUNCTION qiara.kedaluwarsa_booking(kamar_id char(7) DEFAULT NULL) RETURNS void
LANGUAGE sql SET search_path=pg_catalog,public,qiara AS $$
    WITH lewat AS (
        SELECT id FROM qiara.pesanan
        WHERE jenis='Booking' AND status='Menunggu' AND batas<=clock_timestamp()
          AND (kamar_id IS NULL OR id_kamar=kamar_id)
        FOR UPDATE SKIP LOCKED
    ), habis AS (
        UPDATE qiara.pesanan p SET status='Kedaluwarsa' FROM lewat
        WHERE p.id=lewat.id RETURNING p.id,p.id_penghuni
    ), bersihkan AS (
        DELETE FROM qiara.biodata_tamu b USING habis WHERE b.id_pesanan=habis.id
    )
    INSERT INTO qiara.pesan(id_penghuni,isi,kunci)
    SELECT id_penghuni,'Waktu pembayaran booking #'||id||' berakhir. Anda bisa memilih kamar kembali.','habis-'||id
    FROM habis WHERE id_penghuni IS NOT NULL
    ON CONFLICT (kunci) DO NOTHING
$$;

CREATE FUNCTION qiara.selesaikan_kontrak(kontrak_id char(7)) RETURNS boolean
LANGUAGE plpgsql SET search_path=pg_catalog,public,qiara AS $$
DECLARE
    kamar_id char(7);
    penghuni_id char(7);
BEGIN
    SELECT id_kamar INTO kamar_id FROM public.kontrak_sewa WHERE id_kontrak=kontrak_id;
    IF NOT FOUND THEN RETURN false; END IF;
    PERFORM 1 FROM public.kamar WHERE id_kamar=kamar_id FOR UPDATE;
    SELECT id_penghuni INTO penghuni_id FROM public.kontrak_sewa
    WHERE id_kontrak=kontrak_id AND status_kontrak='Aktif' FOR UPDATE;
    IF NOT FOUND OR EXISTS (SELECT FROM qiara.pesanan WHERE id_kontrak=kontrak_id AND status='Verifikasi') THEN
        RETURN false;
    END IF;

    UPDATE public.kontrak_sewa SET status_kontrak='Selesai' WHERE id_kontrak=kontrak_id;
    UPDATE public.kamar SET status_kamar='Available' WHERE id_kamar=kamar_id AND status_kamar='Occupied';
    INSERT INTO qiara.pesan(id_penghuni,isi,kunci)
    VALUES (penghuni_id,'Kontrak '||trim(kontrak_id)||' telah selesai.','akhir-'||trim(kontrak_id))
    ON CONFLICT (kunci) DO NOTHING;
    RETURN true;
END
$$;

CREATE OR REPLACE FUNCTION qiara.jadwal() RETURNS void
LANGUAGE plpgsql SET search_path=pg_catalog,public,qiara AS $$
DECLARE
    kontrak_habis char(7)[];
    kontrak_id char(7);
    hari_ini date := (now() AT TIME ZONE 'Asia/Jakarta')::date;
BEGIN
    SELECT array_agg(id_kontrak) INTO kontrak_habis FROM (
        SELECT k.id_kontrak FROM public.kontrak_sewa k JOIN public.kamar r USING (id_kamar)
        WHERE k.status_kontrak='Aktif' AND k.tanggal_selesai<=hari_ini
          AND NOT EXISTS (SELECT FROM qiara.pesanan WHERE id_kontrak=k.id_kontrak AND status='Verifikasi')
        ORDER BY r.id_kamar
        FOR UPDATE OF r,k SKIP LOCKED
    ) daftar;
    IF kontrak_habis IS NOT NULL THEN
        FOREACH kontrak_id IN ARRAY kontrak_habis LOOP
            PERFORM qiara.selesaikan_kontrak(kontrak_id);
        END LOOP;
    END IF;
    PERFORM qiara.kedaluwarsa_booking();

    INSERT INTO qiara.pesan(id_penghuni,isi,kunci)
    SELECT id_penghuni,'Pengingat sewa '||trim(id_kontrak)||' jatuh tempo '||to_char(tempo,'DD/MM/YYYY')||'. Buka portal untuk membayar atau memperpanjang.',
        'tempo-'||trim(id_kontrak)||'-'||tempo
    FROM qiara.tagihan WHERE tempo BETWEEN hari_ini AND hari_ini+14
    ON CONFLICT(kunci) DO NOTHING;

    INSERT INTO qiara.pesan(isi,kunci)
    SELECT 'Kontrak booking tamu '||trim(k.id_kontrak)||' untuk kamar '||r.nomor_kamar
        ||' jatuh tempo '||to_char(k.tanggal_selesai,'DD/MM/YYYY')||'. Hubungi penghuni untuk perpanjangan.',
        'tempo-tamu-'||trim(k.id_kontrak)||'-'||k.tanggal_selesai
    FROM public.kontrak_sewa k JOIN public.kamar r USING(id_kamar)
    WHERE k.status_kontrak='Aktif' AND k.tanggal_selesai BETWEEN hari_ini AND hari_ini+14
      AND EXISTS (SELECT FROM qiara.pesanan p WHERE p.id_kontrak=k.id_kontrak AND p.sumber='Tamu' AND p.status='Lunas')
      AND NOT EXISTS (SELECT FROM qiara.akun a WHERE a.id_penghuni=k.id_penghuni)
    ON CONFLICT(kunci) DO NOTHING;
END
$$;

UPDATE qiara.revisi SET versi=versi+1;
SELECT pg_notify('qiara_perubahan','1');
COMMIT;
