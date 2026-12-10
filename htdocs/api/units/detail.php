<?php
require_once __DIR__ . '/../../includes/db.php';
install_error_handler();
require_method('GET');

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if ($id === false || $id === null || $id <= 0) {
    json_error('VALIDATION', 'id wajib angka lebih dari 0', 422, ['id' => 'wajib']);
}

$pdo = db();

// status sengaja ikut dikirim: unit booked atau sold masih bisa dibuka,
// frontend tinggal tampilkan "Sudah terjual".
$st = $pdo->prepare(
    'SELECT u.id, u.category_id, u.name, u.storage, u.color, u.price, u.battery_health,
            u.completeness, u.origin, u.network, u.condition_notes, u.status,
            c.name AS category
     FROM units u
     JOIN categories c ON c.id = u.category_id
     WHERE u.id = ?'
);
$st->execute([$id]);
$unit = $st->fetch();
if (!$unit) json_error('UNIT_NOT_FOUND', 'Unit tidak ditemukan', 404);

$st = $pdo->prepare(
    'SELECT file_path, media_type, sort_order
     FROM unit_photos WHERE unit_id = ? ORDER BY sort_order, id'
);
$st->execute([$id]);
$photos = $st->fetchAll();

$st = $pdo->prepare('SELECT label, is_passed, note FROM unit_qc_items WHERE unit_id = ? ORDER BY id');
$st->execute([$id]);
$qc = $st->fetchAll();
foreach ($qc as &$item) $item['is_passed'] = (bool) $item['is_passed'];
unset($item);

$unit['id']             = (int) $unit['id'];
$unit['category_id']    = (int) $unit['category_id'];
$unit['price']          = (int) $unit['price'];
$unit['battery_health'] = $unit['battery_health'] === null ? null : (int) $unit['battery_health'];
$unit['photos']         = $photos;
$unit['qc_items']       = $qc;

json_ok($unit);