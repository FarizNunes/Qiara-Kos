<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/../config/app.php';
try{
 [$script,$mode,$ident]=$argv+[null,null,null];
 if(!in_array($mode,['staf','penghuni','pulihkan'],true) || !$ident)throw new InputError("Pemakaian: php bin/akun.php staf|penghuni ID EMAIL, atau php bin/akun.php pulihkan EMAIL");
 $token=bin2hex(random_bytes(32));$hash=hash('sha256',$token);
 if($mode==='pulihkan'){
   demand(query("UPDATE qiara.akun SET reset_hash=?,reset_sampai=now()+interval '30 minutes' WHERE email=?",[$hash,strtolower($ident)])->rowCount()===1,'Akun tidak ditemukan.');
 }else{
   $email=strtolower($argv[3]??'');demand((bool)filter_var($email,FILTER_VALIDATE_EMAIL),'Masukkan email valid.');
   if($mode==='staf')demand((bool)val('SELECT 1 FROM manager WHERE id_staf=? UNION ALL SELECT 1 FROM staf_administrasi WHERE id_staf=?',[$ident,$ident]),'ID harus terdaftar sebagai admin atau manager.');
   $col=$mode==='staf'?'id_staf':'id_penghuni';
   query("INSERT INTO qiara.akun(email,sandi,$col,reset_hash,reset_sampai) VALUES(?,?,?,?,now()+interval '30 minutes')",[$email,password_hash(bin2hex(random_bytes(32)),PASSWORD_DEFAULT),$ident,$hash]);
 }
 echo "Tautan sekali pakai (30 menit). Berikan langsung kepada pemilik akun yang terverifikasi.\n".rtrim(setting('APP_URL','http://localhost:8000'),'/').'/?page=reset&token='.$token.PHP_EOL;
}catch(Throwable $e){fwrite(STDERR,safeError($e).PHP_EOL);exit(1);}

