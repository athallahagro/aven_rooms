
<?php

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth_guard.php';

install_error_handler();
require_method('DELETE');

$admin_id = require_admin();
$input = read_json();

$id = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    json_error('INVALID_ID', 'ID gadget tidak valid', 422);
}

$pdo = db();

$stmt = $pdo->prepare("SELECT id FROM units WHERE id = ?");
$stmt->execute([$id]);

if (!$stmt->fetch()) {
    json_error('UNIT_NOT_FOUND', 'Gadget tidak ditemukan', 404);
}

$stmt = $pdo->prepare("DELETE FROM units WHERE id = ?");
$stmt->execute([$id]);

json_ok([
    'message' => 'Gadget berhasil dihapus',
    'unit_id' => (int) $id
]);
