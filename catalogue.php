<?php
$buildings = $connected ? catalogueBuildings() : [];
$photoReady = $connected && buildingPhotoStorageReady();
$photoVersions = $photoReady
    ? array_column(rows('SELECT trim(id_cabang) AS cabang, versi FROM qiara.foto_gedung'), 'versi', 'cabang')
    : [];
$canEditBuildingPhoto = staff($u) && $photoReady;
$address='Jl. Cilubang Mekar RT02/RW08, Situgede, Kec. Bogor Barat, Kota Bogor, Jawa Barat 16115';
?>
<section class="hero">
    <div class="welcome"><h1>Selamat Datang<br>di Qiara Student House</h1><p>Hunian tenang untuk kuliah, bekerja, dan bertumbuh.<br>Temukan kamar yang terasa seperti rumah, dekat IPB Dramaga.</p><a class="btn" href="#pilih-gedung">Pilih gedung</a> <a class="btn wa" href="<?=h(whatsapp())?>">Hubungi Pengelola</a></div>
    <article class="location panel">
        <iframe
            class="map"
            title="Lokasi Qiara Student House di Google Maps"
            src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3777.9648369407323!2d106.73809617476718!3d-6.551136993441892!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e69c500003236f3%3A0x939c3a001ab64bad!2sQiara%20Student%20House!5e1!3m2!1sid!2sid!4v1795433132405!5m2!1sid!2sid"
            width="600"
            height="450"
            loading="lazy"
            referrerpolicy="strict-origin-when-cross-origin"
            allowfullscreen
        ></iframe>
        <div><h3>Dekat kampus. Dekat keseharian.</h3><p><?=h($address)?></p><a href="https://www.google.com/maps/search/?api=1&amp;query=<?=rawurlencode('Qiara Kos '.$address)?>" target="_blank" rel="noopener">Buka lokasi di Maps ↗</a></div>
    </article>
</section>
<section class="catalog section" id="pilih-gedung">
    <h2>Pilih gedung</h2>
    <?php if ($flash): ?><p class="flash" role="status"><?=h($flash)?></p><?php endif; ?>
    <?php if ($buildingPhotoUpload && $error): ?><p class="error" role="alert"><?=h($error)?></p><?php endif; ?>
    <?php if (!$buildings): ?>
        <p>Daftar gedung belum tersedia.</p>
    <?php else: ?>
        <?php if (staff($u) && !$photoReady): ?>
            <p>Jalankan migrasi <code>07_foto_gedung.sql</code> untuk mengaktifkan unggah foto gedung.</p>
        <?php endif; ?>
        <nav class="building-menu" aria-label="Pilih gedung">
            <?php foreach ($buildings as $building):
                $branchId = trim($building['id_cabang']);
                $coverVersion = $photoVersions[$branchId] ?? null;
                $coverUrl = $coverVersion
                    ? 'foto-gedung.php?id='.rawurlencode($branchId).'&v='.$coverVersion
                    : 'images/ilustrasi-gedung.png';
                ?>
                <div class="building-option">
                    <a class="building-card" href="?page=pilih-kamar&amp;gedung=<?=urlencode($branchId)?>">
                        <div class="building-cover">
                            <img src="<?=h($coverUrl)?>" alt="" loading="lazy">
                            <?php if (!$coverVersion): ?><small>Ilustrasi gedung</small><?php endif; ?>
                        </div>
                        <div class="building-meta">
                            <strong><?=h($building['nama_cabang'])?></strong>
                            <span><?=h($building['jumlah_tersedia'])?> tersedia dari <?=h($building['jumlah_kamar'])?> kamar</span>
                            <?php if ($building['peruntukan']): ?><small>Khusus <?=h($building['peruntukan'])?></small><?php endif; ?>
                        </div>
                    </a>
                    <?php if ($canEditBuildingPhoto): ?>
                        <details class="building-photo-edit" <?=($buildingPhotoUpload && field('gedung') === $branchId) ? 'open' : ''?>>
                            <summary>Ubah foto <?=h($building['nama_cabang'])?></summary>
                            <form method="post" action="?page=katalog#pilih-gedung" enctype="multipart/form-data">
                                <?=form('building_photo')?>
                                <input type="hidden" name="gedung" value="<?=h($branchId)?>">
                                <label>Foto baru <?=h($building['nama_cabang'])?>
                                    <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" required>
                                </label>
                                <small>JPG, PNG, atau WebP · maksimal 5 MB</small>
                                <button type="submit">Simpan foto</button>
                            </form>
                        </details>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>
</section>
