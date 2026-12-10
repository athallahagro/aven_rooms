<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth_guard.php';
require_once __DIR__ . '/../../includes/transactions.php';
install_error_handler();
require_method('POST');
$adminId = require_admin();
$in = read_json();

// urutan status yang boleh. 'selesai' dan 'dibatalkan' sudah final.
$transitions = [
    'diterima'   => ['dicari', 'dibatalkan'],
    'dicari'     => ['qc', 'dibatalkan'],
    'qc'         => ['siap_cod', 'dibatalkan'],
    'siap_cod'   => ['selesai', 'dibatalkan'],
    'selesai'    => [],
    'dibatalkan' => [],
];

// --- validasi di pintu masuk ---
$errors = [];

$id = filter_var($in['id'] ?? null, FILTER_VALIDATE_INT);
if ($id === false || $id === null || $id <= 0) $errors['id'] = 'wajib angka lebih dari 0';

$newStatus = $in['status'] ?? null;
if (!is_string($newStatus) || !array_key_exists($newStatus, $transitions)) {
    $errors['status'] = 'harus salah satu dari: ' . implode(', ', array_keys($transitions));
}

$note = trim((string) ($in['note'] ?? ''));
if (mb_strlen($note) > 255) $errors['note'] = 'maksimal 255 huruf';
$note = $note !== '' ? $note : null;

$foundUnitId = null;
if (isset($in['found_unit_id']) && $in['found_unit_id'] !== '') {
    $foundUnitId = filter_var($in['found_unit_id'], FILTER_VALIDATE_INT);
    if ($foundUnitId === false || $foundUnitId <= 0) $errors['found_unit_id'] = 'harus angka lebih dari 0';
}

if ($errors) json_error('VALIDATION', 'Input tidak valid', 422, $errors);

$pdo = db();
$pdo->beginTransaction();
try {
    // kunci baris request: dua admin tidak bisa mengubah bersamaan
    $st = $pdo->prepare('SELECT user_id, status, service_fee FROM device_requests WHERE id = ? FOR UPDATE');
    $st->execute([$id]);
    $req = $st->fetch();
    if (!$req) {
        $pdo->rollBack();
        json_error('REQUEST_NOT_FOUND', 'Request tidak ditemukan', 404);
    }

    $from = $req['status'];
    if (!in_array($newStatus, $transitions[$from], true)) {
        $pdo->rollBack();
        json_error('INVALID_TRANSITION', "Status $from tidak bisa langsung ke $newStatus", 409, [
            'from' => $from, 'to' => $newStatus, 'allowed' => $transitions[$from],
        ]);
    }

    if ($foundUnitId !== null) {
        $st = $pdo->prepare('SELECT id FROM units WHERE id = ?');
        $st->execute([$foundUnitId]);
        if (!$st->fetch()) {
            $pdo->rollBack();
            json_error('UNIT_NOT_FOUND', 'Unit tidak ditemukan', 404, ['found_unit_id' => $foundUnitId]);
        }
        $pdo->prepare('UPDATE device_requests SET status = ?, found_unit_id = ? WHERE id = ?')
            ->execute([$newStatus, $foundUnitId, $id]);
    } else {
        $pdo->prepare('UPDATE device_requests SET status = ? WHERE id = ?')
            ->execute([$newStatus, $id]);
    }

    // timeline yang tampil di halaman Detail Status
    $pdo->prepare('INSERT INTO request_status_logs (request_id, status, note, changed_by) VALUES (?,?,?,?)')
        ->execute([$id, $newStatus, $note, $adminId]);

    $fee = (int) $req['service_fee'];
    if ($newStatus === 'selesai' && $fee > 0) {
        // biaya layanan: lunasi yang menunggu, atau buat baru kalau belum ada
        $open = find_open_transaction($pdo, 'request', $id, 'biaya_layanan');
        if ($open) {
            mark_transaction_paid($pdo, (int) $open['id']);
        } else {
            record_transaction($pdo, [
                'user_id' => (int) $req['user_id'], 'source' => 'request', 'source_id' => $id,
                'type' => 'biaya_layanan', 'amount' => $fee, 'method' => 'transfer',
                'status' => 'berhasil', 'note' => 'Biaya jasa cari device',
            ]);
        }
    } elseif ($newStatus === 'dibatalkan') {
        close_open_transactions($pdo, 'request', $id, 'biaya_layanan', 'Request dibatalkan');
    }

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    throw $e;   // handler global: log + 500 generik
}

json_ok(['id' => $id, 'from' => $from, 'status' => $newStatus]);