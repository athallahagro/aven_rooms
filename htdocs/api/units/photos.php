
<?php

require_once __DIR__ . '/../../includes/db.php';

install_error_handler();
require_method('GET');

// Ambil ID gadget
$unit_id = filter_var(
    $_GET['unit_id'] ?? null,
    FILTER_VALIDATE_INT
);

if (!$unit_id || $unit_id <= 0) {
    json_error('INVALID_ID', 'ID gadget tidak valid', 422);
}

$pdo = db();

// Pastikan gadget tersedia
$check = $pdo->prepare(
    "SELECT id FROM units WHERE id = ?"
);
$check->execute([$unit_id]);

if (!$check->fetch()) {
    json_error('UNIT_NOT_FOUND', 'Gadget tidak ditemukan', 404);
}

// Ambil daftar foto/video
$stmt = $pdo->prepare("
    SELECT id, unit_id, file_path, media_type, sort_order
    FROM unit_photos
    WHERE unit_id = ?
    ORDER BY sort_order ASC, id ASC
");

$stmt->execute([$unit_id]);

$items = $stmt->fetchAll();

json_ok([
    'unit_id' => (int) $unit_id,
    'items' => $items
]);
