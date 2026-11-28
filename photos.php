<?php
require_once __DIR__.'/app.php';

function uploadedPhoto(): array {
    $upload = $_FILES['foto'] ?? [];
    demand(
        ($upload['error'] ?? null) === UPLOAD_ERR_OK
            && $upload['size'] > 0 && $upload['size'] <= 5 * 1024 * 1024
            && is_uploaded_file($upload['tmp_name']),
        'Pilih foto JPG, PNG, atau WebP dengan ukuran maksimal 5 MB.'
    );

    $image = @getimagesize($upload['tmp_name']);
    $mime = $image['mime'] ?? '';
    demand(in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true), 'Berkas harus berupa foto JPG, PNG, atau WebP yang valid.');
    $bytes = file_get_contents($upload['tmp_name']);
    demand($bytes !== false && $bytes !== '', 'Foto tidak dapat dibaca. Coba unggah ulang.');

    return [$mime, base64_encode($bytes)];
}

function sendPublicPhoto(array $photo): void {
    if (!$photo) {
        http_response_code(404);
        return;
    }

    header('Content-Type: '.$photo['mime']);
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: public, max-age=3600');
    echo base64_decode($photo['isi'], true);
}
