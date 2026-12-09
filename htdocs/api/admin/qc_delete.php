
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
    json_error('INVALID_ID', 'ID checklist tidak valid', 422);
}

$pdo = db();

// Pastikan checklist tersedia
$check = $pdo->prepare(
    "SELECT id FROM unit_qc_items WHERE id = ?"
);
$check->execute([$id]);

if (!$check->fetch()) {
    json_error('QC_NOT_FOUND', 'Checklist QC tidak ditemukan', 404);
}

// Hapus checklist
$stmt = $pdo->prepare(
    "DELETE FROM unit_qc_items WHERE id = ?"
);
$stmt->execute([$id]);

json_ok([
    'message' => 'Checklist QC berhasil dihapus',
    'qc_id' => (int) $id
]);
