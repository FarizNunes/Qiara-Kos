BEGIN;

ALTER TABLE public.kamar
    ALTER COLUMN tipe_kamar SET DEFAULT 'Kamar',
    ALTER COLUMN tarif_bulanan SET DEFAULT 1500000.00;

UPDATE public.kamar
SET tipe_kamar = 'Kamar',
    tarif_bulanan = 1500000.00
WHERE tipe_kamar IS DISTINCT FROM 'Kamar'
   OR tarif_bulanan IS DISTINCT FROM 1500000.00;

COMMIT;
