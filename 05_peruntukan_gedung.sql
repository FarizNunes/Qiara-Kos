BEGIN;

ALTER TABLE public.cabang
    ADD COLUMN IF NOT EXISTS peruntukan text
    CHECK (peruntukan IN ('Perempuan', 'Laki-laki'));

UPDATE public.cabang AS c
SET nama_cabang = CASE
        WHEN c.nama_cabang = 'Qiara_' || gedung.nomor THEN 'Qiara ' || gedung.nomor
        ELSE c.nama_cabang
    END,
    peruntukan = gedung.peruntukan
FROM (VALUES
    ('CBG01', '1', 'Perempuan'),
    ('CBG02', '2', 'Laki-laki'),
    ('CBG03', '3', 'Laki-laki'),
    ('CBG04', '4', 'Perempuan'),
    ('CBG05', '5', 'Laki-laki'),
    ('CBG06', '6', 'Laki-laki'),
    ('CBG07', '7', 'Laki-laki')
) AS gedung(id, nomor, peruntukan)
WHERE c.id_cabang = gedung.id::char(7)
  AND (c.peruntukan IS DISTINCT FROM gedung.peruntukan OR c.nama_cabang = 'Qiara_' || gedung.nomor);

CREATE OR REPLACE VIEW qiara.katalog AS
SELECT k.*, c.nama_cabang, c.alamat, c.nomor_telepon,
    CASE WHEN EXISTS (
        SELECT FROM qiara.pesanan AS p
        WHERE p.id_kamar = k.id_kamar AND p.jenis = 'Booking'
          AND (p.status = 'Verifikasi' OR (p.status = 'Menunggu' AND p.batas > now()))
    ) THEN 'Dipesan' ELSE k.status_kamar END AS tersedia,
    c.peruntukan
FROM public.kamar AS k
JOIN public.cabang AS c USING (id_cabang);

COMMIT;
