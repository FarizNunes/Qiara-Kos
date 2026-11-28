<?php
require_once __DIR__.'/Workflow.php';
require_once __DIR__.'/Pricing.php';

function checkGuestIdentity(array $draft): void {
    $conflict = val("SELECT EXISTS (
        SELECT FROM penghuni WHERE (nik=? OR nomor_telepon=?) AND (nik<>? OR nomor_telepon<>?)
        UNION ALL SELECT FROM qiara.akun a LEFT JOIN penghuni p USING(id_penghuni)
        WHERE (a.email=? OR p.nik=?) AND (p.nik IS DISTINCT FROM ? OR a.email<>?)
        UNION ALL SELECT FROM qiara.biodata_tamu b JOIN qiara.pesanan o ON o.id=b.id_pesanan
        WHERE (o.status='Verifikasi' OR (o.status='Menunggu' AND o.batas>now()))
          AND (b.email=? OR b.nik=? OR b.nomor_telepon=?)
          AND (b.email IS DISTINCT FROM ? OR b.nik<>? OR b.nomor_telepon<>?)
    )", [$draft['nik'],$draft['telepon'],$draft['nik'],$draft['telepon'],$draft['email'],$draft['nik'],$draft['nik'],$draft['email'],
        $draft['email'],$draft['nik'],$draft['telepon'],$draft['email'],$draft['nik'],$draft['telepon']]);
    demand(!$conflict, 'Biodata belum dapat dicocokkan. Periksa isian atau hubungi admin sebelum transfer.');
}

function saveGuestDraft(string $roomId): void {
    demand(roomFree($roomId), 'Kamar ini sudah tidak tersedia.');
    $draft = [
        'kamar' => $roomId,
        'nama' => field('nama'),
        'email' => strtolower(field('email')),
        'nik' => field('nik'),
        'telepon' => field('telepon'),
        'rekening' => field('rekening'),
    ];
    demand(preg_match('/^.{1,100}$/uD', $draft['nama']) === 1
        && strlen($draft['email'])<=254 && filter_var($draft['email'],FILTER_VALIDATE_EMAIL)!==false
        && preg_match('/^[0-9]{16}$/D', $draft['nik']) === 1
        && preg_match('/^[0-9]{8,15}$/D', $draft['telepon']) === 1
        && preg_match('/^[0-9]{1,30}$/D', $draft['rekening']) === 1,
        'Isi nama lengkap, email, NIK 16 digit, nomor WhatsApp, dan nomor rekening dengan benar.');
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    demand(strlen($password)<=72 && preg_match('/^[^\x00]{10,72}$/uD', $password) === 1,
        'Gunakan minimal 10 karakter dengan panjang maksimal 72 byte.');
    checkGuestIdentity($draft);
    $draft['bulan'] = rentalMonths($_POST['bulan'] ?? 1);
    $draft['sandi_hash'] = password_hash($password, PASSWORD_DEFAULT);
    $_SESSION['guest_draft'] = $draft;
}

function guestOrder(string $id): array {
    if (!ctype_digit($id) || !isset($_SESSION['guest_orders'][$id])) return [];
    return one(
        "SELECT p.id, p.tempo, p.durasi_bulan, p.tarif_bulanan, p.tarif_normal, p.minimum_bulan_promo, p.nominal, p.batas, p.dibuat,
            p.alasan, p.id_kamar, p.id_kontrak, p.kode_bca, r.nomor_kamar, c.nama_cabang,
            a.email AS email_aktivasi, a.kamar_aktivasi,
            EXISTS (SELECT FROM qiara.mutasi_bca m WHERE m.id_pesanan=p.id) AS terverifikasi_bca,
            (p.tempo + make_interval(months=>p.durasi_bulan))::date AS selesai,
            CASE WHEN p.status='Menunggu' AND p.batas<=clock_timestamp() THEN 'Kedaluwarsa' ELSE p.status END AS status
         FROM qiara.pesanan p JOIN kamar r USING(id_kamar) JOIN cabang c USING(id_cabang)
         LEFT JOIN qiara.akun a ON a.id_booking_aktivasi=p.id AND a.id_penghuni=p.id_penghuni
         WHERE p.id=? AND p.sumber='Tamu'",
        [$id]
    );
}

