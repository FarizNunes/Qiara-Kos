BEGIN;

CREATE TABLE IF NOT EXISTS qiara.foto_kamar (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    id_kamar char(7) NOT NULL REFERENCES public.kamar(id_kamar)
        ON UPDATE CASCADE ON DELETE CASCADE,
    deskripsi varchar(120) NOT NULL,
    mime text NOT NULL CHECK (mime IN ('image/jpeg', 'image/png', 'image/webp')),
    gambar bytea NOT NULL CHECK (octet_length(gambar) BETWEEN 1 AND 5242880)
);

CREATE INDEX IF NOT EXISTS foto_kamar_per_kamar ON qiara.foto_kamar (id_kamar, id);

CREATE OR REPLACE TRIGGER qiara_perubahan
    AFTER INSERT OR UPDATE OR DELETE ON qiara.foto_kamar
    FOR EACH ROW EXECUTE FUNCTION qiara.berubah();

COMMIT;
