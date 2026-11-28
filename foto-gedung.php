<?php
require_once __DIR__.'/../controllers/BuildingPhoto.php';

$branchId = $_GET['id'] ?? '';
$version = $_GET['v'] ?? '';
if (!is_string($branchId) || preg_match('/^CBG0[1-7]$/D', $branchId) !== 1 ||
    !is_string($version) || !filter_var($version, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) {
    http_response_code(404);
    exit;
}

try {
    $photo = buildingPhotoStorageReady()
        ? one("SELECT mime, encode(gambar, 'base64') AS isi FROM qiara.foto_gedung WHERE id_cabang = ? AND versi = ?", [$branchId, $version])
        : [];
} catch (RuntimeException $e) {
    http_response_code(503);
    exit;
}

sendPublicPhoto($photo);
