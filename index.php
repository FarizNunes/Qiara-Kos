<?php
declare(strict_types=1);
require_once __DIR__.'/../controllers/Management.php';
require_once __DIR__.'/../controllers/Catalogue.php';
ini_set('session.use_strict_mode','1');
session_set_cookie_params(['httponly'=>true,'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off','samesite'=>'Lax','path'=>'/']);
session_start();
$_SESSION['csrf']??=bin2hex(random_bytes(24));
header('Cache-Control: private, no-store');
header('Referrer-Policy: same-origin');
header('X-Content-Type-Options: nosniff');
$page=is_string($_GET['page']??'')?($_GET['page']??'katalog'):'katalog';
$catalogueBranchId = is_string($_GET['gedung'] ?? null) ? trim($_GET['gedung']) : '';
if ($page === 'katalog' && $catalogueBranchId !== '' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $roomQuery = ['page' => 'pilih-kamar', 'gedung' => $catalogueBranchId];
    foreach (['status', 'cari', 'max'] as $filter) {
        if (is_string($_GET[$filter] ?? null)) $roomQuery[$filter] = $_GET[$filter];
    }
    header('Location: ?'.http_build_query($roomQuery), true, 302);
    exit;
}
$u=[];$error='';$connected=false;$version=0;
$selectedRoom = [];
$selectedBuilding = [];
$roomId = $_GET['id'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];
$scheduleOnRequest = setting('QIARA_SCHEDULE_ON_REQUEST', '1') === '1';
$authPages = ['login', 'daftar', 'reset', 'bantuan'];
$anonymousAuthPage = $method === 'GET' && empty($_SESSION['uid']) && in_array($page, $authPages, true);
ob_start();
$flash = '';
try{
    if ($method==='GET' && $page==='status-booking') {
        if (!is_string($roomId) || !ctype_digit($roomId) || !isset($_SESSION['guest_orders'][$roomId])) throw new AccessError('Booking tidak tersedia di sesi ini.');
        $order=one("SELECT CASE WHEN status='Menunggu' AND batas<=clock_timestamp() THEN 'Kedaluwarsa' ELSE status END AS status FROM qiara.pesanan WHERE id=? AND sumber='Tamu'",[$roomId]);
        if (!$order) throw new AccessError('Booking tidak tersedia di sesi ini.');
        header('Content-Type: application/json');
        echo json_encode(['status'=>$order['status']]); exit;
    }
    if($method === 'GET' && $page==='revision'){
        session_write_close();
        if ($scheduleOnRequest) val('SELECT qiara.jadwal()');
        header('Content-Type: application/json');echo json_encode(['v'=>(int)val('SELECT versi FROM qiara.revisi')]);exit;
    }
    if($method === 'GET' && $page==='stream'){
        session_write_close();
        $listener = connectDb();
        $listener->exec('LISTEN qiara_perubahan');
        header('Content-Type: text/event-stream');header('X-Accel-Buffering: no');
        echo 'data: '.$listener->query('SELECT versi FROM qiara.revisi')->fetchColumn()."\n\n";while(ob_get_level()) ob_end_flush();flush();
        $until=time()+22;
        while(time()<$until && !connection_aborted()){
            if($listener->pgsqlGetNotify(PDO::FETCH_ASSOC,2000))echo 'data: '.$listener->query('SELECT versi FROM qiara.revisi')->fetchColumn()."\n\n";
            else echo ": heartbeat\n\n";
            flush();
        }exit;
    }
    $flash = $_SESSION['flash'] ?? '';
    unset($_SESSION['flash']);
    if (!$anonymousAuthPage) {
        if ($method === 'GET' && $scheduleOnRequest) val('SELECT qiara.jadwal()');
        $version = (int)val('SELECT versi FROM qiara.revisi');
        $connected = true;
        $u = user();
    }
    if($method==='POST'){
        $result=processAction(field('action'),$u);
        [$next,$msg]=$result;
        $_SESSION['flash']=$msg;
        header('Location: '.($result[2] ?? '?page='.$next),true,303);exit;
    }
    if(in_array($page,['bukti-file','dokumen','ekspor'],true)){require __DIR__.'/../views/download.php';exit;}
    if ($page === 'pilih-kamar') {
        $selectedBuilding = catalogueBuildings($catalogueBranchId)[0] ?? [];
        if (!$selectedBuilding) http_response_code(404);
    }
}catch(Throwable $e){
    $error=safeError($e);
    if(in_array($page,['bukti-file','dokumen','ekspor','revision','stream','status-booking'],true)){
        http_response_code($e instanceof InputError ? ($u ? 403 : 401) : 503);
        header('Content-Type: text/plain; charset=utf-8');
        echo $error;exit;
    }
    if($_SERVER['REQUEST_METHOD']==='POST'){
        http_response_code(match (true) {
            $e instanceof AccessError => $u ? 403 : 401,
            $e instanceof InputError => 422,
            $e instanceof PDOException && in_array((string)$e->getCode(), ['23505','23503','40001','40P01'],true) => 409,
            default => 503,
        });
    }
    else http_response_code(503);
}
$staffPages=['dashboard'=>'Overview & Analytics','kamar'=>'Kamar & Inventaris','kontrak'=>'Penghuni & Kontrak Sewa','perpanjangan'=>'Pengingat Perpanjangan','keuangan'=>'Pembayaran & Keuangan','diskon'=>'Diskon Sewa','master'=>'Data master'];
if((isset($staffPages[$page]) && (!staff($u) || ($page==='diskon' && !admin($u)))) || (in_array($page,['portal','bayar'],true) && empty($u['id_penghuni']))){
    if ($_SERVER['REQUEST_METHOD'] === 'GET') http_response_code($u ? 403 : ($connected ? 401 : 503));
    $page='login';$error=$error?:'Masuk dengan akun yang sesuai untuk membuka halaman ini.';
}
if(!in_array($page,array_merge(array_keys($staffPages),['katalog','pilih-kamar','detail-kamar','booking-tamu','bayar-tamu','aktivasi-tamu','portal','bayar','login','daftar','reset','bantuan','lacak']),true)){ $page='tidak-ditemukan'; http_response_code(404); }
$isStaff=isset($staffPages[$page]);
if ($page === 'detail-kamar' && $connected) {
    try {
        if (is_string($roomId) && preg_match('/^[^\x00]{1,7}$/uD', $roomId)) {
            $selectedRoom = one('SELECT * FROM qiara.katalog WHERE id_kamar = ?', [$roomId]);
        }
        if (!$selectedRoom && $_SERVER['REQUEST_METHOD'] === 'GET') http_response_code(404);
    } catch (Throwable $e) {
        $error = safeError($e);
        $connected = false;
        http_response_code(503);
    }
}
$title = match ($page) {
    'lacak' => 'Lacak booking',
    'tidak-ditemukan' => 'Halaman tidak ditemukan',
    'katalog' => 'Pilih gedung',
    'detail-kamar' => $selectedRoom ? 'Kamar '.$selectedRoom['nomor_kamar'] : 'Detail kamar',
    'pilih-kamar' => $selectedBuilding ? 'Daftar kamar '.$selectedBuilding['nama_cabang'] : 'Pilih kamar',
    'booking-tamu' => 'Pesan kamar',
    'bayar-tamu' => 'Pembayaran BCA',
    'aktivasi-tamu' => 'Aktivasi akun penghuni',
    default => $staffPages[$page] ?? ucfirst($page),
};
$buildingPhotoUpload = $page === 'katalog' && field('action') === 'building_photo';
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#fff"><title><?=h($title)?> · Qiara Kos</title><link rel="stylesheet" href="css/style.css"><?php if ($page === 'detail-kamar'): ?><link rel="stylesheet" href="css/room-detail.css"><?php endif; ?><script src="js/app.js?v=<?=filemtime(__DIR__.'/js/app.js')?>" defer></script></head>
<body data-version="<?=$version?>" data-live="<?=$connected && !in_array($page,['login','daftar','reset','bayar','bantuan','booking-tamu','bayar-tamu','aktivasi-tamu'],true)?(PHP_SAPI==='cli-server'?'poll':'stream'):''?>">
<header class="top"><a class="brand" href="?page=katalog">qiara student house</a><nav>
<a href="?page=lacak"><?=empty($_SESSION['guest_orders'])?'Lacak booking':'Booking saya'?></a>
<?php if($u):?><?php if(staff($u)):?><a href="?page=katalog">Home</a><?php endif;?><a href="?page=<?=staff($u)?'dashboard':'portal'?>"><?=staff($u)?'Workspace':'Portal saya'?></a><form method="post"><?=form('logout')?><button class="light">Keluar</button></form>
<?php else:?><a class="light btn" href="?page=login">Masuk ke portal</a><?php endif;?></nav></header>
<div class="<?=$isStaff?'workspace':''?>">
<?php if($isStaff):?><aside><small>QIARA WORKSPACE</small><h3>Situgede, Bogor</h3><nav><?php foreach($staffPages as $p=>$label):if($p==='diskon' && !admin($u))continue;?><a class="<?=$page===$p?'active':''?>" href="?page=<?=$p?>"><?=h($label)?></a><?php endforeach?></nav></aside><?php endif?>
<main id="content" class="<?=$isStaff?'desk':''?>">
<?php if($flash && $page !== 'katalog'):?><p class="flash" role="status"><?=h($flash)?></p><?php endif;if($error && !$buildingPhotoUpload):?><p class="error" role="alert"><?=h($error)?> <?php if(http_response_code()===503): ?><a href="<?=h('?'.http_build_query($_GET))?>">Coba lagi</a><?php endif; ?></p><?php endif;
try{
    if($page==='tidak-ditemukan') echo '<section class="section"><h1>Halaman tidak ditemukan</h1><a href="?page=katalog">Kembali ke katalog</a></section>';
    elseif($page==='lacak') require __DIR__.'/../views/tracking.php';
    elseif($page==='katalog')require __DIR__.'/../views/catalogue.php';
    elseif($page==='pilih-kamar')require __DIR__.'/../views/branch-rooms.php';
    elseif($page==='detail-kamar')require __DIR__.'/../views/room-detail.php';
    elseif(in_array($page,['booking-tamu','bayar-tamu','aktivasi-tamu'],true))require __DIR__.'/../views/guest-booking.php';
    elseif(in_array($page,$authPages,true))require __DIR__.'/../views/auth.php';
    elseif($connected && $isStaff)require __DIR__.'/../views/workspace.php';
    elseif($connected)require __DIR__.'/../views/portal.php';
}catch(Throwable $e){
    http_response_code($e instanceof AccessError ? 403 : ($e instanceof InputError ? 422 : 503));
    echo '<p class="error" role="alert">'.h(safeError($e)).' <a href="'.h('?'.http_build_query($_GET)).'">Coba lagi</a></p>';
}
?></main></div><button id="updates" type="button" hidden>Data baru tersedia · Muat ulang</button></body></html>

