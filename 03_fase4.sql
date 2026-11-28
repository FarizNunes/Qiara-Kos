BEGIN;
CREATE SCHEMA qiara;
REVOKE ALL ON SCHEMA qiara FROM PUBLIC;
CREATE SEQUENCE qiara.nomor START 1000 MAXVALUE 999999;
CREATE FUNCTION qiara.kode(awalan text) RETURNS text LANGUAGE sql VOLATILE AS $$
 SELECT awalan || lpad(nextval('qiara.nomor')::text,6,'0')
$$;
CREATE TABLE qiara.akun (
 id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
 email text NOT NULL UNIQUE CHECK(email=lower(email)), sandi text NOT NULL,
 id_penghuni char(7) UNIQUE REFERENCES public.penghuni ON DELETE RESTRICT,
 id_staf char(7) UNIQUE REFERENCES public.staf ON DELETE RESTRICT,
 CHECK(num_nonnulls(id_penghuni,id_staf)=1),
 reset_hash text UNIQUE, reset_sampai timestamptz, versi_sesi int NOT NULL DEFAULT 1
);
CREATE TABLE qiara.masuk (kunci text PRIMARY KEY, n int NOT NULL, sejak timestamptz NOT NULL);
CREATE UNIQUE INDEX qiara_kontrak_aktif ON public.kontrak_sewa(id_kamar) WHERE status_kontrak='Aktif';
CREATE TABLE qiara.pesanan (
 id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
 id_penghuni char(7) NOT NULL REFERENCES public.penghuni,
 id_kamar char(7) NOT NULL REFERENCES public.kamar,
 id_kontrak char(7) REFERENCES public.kontrak_sewa,
 jenis text NOT NULL CHECK(jenis IN ('Booking','Sewa','Perpanjangan')),
 tempo date NOT NULL, nominal numeric(12,2) NOT NULL CHECK(nominal>0),
 dibuat timestamptz NOT NULL DEFAULT now(), batas timestamptz NOT NULL DEFAULT (now()+interval '48 hours'),
 status text NOT NULL DEFAULT 'Menunggu' CHECK(status IN ('Menunggu','Verifikasi','Lunas','Kedaluwarsa','Ditolak','Dibatalkan')),
 metode text CHECK(metode IN ('Transfer BCA','Transfer Mandiri','QRIS','Tunai')),
 tanggal_bayar date, dikirim timestamptz, mime text, bukti bytea,
 id_pembayaran char(7) UNIQUE REFERENCES public.pembayaran, alasan text
);
CREATE UNIQUE INDEX satu_booking ON qiara.pesanan(id_kamar) WHERE jenis='Booking' AND status IN ('Menunggu','Verifikasi');
CREATE UNIQUE INDEX satu_tagihan ON qiara.pesanan(id_kontrak,tempo) WHERE id_kontrak IS NOT NULL AND status IN ('Menunggu','Verifikasi','Lunas');
CREATE TABLE qiara.pesan (
 id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY, id_penghuni char(7) REFERENCES public.penghuni,
 isi text NOT NULL, dibuat timestamptz NOT NULL DEFAULT now(), kunci text UNIQUE
);
CREATE INDEX pesan_penerima ON qiara.pesan(id_penghuni,id DESC);
CREATE TABLE qiara.revisi (id boolean PRIMARY KEY DEFAULT true CHECK(id), versi bigint NOT NULL DEFAULT 0);
INSERT INTO qiara.revisi DEFAULT VALUES;
CREATE FUNCTION qiara.berubah() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
 UPDATE qiara.revisi SET versi=versi+1;
 PERFORM pg_notify('qiara_perubahan','1');
 RETURN NULL;
END $$;
DO $$ DECLARE t text;
BEGIN
 FOREACH t IN ARRAY ARRAY['public.cabang','public.kamar','public.barang_kamar','public.penghuni','public.kontrak_sewa','public.pembayaran','public.staf','public.manager','public.staf_administrasi','public.staf_pemeliharaan','qiara.pesanan','qiara.pesan'] LOOP
  EXECUTE format('CREATE TRIGGER qiara_perubahan AFTER INSERT OR UPDATE OR DELETE ON %s FOR EACH ROW EXECUTE FUNCTION qiara.berubah()',t);
  IF t LIKE 'public.%' THEN
   EXECUTE format('ALTER TABLE %s ENABLE ROW LEVEL SECURITY',t);
   IF EXISTS (SELECT FROM pg_roles WHERE rolname='anon') THEN
    EXECUTE format('REVOKE ALL ON %s FROM anon, authenticated, PUBLIC',t);
   END IF;
  END IF;
 END LOOP;
