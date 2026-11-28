<?php
require_once __DIR__.'/../config/photos.php';

function roomPhotoStorageReady(): bool {
    return val("SELECT to_regclass('qiara.foto_kamar')::text") !== null;
}

function uploadRoomPhoto(string $roomId): void {
    demand(roomPhotoStorageReady(), 'Jalankan migrasi 04_foto_kamar.sql untuk mengaktifkan unggah foto.');

    [$mime, $photo] = uploadedPhoto();

    $description = field('deskripsi');
    demand($description === '' || preg_match('/^.{1,120}$/usD', $description) === 1, 'Deskripsi foto maksimal 120 karakter.');
    $saved = query(
        "INSERT INTO qiara.foto_kamar (id_kamar, deskripsi, mime, gambar)
         SELECT id_kamar, COALESCE(NULLIF(?, ''), 'Foto Kamar ' || nomor_kamar), ?, decode(?, 'base64')
         FROM kamar WHERE id_kamar = ?",
        [$description, $mime, $photo, $roomId]
    );
    demand($saved->rowCount() === 1, 'Kamar tidak ditemukan.');
}

function editRoomGallery(string $roomId): void {
    trans(function () use ($roomId) {
        lockRoom($roomId);
        $ids=array_map('strval',array_column(rows('SELECT id FROM qiara.foto_kamar WHERE id_kamar=? ORDER BY urutan,id FOR UPDATE',[$roomId]),'id'));
        $id=field('foto_id');
        $index=array_search($id,$ids,true);
        $mode=field('posisi');
        demand($index!==false && in_array($mode,['sampul','naik','turun','hapus'],true),'Foto sudah berubah. Muat ulang galeri.');
        if ($mode==='hapus') {
            query('DELETE FROM qiara.foto_kamar WHERE id=? AND id_kamar=?',[$id,$roomId]);
            return;
        }
        $target=match($mode){'sampul'=>0,'naik'=>max(0,$index-1),'turun'=>min(count($ids)-1,$index+1)};
        array_splice($ids,$index,1);
        array_splice($ids,$target,0,[$id]);
        foreach ($ids as $i=>$photo) query('UPDATE qiara.foto_kamar SET urutan=? WHERE id=?',[$i+1,$photo]);
    });
}

function saveRoomSpecs(string $roomId): void {
    $area=field('luas');
    demand($area==='' || (preg_match('/^\d{1,5}(?:\.\d{1,2})?$/D',$area) && (float)$area>0),'Luas kamar harus positif, maksimal 99999,99 m².');
    demand(query("UPDATE kamar SET luas_m2=nullif(?,'')::numeric,info_listrik=nullif(?,''),info_deposit=nullif(?,'') WHERE id_kamar=?",
        [$area,field('listrik'),field('deposit'),$roomId])->rowCount()===1,'Kamar tidak ditemukan.');
}

function changeRoomRate(string $roomId): void {
    $price = field('tarif_bulanan');
    $previousPrice = field('tarif_sebelumnya');
    $pricePattern = '/^\d{1,10}(?:\.\d{1,2})?$/D';
    demand(preg_match($pricePattern, $price) === 1, 'Masukkan tarif bulanan yang valid dalam rupiah.');
    demand(preg_match($pricePattern, $previousPrice) === 1, 'Muat ulang halaman dan periksa tarif terbaru.');

    $updated = query(
        'UPDATE kamar SET tarif_bulanan = ? WHERE id_kamar = ? AND tarif_bulanan = ?',
        [$price, $roomId, $previousPrice]
    );
    demand($updated->rowCount() === 1, 'Tarif kamar sudah berubah atau kamar tidak ditemukan. Muat ulang halaman sebelum menyimpan.');
}
