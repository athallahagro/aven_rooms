<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth_guard.php';
require_once __DIR__ . '/../../includes/fees.php';
install_error_handler();
require_method('POST');
$userId = require_login();
$in = read_json();

// --- validasi di pintu masuk ---
$name       = trim((string) ($in['device_name'] ?? ''));
$storage    = trim((string) ($in['storage'] ?? '')) ?: null;
$color      = trim((string) ($in['color'] ?? '')) ?: null;
$origin     = trim((string) ($in['origin_pref'] ?? '')) ?: null;
$criteria   = trim((string) ($in['criteria'] ?? '')) ?: null;
$budget     = filter_var($in['budget_max'] ?? null, FILTER_VALIDATE_INT);

$errors = [];
if ($name === '' || mb_strlen($name) > 120) $errors['device_name'] = 'Wajib diisi, maksimal 120 huruf';
if ($storage !== null && mb_strlen($storage) > 30) $errors['storage'] = 'Maksimal 30 huruf';
if ($color   !== null && mb_strlen($color)   > 40) $errors['color'] = 'Maksimal 40 huruf';
if ($origin  !== null && mb_strlen($origin)  > 40) $errors['origin_pref'] = 'Maksimal 40 huruf';
if ($criteria !== null && mb_strlen($criteria) > 2000) $errors['criteria'] = 'Maksimal 2000 huruf';
if ($budget === false || $budget === null || $budget <= 0 || $budget > 999999999999) {
    $errors['budget_max'] = 'Harus angka antara 1 sampai 999999999999';
}
if ($errors) json_error('VALIDATION', 'Input tidak valid', 422, $errors);

$pdo = db();

// ASUMSI: tarif dihitung dari budget_max.
$fee = fee_for_price($pdo, $budget);
if ($fee === null) {
    error_log("Tarif tidak ditemukan untuk budget=$budget");
    json_error('INTERNAL', 'Terjadi kesalahan server', 500);
}

// Request + log pertama harus jadi atau batal bareng
$pdo->beginTransaction();
try {
    $pdo->prepare(
        'INSERT INTO device_requests
            (user_id, device_name, storage, color, origin_pref, budget_max, criteria, service_fee)
         VALUES (?,?,?,?,?,?,?,?)'
    )->execute([$userId, $name, $storage, $color, $origin, $budget, $criteria, $fee]);
    $requestId = (int) $pdo->lastInsertId();

    $pdo->prepare(
        'INSERT INTO request_status_logs (request_id, status, note, changed_by) VALUES (?,?,?,?)'
    )->execute([$requestId, 'diterima', 'Request diterima', $userId]);

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    throw $e;
}

json_ok(['id' => $requestId, 'status' => 'diterima', 'service_fee' =>$fee], 201);