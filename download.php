<?php
demand((bool)$u,'Masuk untuk mengakses dokumen.');
if($page==='bukti-file'){
 $args=[$_GET['id']??0];
 $where='';
 if(!staff($u)){$where=' AND id_penghuni=?';$args[]=$u['id_penghuni'];}
 $f=one("SELECT mime,encode(bukti,'base64') isi FROM qiara.pesanan WHERE id=? AND bukti IS NOT NULL $where",$args);
 demand((bool)$f,'Bukti tidak tersedia.');
 $ext=['application/pdf'=>'pdf','image/png'=>'png','image/jpeg'=>'jpg'][$f['mime']];
 header('Content-Type: '.$f['mime']);header('Content-Disposition: attachment; filename="bukti-'.(int)$args[0].'.'.$ext.'"');echo base64_decode($f['isi']);return;
}
if($page==='ekspor'){
 demand(staff($u),'Akses staf diperlukan.');
 $report=$_GET['laporan']??'';
 if($report==='kamar')$data=rows('SELECT nama_cabang,nomor_kamar,lantai,tarif_bulanan,tersedia FROM qiara.katalog ORDER BY nama_cabang,nomor_kamar');
 else{
  $month=$_GET['bulan']??date('Y-m');demand((bool)preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D',$month),'Periode tidak valid.');
  $data=rows("SELECT b.*,p.nama_lengkap,r.nomor_kamar FROM pembayaran b JOIN kontrak_sewa k USING(id_kontrak) JOIN penghuni p USING(id_penghuni) JOIN kamar r USING(id_kamar) WHERE to_char(tanggal_bayar,'YYYY-MM')=? ORDER BY tanggal_bayar",[$month]);
 }
 header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="qiara-'.($report==='kamar'?'kamar':'pembayaran-'.$month).'.csv"');
 $out=fopen('php://output','w');fwrite($out,"\xEF\xBB\xBF");
 fputcsv($out,array_keys($data[0]??($report==='kamar'?array_flip(['nama_cabang','nomor_kamar','lantai','tarif_bulanan','tersedia']):array_flip(['id_pembayaran','id_kontrak','periode','tanggal_jatuh_tempo','tanggal_bayar','total_dibayar','metode_pembayaran','nama_lengkap','nomor_kamar']))),',','"','');
 foreach($data as $r)fputcsv($out,array_map(fn($v)=>preg_match('/^[=+@\-\t\r]/',(string)$v)?"'".$v:$v,$r),',','"','');return;
}
$receipt=isset($_GET['bayar']);
$key=$receipt?'b.id_pembayaran':'k.id_kontrak';
$join=$receipt?'JOIN pembayaran b USING(id_kontrak)':'';
$cols=$receipt?',b.id_pembayaran,b.total_dibayar,b.tanggal_bayar,b.metode_pembayaran':'';
$args=[$_GET['bayar']??$_GET['kontrak']??''];
$where='';
if(!staff($u)){$where=' AND k.id_penghuni=?';$args[]=$u['id_penghuni'];}
$d=one("SELECT k.*,p.nama_lengkap,r.nama_cabang,r.nomor_kamar $cols FROM kontrak_sewa k JOIN penghuni p USING(id_penghuni) JOIN qiara.katalog r USING(id_kamar) $join WHERE $key=? $where",$args);
demand((bool)$d,'Dokumen tidak tersedia.');
$title=$receipt?'Kuitansi pembayaran':'Kontrak sewa';
header('Content-Type: text/html; charset=utf-8');header('Content-Disposition: attachment; filename="Qiara-'.preg_replace('/[^a-z0-9]/i','',trim($args[0])).'.html"');
?><!doctype html><html lang="id"><meta charset="utf-8"><title><?=h($title)?> | Qiara Kos</title><style>body{font:17px/1.6 system-ui;max-width:680px;margin:8% auto;padding:24px}h1{border-bottom:2px solid #c1437a}dt{color:#626872}dd{margin:0 0 14px}</style><h1><?=h($title)?> · Qiara Kos</h1><dl><?php
$fields=['Nomor kontrak'=>trim($d['id_kontrak']),'Penghuni'=>$d['nama_lengkap'],'Kamar'=>$d['nomor_kamar'].' · '.$d['nama_cabang'],'Masa sewa'=>dateid($d['tanggal_mulai']).' – '.dateid($d['tanggal_selesai']),'Tarif bulanan'=>money($d['nominal_pembayaran'])];
if($receipt)$fields+=['Nomor kuitansi'=>trim($d['id_pembayaran']),'Dibayar'=>money($d['total_dibayar']),'Tanggal bayar'=>dateid($d['tanggal_bayar']),'Metode'=>$d['metode_pembayaran']];
foreach($fields as $l=>$v)echo '<dt>'.h($l).'</dt><dd>'.h($v).'</dd>';?></dl></html>
