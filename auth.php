<?php
$roomFromCatalogue = is_string($_GET['kamar'] ?? null) ? $_GET['kamar'] : '';
$roomQuery = $roomFromCatalogue === '' ? '' : '&kamar='.rawurlencode($roomFromCatalogue);
$closeUrl = $roomFromCatalogue === '' ? '?page=katalog' : '?page=detail-kamar&id='.rawurlencode($roomFromCatalogue).'#reservasi';
?>
<section class="auth panel"><a class="close" href="<?=h($closeUrl)?>" aria-label="Tutup">×</a>
<?php if($page==='bantuan'):?><h1>Pulihkan akun</h1><p>Hubungi pengelola dengan email atau nomor WhatsApp yang terdaftar. Setelah identitas Anda diperiksa, admin memberikan tautan untuk membuat kata sandi baru.</p><a class="btn" href="<?=h(whatsapp('Halo Admin, saya ingin memulihkan akses akun Qiara Kos.'))?>">Hubungi admin di WhatsApp</a>
<?php elseif($page==='reset'):?><h1>Kata sandi baru</h1><form method="post"><?=form('reset')?><input type="hidden" name="token" value="<?=h($_GET['token']??'')?>"><label>Kata sandi baru<input required minlength="10" maxlength="72" name="password" type="password" autocomplete="new-password"></label><button>Simpan kata sandi</button></form>
<?php elseif($page==='daftar'):?><h1>Buat akun penghuni</h1><form method="post"><?=form('daftar')?>
<input type="hidden" name="kamar" value="<?=h($roomFromCatalogue)?>">
<label>Nama lengkap<input name="nama" maxlength="100" autocomplete="name" required></label>
<label>NIK<input name="nik" pattern="[0-9]{16}" maxlength="16" inputmode="numeric" required></label>
<label>Nomor WhatsApp<input name="telepon" type="tel" pattern="[0-9]{8,15}" required></label>
<label>Email<input name="email" type="email" autocomplete="email" required></label><label>Kata sandi<input name="password" type="password" minlength="10" maxlength="72" autocomplete="new-password" required></label><button>Buat akun</button></form><p>Sudah tercatat sebagai penghuni? <a href="?page=bantuan">Hubungi admin untuk aktivasi.</a></p>
<?php else:?><h1>Selamat datang kembali.</h1><p>Masuk untuk mengelola kebutuhan hunian Anda.</p><form method="post"><?=form('login')?>
<input type="hidden" name="kamar" value="<?=h($roomFromCatalogue)?>">
<div class="tabs"><label><input type="radio" name="portal" value="penghuni" checked> Penghuni</label><label><input type="radio" name="portal" value="staf"> Staf &amp; Manager</label></div>
<label>Email atau nomor WhatsApp<input name="identity" autocomplete="username" placeholder="nama@email.com" required></label><label>Kata sandi<span class="password"><input name="password" autocomplete="current-password" type="password" required><button type="button" class="plain" data-show>Tampilkan</button></span></label><a href="?page=bantuan">Lupa kata sandi?</a><button>Masuk ke portal</button></form><p>Belum punya akun? <a href="<?=h('?page=daftar'.$roomQuery)?>">Buat di sini</a></p><?php endif?></section>
