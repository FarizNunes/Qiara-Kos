<?php
require_once __DIR__.'/../controllers/RoomDetail.php';

$id = $_GET['id'] ?? '';
if (!is_string($id) || !filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) {
    http_response_code(404);
    exit;
}

try {
    $photo = roomPhotoStorageReady()
        ? one("SELECT mime, encode(gambar, 'base64') AS isi FROM qiara.foto_kamar WHERE id = ?", [$id])
        : [];
} catch (RuntimeException $e) {
    http_response_code(503);
    exit;
}

sendPublicPhoto($photo);
