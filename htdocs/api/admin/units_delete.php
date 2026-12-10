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

$stmt = $pdo->prepare(
    "SELECT id FROM orders WHERE unit_id = ? LIMIT 1"
);
$stmt->execute([$id]);

if ($stmt->fetch()) {
    json_error(
        'UNIT_HAS_ORDERS',
        'Gadget tidak dapat dihapus karena sudah memiliki transaksi',
        409
    );
}

$stmt = $pdo->prepare(
    "SELECT file_path FROM unit_photos WHERE unit_id = ?"
);
$stmt->execute([$id]);
$photo_paths = $stmt->fetchAll(PDO::FETCH_COLUMN);

$stmt = $pdo->prepare("DELETE FROM units WHERE id = ?");
$stmt->execute([$id]);


foreach ($photo_paths as $photo_path) {
    $filename = basename($photo_path);

    if (!preg_match('/\A[a-f0-9]{32}\.(jpg|png|webp|mp4|webm)\z/i', $filename)) {
        continue;
    }

    $full_path = __DIR__ . '/../../uploads/units/' . $filename;

    if (is_file($full_path) && !unlink($full_path)) {
        error_log('Gagal menghapus foto unit: ' . $filename);
    }
}

json_ok([
    'message' => 'Gadget berhasil dihapus',
    'unit_id' => (int) $id
]);
