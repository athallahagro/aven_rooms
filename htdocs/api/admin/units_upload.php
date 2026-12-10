<?php

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth_guard.php';

install_error_handler();
require_method('POST');

require_admin();

// Ambil data dari form
$unit_id = filter_var(
    $_POST['unit_id'] ?? null,
    FILTER_VALIDATE_INT
);

$sort_order = filter_var(
    $_POST['sort_order'] ?? 0,
    FILTER_VALIDATE_INT
);

if (!$unit_id || $unit_id <= 0) {
    json_error('INVALID_ID', 'ID gadget tidak valid', 422);
}

if ($sort_order === false || $sort_order < 0 || $sort_order > 255) {
    json_error('INVALID_SORT_ORDER', 'Urutan media tidak valid', 422);
}

// Pastikan file dikirim
if (!isset($_FILES['file'])) {
    json_error('FILE_REQUIRED', 'File wajib diunggah', 422);
}

$file = $_FILES['file'];

if ($file['error'] !== UPLOAD_ERR_OK) {
    json_error('UPLOAD_FAILED', 'Gagal mengunggah file', 422);
}

// Maksimal ukuran file 20 MB
if ($file['size'] > 20 * 1024 * 1024) {
    json_error('FILE_TOO_LARGE', 'Ukuran file maksimal 20 MB', 422);
}

// Validasi tipe file berdasarkan MIME
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($file['tmp_name']);

$allowed_types = [
    'image/jpeg' => ['jpg', 'photo'],
    'image/png'  => ['png', 'photo'],
    'image/webp' => ['webp', 'photo'],
    'video/mp4'  => ['mp4', 'video'],
    'video/webm' => ['webm', 'video']
];

if (!isset($allowed_types[$mime])) {
    json_error('INVALID_FILE_TYPE', 'Format file tidak didukung', 422);
}

[$extension, $media_type] = $allowed_types[$mime];

$pdo = db();

// Pastikan gadget tersedia
$check = $pdo->prepare(
    "SELECT id FROM units WHERE id = ?"
);
$check->execute([$unit_id]);

if (!$check->fetch()) {
    json_error('UNIT_NOT_FOUND', 'Gadget tidak ditemukan', 404);
}

// Buat nama file acak
$filename = bin2hex(random_bytes(16)) . '.' . $extension;

// Lokasi penyimpanan
$upload_dir = __DIR__ . '/../../uploads/units/';

if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

$destination = $upload_dir . $filename;

if (!move_uploaded_file($file['tmp_name'], $destination)) {
    json_error('UPLOAD_FAILED', 'File gagal disimpan', 500);
}

// Simpan informasi file ke database
$file_path = 'uploads/units/' . $filename;

try {
    $stmt = $pdo->prepare("
        INSERT INTO unit_photos
        (unit_id, file_path, media_type, sort_order)
        VALUES (?, ?, ?, ?)
    ");

    $stmt->execute([
        $unit_id,
        $file_path,
        $media_type,
        $sort_order
    ]);
} catch (Throwable $e) {
    // Hapus file jika penyimpanan database gagal
    if (file_exists($destination)) {
        unlink($destination);
    }

    throw $e;
}

json_ok([
    'message' => 'File berhasil diunggah',
    'photo_id' => (int) $pdo->lastInsertId(),
    'file_path' => $file_path,
    'media_type' => $media_type
], 201);
