<?php
// GET /orders/mine.php
// Daftar order milik user yang sedang login.

require_once __DIR__ . '/../../includes/response.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth_guard.php';

install_error_handler();
require_method('GET');
$userId = require_login(); // selalu dari sesi, bukan dari parameter
$pdo    = db();

$st = $pdo->prepare(
    'SELECT o.id, o.unit_id, o.payment_method, o.cod_date, o.cod_location,
            o.status, o.created_at,
            u.name AS unit_name, u.price AS unit_price,
            (SELECT p.file_path FROM unit_photos p
              WHERE p.unit_id = u.id ORDER BY p.sort_order LIMIT 1) AS cover
     FROM orders o
     JOIN units u ON u.id = o.unit_id
     WHERE o.user_id = ?
     ORDER BY o.created_at DESC'
);
$st->execute([$userId]);

json_ok($st->fetchAll());
