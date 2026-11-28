<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/../config/app.php';
try{val('SELECT qiara.jadwal()');}catch(Throwable $e){fwrite(STDERR,safeError($e).PHP_EOL);exit(1);}

