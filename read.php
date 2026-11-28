<?php
require_once __DIR__.'/../config/app.php';
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store');
try {
 if($_SERVER['REQUEST_METHOD']!=='GET'){http_response_code(405);header('Allow: GET');echo json_encode(['error'=>'Gunakan formulir portal untuk transaksi terautentikasi.']);return;}
 if($resource==='kamar'){
   $data=rows("SELECT * FROM qiara.katalog WHERE (?='' OR id_cabang=?) AND (?='' OR tersedia=?) ORDER BY id_kamar",[$_GET['cabang']??'',$_GET['cabang']??'',$_GET['status']??'',$_GET['status']??'']);
 }else{
   $u=user();
   if(!$u){http_response_code(401);echo json_encode(['error'=>'Masuk terlebih dahulu.']);return;}
   $where=staff($u)?'':' WHERE k.id_penghuni=?';
   $args=staff($u)?[]:[$u['id_penghuni']];
   $data=$resource==='kontrak'?rows("SELECT k.*,p.nama_lengkap,r.nomor_kamar FROM kontrak_sewa k JOIN penghuni p USING(id_penghuni) JOIN kamar r USING(id_kamar) $where ORDER BY id_kontrak",$args):rows("SELECT b.* FROM pembayaran b JOIN kontrak_sewa k USING(id_kontrak) $where ORDER BY tanggal_bayar DESC",$args);
 }
 echo json_encode(['status'=>'success','data'=>$data],JSON_THROW_ON_ERROR);
}catch(Throwable $e){http_response_code(503);echo json_encode(['error'=>safeError($e)]);}

