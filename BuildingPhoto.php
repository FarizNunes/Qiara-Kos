<?php
require_once __DIR__.'/../config/photos.php';

function buildingPhotoStorageReady(): bool {
    return val("SELECT to_regclass('qiara.foto_gedung')::text") !== null;
}

function uploadBuildingPhoto(string $branchId): string {
    demand(buildingPhotoStorageReady(), 'Jalankan migrasi 07_foto_gedung.sql untuk mengaktifkan unggah foto.');
    demand(preg_match('/^CBG0[1-7]$/D', $branchId) === 1, 'Pilih gedung Qiara 1 sampai Qiara 7.');
    [$mime, $photo] = uploadedPhoto();

    $name = val(
        "WITH saved AS (
            INSERT INTO qiara.foto_gedung AS cover (id_cabang, mime, gambar)
            SELECT id_cabang, ?, decode(?, 'base64') FROM cabang WHERE id_cabang = ?
            ON CONFLICT (id_cabang) DO UPDATE SET
                mime = EXCLUDED.mime, gambar = EXCLUDED.gambar, versi = cover.versi + 1
            RETURNING id_cabang
        )
        SELECT cabang.nama_cabang FROM saved JOIN cabang USING (id_cabang)",
        [$mime, $photo, $branchId]
    );
    demand($name !== false, 'Gedung tidak ditemukan.');
    return $name;
}
