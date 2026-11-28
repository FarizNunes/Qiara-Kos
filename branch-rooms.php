<?php
$backUrl = '?page=katalog#pilih-gedung';
?>
<section class="section branch-rooms" id="daftar-kamar">
    <a class="btn light" href="<?=h($backUrl)?>">Kembali ke pilihan gedung</a>
    <?php if (!$selectedBuilding): ?>
        <h1 class="branch-heading"><?=$error ? 'Daftar kamar belum tersedia' : 'Gedung tidak ditemukan'?></h1>
        <?php return; ?>
    <?php endif; ?>
    <?php
    $months = rentalMonths($_GET['bulan'] ?? 1);
    $branchId = trim($selectedBuilding['id_cabang']);
    $rooms = rows('SELECT k.*, (SELECT f.id FROM qiara.foto_kamar f WHERE f.id_kamar=k.id_kamar ORDER BY f.urutan,f.id LIMIT 1) AS sampul FROM qiara.katalog k WHERE id_cabang = ? ORDER BY nomor_kamar', [$branchId]);
    $status = is_string($_GET['status'] ?? null) ? trim($_GET['status']) : '';
    $search = is_string($_GET['cari'] ?? null) ? trim($_GET['cari']) : '';
    $maxPrice = is_string($_GET['max'] ?? null) ? trim($_GET['max']) : '';
    ?>
    <header class="branch-heading">
        <h1>Daftar kamar <?=h($selectedBuilding['nama_cabang'])?></h1>
        <p><?=h($selectedBuilding['jumlah_kamar'])?> kamar<?php if ($selectedBuilding['peruntukan']): ?> · Khusus <?=h($selectedBuilding['peruntukan'])?><?php endif; ?></p>
    </header>
    <form method="get" class="filters" action="#daftar-kamar">
        <input type="hidden" name="page" value="pilih-kamar">
        <input type="hidden" name="gedung" value="<?=h($branchId)?>">
        <label>Status
            <select name="status">
                <option value="">Semua status</option>
                <?php foreach (ROOM_STATUS as $key => $label): ?>
                    <option value="<?=h($key)?>" <?=$key === $status ? 'selected' : ''?>><?=h($label)?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Cari kamar<input name="cari" value="<?=h($search)?>" placeholder="Nomor kamar atau lantai"></label>
        <label>Durasi sewa (bulan)<input name="bulan" type="number" min="1" step="1" required value="<?=$months?>"></label>
        <label>Tarif maksimum<input type="number" min="0" name="max" value="<?=h($maxPrice)?>" placeholder="Rp per bulan"></label>
        <button>Tampilkan</button><a href="?page=pilih-kamar&amp;gedung=<?=rawurlencode($branchId)?>">Reset filter</a>
    </form>
    <div class="room-grid">
        <?php
        $tiers = rentalTiers();
        $shown = 0;
        foreach ($rooms as $room):
            if ($status !== '' && $room['tersedia'] !== $status) continue;
            $tier=rentalTier($tiers,$months,$room['tarif_bulanan']);
            $rate=$tier['tarif_bulanan'] ?? $room['tarif_bulanan'];
            if (is_numeric($maxPrice) && $rate > (float)$maxPrice) continue;
            $roomSearchText = $room['nomor_kamar'].' Lantai '.$room['lantai'];
            if (stripos($roomSearchText, $search) === false) continue;
            $shown++;
            ?>
            <article class="panel room">
                <?php if($room['sampul']): ?><img class="room-cover" src="foto-kamar.php?id=<?=h($room['sampul'])?>" loading="lazy" alt="Kamar <?=h($room['nomor_kamar'])?>"><?php endif; ?>
                <div class="row">
                    <small>Lantai <?=h($room['lantai'])?></small>
                    <span class="badge <?=h($room['tersedia'])?>"><?=h(ROOM_STATUS[$room['tersedia']])?></span>
                </div>
                <h3>Kamar <?=h($room['nomor_kamar'])?></h3>
                <strong><?=money($rate)?></strong> <small>/ bulan</small>
                <?php foreach (array_reverse($tiers) as $offer): if ($offer['tarif_bulanan'] < $room['tarif_bulanan']): ?>
                    <small class="offer">Mulai <?=$offer['minimum_bulan']?> bulan · <?=money($offer['tarif_bulanan'])?>/bulan</small>
                <?php endif; endforeach; ?>
                <div class="room-actions">
                    <a class="btn light" href="?page=detail-kamar&amp;id=<?=urlencode(trim($room['id_kamar']))?>&amp;bulan=<?=$months?>">Detail &amp; Reservasi</a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    <small><?=h($shown)?> kamar cocok</small>
    <?php if (!$shown): ?>
        <p class="empty"><?=$rooms ? 'Tidak ada kamar yang sesuai dengan filter.' : 'Belum ada kamar di gedung ini.'?></p>
    <?php endif; ?>
</section>
