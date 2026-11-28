<?php
require_once __DIR__.'/../config/app.php';

const CATALOGUE_BUILDINGS = ['CBG01', 'CBG02', 'CBG03', 'CBG04', 'CBG05', 'CBG06', 'CBG07'];

function catalogueBuildings(?string $branchId = null): array {
    if ($branchId !== null && !in_array($branchId, CATALOGUE_BUILDINGS, true)) return [];

    $ids = $branchId === null ? CATALOGUE_BUILDINGS : [$branchId];
    $placeholders = implode(', ', array_fill(0, count($ids), '?'));
    return rows(
        "SELECT c.id_cabang, c.nama_cabang, to_jsonb(c)->>'peruntukan' AS peruntukan,
            (SELECT count(*) FROM kamar k WHERE k.id_cabang = c.id_cabang) AS jumlah_kamar,
            (SELECT count(*) FROM qiara.katalog k WHERE k.id_cabang=c.id_cabang AND k.tersedia='Available' AND k.tarif_bulanan>0) AS jumlah_tersedia
         FROM cabang c WHERE c.id_cabang IN ($placeholders) ORDER BY c.id_cabang",
        $ids
    );
}
