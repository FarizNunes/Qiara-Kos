<?php
require_once __DIR__.'/../config/app.php';

function changeRentDiscount(): void {
    $months = filter_var(field('bulan'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>2147483647]]);
    demand($months!==false, 'Masukkan minimal durasi sewa dalam bulan.');
    if (field('mode') === 'hapus') {
        query('DELETE FROM qiara.diskon_sewa WHERE durasi_bulan=?', [$months]);
        return;
    }

    $rate = field('tarif');
    demand(preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', $rate) === 1 && (float)$rate>0,
        'Masukkan tarif promo per bulan yang lebih besar dari nol.');
    query(
        'INSERT INTO qiara.diskon_sewa(durasi_bulan,tarif_bulanan) VALUES (?,?)
         ON CONFLICT(durasi_bulan) DO UPDATE SET tarif_bulanan=EXCLUDED.tarif_bulanan',
        [$months,$rate]
    );
}

function setRenewalContact(): void {
    $id = field('kontrak');
    $end = field('selesai');
    $stage = field('tahap');
    $contacted = field('dihubungi');
    demand(validDate($end) && in_array($stage, ['14','7','3'], true) && in_array($contacted, ['1','0'], true),
        'Muat ulang daftar pengingat.');

    // Check the milestone against the current contract while preventing a concurrent date edit.
    val('SELECT 1 FROM kontrak_sewa WHERE id_kontrak=? FOR NO KEY UPDATE', [$id]);
    $updated = val(
        "INSERT INTO qiara.kontak_perpanjangan AS status (id_kontrak,tanggal_selesai,tahap,dihubungi_pada)
         SELECT id_kontrak,tanggal_selesai,tahap,CASE WHEN ?::boolean THEN clock_timestamp() END
         FROM qiara.pengingat_perpanjangan WHERE id_kontrak=? AND tanggal_selesai=? AND tahap=?
         ON CONFLICT(id_kontrak,tanggal_selesai,tahap) DO UPDATE SET dihubungi_pada=
           CASE WHEN EXCLUDED.dihubungi_pada IS NULL THEN NULL
                ELSE coalesce(status.dihubungi_pada,EXCLUDED.dihubungi_pada) END
         RETURNING id_kontrak",
        [$contacted==='1'?'true':'false',$id,$end,$stage]
    );
    demand((bool)$updated, 'Tanggal atau tahap pengingat sudah berubah. Muat ulang halaman.');
}
