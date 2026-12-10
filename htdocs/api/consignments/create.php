<?php
// POST /consignments/create.php
// Body JSON: { "device_name": "...", "storage": "..." (opsional), "condition_desc": "...", "net_price": 5000000 }

require_once __DIR__ . '/../../includes/response.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth_guard.php';
require_once __DIR__ . '/../../includes/fees.php';

install_error_handler();
require_method('POST');
$userId = require_login();
$input  = read_json();
$pdo    = db();

$deviceName    = is_string($input['device_name'] ?? null) ? trim($input['device_name']) : '';
$storage       = is_string($input['storage'] ?? null) ? trim($input['storage']) : '';
$conditionDesc = is_string($input['condition_desc'] ?? null) ? trim($input['condition_desc']) : '';
$netPrice      = filter_var($input['net_price'] ?? null, FILTER_VALIDATE_INT);
// service_fee sengaja TIDAK dibaca dari request, dihitung di server

$errors = [];

if ($deviceName === '') {
    $errors['device_name'] = 'Nama device wajib diisi';
} elseif (mb_strlen($deviceName) > 120) {
    $errors['device_name'] = 'Nama device maksimal 120 karakter';
}
if (mb_strlen($storage) > 30) {
    $errors['storage'] = 'Storage maksimal 30 karakter';
}
if ($conditionDesc === '') {
    $errors['condition_desc'] = 'Deskripsi kondisi wajib diisi';
}
if ($netPrice === false || $netPrice === null || $netPrice < 1 || $netPrice > 999999999999) {
    $errors['net_price'] = 'Harga bersih harus berupa angka lebih dari 0';
}

if ($errors) {
    json_error('VALIDATION', 'Data tidak valid', 422, $errors);
}

$fee = fee_for_price($pdo, $netPrice);
if ($fee === null) {
    error_log('consignments/create: tidak ada tarif untuk harga ' . $netPrice);
    json_error('INTERNAL', 'Terjadi kesalahan server', 500);
}

$st = $pdo->prepare(
    'INSERT INTO consignments (user_id, device_name, storage, condition_desc, net_price, service_fee)
     VALUES (?, ?, ?, ?, ?, ?)'
);
$st->execute([
    $userId,
    $deviceName,
    $storage !== '' ? $storage : null,
    $conditionDesc,
    $netPrice,
    $fee,
]);

json_ok([
    'consignment_id' => (int) $pdo->lastInsertId(),
    'net_price'      => $netPrice,
    'service_fee'    => $fee,
    'status'         => 'diajukan',
], 201);
