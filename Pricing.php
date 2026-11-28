<?php
require_once __DIR__.'/../config/app.php';

function rentalMonths(mixed $value): int {
    return filter_var($value, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>2147483647]]) ?: 1;
}
function rentalTiers(): array {
    return rows('SELECT durasi_bulan AS minimum_bulan,tarif_bulanan FROM qiara.diskon_sewa ORDER BY durasi_bulan DESC');
}
function rentalTier(array $tiers,int $months,mixed $regular): array {
    foreach ($tiers as $tier) {
        if ($months >= $tier['minimum_bulan']) return $tier['tarif_bulanan'] < $regular ? $tier : [];
    }
    return [];
}
