<?php
require_once __DIR__.'/app.php';

function bcaSnapPost(string $base, string $path, array $headers, string $body, string $success): array {
    if (!extension_loaded('curl')) throw new RuntimeException('Ekstensi cURL PHP diperlukan.');
    $curl = curl_init($base.$path);
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_HTTPHEADER => array_merge(['Accept: application/json', 'Content-Type: application/json'], $headers),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);
    $response = curl_exec($curl);
    $http = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    if (!is_string($response)) throw new RuntimeException('Koneksi ke API BCA gagal.');
    $data = json_decode($response, true);
    $code = $data['responseCode'] ?? '';
    if ($http !== 200 || $code !== $success) {
        $safeCode = is_string($code) && preg_match('/^[0-9]{7}$/D', $code) ? ' / '.$code : '';
        throw new RuntimeException('API BCA menolak permintaan (HTTP '.$http.$safeCode.').');
    }
    return $data;
}

function fetchBcaStatement(string $account, string $mode): array {
    $base = rtrim(setting('BCA_SNAP_BASE_URL'), '/');
    $host = (string)parse_url($base, PHP_URL_HOST);
    $isTest = $mode === 'sandbox';
    $isBcaHost = str_ends_with($host, '.bca.co.id') || str_ends_with($host, '.klikbca.com');
    demand(preg_match('/^https:\/\/[a-z0-9.-]+$/D', $base) === 1 && $isBcaHost
        && ($isTest ? $host === 'sandbox.bca.co.id' : !str_contains($host, 'sandbox')),
        'Gunakan URL HTTPS API BCA resmi yang diberikan untuk mode ini.');

    $client = setting('BCA_SNAP_CLIENT_ID');
    $partner = setting('BCA_SNAP_PARTNER_ID');
    $secret = setting('BCA_SNAP_CLIENT_SECRET');
    $origin = setting('BCA_SNAP_ORIGIN');
    demand(preg_match('/^[A-Za-z0-9._-]+$/D', $client) === 1
        && preg_match('/^[A-Za-z0-9]{10}$/D', $partner) === 1
        && $secret !== '' && $origin !== '' && !preg_match('/[\x00-\x20]/', $origin)
        && preg_match('/^[0-9]{10}$/D', $account) === 1, 'Lengkapi konfigurasi API Mutasi BCA dari bank.');

    $keyPath = realpath(setting('BCA_SNAP_PRIVATE_KEY_FILE'));
    $publicPath = strtolower((string)realpath(dirname(__DIR__).'/public')).DIRECTORY_SEPARATOR;
    demand($keyPath !== false && is_file($keyPath) && !str_starts_with(strtolower($keyPath), $publicPath), 'Simpan private key API BCA di luar folder public.');
    $pem = @file_get_contents($keyPath);
    $privateKey = $pem === false ? false : openssl_pkey_get_private($pem, setting('BCA_SNAP_PRIVATE_KEY_PASSPHRASE'));
    $timestamp = date(DATE_ATOM);
    if (!$privateKey || !openssl_sign($client.'|'.$timestamp, $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
        throw new RuntimeException('Private key API BCA tidak bisa digunakan.');
    }
    $auth = bcaSnapPost($base, '/openapi/v1.0/access-token/b2b', [
        'X-TIMESTAMP: '.$timestamp,
        'X-CLIENT-KEY: '.$client,
        'X-SIGNATURE: '.base64_encode($signature),
    ], '{"grantType":"client_credentials"}', '2007300');
    $token = $auth['accessToken'] ?? '';
    if (!is_string($token) || !preg_match('/^[A-Za-z0-9._~+\/=\-]+$/D', $token)) throw new RuntimeException('Access token BCA tidak tersedia.');

    $day = new DateTimeImmutable('today', new DateTimeZone('Asia/Jakarta'));
    $reference = date('ymdHis').random_int(100000000, 999999999);
    $body = json_encode([
        'partnerReferenceNo' => $reference,
        'accountNo' => $account,
        'fromDateTime' => $day->modify('-3 days')->format(DATE_ATOM),
        'toDateTime' => $day->format(DATE_ATOM),
    ], JSON_THROW_ON_ERROR);
    $path = '/openapi/v1.0/bank-statement';
    $timestamp = date(DATE_ATOM);
    $message = implode(':', ['POST', $path, $token, hash('sha256', $body), $timestamp]);
    $statement = bcaSnapPost($base, $path, [
        'Authorization: Bearer '.$token,
        'X-TIMESTAMP: '.$timestamp,
        'X-SIGNATURE: '.base64_encode(hash_hmac('sha512', $message, $secret, true)),
        'ORIGIN: '.$origin,
        'CHANNEL-ID: 95051',
        'X-PARTNER-ID: '.$partner,
        'X-EXTERNAL-ID: '.$reference,
    ], $body, '2001400');
    $details = $statement['detailData'] ?? null;
    if (($statement['partnerReferenceNo'] ?? null) !== $reference || !is_array($details) || !array_is_list($details)) {
        throw new RuntimeException('Respons mutasi BCA tidak cocok dengan permintaan.');
    }
    return $details;
}
