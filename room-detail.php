<?php
$room = $selectedRoom;
$catalogueUrl = '?page=katalog#pilih-gedung';
if (!$room): ?>
    <section class="section room-detail">
        <h1><?=$connected ? 'Kamar tidak ditemukan' : 'Detail kamar belum tersedia'?></h1>
        <a class="btn light" href="<?=h($catalogueUrl)?>">Kembali ke daftar kamar</a>
    </section>
    <?php return;
endif;

$id = trim($room['id_kamar']);
$branchId = trim($room['id_cabang']);
$branchUrl = '?page=pilih-kamar&gedung='.rawurlencode($branchId);
$status = $room['tersedia'];
$canBook = $status === 'Available' && $room['tarif_bulanan'] > 0;
$audience = $room['peruntukan'] ?? '';
$canEdit = staff($u);
$canUploadPhoto = admin($u);
$months=rentalMonths($_GET['bulan'] ?? 1);
$tiers=rentalTiers();
$tier=rentalTier($tiers,$months,$room['tarif_bulanan']);
$effectiveRate=$tier['tarif_bulanan'] ?? $room['tarif_bulanan'];
$detailUrl = '?page=detail-kamar&id='.rawurlencode($id);
$photoStorageReady = roomPhotoStorageReady();
$photos = [];
if ($photoStorageReady) {
    $galleryRows=rows('SELECT id, deskripsi FROM qiara.foto_kamar WHERE id_kamar = ? ORDER BY urutan,id', [$id]);
    foreach ($galleryRows as $photo) {
        $photos['foto-kamar.php?id='.$photo['id']] = $photo['deskripsi'];
    }
}
$referencePhotos = !$photos;
if ($referencePhotos) {
    $photos = [
        'images/kamar-301/ruang.jpg' => 'Tempat tidur dan lemari',
        'images/kamar-301/meja.jpg' => 'Meja belajar dan pintu kamar',
        'images/kamar-301/kamar-mandi.jpg' => 'Kamar mandi',
    ];
}
$mapsUrl = 'https://www.google.com/maps/search/?api=1&query='.rawurlencode('Qiara Student House '.$room['alamat']);
$contactUrl = whatsapp('Halo Admin, saya ingin bertanya tentang kamar '.$room['nomor_kamar'].' di '.$room['nama_cabang'].'.');
?>
<div class="section room-detail">
    <a class="btn light" href="<?=h($branchUrl)?>">← Kembali ke daftar kamar</a>
    <header class="room-detail-heading">
        <small><?=h($room['nama_cabang'])?> / <?=h($branchId)?> / Lantai <?=h($room['lantai'])?></small>
        <div class="room-detail-title">
            <h1>Kamar <?=h($room['nomor_kamar'])?></h1>
            <span class="badge <?=h($status)?>"><?=h(ROOM_STATUS[$status])?></span>
            <?php if ($audience): ?><span class="badge room-audience">Khusus <?=h($audience)?></span><?php endif; ?>
        </div>
    </header>

    <?php if ($canEdit): ?>
        <section class="panel room-edit" aria-labelledby="room-edit-title">
            <h2 id="room-edit-title">Kelola kamar</h2>
            <div class="room-edit-forms">
                <form method="post" action="<?=h($detailUrl)?>">
                    <?=form('room_rate')?>
                    <input type="hidden" name="kamar" value="<?=h($id)?>">
                    <input type="hidden" name="tarif_sebelumnya" value="<?=h($room['tarif_bulanan'])?>">
                    <label>Tarif bulanan (Rp)
                        <input type="number" name="tarif_bulanan" min="0" max="9999999999.99" step="0.01" value="<?=h($room['tarif_bulanan'])?>" required>
                    </label>
                    <button type="submit">Simpan tarif</button>
                </form>
                <?php if ($canUploadPhoto && $photoStorageReady): ?>
                    <form method="post" action="<?=h($detailUrl)?>" enctype="multipart/form-data">
                        <?=form('room_photo')?>
                        <input type="hidden" name="kamar" value="<?=h($id)?>">
                        <label>Foto kamar
                            <input name="foto" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="room-photo-format" required>
                        </label>
                        <small id="room-photo-format">JPG, PNG, atau WebP · maksimal 5 MB</small>
                        <label>Deskripsi foto (opsional)
                            <input name="deskripsi" type="text" maxlength="120">
                        </label>
                        <button type="submit" class="light">Tambah foto</button>
                    </form>
                <?php elseif ($canUploadPhoto): ?>
                    <p>Jalankan migrasi <code>04_foto_kamar.sql</code> untuk mengaktifkan unggah foto.</p>
                <?php endif; ?>
            </div>
            <?php if (admin($u)): ?>
                <details><summary>Spesifikasi dan biaya kamar</summary>
                    <form method="post"><?=form('room_specs')?><input type="hidden" name="kamar" value="<?=h($id)?>">
                    <label>Luas kamar (m²)<input type="number" name="luas" min="0.01" step="0.01" max="99999.99" value="<?=h($room['luas_m2'])?>"></label>
                    <label>Biaya listrik<input name="listrik" maxlength="160" value="<?=h($room['info_listrik'])?>"></label>
                    <label>Ketentuan deposit<input name="deposit" maxlength="160" value="<?=h($room['info_deposit'])?>"></label>
                    <button>Simpan informasi</button></form>
                </details>
                <?php if (!empty($galleryRows)): ?><details><summary>Atur galeri dan sampul</summary>
                <?php foreach ($galleryRows as $i=>$photo): ?>
                    <form method="post" class="line"><?=form('room_gallery')?>
                    <input type="hidden" name="kamar" value="<?=h($id)?>"><input type="hidden" name="foto_id" value="<?=h($photo['id'])?>">
                    <img width="96" alt="<?=h($photo['deskripsi'])?>" src="foto-kamar.php?id=<?=h($photo['id'])?>">
                    <span><?=$i+1?> · <?=h($photo['deskripsi'])?><?=$i===0?' · Sampul':''?></span>
                    <div class="chips">
                    <?php if($i>0): ?><button name="posisi" value="sampul">Jadikan sampul</button><button name="posisi" value="naik">Naik</button><?php endif; ?>
                    <?php if($i+1<count($galleryRows)): ?><button name="posisi" value="turun">Turun</button><?php endif; ?>
                    <button class="light" name="posisi" value="hapus" onclick="return confirm('Hapus foto kamar ini?')">Hapus foto</button></div></form>
                <?php endforeach; ?></details><?php endif; ?>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <div class="room-detail-layout">
        <figure class="room-media">
            <div data-room-gallery>
                <div class="room-gallery">
                    <?php foreach (array_slice($photos, 0, 3, true) as $url => $label): ?>
                        <a href="<?=h($url)?>"><img src="<?=h($url)?>" alt="<?=h($label)?>"></a>
                    <?php endforeach; ?>
                </div>
                <?php if (count($photos) > 3): ?>
                    <div class="room-gallery-more">
                        <?php foreach (array_slice($photos, 3, null, true) as $url => $label): ?>
                            <a href="<?=h($url)?>"><img src="<?=h($url)?>" alt="<?=h($label)?>" loading="lazy"></a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            <?php if ($referencePhotos): ?>
                <figcaption>Foto contoh dari referensi. Foto asli kamar dapat dikonfirmasi ke pengelola.</figcaption>
            <?php endif; ?>
            <dialog class="room-photo-dialog" aria-label="Galeri kamar">
                <div class="room-photo-toolbar">
                    <span data-photo-count aria-live="polite"></span>
                    <form method="dialog"><button class="light" type="submit">Tutup</button></form>
                </div>
                <img alt="">
                <?php if (count($photos) > 1): ?>
                    <div class="room-photo-toolbar">
                        <button class="light" type="button" data-photo-step="-1">Sebelumnya</button>
                        <button class="light" type="button" data-photo-step="1">Berikutnya</button>
                    </div>
                <?php endif; ?>
            </dialog>
        </figure>

        <div class="room-reservation" id="reservasi">
            <section class="panel">
                <small>HARGA SEWA</small>
                <form method="get" action="#reservasi" data-rental-quote data-regular-rate="<?=h($room['tarif_bulanan'])?>" data-promo-tiers="<?=h(json_encode($tiers,JSON_THROW_ON_ERROR))?>">
                    <h2 data-rental-tier><?=money($effectiveRate)?> / bulan</h2>
                    <input type="hidden" name="page" value="detail-kamar"><input type="hidden" name="id" value="<?=h($id)?>">
                    <label>Durasi sewa (bulan)<input type="number" name="bulan" min="1" step="1" required value="<?=$months?>"></label>
                    <p role="status" data-rental-total>Total <?=$months?> bulan · <?=money($effectiveRate*$months)?></p>
                    <noscript><button class="light">Hitung harga</button></noscript>
                </form>

                <?php foreach(array_reverse($tiers) as $offer): if($offer['tarif_bulanan']<$room['tarif_bulanan']): ?><small class="offer">Mulai <?=$offer['minimum_bulan']?> bulan · <?=money($offer['tarif_bulanan'])?>/bulan</small><?php endif; endforeach; ?>
                <?php if ($audience): ?><p>Gedung ini khusus penghuni <?=h(strtolower($audience))?>.</p><?php endif; ?>
                <hr>
                <?php if ($canBook): ?>
                    <a class="btn" data-book-room href="<?=h('?page=booking-tamu&id='.rawurlencode($id).'&bulan='.$months)?>">Pesan kamar tanpa login</a>
                <?php else: ?>
                    <div class="room-availability">
                        <strong><?=match($status) {
                            'Occupied' => 'Kamar sedang terisi',
                            'BelumMasuk' => 'Sudah dipesan, menunggu tanggal masuk',
                            'Maintenance' => 'Kamar sedang dalam perbaikan',
                            'Dipesan' => 'Kamar sedang dipesan',
                            default => 'Reservasi belum dibuka',
                        }?></strong>
                        <p>Temukan kamar lain yang masih tersedia.</p>
                    </div>
                    <a class="btn" href="<?=h($branchUrl.'&status=Available')?>">Lihat kamar tersedia</a>
                <?php endif; ?>
                <a class="btn light" href="<?=h($contactUrl)?>">Hubungi admin via WhatsApp</a>
                <a class="btn light" href="<?=h($mapsUrl)?>" target="_blank" rel="noopener">Buka lokasi di Maps</a>
            </section>
            <section class="panel room-help">
                <h2>Biar kami bantu.</h2>
                <p>Tanyakan ketersediaan atau jadwalkan survei dengan pengelola.</p>
            </section>
        </div>

        <div class="room-information">
            <nav class="room-section-links" aria-label="Bagian detail kamar">
                <a href="#informasi">Informasi kamar</a>
                <a href="#fasilitas">Fasilitas</a>
                <a href="#peraturan">Peraturan</a>
            </nav>
            <section class="panel" id="informasi">
                <h2>Tentang kamar ini</h2>
                <p>Ruang pribadi untuk kuliah, bekerja, dan beristirahat.</p>
                <dl class="room-specs">
                    <div><dt>Luas kamar</dt><dd><?=isset($room['luas_m2'])?h($room['luas_m2']).' m²':'Konfirmasi ke admin'?></dd></div>
                    <div><dt>Biaya listrik</dt><dd><?=h($room['info_listrik'] ?? 'Konfirmasi ke admin')?></dd></div>
                    <div><dt>Deposit</dt><dd><?=h($room['info_deposit'] ?? 'Konfirmasi ke admin')?></dd></div>
                    <div><dt>Gedung</dt><dd><?=h($room['nama_cabang'])?></dd></div>
                    <div><dt>Lantai</dt><dd><?=h($room['lantai'])?></dd></div>
                </dl>
            </section>
            <section class="panel" id="fasilitas">
                <h2>Fasilitas</h2>
                <div class="room-facility-groups">
                    <?php foreach ([
                        'Fasilitas kamar' => [
                            'AC' => 0, 'Kasur' => 1, 'Meja' => 2, 'Lemari' => 3, 'Ventilasi' => 4,
                            'Microwave' => 5, 'Jendela' => 6, 'Guling' => 7, 'Cermin' => 8, 'Bantal' => 9,
                        ],
                        'Fasilitas kamar mandi' => [
                            'Kamar mandi dalam' => 10, 'Kloset duduk' => 11, 'Shower' => 12, 'Pemanas air' => 13,
                        ],
                        'Fasilitas umum' => [
                            'Wi-Fi' => 14, 'Kulkas' => 15, 'Mesin cuci' => 16, 'Ruang jemur' => 17, 'Dispenser' => 18,
                            'Dapur' => 20, 'Jemuran' => 19, 'CCTV 24 jam' => 21, 'Kompor' => 22, 'Area parkir' => 23,
                        ],
                    ] as $heading => $features): ?>
                        <div>
                            <h3><?=h($heading)?></h3>
                            <ul class="room-facilities">
                                <?php foreach ($features as $feature => $iconIndex): ?>
                                    <li>
                                        <span class="room-facility-icon" style="--facility-icon-index: <?=$iconIndex?>" aria-hidden="true"></span>
                                        <?=h($feature)?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
            <section class="panel" id="peraturan">
                <h2>Peraturan di kos ini</h2>
                <ul class="room-rules">
                    <li>Dilarang membawa hewan.</li>
                    <li>Dilarang merokok di kamar.</li>
                    <li>Tamu lawan jenis dilarang masuk ke kamar.</li>
                    <li>Kamar tidak disewakan untuk pasangan suami istri.</li>
                </ul>
            </section>
            <section class="panel">
                <h2>Lokasi</h2>
                <p><?=h($room['alamat'])?></p>
                <a href="<?=h($mapsUrl)?>" target="_blank" rel="noopener">Lihat di Google Maps</a>
            </section>
        </div>
    </div>
</div>
