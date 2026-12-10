<?php

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth_guard.php';

install_error_handler();
require_method('PUT');

require_admin();
$input = read_json();

// Ambil ID checklist
$id = filter_var(
    $input['id'] ?? null,
    FILTER_VALIDATE_INT
);

if (!$id || $id <= 0) {
    json_error('INVALID_ID', 'ID checklist tidak valid', 422);
}

// Ambil data perubahan
$label = trim($input['label'] ?? '');
$is_passed = $input['is_passed'] ?? null;
$note = trim($input['note'] ?? '');

if (
    mb_strlen($label, 'UTF-8') > 120 ||
    mb_strlen($note, 'UTF-8') > 255
) {
    json_error('VALIDATION_ERROR', 'Nama pemeriksaan atau catatan terlalu panjang', 422);
}

if ($label === '') {
    json_error('INVALID_LABEL', 'Nama pemeriksaan wajib diisi', 422);
}

if (!in_array($is_passed, [0, 1, true, false], true)) {
    json_error('INVALID_STATUS', 'Status QC harus 0 atau 1', 422);
}

$is_passed = (int) $is_passed;

$pdo = db();

// Pastikan checklist tersedia
$check = $pdo->prepare(
    "SELECT id FROM unit_qc_items WHERE id = ?"
);
$check->execute([$id]);

if (!$check->fetch()) {
    json_error('QC_NOT_FOUND', 'Checklist QC tidak ditemukan', 404);
}

// Update checklist
$stmt = $pdo->prepare("
    UPDATE unit_qc_items
    SET label = ?, is_passed = ?, note = ?
    WHERE id = ?
");

$stmt->execute([
    $label,
    $is_passed,
    $note !== '' ? $note : null,
    $id
]);

json_ok([
    'message' => 'Checklist QC berhasil diperbarui',
    'qc_id' => (int) $id
]);
