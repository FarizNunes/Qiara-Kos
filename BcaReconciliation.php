<?php
require_once __DIR__.'/GuestBooking.php';

function bcaCredits(array $detail): array {
    $credits = [];
    foreach ($detail as $entry) {
        if (!is_array($entry) || ($entry['type'] ?? null) !== 'CREDIT' || ($entry['amount']['currency'] ?? null) !== 'IDR') continue;
        $remark = $entry['remark'] ?? null;
        if (!is_string($remark) || preg_match_all('/(?<![0-9A-Z])QK[0-9A-F]{12}(?![0-9A-Z])/', strtoupper($remark), $codes) !== 1) continue;

        $amount = $entry['amount']['value'] ?? null;
        $date = $entry['transactionDate'] ?? null;
        if (!is_string($amount) || !preg_match('/^([0-9]{1,10})\.([0-9]{2})$/D', $amount, $parts)
            || !is_string($date) || !preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}:[0-9]{2}[+-][0-9]{2}:[0-9]{2}$/D',$date)) {
            $credits[$codes[0][0]][] = null;
            continue;
        }
        $time = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:sP', $date);
        if (!$time || $time->format('Y-m-d\TH:i:sP') !== $date) {
            $credits[$codes[0][0]][] = null;
            continue;
        }
        $credits[$codes[0][0]][] = [
            'amount' => (int)$parts[1].'.'.$parts[2],
            'time' => $time->setTimezone(new DateTimeZone('Asia/Jakarta')),
        ];
    }
    return $credits;
}

function bcaCreditInWindow(DateTimeImmutable $credit, array $order, DateTimeImmutable $observed): bool {
    $start = new DateTimeImmutable($order['dibuat']);
    $deadline = new DateTimeImmutable($order['batas']);
    if ($credit > $observed || $credit > $deadline) return false;
    if ($credit->format('H:i:s') !== '00:00:00') return $credit >= $start;

    // A bank posting at midnight can represent a day without the time of credit.
    if ($credit->format('Y-m-d') < $start->format('Y-m-d')) return false;
    return $credit->format('Y-m-d') < $deadline->format('Y-m-d') || $observed <= $deadline;
}

function bcaReview(string $id, string $reason): void {
    query(
        'INSERT INTO qiara.pesan(isi,kunci) VALUES (?,?) ON CONFLICT(kunci) DO NOTHING',
        ['Periksa mutasi BCA untuk booking QK-'.$id.'. '.$reason, 'tinjau-bca-'.$id]
    );
}

function reconcileBcaStatement(string $account, array $detail): array {
    demand(preg_match('/^[0-9]{10}$/D', $account) === 1 && hash_equals(setting('BCA_ACCOUNT_NUMBER'), $account), 'Rekening mutasi berbeda dari rekening checkout Qiara Kos.');
    $observed = new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
    $summary = ['lunas' => 0, 'periksa' => 0];
    foreach (bcaCredits($detail) as $code => $entries) {
        $booking = one("SELECT id,status FROM qiara.pesanan WHERE kode_bca=? AND sumber='Tamu'", [$code]);
        if (!$booking || $booking['status'] === 'Lunas') continue;
        $id = (string)$booking['id'];
        if (count($entries) !== 1 || $entries[0] === null) {
            bcaReview($id, 'Ada lebih dari satu kredit atau data mutasi kurang lengkap.');
            $summary['periksa']++;
            continue;
        }

        $entry = $entries[0];
        $fingerprint = hash('sha256', $account.'|'.$code.'|'.$entry['amount'].'|'.$entry['time']->format(DATE_ATOM));
        try {
            $confirmed = trans(function () use ($id, $entry, $fingerprint, $observed): bool {
                [$order, $room] = lockGuestOrder($id);
                if ($order['status'] === 'Lunas') return false;
                demand(in_array($order['status'], ['Menunggu','Verifikasi'], true), 'Booking sudah kedaluwarsa atau ditutup. Periksa transfer sebelum menetapkan kamar.');
                demand($order['nominal'] === $entry['amount'], 'Nominal mutasi berbeda dengan tagihan.');
                demand(bcaCreditInWindow($entry['time'], $order, $observed), 'Waktu transfer di luar batas booking atau kurang jelas.');
                demand(!val('SELECT 1 FROM qiara.mutasi_bca WHERE sid=?', [$fingerprint]), 'Kredit ini sudah pernah digunakan.');

                finalizeGuestBooking($order, $room, $entry['time']->format('Y-m-d'));
                query(
                    'INSERT INTO qiara.mutasi_bca(sid,id_pesanan,waktu_transfer,nominal) VALUES (?,?,?,?)',
                    [$fingerprint, $id, $entry['time']->format(DATE_ATOM), $entry['amount']]
                );
                return true;
            });
            if ($confirmed) $summary['lunas']++;
        } catch (InputError $error) {
            bcaReview($id, $error->getMessage());
            $summary['periksa']++;
        }
    }
    return $summary;
}
