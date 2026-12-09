<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth_guard.php';
install_error_handler();
require_method('GET');
$userId = require_login();

$limit = min(max((int) ($_GET['limit'] ?? 20), 1), 50);
$lastId = filter_var($_GET['last_id'] ?? null, FILTER_VALIDATE_INT);

$sql = 'SELECT id, device_name, storage, color, budget_max, service_fee, status, created_at, updated_at
        FROM device_requests WHERE user_id = ?';
$params = [$userId];
if ($lastId) { $sql .= ' AND id < ?'; $params[] = $lastId; }
$fetch = $limit + 1;
$sql .= " ORDER BY id DESC LIMIT $fetch";  // $fetch sudah int, aman

$st = db()->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll();
$hasMore = count($rows) > $limit;
if ($hasMore) array_pop($rows);

foreach ($rows as &$r) {
    $r['budget_max'] = (int) $r['budget_max'];
    $r['service_fee'] = (int) $r['service_fee'];
}
unset($r);

json_ok([
    'items'        => $rows,
    'next_cursor' => $hasMore ? end($rows)['id'] : null,
]);
