<?php
// GET /consignments/mine.php
// Daftar titip jual milik user yang sedang login.

require_once __DIR__ . '/../../includes/response.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth_guard.php';

install_error_handler();
require_method('GET');
$userId = require_login(); // selalu dari sesi, bukan dari parameter
$pdo    = db();

$st = $pdo->prepare(
    'SELECT id, device_name, storage, condition_desc, net_price, service_fee, status, created_at
     FROM consignments
     WHERE user_id = ?
     ORDER BY created_at DESC'
);
$st->execute([$userId]);

json_ok($st->fetchAll());
