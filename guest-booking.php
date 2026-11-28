<?php
$id = is_string($roomId) ? $roomId : '';
if ($page === 'aktivasi-tamu'):
    $order = guestOrder($id);
    demand($order && $order['status']==='Lunas' && $order['email_aktivasi'], 'Akun sudah aktif atau aktivasi tidak tersedia di sesi ini.');
    ?>
    <section class="auth panel">
        <h1>Aktivasi akun penghuni</h1>
        <p>Masuk dengan email <strong><?=h($order['email_aktivasi'])?></strong> setelah menyetel kata sandi baru.</p>
        <form method="post">
            <?=form('guest_activate')?>
            <input type="hidden" name="id" value="<?=h($id)?>">
            <label>Kata sandi awal<input type="password" name="password_awal" autocomplete="off" required></label>
            <label>Kata sandi baru<input type="password" name="password" minlength="10" maxlength="72" autocomplete="new-password" required></label>
            <button>Aktifkan akun</button>
        </form>
        <a href="?page=bayar-tamu&amp;id=<?=rawurlencode($id)?>">Kembali ke booking</a>
    </section>
    <?php return;
endif;

if ($page === 'bayar-tamu'):
    $order = guestOrder($id);
    demand((bool)$order, 'Pesanan tamu tidak tersedia di sesi ini.');
    $bankName = setting('BCA_ACCOUNT_NAME');
    $bankAccount = setting('BCA_ACCOUNT_NUMBER');
    $payUrl = '?page=bayar-tamu&id='.rawurlencode($id);
    ?>
    <section class="auth panel">
        <a class="close" aria-label="Tutup" href="?page=detail-kamar&amp;id=<?=rawurlencode(trim($order['id_kamar']))?>">×</a>
        <h1>Pembayaran BCA</h1>
        <p><strong>QK-<?=h($id)?></strong> · <?=h($order['nama_cabang'])?> · Kamar <?=h($order['nomor_kamar'])?></p>
        <div class="tint">
            <p><?=dateid($order['tempo'])?> sampai <?=dateid($order['selesai'])?></p>
            <?php if ($order['tarif_normal'] && $order['tarif_normal']!==$order['tarif_bulanan']): ?>
                <p><?=$order['minimum_bulan_promo'] ? 'Promo minimal '.h($order['minimum_bulan_promo']).' bulan diterapkan' : 'Tarif promo'?>
                    · <s><?=money($order['tarif_normal'])?> / bulan</s></p>
            <?php endif; ?>
            <p><?=money($order['tarif_bulanan'])?> × <?=h($order['durasi_bulan'])?> bulan</p>
            <h2><?=money($order['nominal'])?></h2>
        </div>
        <p>Status booking <strong><?=h($order['status'])?></strong> · <a href="<?=h($payUrl)?>">Periksa status</a></p>
        <?php if (in_array($order['status'],['Menunggu','Verifikasi'],true)): ?>
            <span data-booking-status="<?=h($order['status'])?>" data-status-url="?page=status-booking&amp;id=<?=rawurlencode($id)?>"></span>
        <?php endif; ?>
        <?php if ($order['status'] === 'Menunggu'): ?>
            <p>Transfer sebelum <strong><?=date('d/m/Y H:i', strtotime($order['batas']))?> WIB</strong>.</p>
            <?php if ($bankAccount !== '' && $bankName !== ''): ?>
                <p>Bank BCA · <strong><?=h($bankAccount)?></strong><br>Atas nama <?=h($bankName)?></p>
                <?php if ($order['kode_bca']): ?>
                    <p>Isi berita transfer dengan kode <strong><?=h($order['kode_bca'])?></strong> dan transfer sesuai total tagihan.</p>
                <?php endif; ?>
            <?php else: ?>
                <p><a href="<?=h(whatsapp('Halo Admin Qiara Kos, saya ingin meminta rekening BCA untuk booking QK-'.$id.'.'))?>">Minta rekening BCA ke admin</a>.</p>
            <?php endif; ?>
            <?php if ($order['alasan']): ?><p>Catatan admin <?=h($order['alasan'])?></p><?php endif; ?>
            <form method="post" action="<?=h($payUrl)?>">
                <?=form('guest_paid')?>
                <input type="hidden" name="id" value="<?=h($id)?>">
                <label>Tanggal transfer
                    <input type="date" name="tanggal" min="<?=date('Y-m-d',strtotime($order['dibuat']))?>" max="<?=date('Y-m-d')?>" value="<?=date('Y-m-d')?>" required>
                </label>
                <button type="submit">Sudah transfer, buka WhatsApp</button>
            </form>
            <p>Lampirkan bukti transfer di chat yang terbuka. Admin akan mencocokkannya dengan mutasi BCA.</p>
        <?php elseif ($order['status'] === 'Verifikasi'): ?>
            <h2>Menunggu konfirmasi admin</h2>
            <p>Kirim bukti transfer lewat WhatsApp agar Admin bisa memeriksa pembayaran QK-<?=h($id)?>.</p>
            <a class="btn" href="<?=h(guestPaymentWhatsapp($id))?>">Buka WhatsApp Admin</a>
        <?php elseif ($order['status'] === 'Lunas'): ?>
            <h2><?=$order['terverifikasi_bca'] ? 'Pembayaran terverifikasi dari mutasi BCA' : 'Pembayaran dikonfirmasi'?></h2>
            <p>Kontrak <?=h(trim($order['id_kontrak']))?> sudah dibuat untuk kamar ini.</p>
            <?php if ($order['email_aktivasi']): ?>
                <p>Email akun <strong><?=h($order['email_aktivasi'])?></strong><br>
                    Kata sandi awal <code><?=h('@Qiara00'.$order['kamar_aktivasi'])?></code></p>
                <a class="btn" href="?page=aktivasi-tamu&amp;id=<?=rawurlencode($id)?>">Aktifkan akun penghuni</a>
            <?php else: ?>
                <p>Masuk dengan email dan kata sandi yang Anda gunakan untuk akun penghuni.</p>
                <a class="btn" href="?page=login">Masuk ke portal penghuni</a>
            <?php endif; ?>
        <?php else: ?>
            <h2><?=h($order['status'])?></h2>
            <?php if ($order['alasan']): ?><p><?=h($order['alasan'])?></p><?php endif; ?>
            <a class="btn light" href="<?=h(whatsapp('Halo Admin Qiara Kos, saya ingin bertanya tentang booking QK-'.$id.'.'))?>">Hubungi Admin</a>
        <?php endif; ?>
    </section>
    <?php return;
