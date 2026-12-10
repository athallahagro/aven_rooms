<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth_guard.php';
install_error_handler();
require_method('GET');
require_admin();

$allowedStatuses = ['diterima', 'dicari', 'qc', 'siap_cod', 'selesai', 'dibatalkan'];
$errors = [];

$status = null;
if (isset($_GET['status']) && $_GET['status'] !== '') {
    $status = (string) $_GET['status'];
    if (!in_array($status, $allowedStatuses, true)) {
        $errors['status'] = 'harus salah satu dari: ' . implode(', ', $allowedStatuses);
    }
}

$q = trim((string) ($_GET['q'] ?? ''));
if (mb_strlen($q) > 50) {
    $errors['q'] = 'maksimal 50 huruf';
}

$lastId = null;
if (isset($_GET['last_id']) && $_GET['last_id'] !== '') {
    $lastId = filter_var($_GET['last_id'], FILTER_VALIDATE_INT);
    if ($lastId === false || $lastId <= 0) {
        $errors['last_id'] = 'harus angka lebih dari 0';
    }
}

if ($errors) {
    json_error('VALIDATION', 'Input tidak valid', 422, $errors);
}

$limit = min(max((int) ($_GET['limit'] ?? 50), 1), 50);

$sql = "SELECT r.id, r.user_id, r.device_name, r.storage, r.color, r.origin_pref,
               r.budget_max, r.criteria, r.service_fee, r.status, r.found_unit_id,
               r.created_at, r.updated_at,
               u.name AS customer_name, u.phone AS customer_phone, u.email AS customer_email,
               (SELECT l.note
                FROM request_status_logs l
                WHERE l.request_id = r.id
                ORDER BY l.id DESC
                LIMIT 1) AS last_note
        FROM device_requests r
        JOIN users u ON u.id = r.user_id
        WHERE 1=1";
$params = [];

if ($status !== null) {
    $sql .= ' AND r.status = ?';
    $params[] = $status;
}
if ($lastId !== null) {
    $sql .= ' AND r.id < ?';
    $params[] = $lastId;
}
if ($q !== '') {
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $sql .= " AND (u.name LIKE ? OR r.device_name LIKE ? OR COALESCE(r.criteria, '') LIKE ?)";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$fetch = $limit + 1;
$sql .= " ORDER BY r.id DESC LIMIT $fetch"; // $fetch sudah int, aman

$st = db()->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll();

$hasMore = count($rows) > $limit;
if ($hasMore) {
    array_pop($rows);
}

foreach ($rows as &$r) {
    $r['id']            = (int) $r['id'];
    $r['user_id']       = (int) $r['user_id'];
    $r['budget_max']    = (int) $r['budget_max'];
    $r['service_fee']   = (int) $r['service_fee'];
    $r['found_unit_id'] = $r['found_unit_id'] === null ? null : (int) $r['found_unit_id'];
}
unset($r);

json_ok([
    'items'       => $rows,
    'next_cursor' => $hasMore ? end($rows)['id'] : null,
]);
