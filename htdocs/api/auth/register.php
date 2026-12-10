<?php

require_once __DIR__ . '/../../includes/db.php';

install_error_handler();
require_method('POST');

$input = read_json();

$name = trim($input['name'] ?? '');
$email = strtolower(trim($input['email'] ?? ''));
$phone = trim($input['phone'] ?? '');
$password = $input['password'] ?? '';

if ($name === '' || $email === '' || $password === '') {
    json_error('VALIDATION_ERROR', 'Nama, email, dan password wajib diisi', 422);
}

if (
    mb_strlen($name, 'UTF-8') > 100 ||
    mb_strlen($email, 'UTF-8') > 150 ||
    mb_strlen($phone, 'UTF-8') > 20
) {
    json_error('VALIDATION_ERROR', 'Nama, email, atau nomor telepon terlalu panjang', 422);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_error('INVALID_EMAIL', 'Format email tidak valid', 422);
}

if (strlen($password) < 8) {
    json_error('WEAK_PASSWORD', 'Password minimal 8 karakter', 422);
}

$pdo = db();

$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$email]);

if ($stmt->fetch()) {
    json_error('EMAIL_EXISTS', 'Email sudah terdaftar', 409);
}

$password_hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $pdo->prepare("
    INSERT INTO users (name, email, phone, password_hash, role)
    VALUES (?, ?, ?, ?, 'customer')
");

$stmt->execute([
    $name,
    $email,
    $phone !== '' ? $phone : null,
    $password_hash
]);

json_ok([
    'message' => 'Registrasi berhasil',
    'user_id' => (int) $pdo->lastInsertId()
], 201);
