<?php
require_once __DIR__.'/Workflow.php';
require_once __DIR__.'/GuestBooking.php';
require_once __DIR__.'/Renewals.php';
require_once __DIR__.'/RoomDetail.php';
require_once __DIR__.'/BuildingPhoto.php';
// Names are whitelisted here because SQL identifiers cannot be bound as parameters.
const RESOURCES=[
 'kamar'=>['id_kamar','nomor_kamar','id_cabang','lantai','tarif_bulanan','status_kamar'],
 'barang_kamar'=>['kode_barang','id_kamar','nama_barang','kondisi_barang'],
 'penghuni'=>['id_penghuni','nama_lengkap','nik','nomor_telepon','nomor_rekening'],
 'cabang'=>['id_cabang','nama_cabang','alamat','kota','nomor_telepon'],
 'staf'=>['id_staf','nama_lengkap','jenis_kelamin','nomor_kontak','tanggal_masuk','id_cabang','id_atasan'],
 'staf_pemeliharaan'=>['id_staf','spesialisasi_teknis','sertifikasi_keahlian'],
 'staf_administrasi'=>['id_staf','shift_kerja','keahlian_pembukuan'],
 'manager'=>['id_manager','id_staf','tanggal_pengangkatan','tunjangan_jabatan']
];
function resourceAllowed(string $table,array $u): bool {
 return isset(RESOURCES[$table]) && staff($u) && (in_array($table,['kamar','barang_kamar','penghuni'],true) || $u['peran']==='Manager');
}
function tenantDeleteDependencies(string $tenantId): array {
    return rows(
        "SELECT 'Kontrak sewa' AS jenis, trim(id_kontrak) AS kode, status_kontrak AS status
         FROM kontrak_sewa WHERE id_penghuni = ?
         UNION ALL SELECT 'Akun portal', NULL, NULL
         WHERE EXISTS (SELECT 1 FROM qiara.akun WHERE id_penghuni = ?)
         UNION ALL SELECT 'Riwayat pemesanan atau tagihan', NULL, NULL
         WHERE EXISTS (SELECT 1 FROM qiara.pesanan WHERE id_penghuni = ?)
         UNION ALL SELECT 'Notifikasi penghuni', NULL, NULL
         WHERE EXISTS (SELECT 1 FROM qiara.pesan WHERE id_penghuni = ?)
         ORDER BY jenis, kode",
        [$tenantId, $tenantId, $tenantId, $tenantId]
    );
}
function changeRecord(array $u): void {
 $table=field('tabel');
 if (!resourceAllowed($table, $u)) throw new AccessError('Akses tidak diizinkan.');
 [$key]=RESOURCES[$table];
 $id=field('key');
 $mode=field('mode');
 demand(in_array($mode,['baru','ubah','hapus'],true),'Operasi tidak tersedia.');
 if($mode!=='baru'){
    $old=one("SELECT * FROM $table WHERE $key=? FOR UPDATE",[$id]);
    demand((bool)$old,'Data sudah dihapus.');
    demand(hash_equals(hash('sha256',json_encode($old)),field('version')),'Data telah berubah. Buka ulang formulir.');
    if($table==='kamar'){
       $occupied=val("SELECT 1 FROM kontrak_sewa WHERE id_kamar=? AND status_kontrak='Aktif'",[$id]);
       $reserved=val("SELECT tersedia FROM qiara.katalog WHERE id_kamar=?",[$id])==='Dipesan';
       demand(!$occupied || ($mode==='ubah' && field('status_kamar')==='Occupied'),'Akhiri kontrak sebelum mengosongkan kamar.');
       demand(!$reserved || ($mode==='ubah' && field('status_kamar')==='Available'),'Selesaikan booking terlebih dahulu.');
    }
    if($mode==='hapus'){
       if($table==='cabang')demand(!val('SELECT 1 FROM kamar WHERE id_cabang=?',[$id]),'Pindahkan kamar sebelum menghapus gedung.');
       if ($table === 'penghuni') {
           $dependencies = tenantDeleteDependencies($id);
           if ($dependencies) {
               $kinds = implode(', ', array_unique(array_column($dependencies, 'jenis')));
               throw new InputError('Penghuni tidak bisa dihapus karena masih terhubung ke '.$kinds.'.');
           }
       }
       query("DELETE FROM $table WHERE $key=?",[$id]);return;
    }
 }
 $columns=RESOURCES[$table];
 if($mode==='ubah')array_shift($columns);
 $values=[];
 foreach($columns as $column){
     $v=field($column);
     if($table==='penghuni' && $column==='nik' && $mode==='ubah' && $v==='')$v=$old['nik'];
     $values[]=$v===''?null:$v;
 }
 if($mode==='baru'){
   $marks=implode(',',array_fill(0,count($columns),'?'));
   query("INSERT INTO $table (".implode(',',$columns).") VALUES($marks)",$values);
 }else{
   $values[]=$id;
   query("UPDATE $table SET ".implode(', ',array_map(fn($c)=>"$c=?",$columns))." WHERE $key=?",$values);
 }
}
function processAction(string $action,array $u): array {
 demand(hash_equals($_SESSION['csrf'],field('csrf')),'Sesi formulir berubah. Buka ulang halaman.');
 $requestedRoom = field('kamar');
 if($action==='login'){
    $identity=strtolower(field('identity'));
    $bucket=hash('sha256',($_SERVER['REMOTE_ADDR']??'').'/'.$identity);
    $n=val("INSERT INTO qiara.masuk(kunci,n,sejak) VALUES(?,1,now()) ON CONFLICT(kunci) DO UPDATE SET n=CASE WHEN qiara.masuk.sejak<now()-interval '15 minutes' THEN 1 ELSE qiara.masuk.n+1 END,sejak=CASE WHEN qiara.masuk.sejak<now()-interval '15 minutes' THEN now() ELSE qiara.masuk.sejak END RETURNING n",[$bucket]);
    demand($n<=15,'Terlalu banyak percobaan. Coba lagi dalam 15 menit.');
    $a=one("SELECT a.* FROM qiara.akun a LEFT JOIN penghuni p USING(id_penghuni) LEFT JOIN staf s USING(id_staf) WHERE (a.email=? OR coalesce(p.nomor_telepon,s.nomor_kontak)=?) AND (a.id_staf IS NOT NULL)=?::boolean",[$identity,$identity,field('portal')==='staf'?'true':'false']);
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    demand($a && password_verify($password,$a['sandi']),'Identitas, kata sandi, atau pilihan portal belum sesuai.');
    demand($a['id_booking_aktivasi']===null,'Buka Booking saya di browser yang dipakai memesan untuk mengaktifkan akun.');
    session_regenerate_id(true);$_SESSION['uid']=$a['id'];$_SESSION['ver']=$a['versi_sesi'];$_SESSION['csrf']=bin2hex(random_bytes(24));
    query('DELETE FROM qiara.masuk WHERE kunci=?',[$bucket]);
    $destination = $a['id_staf'] ? 'dashboard' : 'portal';
    if ($a['id_penghuni'] && $requestedRoom !== '') {
        $destination = 'detail-kamar&id='.rawurlencode($requestedRoom).'#reservasi';
    }
    return [$destination,'Selamat datang kembali.'];
 }
 if($action==='logout'){
    $_SESSION=[];session_regenerate_id(true);return ['katalog','Anda telah keluar.'];
 }
 if($action==='reset'){
    $pass=is_string($_POST['password']??null)?$_POST['password']:'';
    demand(strlen($pass)>=10 && strlen($pass)<=72,'Gunakan kata sandi 10–72 karakter.');
    trans(function () use ($pass): void {
        $account=one('SELECT id,sandi,id_booking_aktivasi FROM qiara.akun WHERE reset_hash=? AND reset_sampai>now() FOR UPDATE',[hash('sha256',field('token'))]);
        demand((bool)$account,'Tautan sudah kedaluwarsa atau telah digunakan.');
        demand($account['id_booking_aktivasi']===null || !password_verify($pass,$account['sandi']),'Gunakan kata sandi berbeda dari sandi awal booking.');
        query('UPDATE qiara.akun SET sandi=?,reset_hash=NULL,reset_sampai=NULL,id_booking_aktivasi=NULL,kamar_aktivasi=NULL,versi_sesi=versi_sesi+1 WHERE id=?',
            [password_hash($pass,PASSWORD_DEFAULT),$account['id']]);
    });
    return ['login','Kata sandi diperbarui. Silakan masuk.'];
 }
 if($action==='daftar'){
    trans(fn()=>registerTenant());
    $destination = $requestedRoom === '' ? 'login' : 'login&kamar='.rawurlencode($requestedRoom);
    return [$destination,'Akun penghuni dibuat. Silakan masuk.'];
 }
 if ($action === 'booking') {
    return ['booking-tamu&id='.rawurlencode($requestedRoom), 'Isi biodata untuk memulai pemesanan.'];
 }
 if ($action === 'guest_bio') {
    saveGuestDraft($requestedRoom);
    return ['booking-tamu&id='.rawurlencode($requestedRoom).'&tahap=sewa', ''];
 }
 if ($action === 'guest_book') {
    $id = createGuestOrder($requestedRoom);
    return ['bayar-tamu&id='.$id, 'Booking tersimpan.'];
 }
 if ($action === 'guest_paid') {
    $id = field('id');
    reportGuestPayment($id);
    return ['bayar-tamu&id='.$id, '', guestPaymentWhatsapp($id)];
 }
 if ($action === 'lacak') {
    $id = preg_replace('/^QK-/i','',field('kode'));
    $token = strtoupper(field('token'));
    demand(ctype_digit($id) && strlen($id)<=18 && preg_match('/^[A-F0-9]{24}$/D',$token), 'Periksa kode booking dan kode akses dari admin.');
    $room = val("UPDATE qiara.pesanan SET pemulihan_hash=NULL,pemulihan_sampai=NULL
        WHERE id=? AND sumber='Tamu' AND pemulihan_hash=? AND pemulihan_sampai>now() RETURNING id_kamar", [$id,hash('sha256',$token)]);
    demand((bool)$room, 'Kode akses tidak berlaku. Hubungi admin untuk kode baru.');
    session_regenerate_id(true);
    $_SESSION['guest_orders'][$id]=trim($room);
    $_SESSION['last_guest_order']=$id;
    return ['bayar-tamu&id='.$id,'Booking ditemukan.'];
 }
 if ($action === 'guest_activate') {
    activateGuestAccount(field('id'));
    return ['login','Akun aktif. Masuk dengan email atau nomor WhatsApp dan kata sandi baru.'];
 }
 if (!$u) throw new AccessError('Masuk untuk melanjutkan.');
 if(in_array($action,['bukti','batal'],true)){
    if (empty($u['id_penghuni'])) throw new AccessError('Aksi ini hanya untuk penghuni.');
    trans(function()use($action,$u){
      if($action==='bukti')submitProof($u);
      else demand(query("UPDATE qiara.pesanan SET status='Dibatalkan' WHERE id=? AND id_penghuni=? AND status='Menunggu'",[field('id'),$u['id_penghuni']])->rowCount()===1,'Pesanan sudah berubah.');
    });
    return ['portal','Perubahan tersimpan.'];
 }
 if (!staff($u)) throw new AccessError('Akses staf diperlukan.');
 if ($action === 'kode_lacak') {
    $id=preg_replace('/^QK-/i','',field('kode'));
    demand(ctype_digit($id) && strlen($id)<=18,'Periksa nomor booking.');
    $phone=val("SELECT coalesce(b.nomor_telepon,h.nomor_telepon) FROM qiara.pesanan p
        LEFT JOIN qiara.biodata_tamu b ON b.id_pesanan=p.id LEFT JOIN penghuni h USING(id_penghuni)
        WHERE p.id=? AND p.sumber='Tamu'",[$id]);
    demand((bool)$phone,'Kontak terdaftar tidak tersedia untuk booking ini.');
    $token=strtoupper(bin2hex(random_bytes(12)));
    $link=whatsappTo($phone,'Kode akses pribadi booking QK-'.$id.' adalah '.$token.'. Masukkan di menu Lacak booking dalam 30 menit. Jangan bagikan kode ini.');
    demand($link!=='','Nomor WhatsApp terdaftar tidak valid.');
    query("UPDATE qiara.pesanan SET pemulihan_hash=?,pemulihan_sampai=now()+interval '30 minutes' WHERE id=?", [hash('sha256',$token),$id]);
    return ['keuangan','', $link];
 }
 if ($action === 'building_photo') {
    $buildingName = uploadBuildingPhoto(field('gedung'));
    return ['katalog#pilih-gedung', 'Foto '.$buildingName.' berhasil diperbarui.'];
 }
 if (in_array($action,['room_gallery','room_specs'],true)) {
    if (!admin($u)) throw new AccessError('Akses admin diperlukan.');
    if ($action==='room_gallery') editRoomGallery($requestedRoom); else saveRoomSpecs($requestedRoom);
    return ['detail-kamar&id='.rawurlencode($requestedRoom),'Perubahan kamar tersimpan.'];
 }
 if ($action === 'room_rate' || $action === 'room_photo') {
    if ($action === 'room_rate') {
        changeRoomRate($requestedRoom);
        $message = 'Tarif sewa berhasil diperbarui.';
    } else {
        if (!admin($u)) throw new AccessError('Hanya Admin yang dapat mengunggah foto kamar.');
        uploadRoomPhoto($requestedRoom);
        $message = 'Foto kamar berhasil ditambahkan.';
    }
    return ['detail-kamar&id='.rawurlencode($requestedRoom), $message];
 }
 $page=trans(function()use($action,$u){
   switch($action){
    case 'verifikasi':verifyPayment(field('keputusan')==='terima');return 'keuangan';
    case 'verifikasi_tamu':
     demand(in_array(field('keputusan'), ['terima','tolak'], true), 'Keputusan verifikasi tidak valid.');
     verifyGuestPayment(field('keputusan')==='terima', $u['id_staf']);
     return 'keuangan#antrean-tamu';
    case 'diskon':
     if (!admin($u)) throw new AccessError('Hanya Admin yang bisa mengatur diskon.');
     changeRentDiscount();
     return 'diskon';
    case 'kontak_perpanjangan':
     setRenewalContact();
     return 'perpanjangan';
    case 'kontrak':
     manageContract();
     return field('mode')==='perpanjang' ? 'kontrak&id='.rawurlencode(field('kontrak')).'#edit-selesai' : 'kontrak';
    case 'record':
     changeRecord($u);
     return 'master&tabel='.rawurlencode(field('tabel')).(field('tabel')==='penghuni' && ($_GET['arsip'] ?? '')==='1' ? '&arsip=1' : '');
    case 'pratinjau_massal':
       $scope=field('cabang');
       demand($scope==='semua' || val('SELECT 1 FROM cabang WHERE id_cabang=?',[$scope]),'Pilih lingkup perubahan tarif.');
       $rate=field('tarif');
       demand(preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D',$rate) && (float)$rate>0,'Masukkan tarif yang valid.');
       $records=rows("SELECT id_kamar,tarif_bulanan FROM kamar WHERE (?='semua' OR id_cabang=?) ORDER BY id_kamar",[$scope,$scope]);
       demand((bool)$records,'Tidak ada kamar dalam pilihan.');
       $_SESSION['pratinjau_tarif']=['scope'=>$scope,'rate'=>$rate,'records'=>$records,'token'=>bin2hex(random_bytes(16))];
       return 'kamar#tarif-massal';
    case 'massal':
     $preview=$_SESSION['pratinjau_tarif'] ?? [];
     demand($preview && hash_equals($preview['token'],field('preview')),'Buka pratinjau tarif terlebih dahulu.');
     demand($preview['scope']!=='semua' || field('semua')==='1','Konfirmasi lingkup semua gedung.');
     $records=rows("SELECT id_kamar,tarif_bulanan FROM kamar WHERE (?='semua' OR id_cabang=?) ORDER BY id_kamar FOR UPDATE",[$preview['scope'],$preview['scope']]);
     demand($records===$preview['records'],'Daftar kamar atau harga berubah. Buat pratinjau baru.');
     foreach($records as $record) query('UPDATE kamar SET tarif_bulanan=? WHERE id_kamar=?',[$preview['rate'],$record['id_kamar']]);
     unset($_SESSION['pratinjau_tarif']);
     return 'kamar';
    default:throw new InputError('Aksi tidak tersedia.');
   }
 });
 return [$page,'Perubahan tersimpan.'];
}

