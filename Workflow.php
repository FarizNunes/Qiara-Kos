<?php
require_once __DIR__.'/../config/app.php';
const METHODS = ['Transfer BCA','Transfer Mandiri','QRIS','Tunai'];
function lockRoom(string $id): array {
    $r=one('SELECT * FROM kamar WHERE id_kamar=? FOR UPDATE',[$id]);
    demand((bool)$r,'Kamar tidak ditemukan.');
    return $r;
}
function roomFree(string $id): bool {
    return val("SELECT tersedia FROM qiara.katalog WHERE id_kamar=?",[$id])==='Available'
        && !val("SELECT 1 FROM kontrak_sewa WHERE id_kamar=? AND status_kontrak='Aktif'",[$id]);
}
function registerTenant(): void {
    $email=strtolower(field('email'));
    $password=$_POST['password']??'';
    demand((bool)filter_var($email,FILTER_VALIDATE_EMAIL) && strlen($password)>=10 && strlen($password)<=72,'Gunakan email valid dan kata sandi 10–72 karakter.');
    demand(field('nama')!=='' && preg_match('/^[0-9]{16}$/D',field('nik')) && preg_match('/^[0-9]{8,15}$/D',field('telepon')),'Lengkapi nama, NIK 16 digit, dan nomor WhatsApp.');
    $id=val("INSERT INTO penghuni(id_penghuni,nama_lengkap,nik,nomor_telepon) VALUES(qiara.kode('P'),?,?,?) RETURNING id_penghuni",[field('nama'),field('nik'),field('telepon')]);
    query("INSERT INTO qiara.akun(email,sandi,id_penghuni) VALUES(?,?,?)",[$email,password_hash($password,PASSWORD_DEFAULT),$id]);
}
function submitProof(array $u): void {
    demand(in_array(field('metode'),METHODS,true) && field('tanggal')!=='' && field('tanggal')<=date('Y-m-d'),'Pilih metode dan tanggal bayar yang valid.');
    $file=$_FILES['bukti']??[];
    demand(($file['error']??1)===UPLOAD_ERR_OK && $file['size']>0 && $file['size']<=5242880,'Unggah JPG, PNG, atau PDF maksimal 5 MB.');
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    demand(in_array($mime,['image/jpeg','image/png','application/pdf'],true),'Jenis bukti harus JPG, PNG, atau PDF.');
    $id=field('pesanan');
    if(!$id){
        $contract=field('kontrak');
        query("SELECT id_kontrak FROM kontrak_sewa WHERE id_kontrak=? AND id_penghuni=? FOR UPDATE",[$contract,$u['id_penghuni']]);
        $bill=one("SELECT * FROM qiara.tagihan WHERE id_kontrak=? AND id_penghuni=? AND tempo=?",[$contract,$u['id_penghuni'],field('tempo')]);
        demand((bool)$bill,'Tagihan sudah berubah. Periksa portal kembali.');
        $id=val("INSERT INTO qiara.pesanan(id_penghuni,id_kamar,id_kontrak,jenis,tempo,nominal) VALUES(?,?,?,?,?,?) RETURNING id",[$u['id_penghuni'],$bill['id_kamar'],$contract,$bill['jenis'],$bill['tempo'],$bill['nominal']]);
    }
    $order=one("UPDATE qiara.pesanan SET status='Verifikasi', metode=?,tanggal_bayar=?,mime=?,bukti=decode(?,'base64'),dikirim=clock_timestamp()
       WHERE id=? AND id_penghuni=? AND status='Menunggu' AND (jenis<>'Booking' OR (batas>clock_timestamp() AND ?::date>=(dibuat AT TIME ZONE 'Asia/Jakarta')::date))
       RETURNING id,id_kamar",[field('metode'),field('tanggal'),$mime,base64_encode(file_get_contents($file['tmp_name'])),$id,$u['id_penghuni'],field('tanggal')]);
    demand((bool)$order,'Pembayaran sudah diproses, melewati batas waktu, atau tanggal bayar mendahului booking.');
    notice(null,'Bukti pembayaran #'.$id.' dari '.$u['nama'].' menunggu verifikasi.');
}
function contractNew(string $person,string $room,string $start,string $end,mixed $rate): string {
    return val("INSERT INTO kontrak_sewa(id_kontrak,id_penghuni,id_kamar,tanggal_mulai,tanggal_selesai,nominal_pembayaran) VALUES(qiara.kode('K'),?,?,?,?,?) RETURNING id_kontrak",[$person,$room,$start,$end,$rate]);
}
function recordPayment(string $contract, string $due, string $paidAt, mixed $amount, string $method): string {
    return val(
        "INSERT INTO pembayaran(id_pembayaran,id_kontrak,periode,tanggal_jatuh_tempo,tanggal_bayar,total_dibayar,metode_pembayaran)
         VALUES(qiara.kode('B'),?,to_char(?::date,'YYYY-MM'),?,?,?,?) RETURNING id_pembayaran",
        [$contract,$due,$due,$paidAt,$amount,$method]
    );
}
function verifyPayment(bool $accept): void {
    $o=one("SELECT id,id_kamar FROM qiara.pesanan WHERE id=? AND sumber='Portal'",[field('id')]);
    demand((bool)$o,'Pesanan tidak ditemukan.');
    $room=lockRoom($o['id_kamar']);
    $o=one("SELECT id,id_kamar,id_penghuni,id_kontrak,jenis,tempo,nominal,metode,tanggal_bayar,status,batas FROM qiara.pesanan WHERE id=? FOR UPDATE",[$o['id']]);
    if($o['status']==='Lunas' && $accept)return;
    demand($o['status']==='Verifikasi','Bukti ini sudah diproses.');
    if(!$accept){
        demand(field('alasan')!=='','Masukkan alasan penolakan.');
        $status=($o['jenis']==='Booking' && strtotime($o['batas'])>time())?'Menunggu':'Ditolak';
        query('UPDATE qiara.pesanan SET status=?,alasan=? WHERE id=?',[$status,field('alasan'),$o['id']]);
        notice($o['id_penghuni'],'Bukti #'.$o['id'].' ditolak. '.field('alasan'));
        return;
    }
    $contract=$o['id_kontrak'];
    if($o['jenis']==='Booking'){
        demand($room['status_kamar']==='Available' && !val("SELECT 1 FROM kontrak_sewa WHERE id_kamar=? AND status_kontrak='Aktif'",[$room['id_kamar']]),'Kamar memiliki kontrak lain.');
        $end=val("SELECT (?::date+interval '1 month')::date",[$o['tempo']]);
        $contract=contractNew($o['id_penghuni'],$o['id_kamar'],$o['tempo'],$end,$o['nominal']);
        query("UPDATE kamar SET status_kamar='Occupied' WHERE id_kamar=?",[$o['id_kamar']]);
        notice(null,'Pembayaran booking #'.$o['id'].' terverifikasi. Siapkan kamar '.$room['nomor_kamar'].' untuk tanggal '.dateid($o['tempo']).'.');
    } else {
        $k=one("SELECT * FROM kontrak_sewa WHERE id_kontrak=? AND status_kontrak='Aktif' FOR UPDATE",[$contract]);
        demand((bool)$k,'Kontrak sudah berakhir.');
        if($o['jenis']==='Perpanjangan'){
            $end=val("SELECT (tanggal_mulai+make_interval(months=>((extract(year FROM ?::date)::int-extract(year FROM tanggal_mulai)::int)*12+extract(month FROM ?::date)::int-extract(month FROM tanggal_mulai)::int+1)))::date FROM kontrak_sewa WHERE id_kontrak=?",[$o['tempo'],$o['tempo'],$contract]);
            query('UPDATE kontrak_sewa SET tanggal_selesai=greatest(tanggal_selesai,?::date) WHERE id_kontrak=?',[$end,$contract]);
        }
    }
    $pay=recordPayment($contract,$o['tempo'],$o['tanggal_bayar'],$o['nominal'],$o['metode']);
    query("UPDATE qiara.pesanan SET id_kontrak=?,id_pembayaran=?,status='Lunas',alasan=NULL WHERE id=?",[$contract,$pay,$o['id']]);
    notice($o['id_penghuni'],'Pembayaran #'.$o['id'].' diterima untuk kamar '.$room['nomor_kamar'].'.');
}
function manageContract(): void {
    $mode = field('mode');
    if ($mode==='baru'){
        $r=lockRoom(field('kamar'));
        demand(roomFree($r['id_kamar']),'Kamar sudah dipesan atau terisi.');
        contractNew(field('penghuni'),$r['id_kamar'],field('mulai'),field('selesai'),$r['tarif_bulanan']);
        query("UPDATE kamar SET status_kamar='Occupied' WHERE id_kamar=?",[$r['id_kamar']]);
        return;
    }
    $id=field('kontrak');
    if ($mode === 'selesai') {
        demand((bool)val('SELECT qiara.selesaikan_kontrak(?)', [$id]), 'Kontrak sudah selesai atau masih ada pembayaran yang menunggu verifikasi.');
        return;
    }
    demand($mode === 'perpanjang', 'Pilih tindakan kontrak yang valid.');
    $room=val('SELECT id_kamar FROM kontrak_sewa WHERE id_kontrak=?',[$id]);
    demand((bool)$room,'Kontrak tidak ditemukan.');
    lockRoom($room);
    $k=one("SELECT * FROM kontrak_sewa WHERE id_kontrak=? AND status_kontrak='Aktif' FOR UPDATE",[$id]);
    demand((bool)$k,'Kontrak sudah tidak aktif.');
    demand(!val("SELECT 1 FROM qiara.pesanan WHERE id_kontrak=? AND status='Verifikasi'",[$id]),'Selesaikan verifikasi pembayaran terlebih dahulu.');
    $previousEnd = field('selesai_sebelumnya');
    demand($previousEnd==='' || $previousEnd===$k['tanggal_selesai'], 'Tanggal selesai sudah berubah. Buka ulang kontrak.');
    $end = field('selesai');
    demand(validDate($end) && $end>max(date('Y-m-d'),$k['tanggal_selesai']), 'Tanggal akhir baru harus sesudah hari ini dan tanggal selesai saat ini.');
    query('UPDATE kontrak_sewa SET tanggal_selesai=? WHERE id_kontrak=?',[$end,$id]);
    notice($k['id_penghuni'],'Kontrak '.trim($id).' diperpanjang sampai '.dateid($end).'.');
}

