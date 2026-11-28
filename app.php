<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Jakarta');
$local = is_file(dirname(__DIR__).'/.env') ? parse_ini_file(dirname(__DIR__).'/.env', false, INI_SCANNER_RAW) : [];
function setting(string $key, string $default=''): string {
    global $local;
    return getenv($key) !== false ? getenv($key) : ($local[$key] ?? $default);
}
function db(): PDO {
    static $connection;
    return $connection ??= connectDb(PHP_SAPI === 'cli-server');
}
function connectDb(bool $persistent = false): PDO {
    $host = setting('PGHOST');
    if (!$host) throw new RuntimeException('Koneksi database belum dikonfigurasi.');
    $dsn = 'pgsql:host='.$host.';port='.setting('PGPORT','5432').';dbname='.setting('PGDATABASE','postgres').';sslmode='.setting('PGSSLMODE','require').';connect_timeout=5';
    $sendParametersWithQuery = class_exists(Pdo\Pgsql::class)
        ? Pdo\Pgsql::ATTR_DISABLE_PREPARES
        : PDO::PGSQL_ATTR_DISABLE_PREPARES;
    $connection = new PDO($dsn, setting('PGUSER'), setting('PGPASSWORD'), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_PERSISTENT => $persistent,
        $sendParametersWithQuery => true,
    ]);
    $connection->exec("SET TIME ZONE 'Asia/Jakarta'");
    return $connection;
}
function query(string $sql, array $args=[]): PDOStatement {
    $stmt=db()->prepare($sql);
    $stmt->execute($args);
    return $stmt;
}
function rows(string $sql,array $args=[]): array {return query($sql,$args)->fetchAll();}
function one(string $sql,array $args=[]): array {return query($sql,$args)->fetch() ?: [];}
function val(string $sql,array $args=[]): mixed {return query($sql,$args)->fetchColumn();}
function trans(callable $work): mixed {
    $connection = db();
    $connection->beginTransaction();
    try {
        $result = $work();
        $connection->commit();
        return $result;
    } catch (Throwable $error) {
        if ($connection->inTransaction()) $connection->rollBack();
        throw $error;
    }
}
class InputError extends RuntimeException {}
class AccessError extends InputError {}
function demand(bool $ok,string $message): void {if(!$ok)throw new InputError($message);}
function field(string $name): string {return trim(is_string($_POST[$name]??null)?$_POST[$name]:'');}
function h(mixed $value): string {return htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function money(mixed $v): string {
    $amount = (float)$v;
    return 'Rp '.number_format($amount, floor($amount) === $amount ? 0 : 2, ',', '.');
}
function dateid(string $d): string {return date('d/m/Y',strtotime($d));}
function validDate(string $date): bool {
    if (!preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $date)) return false;
    [$year, $month, $day] = array_map('intval', explode('-', $date));
    return checkdate($month, $day, $year);
}
const ROOM_STATUS = ['Available'=>'Tersedia','Occupied'=>'Terisi','Maintenance'=>'Perbaikan','Dipesan'=>'Dipesan','BelumMasuk'=>'Dipesan · belum masuk'];
function form(string $action): string {return '<input type="hidden" name="csrf" value="'.h($_SESSION['csrf']).'"><input type="hidden" name="action" value="'.h($action).'">';}
function user(): array {
    if(empty($_SESSION['uid']))return [];
    return one("SELECT a.id,a.id_penghuni,a.id_staf,a.email,coalesce(p.nama_lengkap,s.nama_lengkap) nama,
      CASE WHEN m.id_staf IS NOT NULL THEN 'Manager' WHEN sa.id_staf IS NOT NULL THEN 'Admin' WHEN p.id_penghuni IS NOT NULL THEN 'Penghuni' END peran
      FROM qiara.akun a LEFT JOIN penghuni p USING(id_penghuni) LEFT JOIN staf s USING(id_staf)
      LEFT JOIN manager m ON m.id_staf=a.id_staf LEFT JOIN staf_administrasi sa ON sa.id_staf=a.id_staf
      WHERE a.id=? AND versi_sesi=? AND a.id_booking_aktivasi IS NULL",[$_SESSION['uid'],$_SESSION['ver']]);
}
function staff(array $u): bool {return in_array($u['peran']??'',['Admin','Manager'],true);}
function admin(array $u): bool {return ($u['peran'] ?? '') === 'Admin';}
function whatsapp(string $msg='Halo Admin Qiara Kos, saya ingin bertanya tentang kamar.'): string {
    return whatsappTo(setting('ADMIN_WHATSAPP','081919790920'),$msg);
}
function whatsappTo(string $phone,string $message): string {
    $number=preg_replace('/^0/','62',preg_replace('/\D/','',$phone));
    return preg_match('/^[1-9][0-9]{7,14}$/D',$number) ? 'https://wa.me/'.$number.'?text='.rawurlencode($message) : '';
}
function notice(?string $tenant,string $msg): void {query('INSERT INTO qiara.pesan(id_penghuni,isi) VALUES(?,?)',[$tenant,$msg]);}
function safeError(Throwable $e): string {
    if($e instanceof InputError)return $e->getMessage();
    if($e instanceof PDOException){
        return match((string)$e->getCode()){
            '23505'=>'Data sudah terdaftar atau baru diproses. Periksa data terbaru.',
            '23503'=>'Data ini terhubung ke catatan lain. Periksa relasinya sebelum melanjutkan.',
            '23514','22001','22007','22P02','22008','23502'=>'Periksa kembali nilai dan format isian Anda.',
            '40P01','40001'=>'Ada perubahan bersamaan. Silakan ulangi.',
            default=>'Database belum dapat melayani permintaan. Periksa koneksi dan migrasi fase 4.'
        };
    }
    return 'Aplikasi belum dapat terhubung. Periksa konfigurasi server.';
}

