BEGIN;

ALTER TABLE qiara.biodata_tamu
    ADD COLUMN sandi_hash text CHECK (sandi_hash IS NULL OR email IS NOT NULL);

COMMIT;
