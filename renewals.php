<?php
$reminders = rows(
    'SELECT p.*, c.dihubungi_pada FROM qiara.pengingat_perpanjangan p
     LEFT JOIN qiara.kontak_perpanjangan c USING(id_kontrak,tanggal_selesai,tahap)
     ORDER BY (c.dihubungi_pada IS NOT NULL), p.tanggal_selesai,p.id_kontrak'
);
$dashboard = $page==='dashboard';
$open = array_filter($reminders,fn($reminder)=>$reminder['dihubungi_pada']===null);
?>
<article class="panel" id="pengingat-perpanjangan">
    <div class="row">
        <h2>Pengingat perpanjangan</h2>
        <?php if ($dashboard): ?><a href="?page=perpanjangan">Lihat daftar pengingat</a><?php endif; ?>
    </div>
    <?php if ($dashboard): ?>
        <div class="chips">
            <?php $counts=array_count_values(array_column($open,'tahap'));
            foreach ([14,7,3] as $stage): ?>
                <span class="badge">H-<?=$stage?> · <?=$counts[$stage]??0?> perlu dihubungi</span>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <?php $items=$dashboard ? array_slice($open,0,5) : $reminders; ?>
    <?php if (!$items): ?><p>Tidak ada pengingat yang perlu ditindaklanjuti.</p><?php endif; ?>
    <?php foreach ($items as $reminder):
        $id = trim($reminder['id_kontrak']);
        $date = dateid($reminder['tanggal_selesai']);
        $contractUrl = '?page=kontrak&id='.rawurlencode($id).'#edit-selesai';
        $contact = whatsappTo($reminder['nomor_telepon'],
            'Halo '.$reminder['nama_lengkap'].', kontrak kamar '.$reminder['nomor_kamar'].' di '
            .$reminder['nama_cabang'].' berakhir pada '.$date.'. Apakah Anda ingin memperpanjang sewa?');
    ?>
        <section class="line">
            <div class="row">
                <strong><?=h($reminder['nama_lengkap'])?> · <?=h($reminder['nama_cabang'])?> · Kamar <?=h($reminder['nomor_kamar'])?></strong>
                <span class="badge">H-<?=h($reminder['hari'])?></span>
            </div>
            <p>Kontrak <?=h($id)?> berakhir <?=h($date)?> · Tahap H-<?=h($reminder['tahap'])?></p>
            <?php if ($reminder['dihubungi_pada']): ?>
                <p>✓ Sudah dihubungi <?=date('d/m/Y H:i',strtotime($reminder['dihubungi_pada']))?> WIB</p>
            <?php endif; ?>
            <?php if (!$dashboard): ?>
                <div class="chips">
                    <?php if ($contact): ?><a class="btn light" href="<?=h($contact)?>" target="_blank" rel="noopener noreferrer">Hubungi via WA</a>
                    <?php else: ?><p>Periksa nomor WhatsApp di Data Master.</p><?php endif; ?>
                    <form method="post">
                        <?=form('kontak_perpanjangan')?>
                        <input name="kontrak" type="hidden" value="<?=h($id)?>">
                        <input name="selesai" type="hidden" value="<?=h($reminder['tanggal_selesai'])?>">
                        <input name="tahap" type="hidden" value="<?=h($reminder['tahap'])?>">
                        <button class="light" name="dihubungi" value="<?=$reminder['dihubungi_pada']?'0':'1'?>"><?=$reminder['dihubungi_pada']?'Batalkan centang':'✓ Sudah dihubungi'?></button>
                    </form>
                    <a class="btn light" href="<?=h($contractUrl)?>">Edit tanggal selesai</a>
                </div>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
</article>