function createGuestOrder(string $roomId): string {
    $draft = $_SESSION['guest_draft'] ?? [];
    demand(($draft['kamar'] ?? '') === $roomId && isset($draft['sandi_hash']), 'Lengkapi biodata dan kata sandi terlebih dahulu.');
    $start = field('mulai');
    $months = filter_var(field('bulan'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1, 'max_range'=>2147483647]]);
    demand(validDate($start) && $start >= date('Y-m-d'), 'Pilih tanggal masuk mulai hari ini.');
    demand($months !== false, 'Masukkan durasi dalam jumlah bulan yang valid.');

    $id = trans(function () use ($roomId, $draft, $start, $months): string {
        $room = lockRoom($roomId);
        val('SELECT qiara.kedaluwarsa_booking(?)', [$roomId]);
        demand(roomFree($roomId) && $room['tarif_bulanan'] > 0, 'Kamar ini sudah dipesan atau belum bisa disewa.');
        foreach (['email','nik','telepon'] as $key) val('SELECT pg_advisory_xact_lock(hashtextextended(?,0))', [$key.':'.$draft[$key]]);
        checkGuestIdentity($draft);
        $normalRate = $room['tarif_bulanan'];
        $promo = rentalTier(rentalTiers(), $months, $normalRate);
        $rate = $promo['tarif_bulanan'] ?? $normalRate;
        $shown = field('tarif_disetujui');
        if (!is_numeric($shown) || (float)$shown !== (float)$rate) {
            $old = is_numeric($shown) ? money((float)$shown * $months) : 'belum dikonfirmasi';
            throw new InputError('Periksa kembali total sewa. Total sebelumnya '.$old.', total terbaru '.money((float)$rate * $months).'. Pilih Lanjut jika setuju.');
        }
        $totalFits = val('SELECT ?::numeric * ?::integer <= 9999999999.99', [$rate, $months]);
        demand((bool)$totalFits, 'Total pembayaran melebihi batas yang bisa dicatat. Kurangi durasi.');
        $dateFits = val("SELECT (?::date + make_interval(months=>?::integer))::date <= date '9999-12-31'", [$start, $months]);
        demand((bool)$dateFits, 'Tanggal selesai sewa melebihi batas tanggal yang bisa dicatat.');
        $id = val(
            "INSERT INTO qiara.pesanan(id_kamar,jenis,tempo,nominal,metode,sumber,durasi_bulan,tarif_bulanan,tarif_normal,minimum_bulan_promo,kode_bca)
             VALUES (?,'Booking',?,?::numeric * ?::integer,'Transfer BCA','Tamu',?,?,?,?,?) RETURNING id",
            [$roomId, $start, $rate, $months, $months, $rate, $normalRate, $promo['minimum_bulan']??null, 'QK'.strtoupper(bin2hex(random_bytes(6)))]
        );
        query(
            'INSERT INTO qiara.biodata_tamu(id_pesanan,nama_lengkap,nik,nomor_telepon,nomor_rekening,email,sandi_hash) VALUES (?,?,?,?,?,?,?)',
            [$id,$draft['nama'],$draft['nik'],$draft['telepon'],$draft['rekening'],$draft['email'],$draft['sandi_hash']]
        );
        notice(null, 'Booking tamu QK-'.$id.' untuk kamar '.$room['nomor_kamar'].'. Menunggu transfer BCA.');
        return (string)$id;
    });

    unset($_SESSION['guest_draft']);
    $_SESSION['guest_orders'][$id] = $roomId;
    $_SESSION['last_guest_order'] = $id;
    return $id;
}

function reportGuestPayment(string $id): void {
    $order = guestOrder($id);
    if (!$order) throw new AccessError('Pesanan tamu tidak tersedia di sesi ini.');
    if ($order['status'] === 'Verifikasi') return;
    $paidAt = field('tanggal');
    demand(validDate($paidAt) && $paidAt <= date('Y-m-d'), 'Masukkan tanggal transfer yang benar.');

    trans(function () use ($id, $paidAt): void {
        $changed = query(
            "UPDATE qiara.pesanan SET status='Verifikasi', tanggal_bayar=?, dikirim=clock_timestamp(), alasan=NULL
             WHERE id=? AND sumber='Tamu' AND status='Menunggu' AND batas>clock_timestamp()
               AND ?::date >= (dibuat AT TIME ZONE 'Asia/Jakarta')::date",
            [$paidAt, $id, $paidAt]
        )->rowCount();
        demand($changed === 1, 'Batas transfer telah lewat, tanggal transfer mendahului booking, atau pesanan sudah berubah.');
        notice(null, 'Transfer booking tamu QK-'.$id.' dilaporkan. Periksa bukti dan mutasi BCA, lalu buka antrean Keuangan.');
    });
}

function guestPaymentWhatsapp(string $id): string {
    return whatsapp('Halo Admin Qiara Kos, saya ingin konfirmasi transfer BCA untuk booking QK-'.$id.'. Saya akan lampirkan bukti transfer di chat ini.');
}

