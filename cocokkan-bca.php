<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__.'/../config/bca-snap.php';
require_once __DIR__.'/../controllers/BcaReconciliation.php';

try {
    $mode = setting('BCA_SNAP_MODE', 'off');
    if ($mode === 'off') {
        echo "API Mutasi BCA belum diaktifkan.\n";
        exit;
    }
    demand(in_array($mode, ['sandbox','production'], true), 'Mode API BCA tidak valid.');
    demand($mode !== 'sandbox' || in_array(setting('PGHOST'), ['localhost','127.0.0.1','::1'], true), 'Mode sandbox harus menggunakan database uji lokal.');

    $pending = val("SELECT EXISTS (SELECT FROM qiara.pesanan WHERE kode_bca IS NOT NULL
        AND status IN ('Menunggu','Verifikasi') AND dibuat>=now()-interval '4 days')");
    if (!$pending) {
        echo "Tidak ada booking yang menunggu pencocokan mutasi.\n";
        exit;
    }
    $account = setting('BCA_ACCOUNT_NUMBER');
    $summary = reconcileBcaStatement($account, fetchBcaStatement($account, $mode));
    echo 'Terverifikasi '.$summary['lunas'].', perlu diperiksa '.$summary['periksa'].PHP_EOL;
} catch (Throwable $error) {
    $message = $error instanceof PDOException || $error instanceof Error ? safeError($error) : $error->getMessage();
    fwrite(STDERR,$message.PHP_EOL);
    exit(1);
}
