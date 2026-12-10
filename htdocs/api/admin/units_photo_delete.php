<?php

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth_guard.php';

install_error_handler();
require_method('DELETE');

require_admin();
$input = read_json();

$id = filter_var(
    $input['id'] ?? null,
    FILTER_VALIDATE_INT
);

if (!$id || $id <= 0) {
    json_error('INVALID_ID', 'ID foto tidak valid', 422);
}

$pdo = db();

// Cari data foto
$stmt = $pdo->prepare("
    SELECT id, file_path
    FROM unit_photos
    WHERE id = ?
");

$stmt->execute([$id]);
$photo = $stmt->fetch();

if (!$photo) {
    json_error('PHOTO_NOT_FOUND', 'Foto tidak ditemukan', 404);
}

$filename = basename($photo['file_path']);

if (!preg_match('/\A[a-f0-9]{32}\.(jpg|png|webp|mp4|webm)\z/i', $filename)) {
    json_error('INVALID_FILE_PATH', 'Path media tidak valid', 500);
}

// Hapus data dari database
$stmt = $pdo->prepare(
    "DELETE FROM unit_photos WHERE id = ?"
);

$stmt->execute([$id]);

// Hapus file dari folder uploads
$file_path = __DIR__ . '/../../uploads/units/' . $filename;

if (is_file($file_path)) {
    unlink($file_path);
}

json_ok([
    'message' => 'Foto berhasil dihapus',
    'photo_id' => (int) $id
]);
