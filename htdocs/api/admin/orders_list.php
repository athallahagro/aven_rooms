<?php
// GET /admin/orders_list.php?status=menunggu   (status opsional)
// Daftar semua order untuk halaman admin.

require_once __DIR__ . '/../../includes/response.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth_guard.php';

install_error_handler();
require_method('GET');
require_admin();
$pdo = db();

$status = $_GET['status'] ?? '';
if ($status !== '' && !in_array($status, ['menunggu', 'dikonfirmasi', 'selesai', 'dibatalkan'], true)) {
    json_error('VALIDATION', 'Data tidak valid', 422, ['status' => 'Filter status tidak valid']);
}

$sql = 'SELECT o.id, o.status, o.payment_method, o.cod_date, o.cod_location, o.created_at,
               u.name AS unit_name, u.price AS unit_price,
               b.name AS buyer_name, b.phone AS buyer_phone
        FROM orders o
        JOIN units u ON u.id = o.unit_id
        JOIN users b ON b.id = o.user_id';
$params = [];
if ($status !== '') {
    $sql .= ' WHERE o.status = ?';
    $params[] = $status;
}
$sql .= ' ORDER BY o.created_at DESC LIMIT 200';

$st = $pdo->prepare($sql);
$st->execute($params);

json_ok($st->fetchAll());
