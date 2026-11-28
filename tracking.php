<section class="auth panel">
<h1>Lacak booking</h1>
<?php if(empty($_SESSION['guest_orders'])): ?><p>Belum ada booking tersimpan di browser ini.</p><?php endif; ?>
<?php foreach (array_reverse(array_keys($_SESSION['guest_orders'] ?? [])) as $bookingId): ?>
    <p><a href="?page=bayar-tamu&amp;id=<?=rawurlencode((string)$bookingId)?>">Lihat booking QK-<?=h($bookingId)?></a></p>
<?php endforeach; ?>
<p>Untuk membuka booking dari perangkat lain, minta kode akses melalui admin. Admin mengirimkannya ke nomor WhatsApp yang terdaftar pada booking.</p>
<a href="<?=h(whatsapp('Halo Admin, saya ingin meminta kode akses booking. Nomor booking saya QK-'))?>">Minta kode akses ke admin</a>
<form method="post"><?=form('lacak')?>
<label>Nomor booking<input name="kode" placeholder="QK-123" required></label>
<label>Kode akses sekali pakai<input name="token" autocomplete="one-time-code" maxlength="24" required></label>
<button>Buka booking</button>
</form></section>
