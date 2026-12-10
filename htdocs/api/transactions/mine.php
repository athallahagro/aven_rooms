<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth_guard.php';
install_error_handler();
require_method('GET');
$userId = require_login();

$allowedStatuses = ['menunggu', 'berhasil', 'gagal', 'dikembalikan'];
$allowedTypes    = ['pembelian', 'biaya_layanan', 'pencairan_titip_jual', 'refund'];

$errors = [];

$lastId = null;
if (isset($_GET['last_id']) && $_GET['last_id'] !== '') {
    $lastId = filter_var($_GET['last_id'], FILTER_VALIDATE_INT);
    if ($lastId === false || $lastId <= 0) {
        $errors['last_id'] = 'harus angka lebih dari 0';
    }
}

$status = null;
if (isset($_GET['status']) && $_GET['status'] !== '') {
    $status = (string) $_GET['status'];
    if (!in_array($status, $allowedStatuses, true)) {
        $errors['status'] = 'harus salah satu dari: ' . implode(', ', $allowedStatuses);
    }
}

$type = null;
if (isset($_GET['type']) && $_GET['type'] !== '') {
    $type = (string) $_GET['type'];
    if (!in_array($type, $allowedTypes, true)) {
        $errors['type'] = 'harus salah satu dari: ' . implode(', ', $allowedTypes);
    }
}

if ($errors) {
    json_error('VALIDATION', 'Input tidak valid', 422, $errors);
}

$limit = min(max((int) ($_GET['limit'] ?? 20), 1), 50);

$sql = 'SELECT id, order_id, consignment_id, request_id, type, amount, method, status, paid_at, note, created_at
        FROM transactions
        WHERE user_id = ?';
$params = [$userId];

if ($status !== null) {
    $sql .= ' AND status = ?';
    $params[] = $status;
}
if ($type !== null) {
    $sql .= ' AND type = ?';
    $params[] = $type;
}
if ($lastId !== null) {
    $sql .= ' AND id < ?';
    $params[] = $lastId;
}

$fetch = $limit + 1;
$sql .= " ORDER BY id DESC LIMIT $fetch"; // $fetch sudah int, aman

$st = db()->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll();

$hasMore = count($rows) > $limit;
if ($hasMore) {
    array_pop($rows);
}

foreach ($rows as &$r) {
    $r['id']             = (int) $r['id'];
    $r['order_id']       = $r['order_id'] === null ? null : (int) $r['order_id'];
    $r['consignment_id'] = $r['consignment_id'] === null ? null : (int) $r['consignment_id'];
    $r['request_id']     = $r['request_id'] === null ? null : (int) $r['request_id'];
    $r['amount']         = (int) $r['amount'];
}
unset($r);

json_ok([
    'items'       => $rows,
    'next_cursor' => $hasMore ? end($rows)['id'] : null,
]);