endif;

$room = preg_match('/^[^\x00]{1,7}$/uD', $id)
    ? one('SELECT id_kamar, nomor_kamar, nama_cabang, tarif_bulanan FROM qiara.katalog WHERE id_kamar=?', [$id])
    : [];
demand((bool)$room, 'Kamar tidak ditemukan.');
$draft = $_SESSION['guest_draft'] ?? [];
$matchesRoom = ($draft['kamar'] ?? '') === $id;
$rentalStep = ($_GET['tahap'] ?? '') === 'sewa' && $matchesRoom && isset($draft['sandi_hash']);
$months=rentalMonths($_POST['bulan'] ?? $_GET['bulan'] ?? ($matchesRoom ? ($draft['bulan'] ?? 1) : 1));
$bookingUrl = '?page=booking-tamu&id='.rawurlencode($id);
$promoTiers = rentalTiers();
$effective=rentalTier($promoTiers,$months,$room['tarif_bulanan'])['tarif_bulanan'] ?? $room['tarif_bulanan'];
?>
<section class="auth panel">
    <a class="close" aria-label="Tutup" href="?page=detail-kamar&amp;id=<?=rawurlencode($id)?>">×</a>
    <h1><?=$rentalStep ? 'Pilih masa sewa' : 'Biodata calon penghuni'?></h1>
    <p><?=h($room['nama_cabang'])?> · Kamar <?=h($room['nomor_kamar'])?> <?php if (!$rentalStep): ?> · <?=money($effective)?>/bulan · <?=$months?> bulan · Total <?=money($effective*$months)?><?php endif; ?></p>
    <?php if ($rentalStep): ?>
        <form method="post" action="<?=h($bookingUrl.'&tahap=sewa')?>" data-rental-quote
              data-regular-rate="<?=h($room['tarif_bulanan'])?>" data-promo-tiers="<?=h(json_encode($promoTiers, JSON_THROW_ON_ERROR))?>">
            <?=form('guest_book')?>
            <input type="hidden" name="tarif_disetujui" value="<?=h($effective)?>">
            <input type="hidden" name="kamar" value="<?=h($id)?>">
            <label>Mulai kos<input type="date" name="mulai" min="<?=date('Y-m-d')?>" value="<?=h(field('mulai'))?>" required></label>
            <label>Durasi sewa (bulan)<input type="number" name="bulan" min="1" step="1" value="<?=$months?>" required></label>
            <div role="status">
                <p data-rental-tier hidden></p>
                <p data-rental-total>Total sewa <?=money($effective)?> × <?=$months?> bulan = <?=money($effective*$months)?>.</p>
            </div>
            <p>Simpan nomor booking setelah memesan. Booking berlaku 2×24 jam untuk laporan transfer.</p>
            <button type="submit">Lanjut ke pembayaran BCA</button>
        </form>
        <a href="<?=h($bookingUrl)?>">Kembali ke biodata</a>
    <?php else: ?>
        <form method="post" action="<?=h($bookingUrl)?>">
            <?=form('guest_bio')?>
            <input type="hidden" name="bulan" value="<?=$months?>">
            <small>NIK dipakai untuk mencocokkan identitas kontrak, rekening untuk memeriksa asal transfer. Biodata booking sementara dihapus setelah konfirmasi atau kedaluwarsa.</small>
            <input type="hidden" name="kamar" value="<?=h($id)?>">
            <label>Nama lengkap<input name="nama" maxlength="100" autocomplete="name" required value="<?=h($matchesRoom ? $draft['nama'] : '')?>"></label>
            <label>Email untuk akun penghuni<input type="email" name="email" maxlength="254" autocomplete="email" required value="<?=h($matchesRoom ? ($draft['email']??'') : '')?>"></label>
            <label>NIK<input name="nik" inputmode="numeric" pattern="[0-9]{16}" maxlength="16" required value="<?=h($matchesRoom ? $draft['nik'] : '')?>"></label>
            <label>Nomor WhatsApp<input type="tel" name="telepon" inputmode="numeric" autocomplete="tel-national" pattern="[0-9]{8,15}" maxlength="15" required value="<?=h($matchesRoom ? $draft['telepon'] : '')?>"></label>
            <label>Nomor rekening<input name="rekening" inputmode="numeric" pattern="[0-9]{1,30}" maxlength="30" required value="<?=h($matchesRoom ? $draft['rekening'] : '')?>"></label>
            <label>Kata sandi portal penghuni
                <span class="password"><input type="password" name="password" minlength="10" maxlength="72" autocomplete="new-password" aria-describedby="booking-password-help" required><button type="button" class="plain" data-show>Tampilkan</button></span>
            </label>
            <small id="booking-password-help">Gunakan minimal 10 karakter. Akun baru bisa dipakai setelah pembayaran dikonfirmasi. Jika sudah punya akun, sandi akun Anda tetap berlaku.</small>
            <button type="submit">Lanjut pilih masa sewa</button>
        </form>
    <?php endif; ?>
</section>