END $$;
CREATE VIEW qiara.katalog AS
 SELECT k.*, c.nama_cabang,c.alamat,c.nomor_telepon,
 CASE WHEN EXISTS(SELECT FROM qiara.pesanan p WHERE p.id_kamar=k.id_kamar AND jenis='Booking'
 AND (p.status='Verifikasi' OR (p.status='Menunggu' AND p.batas>now()))) THEN 'Dipesan' ELSE k.status_kamar END AS tersedia
 FROM public.kamar k JOIN public.cabang c USING(id_cabang);

-- Setiap tanggal dihitung dari tanggal masuk asli, termasuk setelah Februari.
CREATE VIEW qiara.tagihan AS
 SELECT k.id_kontrak,k.id_penghuni,k.id_kamar,k.nominal_pembayaran AS nominal,
 (k.tanggal_mulai + make_interval(months=>n))::date AS tempo,
 CASE WHEN (k.tanggal_mulai+make_interval(months=>n))::date>=k.tanggal_selesai THEN 'Perpanjangan' ELSE 'Sewa' END AS jenis
 FROM public.kontrak_sewa k
 CROSS JOIN LATERAL generate_series(0,
 (extract(year FROM age(k.tanggal_selesai,k.tanggal_mulai))*12+extract(month FROM age(k.tanggal_selesai,k.tanggal_mulai)))::int+2) n
 WHERE k.status_kontrak='Aktif'
 AND (k.tanggal_mulai+make_interval(months=>n))::date <= (now() AT TIME ZONE 'Asia/Jakarta')::date+14
 AND (n=0 OR (k.tanggal_mulai+make_interval(months=>n-1))::date<k.tanggal_selesai)
 AND NOT EXISTS(SELECT FROM public.pembayaran b WHERE b.id_kontrak=k.id_kontrak
 AND date_trunc('month',b.tanggal_jatuh_tempo)=date_trunc('month',(k.tanggal_mulai+make_interval(months=>n))))
 AND NOT EXISTS(SELECT FROM qiara.pesanan p WHERE p.id_kontrak=k.id_kontrak AND p.tempo=(k.tanggal_mulai+make_interval(months=>n))::date AND p.status IN ('Verifikasi','Lunas'));

CREATE FUNCTION qiara.jadwal() RETURNS void LANGUAGE plpgsql SET search_path=pg_catalog,public,qiara AS $$
BEGIN
 WITH habis AS (
  UPDATE qiara.pesanan SET status='Kedaluwarsa' WHERE jenis='Booking' AND status='Menunggu' AND batas<=clock_timestamp()
  RETURNING id,id_penghuni)
 INSERT INTO qiara.pesan(id_penghuni,isi,kunci) SELECT id_penghuni,'Waktu pembayaran booking #'||id||' berakhir. Anda bisa memilih kamar kembali.','habis-'||id FROM habis;
 INSERT INTO qiara.pesan(id_penghuni,isi,kunci)
 SELECT id_penghuni,'Pengingat sewa '||trim(id_kontrak)||' jatuh tempo '||to_char(tempo,'DD/MM/YYYY')||'. Buka portal untuk membayar atau memperpanjang.',
 'tempo-'||trim(id_kontrak)||'-'||tempo FROM qiara.tagihan WHERE tempo BETWEEN (now() AT TIME ZONE 'Asia/Jakarta')::date AND (now() AT TIME ZONE 'Asia/Jakarta')::date+14
 ON CONFLICT(kunci) DO NOTHING;
END $$;
-- Supabase menyediakan pg_cron. PostgreSQL lokal juga dapat memakai bin/jadwal.php.
DO $setup$
BEGIN
 IF EXISTS (SELECT FROM pg_available_extensions WHERE name='pg_cron') THEN
  CREATE EXTENSION IF NOT EXISTS pg_cron;
  PERFORM cron.schedule('qiara-fase4-jadwal','* * * * *','SELECT qiara.jadwal()');
 END IF;
END $setup$;
COMMIT;


