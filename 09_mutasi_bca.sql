BEGIN;

ALTER TABLE qiara.pesanan
    ADD COLUMN kode_bca text UNIQUE,
    ADD CONSTRAINT pesanan_kode_bca CHECK (
        kode_bca IS NULL OR (sumber='Tamu' AND kode_bca ~ '^QK[0-9A-F]{12}$')
    );

CREATE TABLE qiara.mutasi_bca (
    sid text PRIMARY KEY CHECK (sid ~ '^[0-9a-f]{64}$'),
    id_pesanan bigint NOT NULL UNIQUE REFERENCES qiara.pesanan(id),
    waktu_transfer timestamptz NOT NULL,
    nominal numeric(12,2) NOT NULL CHECK (nominal > 0),
    diverifikasi timestamptz NOT NULL DEFAULT now()
);
ALTER TABLE qiara.mutasi_bca ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON qiara.mutasi_bca FROM PUBLIC;

UPDATE qiara.revisi SET versi=versi+1;
SELECT pg_notify('qiara_perubahan','1');
COMMIT;
