<?php
require_once __DIR__ . '/../../includes/db.php';
install_error_handler();
require_method('GET');

// --- validasi query string ---
$errors = [];

$categoryId = null;
if (isset($_GET['category_id']) && $_GET['category_id'] !== '') {
    $categoryId = filter_var($_GET['category_id'], FILTER_VALIDATE_INT);
    if ($categoryId === false || $categoryId <= 0) $errors['category_id'] = 'harus angka lebih dari 0';
}

$lastId = null;
if (isset($_GET['last_id']) && $_GET['last_id'] !== '') {
    $lastId = filter_var($_GET['last_id'], FILTER_VALIDATE_INT);
    if ($lastId === false || $lastId <= 0) $errors['last_id'] = 'harus angka lebih dari 0';
}

$q = trim((string) ($_GET['q'] ?? ''));
if (mb_strlen($q) > 50) $errors['q'] = 'maksimal 50 huruf';

if ($errors) json_error('VALIDATION', 'Input tidak valid', 422, $errors);

$limit = min(max((int) ($_GET['limit'] ?? 20), 1), 50);

// --- query: hanya unit ready, paging pakai id (keyset) ---
$sql = "SELECT u.id, u.name, u.storage, u.color, u.price, u.battery_health,
               u.completeness, u.origin, u.network,
               c.name AS category,
               (SELECT p.file_path FROM unit_photos p
                 WHERE p.unit_id = u.id ORDER BY p.sort_order, p.id LIMIT 1) AS cover
        FROM units u
        JOIN categories c ON c.id = u.category_id
        WHERE u.status = 'ready'";
$params = [];

if ($categoryId !== null) { $sql .= ' AND u.category_id = ?'; $params[] = $categoryId; }
if ($lastId !== null)     { $sql .= ' AND u.id < ?';          $params[] = $lastId; }
if ($q !== '') {
    // % dan _ dari user di-escape. Tabel kecil, jadi LIKE '%...%' masih aman.
    $sql .= ' AND u.name LIKE ?';
    $params[] = '%' . addcslashes($q, '%_\\') . '%';
}

$fetch = $limit + 1;   // ambil 1 lebih buat tahu masih ada halaman berikutnya
$sql .= " ORDER BY u.id DESC LIMIT $fetch";   // $fetch sudah int, aman

$st = db()->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll();

$hasMore = count($rows) > $limit;
if ($hasMore) array_pop($rows);

foreach ($rows as &$r) {
    $r['id']             = (int) $r['id'];
    $r['price']          = (int) $r['price'];
    $r['battery_health'] = $r['battery_health'] === null ? null : (int) $r['battery_health'];
}
unset($r);

json_ok([
    'items'       => $rows,
    'next_cursor' => $hasMore ? end($rows)['id'] : null,
]);