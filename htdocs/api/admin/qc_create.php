<?php

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth_guard.php';

install_error_handler();
require_method('POST');

$admin_id = require_admin();
$input = read_json();

// Ambil data input
$unit_id = filter_var(
    $input['unit_id'] ?? null,
    FILTER_VALIDATE_INT
);

$label = trim($input['label'] ?? '');
$is_passed = $input['is_passed'] ?? 0;
$note = trim($input['note'] ?? '');

if (
    mb_strlen($label, 'UTF-8') > 120 ||
    mb_strlen($note, 'UTF-8') > 255
) {
    json_error('VALIDATION_ERROR', 'Nama pemeriksaan atau catatan terlalu panjang', 422);
}

// Validasi unit ID
if (!$unit_id || $unit_id <= 0) {
    json_error('INVALID_ID', 'ID gadget tidak valid', 422);
}

// Validasi label
if ($label === '') {
    json_error('INVALID_LABEL', 'Nama pemeriksaan wajib diisi', 422);
}

// Validasi status QC
if (!in_array($is_passed, [0, 1, true, false], true)) {
    json_error('INVALID_STATUS', 'Status QC harus 0 atau 1', 422);
}

$is_passed = (int) $is_passed;

// Hubungkan database
$pdo = db();

// Pastikan gadget tersedia
$check = $pdo->prepare(
    "SELECT id FROM units WHERE id = ?"
);
$check->execute([$unit_id]);

if (!$check->fetch()) {
    json_error('UNIT_NOT_FOUND', 'Gadget tidak ditemukan', 404);
}

// Simpan checklist QC
$stmt = $pdo->prepare("
    INSERT INTO unit_qc_items
    (unit_id, label, is_passed, note)
    VALUES (?, ?, ?, ?)
");

$stmt->execute([
    $unit_id,
    $label,
    $is_passed,
    $note !== '' ? $note : null
]);

json_ok([
    'message' => 'Checklist QC berhasil ditambahkan',
    'qc_id' => (int) $pdo->lastInsertId()
], 201);
