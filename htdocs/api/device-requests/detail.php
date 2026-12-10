<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth_guard.php';
install_error_handler();
require_method('GET');
$userId = require_login();

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id <= 0) json_error('VALIDATION', 'ID wajib angka', 422, ['id' => 'wajib']);

$pdo = db();

// AND user_id 
$st = $pdo->prepare(
    'SELECT id, device_name, storage, color, origin_pref, budget_max, criteria,
            service_fee, status, found_unit_id, created_at, updated_at
     FROM device_requests WHERE id = ? AND user_id = ?'
);
$st->execute([$id, $userId]);
$req = $st->fetch();
if (!$req) json_error('REQUEST_NOT_FOUND', 'Request tidak ditemukan', 404);

$st = $pdo->prepare(
    'SELECT status, note, created_at FROM request_status_logs
     WHERE request_id = ? ORDER BY created_at, id'
);
$st->execute([$id]);

$req['id']            = (int) $req['id'];
$req['budget_max']    = (int) $req['budget_max'];
$req['service_fee']   = (int) $req['service_fee'];
$req['found_unit_id'] = $req['found_unit_id'] === null ? null : (int) $req['found_unit_id'];
$req['timeline']      = $st->fetchAll();

json_ok($req);