function lockGuestOrder(string $id): array {
    $roomId = val("SELECT id_kamar FROM qiara.pesanan WHERE id=? AND sumber='Tamu'", [$id]);
    demand((bool)$roomId, 'Booking tamu tidak ditemukan.');
    $room = lockRoom($roomId);
    $order = one(
        "SELECT id, status, tempo, durasi_bulan, nominal, tarif_bulanan, tanggal_bayar, kode_bca, dibuat, batas,
            batas>clock_timestamp() AS masih_berlaku,
            (tempo + make_interval(months=>durasi_bulan))::date AS selesai
         FROM qiara.pesanan WHERE id=? AND sumber='Tamu' FOR UPDATE",
        [$id]
    );
    return [$order, $room];
}

function verifyGuestPayment(bool $accept, string $staffId): void {
    $id = field('id');
    demand(ctype_digit($id), 'Kode booking tidak valid.');
    [$order, $room] = lockGuestOrder($id);
    if ($accept && $order['status'] === 'Lunas') return;
    demand($order['status'] === 'Verifikasi', 'Booking ini sudah diproses atau belum dilaporkan bayar.');
    if (!$accept) {
        $reason = field('alasan');
        demand(preg_match('/^.{1,300}$/usD', $reason) === 1, 'Isi alasan penolakan hingga 300 karakter.');
        query('INSERT INTO qiara.keputusan_booking(id_pesanan,id_staf,diterima,nominal,alasan) VALUES (?,?,false,?,?)', [$id,$staffId,$order['nominal'],$reason]);
        $status = $order['masih_berlaku'] ? 'Menunggu' : 'Ditolak';
        query('UPDATE qiara.pesanan SET status=?, alasan=?, tanggal_bayar=NULL, dikirim=NULL WHERE id=?', [$status, $reason, $id]);
        if ($status === 'Ditolak') query('DELETE FROM qiara.biodata_tamu WHERE id_pesanan=?', [$id]);
        return;
    }

    demand(field('mutasi') === '1', 'Cocokkan bukti dengan mutasi BCA dan biodata sebelum mengonfirmasi.');
    $ref = strtoupper(field('referensi'));
    demand(preg_match('/^[A-Z0-9][A-Z0-9.\/-]{3,79}$/D',$ref) === 1, 'Masukkan referensi unik dari mutasi BCA (4–80 karakter).');
    demand(is_numeric(field('nominal_mutasi')) && (float)field('nominal_mutasi')===(float)$order['nominal'], 'Nominal kredit BCA harus sama dengan total booking.');
    $logged = query('INSERT INTO qiara.keputusan_booking(id_pesanan,id_staf,diterima,nominal,referensi) VALUES (?,?,true,?,?) ON CONFLICT (referensi) DO NOTHING', [$id,$staffId,$order['nominal'],$ref]);
    demand($logged->rowCount()===1, 'Referensi mutasi sudah dipakai. Periksa riwayat keputusan.');
    finalizeGuestBooking($order, $room, $order['tanggal_bayar']);
}

