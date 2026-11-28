<?php
$period=$_GET['bulan']??date('Y-m');
if(!is_string($period) || !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D',$period))$period=date('Y-m');
function optionList(array $data,string $key,string $label,string $selected=''):void{
 foreach($data as $r){$v=trim($r[$key]);echo '<option value="'.h($v).'" '.($v===$selected?'selected':'').'>'.h($r[$label]).'</option>';}
}
function periodPicker(string $page,string $period):void{?><form class="inline" method="get"><input type="hidden" name="page" value="<?=h($page)?>"><label>Bulan<input type="month" name="bulan" value="<?=h($period)?>" required></label><button class="light">Tampilkan</button></form><?php }
?><small class="crumb">WORKSPACE &nbsp; / &nbsp; <?=h(strtoupper($staffPages[$page]))?></small>
<?php if($page==='master'){require __DIR__.'/master.php';return;}
if($page==='diskon'){require __DIR__.'/discounts.php';return;}
if($page==='perpanjangan'){require __DIR__.'/renewals.php';return;}
if($page==='dashboard' || $page==='keuangan'){
 $periodStart=$period.'-01';
 $target=val("SELECT coalesce(sum(nominal_pembayaran), 0) FROM kontrak_sewa WHERE tanggal_mulai < (?::date + interval '1 month') AND tanggal_selesai >= ?::date AND status_kontrak <> 'Dibatalkan'",[$periodStart,$periodStart]);
}
if($page==='dashboard'):
$branches = rows("SELECT c.nama_cabang, count(k.id_kamar) AS total,
    count(*) FILTER (WHERE k.tersedia = 'Available') AS available,
    count(*) FILTER (WHERE k.tersedia = 'Occupied') AS occupied,
    count(*) FILTER (WHERE k.tersedia = 'Maintenance') AS maintenance,
    count(*) FILTER (WHERE k.tersedia = 'Dipesan') AS dipesan,
    count(*) FILTER (WHERE k.tersedia='BelumMasuk') AS belummasuk
    FROM cabang c LEFT JOIN qiara.katalog k USING (id_cabang)
    GROUP BY c.id_cabang, c.nama_cabang ORDER BY c.id_cabang");
$roomCount = array_sum(array_column($branches, 'total'));
$payments = one("SELECT count(*) AS total, coalesce(sum(total_dibayar), 0) AS income FROM pembayaran WHERE tanggal_bayar >= ?::date AND tanggal_bayar < (?::date + interval '1 month')", [$periodStart, $periodStart]);
?><div class="row"><h1>Dashboard <?=h($u['peran'])?></h1><?php periodPicker($page,$period)?></div><div class="stats"><?php foreach(['Total kamar'=>$roomCount,'Kamar tersedia'=>array_sum(array_column($branches,'available')),'Kamar terisi'=>array_sum(array_column($branches,'occupied')),'Dipesan · belum masuk'=>array_sum(array_column($branches,'belummasuk')),'Pendapatan bulan ini'=>money($payments['income'])] as $l=>$v):?><article class="panel"><small><?=h($l)?></small><h2><?=h($v)?></h2></article><?php endforeach?></div>
<div class="split"><article class="panel"><h2>Hunian per gedung</h2><p><?=$roomCount?> kamar di <?=count($branches)?> gedung · kondisi saat ini</p><div class="legend"><?php foreach(ROOM_STATUS as $s=>$l):?><span class="badge <?=$s?>"><?=$l?></span><?php endforeach?></div><div class="chart"><?php foreach($branches as $b):?><div><small><?=$b['total']?></small><div class="bar"><?php foreach(['Maintenance','Dipesan','BelumMasuk','Occupied','Available'] as $s):$count=$b[strtolower($s)];?><i class="<?=h($s)?>" style="height:<?=min(120,8*$count)?>px" title="<?=h($s.' '.$count)?>"></i><?php endforeach?></div><small><?=h($b['nama_cabang'])?></small></div><?php endforeach?></div></article>
<article class="panel"><h2>Ringkasan keuangan</h2><p><?=h($period)?></p><h2><?=money($payments['income'])?></h2><p><?=$payments['total']?> transaksi diterima</p><hr><p>Nilai sewa kontrak periode ini</p><strong><?=money($target)?></strong><p><a href="?page=keuangan&amp;bulan=<?=h($period)?>">Lihat pembayaran</a></p></article></div>
<?php require __DIR__.'/renewals.php'; ?>
<article class="panel"><div class="row"><h2>Notifikasi operasional</h2><a href="?page=keuangan#antrean-tamu">Buka verifikasi booking tamu</a></div><?php $msgs=rows('SELECT isi,dibuat FROM qiara.pesan WHERE id_penghuni IS NULL ORDER BY id DESC LIMIT 40');foreach($msgs as $m):?><div class="line"><small><?=date('d/m/Y H:i',strtotime($m['dibuat']))?> WIB</small><p><?=h($m['isi'])?></p></div><?php endforeach;if(!$msgs):?><p>Belum ada booking atau bukti bayar baru.</p><?php endif?></article>
<?php elseif($page==='kamar'):
$rooms=rows('SELECT * FROM qiara.katalog ORDER BY nama_cabang,nomor_kamar');
$branches=rows('SELECT id_cabang,nama_cabang FROM cabang ORDER BY id_cabang');
$selected=$_GET['id']??trim($rooms[0]['id_kamar']??'');
$selectedRoom=null;foreach($rooms as $r)if(trim($r['id_kamar'])===$selected)$selectedRoom=$r;
?><div class="row"><div><h1>Kamar &amp; inventaris</h1><p><?=count($rooms)?> kamar. Satu tampilan untuk semua status dan aset.</p></div><a class="btn light" href="?page=ekspor&amp;laporan=kamar">Ekspor kamar</a></div>
<div class="split"><article class="panel"><div class="filters"><label>Cari kamar<input data-search="roomlist" placeholder="Nomor atau gedung"></label><label>Status<select data-status="roomlist"><option value="">Semua status</option><?php foreach(ROOM_STATUS as $s=>$label)echo '<option value="'.h($s).'">'.h($label).'</option>';?></select></label></div>
<div id="roomlist"><?php foreach($branches as $b):?><section class="line"><h3><?=h($b['nama_cabang'])?></h3><div class="chips"><?php foreach($rooms as $r):if($r['id_cabang']!==$b['id_cabang'])continue;?><a data-record="<?=h($r['nama_cabang'].' '.$r['nomor_kamar'])?>" data-state="<?=h($r['tersedia'])?>" class="badge <?=h($r['tersedia'])?> <?=trim($r['id_kamar'])===$selected?'chosen':''?>" href="?page=kamar&amp;id=<?=urlencode(trim($r['id_kamar']))?>"><?=h($r['nomor_kamar'])?></a><?php endforeach?></div></section><?php endforeach?></div><a href="?page=master&amp;tabel=kamar">Kelola data kamar</a></article>
<article class="panel"><small>DETAIL KAMAR</small><?php if($selectedRoom):$r=$selectedRoom;?><h2>Kamar <?=h($r['nomor_kamar'])?></h2><p><?=h($r['nama_cabang'].' · Lantai '.$r['lantai'])?></p><span class="badge <?=h($r['tersedia'])?>"><?=h(ROOM_STATUS[$r['tersedia']])?></span><p><?=money($r['tarif_bulanan'])?> / bulan</p><a href="?page=master&amp;tabel=kamar&amp;edit=<?=urlencode($selected)?>">Ubah kamar</a><p><a href="?page=detail-kamar&amp;id=<?=urlencode($selected)?>"><?=admin($u)?'Kelola foto dan tarif':'Kelola tarif'?></a></p><hr><h3>Inventaris &amp; kondisi</h3><?php $items=rows('SELECT * FROM barang_kamar WHERE id_kamar=? ORDER BY nama_barang',[$selected]);foreach($items as $i):?><p><?=h($i['nama_barang'].' · '.$i['kondisi_barang'])?> <a href="?page=master&amp;tabel=barang_kamar&amp;edit=<?=urlencode(trim($i['kode_barang']))?>">Ubah</a></p><?php endforeach;if(!$items)echo '<p>Belum ada inventaris tercatat.</p>';?><a href="?page=master&amp;tabel=barang_kamar">Kelola inventaris</a><?php endif?></article></div>
<details class="panel" id="tarif-massal" <?=isset($_SESSION['pratinjau_tarif'])?'open':''?>><summary>Penyesuaian tarif massal</summary><form method="post" class="filters"><?=form('pratinjau_massal')?><label>Gedung<select name="cabang" required><option value="">Pilih lingkup</option><option value="semua">Semua gedung</option><?php optionList($branches,'id_cabang','nama_cabang')?></select></label><label>Tarif baru<input type="number" name="tarif" min="0.01" max="9999999999.99" step="0.01" required></label><button>Pratinjau perubahan</button></form>
<?php if ($preview=$_SESSION['pratinjau_tarif'] ?? []): $names=array_column($branches,'nama_cabang','id_cabang'); ?>
<form method="post"><?=form('massal')?><input type="hidden" name="preview" value="<?=h($preview['token'])?>">
<p><?=h($names[$preview['scope']] ?? ($preview['scope']==='semua'?'Semua gedung':$preview['scope']))?> · <?=count($preview['records'])?> kamar menjadi <strong><?=money($preview['rate'])?>/bulan</strong>.</p>
<?php if($preview['scope']==='semua'): ?><label><input type="checkbox" required name="semua" value="1"> Terapkan ke seluruh gedung</label><?php endif; ?>
<button>Terapkan tarif ke <?=count($preview['records'])?> kamar</button></form><?php endif; ?></details>
<?php elseif($page==='kontrak'):
$contracts=rows("SELECT k.*,p.nama_lengkap, left(p.nik,4)||' •••• •••• '||right(p.nik,4) nik_mask,r.nomor_kamar FROM kontrak_sewa k JOIN penghuni p USING(id_penghuni) JOIN kamar r USING(id_kamar) ORDER BY tanggal_mulai DESC");
?><h1>Penghuni &amp; kontrak sewa</h1><p>Data penghuni terlindungi. Masa sewa terpantau.</p><div class="split"><article class="panel"><div class="filters"><label>Cari penghuni<input data-search="contracts" placeholder="Nama atau kamar"></label><label>Status<select data-status="contracts"><option value="">Semua kontrak</option><option>Aktif</option><option>Selesai</option><option>Dibatalkan</option></select></label></div>
<div class="scroll"><table id="contracts">
    <tr><th>Penghuni</th><th>Kamar</th><th>Kontrak</th><th>NIK</th><th>Status</th><th>Tindakan</th></tr>
    <?php foreach ($contracts as $k): ?>
        <tr data-record="<?=h($k['nama_lengkap'].' '.$k['nomor_kamar'])?>" data-state="<?=h($k['status_kontrak'])?>">
            <td><?=h($k['nama_lengkap'])?></td><td><?=h($k['nomor_kamar'])?></td>
            <td><a href="?page=kontrak&amp;id=<?=rawurlencode(trim($k['id_kontrak']))?>"><?=h($k['id_kontrak'])?></a></td>
            <td><?=h($k['nik_mask'])?></td><td><?=h($k['status_kontrak']==='Aktif' && $k['tanggal_mulai']>date('Y-m-d')?'Aktif · belum masuk':$k['status_kontrak'])?></td>
            <td><?php if ($k['status_kontrak']==='Aktif'): ?>
                <a href="?page=kontrak&amp;id=<?=rawurlencode(trim($k['id_kontrak']))?>#edit-selesai">Edit tanggal selesai</a>
                <form method="post" data-confirm="Selesaikan kontrak dan kosongkan kamar ini?">
                    <?=form('kontrak')?>
                    <input type="hidden" name="kontrak" value="<?=h($k['id_kontrak'])?>">
                    <input type="hidden" name="mode" value="selesai">
                    <button class="light">Selesaikan</button>
                </form>
            <?php endif; ?></td>
        </tr>
    <?php endforeach; ?>
</table></div><a href="?page=master&amp;tabel=penghuni">Kelola biodata penghuni</a></article><article class="panel">
<?php $k=null;foreach($contracts as $row)if(trim($row['id_kontrak'])===($_GET['id']??''))$k=$row;
if($k):?><small>DETAIL KONTRAK</small><h2><?=h($k['nama_lengkap'])?></h2><p><?=h($k['id_kontrak'].' · Kamar '.$k['nomor_kamar'])?></p><p><?=dateid($k['tanggal_mulai'])?> – <?=dateid($k['tanggal_selesai'])?></p><p><?=money($k['nominal_pembayaran'])?> / bulan</p><a href="?page=dokumen&amp;kontrak=<?=urlencode(trim($k['id_kontrak']))?>">Unduh kontrak</a>
<?php if($k['status_kontrak']==='Aktif'):?>
    <form method="post" id="edit-selesai" action="?page=kontrak&amp;id=<?=rawurlencode(trim($k['id_kontrak']))?>#edit-selesai">
        <?=form('kontrak')?>
        <input type="hidden" name="kontrak" value="<?=h($k['id_kontrak'])?>">
        <input type="hidden" name="mode" value="perpanjang">
        <input type="hidden" name="selesai_sebelumnya" value="<?=h($k['tanggal_selesai'])?>">
        <label>Tanggal selesai baru<input type="date" name="selesai" min="<?=date('Y-m-d',max(strtotime('tomorrow'),strtotime($k['tanggal_selesai'].' +1 day')))?>" required></label>
        <button>Simpan perpanjangan</button>
    </form>
    <form method="post" data-confirm="Akhiri kontrak dan kosongkan kamar ini?">
        <?=form('kontrak')?>
        <input type="hidden" name="kontrak" value="<?=h($k['id_kontrak'])?>">
        <input type="hidden" name="mode" value="selesai">
        <button class="light">Akhiri kontrak</button>
    </form>
<?php endif?><a href="?page=kontrak">Buat kontrak lain</a>
<?php else:$rooms=rows("SELECT id_kamar,nama_cabang,nomor_kamar FROM qiara.katalog WHERE tersedia='Available' ORDER BY nama_cabang,nomor_kamar");?><h2>Buat kontrak sewa</h2><form method="post"><?=form('kontrak')?><input type="hidden" name="mode" value="baru"><label>Penghuni<select name="penghuni" required><?php optionList(rows('SELECT id_penghuni,nama_lengkap FROM penghuni ORDER BY nama_lengkap'),'id_penghuni','nama_lengkap')?></select></label><label>Kamar<select name="kamar" required><?php foreach($rooms as $r)echo '<option value="'.h($r['id_kamar']).'">'.h($r['nama_cabang'].' · '.$r['nomor_kamar']).'</option>';?></select></label><label>Tanggal mulai<input name="mulai" type="date" required></label><label>Tanggal selesai<input name="selesai" type="date" required></label><button>Buat kontrak</button></form><?php endif?></article></div>
<?php elseif($page==='keuangan'):
 $paid=rows("SELECT b.*,p.nama_lengkap,r.nomor_kamar FROM pembayaran b JOIN kontrak_sewa k USING(id_kontrak) JOIN penghuni p USING(id_penghuni) JOIN kamar r USING(id_kamar) WHERE b.tanggal_bayar >= ?::date AND b.tanggal_bayar < (?::date + interval '1 month') ORDER BY tanggal_bayar DESC",[$periodStart,$periodStart]);
 $pendingReview=one("SELECT count(*) AS jumlah,coalesce(sum(nominal),0) AS total FROM qiara.pesanan WHERE status='Verifikasi'");
 $income=array_sum(array_column($paid,'total_dibayar'));
 $queue=rows("SELECT o.id,o.jenis,o.nominal,o.tempo,o.tanggal_bayar,o.metode,o.status,o.dikirim,r.nomor_kamar,p.nama_lengkap FROM qiara.pesanan o JOIN penghuni p USING(id_penghuni) JOIN kamar r USING(id_kamar) WHERE o.sumber='Portal' AND o.status IN ('Verifikasi','Menunggu') ORDER BY o.dikirim NULLS LAST,o.id");
?>
<div class="row"><div><h1>Pembayaran &amp; keuangan</h1><p>Verifikasi pembayaran dan pantau penerimaan sewa.</p></div><a class="btn light" href="?page=ekspor&amp;bulan=<?=h($period)?>">Ekspor laporan</a></div>
<?php periodPicker($page,$period)?><div class="stats"><article class="panel"><small>Nilai sewa periode ini</small><h2><?=money($target)?></h2></article><article class="panel"><small>Diterima · <?=count($paid)?> transaksi</small><h2><?=money($income)?></h2></article><article class="panel"><small>Menunggu verifikasi · <?=h($pendingReview['jumlah'])?> transaksi, semua periode</small><h2><?=money($pendingReview['total'])?></h2></article></div>
<?php require __DIR__.'/guest-queue.php'; ?>
<article class="panel" id="antrean"><div class="row"><h2>Antrean pembayaran</h2><label>Status<select data-status="antrean"><option value="">Semua status</option><option>Menunggu</option><option>Verifikasi</option></select></label></div><?php if(!$queue)echo '<p>Belum ada pesanan atau bukti yang perlu diperiksa.</p>';foreach($queue as $q):?><details class="line" data-record="" data-state="<?=h($q['status'])?>"><summary><?=h($q['nama_lengkap'].' · Kamar '.$q['nomor_kamar'].' · '.$q['status'].' · '.money($q['nominal']))?></summary><p><?=h($q['jenis'].' #'.$q['id'].' · '.($q['metode']?:'Belum ada pembayaran'))?></p><?php if($q['status']==='Verifikasi'):?><p>Tanggal bayar <?=dateid($q['tanggal_bayar'])?> · Dikirim <?=date('d/m/Y H:i',strtotime($q['dikirim']))?> WIB</p><a href="?page=bukti-file&amp;id=<?=$q['id']?>">Unduh bukti untuk diperiksa</a><form method="post" class="inline"><?=form('verifikasi')?><input type="hidden" name="id" value="<?=$q['id']?>"><button name="keputusan" value="terima">Terima pembayaran</button></form><form method="post" class="inline"><?=form('verifikasi')?><input type="hidden" name="id" value="<?=$q['id']?>"><label>Alasan penolakan<input name="alasan" maxlength="300" required></label><button class="light" name="keputusan" value="tolak">Tolak bukti</button></form><?php endif?></details><?php endforeach?></article>
<article class="panel"><h2>Pembayaran terverifikasi</h2><div class="filters"><label>Cari transaksi<input data-search="paid" placeholder="Penghuni atau kamar"></label><label>Metode<select data-status="paid"><option value="">Semua metode</option><?php foreach(METHODS as $m)echo '<option>'.$m.'</option>';?></select></label></div><div class="scroll"><table id="paid"><tr><th>Penghuni / kamar</th><th>Metode</th><th>Nominal</th><th>Tanggal bayar</th><th>Kuitansi</th></tr><?php foreach($paid as $b):?><tr data-record="<?=h($b['nama_lengkap'].' '.$b['nomor_kamar'])?>" data-state="<?=h($b['metode_pembayaran'])?>"><td><?=h($b['nama_lengkap'].' · '.$b['nomor_kamar'])?></td><td><?=h($b['metode_pembayaran'])?></td><td><?=money($b['total_dibayar'])?></td><td><?=dateid($b['tanggal_bayar'])?></td><td><a href="?page=dokumen&amp;bayar=<?=urlencode(trim($b['id_pembayaran']))?>">Unduh</a></td></tr><?php endforeach?></table></div><?php if(!$paid)echo '<p>Belum ada pembayaran pada bulan ini.</p>';?></article>
<?php endif?>

