<?php
$guestQueue = rows(
    "SELECT p.id, p.status, p.tempo, p.durasi_bulan, p.nominal, p.tanggal_bayar, p.batas, floor(extract(epoch FROM now()-p.dikirim)/3600)::integer AS jam,
        r.nomor_kamar, c.nama_cabang, b.nama_lengkap, b.nomor_telepon,
        right(b.nik,4) AS nik_akhir, right(b.nomor_rekening,4) AS rekening_akhir
     FROM qiara.pesanan p JOIN kamar r USING(id_kamar) JOIN cabang c USING(id_cabang)
     JOIN qiara.biodata_tamu b ON b.id_pesanan=p.id
     WHERE p.sumber='Tamu' AND (p.status='Verifikasi' OR (p.status='Menunggu' AND p.batas>clock_timestamp()))
     ORDER BY (p.status='Verifikasi') DESC,p.dikirim NULLS LAST,p.id"
);
?>
<article class="panel" id="antrean-tamu">
    <h2>Verifikasi booking tamu</h2>
    <?php if (!$guestQueue): ?><p>Belum ada booking tamu dalam antrean.</p><?php endif; ?>
    <?php foreach ($guestQueue as $booking): ?>
        <details class="line" id="tamu-<?=h($booking['id'])?>">
            <summary>QK-<?=h($booking['id'])?> · <?=h($booking['nama_cabang'])?> · Kamar <?=h($booking['nomor_kamar'])?> · <?=money($booking['nominal'])?> · <?=$booking['status']==='Verifikasi' ? 'Perlu verifikasi' : 'Menunggu transfer'?></summary>
            <p><?=h($booking['nama_lengkap'])?> · WhatsApp <?=h($booking['nomor_telepon'])?></p>
            <p>NIK berakhir <?=h($booking['nik_akhir'])?> · Rekening berakhir <?=h($booking['rekening_akhir'])?></p>
            <p>Mulai <?=dateid($booking['tempo'])?> · <?=h($booking['durasi_bulan'])?> bulan · Transfer BCA</p>
            <?php if ($booking['status'] === 'Verifikasi'): ?>
                <p><strong><?=h($booking['jam'])?> jam menunggu<?=($booking['jam']>=24?' · Prioritaskan pemeriksaan':'')?></strong></p>
                <p>Tanggal transfer <?=dateid($booking['tanggal_bayar'])?>. Cocokkan kode booking dan bukti di WhatsApp dengan mutasi rekening.</p>
                <form method="post" data-confirm="Konfirmasi pembayaran dan buat kontrak untuk kamar ini?">
                    <?=form('verifikasi_tamu')?>
                    <input type="hidden" name="id" value="<?=h($booking['id'])?>">
                    <label><input type="checkbox" name="mutasi" value="1" required> Bukti transfer, mutasi BCA, dan biodata sudah cocok</label>
                    <label>Referensi unik kredit BCA<input name="referensi" minlength="4" maxlength="80" required></label>
                    <label>Nominal kredit pada mutasi (Rp)<input type="number" name="nominal_mutasi" step="0.01" min="0.01" required></label>
                    <button name="keputusan" value="terima">Konfirmasi jadi penghuni</button>
                </form>
                <form method="post" class="inline">
                    <?=form('verifikasi_tamu')?>
                    <input type="hidden" name="id" value="<?=h($booking['id'])?>">
                    <label>Alasan penolakan<input name="alasan" maxlength="300" required></label>
                    <button class="light" name="keputusan" value="tolak">Tolak laporan</button>
                </form>
            <?php else: ?>
                <p>Batas transfer <?=date('d/m/Y H:i', strtotime($booking['batas']))?> WIB.</p>
            <?php endif; ?>
        </details>
    <?php endforeach; ?>
</article>
<details class="panel"><summary>Kirim kode akses booking via WhatsApp</summary>
<form method="post"><?=form('kode_lacak')?><label>Nomor booking<input name="kode" required placeholder="QK-123"></label><button>Buka WhatsApp nomor terdaftar</button></form></details>
<article class="panel"><h2>Riwayat keputusan booking</h2>
<?php $decisions=rows("SELECT d.*,s.nama_lengkap FROM qiara.keputusan_booking d JOIN staf s USING(id_staf) WHERE d.waktu >= ?::date AND d.waktu < ?::date + interval '1 month' ORDER BY d.waktu DESC",[$periodStart,$periodStart]);
if (!$decisions): ?><p>Belum ada keputusan manual pada bulan ini.</p><?php endif; ?>
<?php foreach ($decisions as $d): ?><p>QK-<?=h($d['id_pesanan'])?> · <?=h($d['nama_lengkap'])?> · <?=h(date('d/m/Y H:i',strtotime($d['waktu'])))?> WIB<br>
<?=h($d['diterima']?'Diterima':'Ditolak')?> · <?=money($d['nominal'])?> · <?=h($d['referensi'] ?? $d['alasan'])?></p><?php endforeach; ?>
</article>