function finalizeGuestBooking(array $order, array $room, string $paidAt): void {
    $id = $order['id'];
    $roomId = $room['id_kamar'];
    demand($order['selesai'] > date('Y-m-d'), 'Masa sewa yang dipesan sudah berakhir.');
    demand($room['status_kamar'] === 'Available'
        && !val("SELECT 1 FROM kontrak_sewa WHERE id_kamar=? AND status_kontrak='Aktif'", [$roomId]),
        'Kamar sudah memiliki kontrak aktif atau sedang tidak dapat digunakan.');
    $bio = one('SELECT * FROM qiara.biodata_tamu WHERE id_pesanan=?', [$id]);
    demand((bool)$bio, 'Biodata tamu tidak tersedia.');
    if ($bio['email']!==null) checkGuestIdentity(['nik'=>$bio['nik'],'telepon'=>$bio['nomor_telepon'],'email'=>$bio['email']]);
    $tenant = one('SELECT id_penghuni,nomor_telepon FROM penghuni WHERE nik=? FOR UPDATE', [$bio['nik']]);
    if ($tenant) {
        demand($tenant['nomor_telepon'] === $bio['nomor_telepon'], 'NIK sudah terdaftar dengan nomor WhatsApp lain. Verifikasi identitas dan periksa Data Master.');
        $tenantId = $tenant['id_penghuni'];
    } else {
        demand(!val('SELECT 1 FROM penghuni WHERE nomor_telepon=?', [$bio['nomor_telepon']]), 'Nomor WhatsApp sudah terdaftar untuk NIK lain. Verifikasi identitas dan periksa Data Master.');
        $tenantId = val(
            "INSERT INTO penghuni(id_penghuni,nama_lengkap,nik,nomor_telepon,nomor_rekening)
             VALUES (qiara.kode('P'),?,?,?,?) RETURNING id_penghuni",
            [$bio['nama_lengkap'],$bio['nik'],$bio['nomor_telepon'],$bio['nomor_rekening']]
        );
    }

    $contract = contractNew($tenantId, $roomId, $order['tempo'], $order['selesai'], $order['tarif_bulanan']);
    $payment = recordPayment($contract, $order['tempo'], $paidAt, $order['nominal'], 'Transfer BCA');
    createGuestAccount($tenantId, (string)$id, $room, $bio['email'], $bio['sandi_hash']);
    query(
        "UPDATE qiara.pesanan SET id_penghuni=?, id_kontrak=?, id_pembayaran=?, tanggal_bayar=?, status='Lunas', alasan=NULL WHERE id=?",
        [$tenantId, $contract, $payment, $paidAt, $id]
    );
    query("UPDATE kamar SET status_kamar='Occupied' WHERE id_kamar=?", [$roomId]);
    query('DELETE FROM qiara.biodata_tamu WHERE id_pesanan=?', [$id]);
    notice(null, 'Booking tamu QK-'.$id.' terkonfirmasi. Siapkan kamar '.$room['nomor_kamar'].' untuk '.dateid($order['tempo']).'.');
    notice($tenantId, 'Pembayaran BCA untuk booking QK-'.$id.' diterima.');
}

function createGuestAccount(string $tenantId, string $orderId, array $room, ?string $email, ?string $passwordHash): void {
    if (val('SELECT 1 FROM qiara.akun WHERE id_penghuni=?', [$tenantId])) return;

    // Legacy orders were created before the biodata form collected email.
    $email ??= 'qiara-'.strtolower(trim($tenantId)).'@qiarakos.invalid';
    demand(!val('SELECT 1 FROM qiara.akun WHERE email=?',[$email]), 'Email biodata sudah dipakai akun lain. Periksa identitas dan email sebelum konfirmasi.');
    if ($passwordHash !== null) {
        query('INSERT INTO qiara.akun(email,sandi,id_penghuni) VALUES (?,?,?)', [$email,$passwordHash,$tenantId]);
        return;
    }

    // Bookings created before the password field still use their original activation flow.
    $branch = trim($room['id_cabang']);
    $branchNumber = preg_match('/([0-9]+)$/D',$branch,$number) ? (string)(int)$number[1] : $branch;
    $roomCode = $branchNumber.trim($room['nomor_kamar']);
    query(
        'INSERT INTO qiara.akun(email,sandi,id_penghuni,id_booking_aktivasi,kamar_aktivasi) VALUES (?,?,?,?,?)',
        [$email,password_hash('@Qiara00'.$roomCode,PASSWORD_DEFAULT),$tenantId,$orderId,$roomCode]
    );
}

function activateGuestAccount(string $orderId): void {
    if (!ctype_digit($orderId) || !isset($_SESSION['guest_orders'][$orderId])) {
        throw new AccessError('Buka aktivasi dari sesi pemesanan yang sama.');
    }
    $initial = is_string($_POST['password_awal'] ?? null) ? $_POST['password_awal'] : '';
    $new = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    demand(strlen($new)>=10 && strlen($new)<=72 && $new!==$initial, 'Gunakan kata sandi baru 10–72 karakter yang berbeda dari sandi awal.');
    trans(function () use ($orderId,$initial,$new): void {
        $account = one(
            "SELECT a.id,a.sandi FROM qiara.akun a JOIN qiara.pesanan p
               ON a.id_booking_aktivasi=p.id AND a.id_penghuni=p.id_penghuni
             WHERE p.id=? AND p.sumber='Tamu' AND p.status='Lunas' FOR UPDATE OF a",
            [$orderId]
        );
        demand($account && password_verify($initial,$account['sandi']), 'Aktivasi sudah dipakai atau kata sandi awal tidak sesuai.');
        query(
            'UPDATE qiara.akun SET sandi=?,id_booking_aktivasi=NULL,kamar_aktivasi=NULL,reset_hash=NULL,reset_sampai=NULL,versi_sesi=versi_sesi+1 WHERE id=?',
            [password_hash($new,PASSWORD_DEFAULT),$account['id']]
        );
    });
}
