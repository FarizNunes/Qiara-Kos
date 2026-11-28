BEGIN;

ALTER TABLE qiara.biodata_tamu ADD COLUMN email varchar(254);
ALTER TABLE qiara.akun
    ADD COLUMN id_booking_aktivasi bigint UNIQUE REFERENCES qiara.pesanan(id),
    ADD COLUMN kamar_aktivasi varchar(24),
    ADD CONSTRAINT akun_aktivasi_booking CHECK (
        (id_booking_aktivasi IS NULL AND kamar_aktivasi IS NULL)
        OR (id_booking_aktivasi IS NOT NULL AND kamar_aktivasi IS NOT NULL AND id_penghuni IS NOT NULL)
    );
ALTER TABLE qiara.pesanan
    ADD COLUMN tarif_normal numeric(12,2)
        CHECK (tarif_normal IS NULL OR (sumber='Tamu' AND tarif_bulanan IS NOT NULL AND tarif_normal>=tarif_bulanan));

CREATE TABLE qiara.diskon_sewa (
    durasi_bulan integer PRIMARY KEY CHECK (durasi_bulan>0),
    tarif_bulanan numeric(12,2) NOT NULL CHECK (tarif_bulanan>0)
);
ALTER TABLE qiara.diskon_sewa ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON qiara.diskon_sewa FROM PUBLIC;
CREATE TRIGGER qiara_perubahan AFTER INSERT OR UPDATE OR DELETE ON qiara.diskon_sewa
    FOR EACH ROW EXECUTE FUNCTION qiara.berubah();

CREATE TABLE qiara.kontak_perpanjangan (
    id_kontrak char(7) NOT NULL REFERENCES public.kontrak_sewa(id_kontrak),
    tanggal_selesai date NOT NULL,
    tahap integer NOT NULL CHECK (tahap IN (14,7,3)),
    dihubungi_pada timestamptz,
    PRIMARY KEY (id_kontrak,tanggal_selesai,tahap)
);
ALTER TABLE qiara.kontak_perpanjangan ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON qiara.kontak_perpanjangan FROM PUBLIC;
CREATE TRIGGER qiara_perubahan AFTER INSERT OR UPDATE ON qiara.kontak_perpanjangan
    FOR EACH ROW EXECUTE FUNCTION qiara.berubah();

CREATE VIEW qiara.pengingat_perpanjangan AS
SELECT k.id_kontrak, k.tanggal_selesai, p.nama_lengkap, p.nomor_telepon,
       c.nama_cabang, r.nomor_kamar, h.hari,
       CASE WHEN h.hari<=3 THEN 3 WHEN h.hari<=7 THEN 7 ELSE 14 END AS tahap
FROM public.kontrak_sewa k
JOIN public.penghuni p USING (id_penghuni)
JOIN public.kamar r USING (id_kamar)
JOIN public.cabang c USING (id_cabang)
CROSS JOIN LATERAL (SELECT k.tanggal_selesai-(now() AT TIME ZONE 'Asia/Jakarta')::date AS hari) h
WHERE k.status_kontrak='Aktif' AND h.hari BETWEEN 1 AND 14;

ALTER FUNCTION qiara.jadwal() RENAME TO jadwal_sewa_dan_booking;
CREATE FUNCTION qiara.jadwal() RETURNS void
LANGUAGE plpgsql SET search_path=pg_catalog,public,qiara AS $$
BEGIN
    PERFORM qiara.jadwal_sewa_dan_booking();
    INSERT INTO qiara.kontak_perpanjangan (id_kontrak,tanggal_selesai,tahap)
    SELECT p.id_kontrak,p.tanggal_selesai,p.tahap FROM qiara.pengingat_perpanjangan p
    JOIN public.kontrak_sewa k USING (id_kontrak)
    FOR KEY SHARE OF k SKIP LOCKED
    ON CONFLICT DO NOTHING;
END
$$;

UPDATE qiara.revisi SET versi=versi+1;
SELECT pg_notify('qiara_perubahan','1');
COMMIT;
