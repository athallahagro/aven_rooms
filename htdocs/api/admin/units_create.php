<?php

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth_guard.php';

install_error_handler();

// Hanya menerima POST
require_method('POST');

// Hanya admin yang boleh menambahkan gadget
$admin_id = require_admin();

// Membaca input JSON
$input = read_json();

// Validasi input wajib
$category_id = filter_var(
    $input['category_id'] ?? null,
    FILTER_VALIDATE_INT
);

$name = trim($input['name'] ?? '');
$price = $input['price'] ?? null;

if (mb_strlen($name, 'UTF-8') > 120) {
    json_error('INVALID_NAME', 'Nama gadget maksimal 120 karakter', 422);
}

if (!$category_id || $category_id <= 0) {
    json_error('INVALID_CATEGORY', 'Kategori tidak valid', 422);
}

if ($name === '') {
    json_error('INVALID_NAME', 'Nama gadget wajib diisi', 422);
}

if (!is_numeric($price) || $price <= 0) {
    json_error('INVALID_PRICE', 'Harga tidak valid', 422);
}

// Data opsional
$storage = $input['storage'] ?? null;
$color = $input['color'] ?? null;
$battery_health = ($input['battery_health'] ?? null) === '' ? null : ($input['battery_health'] ?? null);
$completeness = $input['completeness'] ?? null;
$origin = $input['origin'] ?? null;
$network = $input['network'] ?? null;
$condition_notes = $input['condition_notes'] ?? null;

$status = $input['status'] ?? 'ready';

// Validasi battery health
if ($battery_health !== null) {
    if (
        filter_var($battery_health, FILTER_VALIDATE_INT) === false ||
        $battery_health < 0 ||
        $battery_health > 100
    ) {
        json_error('INVALID_BATTERY', 'Battery health harus 0-100', 422);
    }
}

// Validasi status gadget
$allowed_status = ['ready', 'booked', 'sold'];

if (!in_array($status, $allowed_status, true)) {
    json_error('INVALID_STATUS', 'Status gadget tidak valid', 422);
}

// Simpan ke database
$pdo = db();

// Pastikan kategori tersedia
$check = $pdo->prepare(
    "SELECT id FROM categories WHERE id = ?"
);
$check->execute([$category_id]);

if (!$check->fetch()) {
    json_error('CATEGORY_NOT_FOUND', 'Kategori tidak ditemukan', 404);
}

// Insert gadget
$sql = "INSERT INTO units (
    category_id,
    name,
    storage,
    color,
    price,
    battery_health,
    completeness,
    origin,
    network,
    condition_notes,
    status,
    created_by
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    $category_id,
    $name,
    $storage,
    $color,
    $price,
    $battery_health,
    $completeness,
    $origin,
    $network,
    $condition_notes,
    $status,
    $admin_id
]);

// Respons berhasil
json_ok([
    'message' => 'Gadget berhasil ditambahkan',
    'unit_id' => (int) $pdo->lastInsertId()
], 201);
