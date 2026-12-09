
<?php

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth_guard.php';

install_error_handler();
require_method('GET');

$user_id = require_login();

$pdo = db();

$stmt = $pdo->prepare("
    SELECT id, name, email, phone, role
    FROM users
    WHERE id = ?
    LIMIT 1
");

$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    json_error('USER_NOT_FOUND', 'Data pengguna tidak ditemukan', 404);
}

json_ok([
    'user' => $user
]);
