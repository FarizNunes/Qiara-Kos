BEGIN;
CREATE TABLE qiara.keputusan_booking (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    id_pesanan bigint NOT NULL REFERENCES qiara.pesanan(id),
    id_staf char(7) NOT NULL REFERENCES public.staf,
    waktu timestamptz NOT NULL DEFAULT clock_timestamp(),
    diterima boolean NOT NULL,
    nominal numeric(12,2) NOT NULL,
    referensi text UNIQUE,
    alasan text,
    CHECK ((diterima AND referensi IS NOT NULL) OR (NOT diterima AND alasan IS NOT NULL))
);
ALTER TABLE qiara.keputusan_booking ENABLE ROW LEVEL SECURITY;
ALTER TABLE qiara.pesanan ADD COLUMN pemulihan_hash text, ADD COLUMN pemulihan_sampai timestamptz;
ALTER TABLE qiara.foto_kamar ADD COLUMN urutan bigint;
UPDATE qiara.foto_kamar SET urutan=id;
CREATE SEQUENCE qiara.urutan_foto;
SELECT setval('qiara.urutan_foto',coalesce(max(id),0)+1,false) FROM qiara.foto_kamar;
ALTER TABLE qiara.foto_kamar ALTER COLUMN urutan SET DEFAULT nextval('qiara.urutan_foto'), ALTER COLUMN urutan SET NOT NULL;
ALTER TABLE public.kamar ADD COLUMN luas_m2 numeric(7,2) CHECK(luas_m2>0),
    ADD COLUMN info_listrik varchar(160), ADD COLUMN info_deposit varchar(160);
CREATE OR REPLACE VIEW qiara.katalog AS
SELECT k.id_kamar,k.nomor_kamar,k.lantai,k.tipe_kamar,k.tarif_bulanan,k.status_kamar,k.id_cabang,
       c.nama_cabang,c.alamat,c.nomor_telepon,
       CASE WHEN EXISTS (SELECT FROM public.kontrak_sewa s WHERE s.id_kamar=k.id_kamar AND s.status_kontrak='Aktif'
                         AND s.tanggal_mulai>(now() AT TIME ZONE 'Asia/Jakarta')::date) THEN 'BelumMasuk'
            WHEN EXISTS (SELECT FROM qiara.pesanan p WHERE p.id_kamar=k.id_kamar AND p.jenis='Booking'
                         AND (p.status='Verifikasi' OR (p.status='Menunggu' AND p.batas>now()))) THEN 'Dipesan'
            ELSE k.status_kamar END AS tersedia,c.peruntukan,k.luas_m2,k.info_listrik,k.info_deposit
FROM public.kamar k JOIN public.cabang c USING(id_cabang);
COMMIT;
