BEGIN;

CREATE TABLE IF NOT EXISTS qiara.foto_gedung (
    id_cabang char(7) PRIMARY KEY REFERENCES public.cabang(id_cabang)
        ON UPDATE CASCADE ON DELETE CASCADE,
    versi bigint NOT NULL DEFAULT 1 CHECK (versi > 0),
    mime text NOT NULL CHECK (mime IN ('image/jpeg', 'image/png', 'image/webp')),
    gambar bytea NOT NULL CHECK (octet_length(gambar) BETWEEN 1 AND 5242880)
);

CREATE OR REPLACE TRIGGER qiara_perubahan
    AFTER INSERT OR UPDATE OR DELETE ON qiara.foto_gedung
    FOR EACH ROW EXECUTE FUNCTION qiara.berubah();

COMMIT;
