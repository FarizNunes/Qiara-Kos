<?php $discounts=rows('SELECT durasi_bulan,tarif_bulanan FROM qiara.diskon_sewa ORDER BY durasi_bulan'); ?>
<h1>Diskon sewa</h1>
<p>Setiap tier berlaku mulai dari durasi minimumnya hingga sebelum tier berikutnya. Kamar dengan tarif reguler lebih rendah tetap memakai tarif regulernya.</p>
<div class="split">
    <article class="panel">
        <h2>Atur tarif promo</h2>
        <form method="post">
            <?=form('diskon')?>
            <label>Minimal Durasi Sewa (Bulan)<input type="number" name="bulan" min="1" step="1" placeholder="3" required></label>
            <label>Tarif promo per bulan (Rp)<input type="number" name="tarif" min="0.01" max="9999999999.99" step="0.01" placeholder="1300000" required></label>
            <button>Simpan promo</button>
        </form>
    </article>
    <article class="panel">
        <h2>Tier promo aktif</h2>
        <?php if (!$discounts): ?><p>Belum ada promo yang diatur.</p><?php endif; ?>
        <?php foreach ($discounts as $index => $discount):
            $minimum = (int)$discount['durasi_bulan'];
            $next = $discounts[$index+1]['durasi_bulan'] ?? null;
            $range = $next === null ? $minimum.' bulan ke atas'
                : ($next-1 === $minimum ? $minimum.' bulan' : $minimum.'–'.($next-1).' bulan');
        ?>
            <div class="line row">
                <div><strong>Minimal <?=$minimum?> bulan · <?=money($discount['tarif_bulanan'])?> / bulan</strong><br>
                    <small>Berlaku untuk <?=h($range)?></small></div>
                <form method="post" data-confirm="Hapus promo untuk pemesanan berikutnya?">
                    <?=form('diskon')?>
                    <input type="hidden" name="mode" value="hapus">
                    <input type="hidden" name="bulan" value="<?=h($discount['durasi_bulan'])?>">
                    <button class="light">Hapus promo</button>
                </form>
            </div>
        <?php endforeach; ?>
    </article>
</div>
