<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth_guard.php';
install_error_handler();
require_method('GET');
$userId = require_login();

$limit = min(max((int) ($_GET['limit'] ?? 20), 1), 50);

$lastId = null;
if (isset($_GET['last_id']) && $_GET['last_id'] !== '') {
    $lastId = filter_var($_GET['last_id'], FILTER_VALIDATE_INT);
    if ($lastId === false || $lastId <= 0) {
        json_error('VALIDATION', 'Input tidak valid', 422, ['last_id' => 'harus angka lebih dari 0']);
    }
}

$sql = 'SELECT id, device_name, storage, color, budget_max, service_fee, status, created_at, updated_at
        FROM device_requests WHERE user_id = ?';
$params = [$userId];
if ($lastId !== null) { $sql .= ' AND id < ?'; $params[] = $lastId; }
$fetch = $limit + 1;
$sql .= " ORDER BY id DESC LIMIT $fetch";  // $fetch sudah int, aman

$st = db()->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll();
$hasMore = count($rows) > $limit;
if ($hasMore) array_pop($rows);

foreach ($rows as &$r) {
    $r['id']          = (int) $r['id'];
    $r['budget_max']  = (int) $r['budget_max'];
    $r['service_fee'] = (int) $r['service_fee'];
}
unset($r);

json_ok([
    'items'        => $rows,
    'next_cursor' => $hasMore ? end($rows)['id'] : null,
]);
