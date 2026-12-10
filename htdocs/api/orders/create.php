<?php
// POST /orders/create.php
// Body JSON: { "unit_id": 3, "payment_method": "cod"|"rekber", "cod_date": "2026-12-20 14:00", "cod_location": "..." }

require_once __DIR__ . '/../../includes/response.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth_guard.php';
require_once __DIR__ . '/../../includes/transactions.php'; // punya anggota 4: record_transaction()

install_error_handler();
require_method('POST');
$userId = require_login();
$input  = read_json();
$pdo    = db();

// ---------- Ambil input ----------
$unitId        = filter_var($input['unit_id'] ?? null, FILTER_VALIDATE_INT);
$paymentMethod = $input['payment_method'] ?? '';
$codDateRaw    = is_string($input['cod_date'] ?? null) ? trim($input['cod_date']) : '';
$codLocation   = is_string($input['cod_location'] ?? null) ? trim($input['cod_location']) : '';

// ---------- Validasi ----------
$errors = [];

if ($unitId === false || $unitId === null || $unitId < 1) {
    $errors['unit_id'] = 'unit_id tidak valid';
}

if (!in_array($paymentMethod, ['cod', 'rekber'], true)) {
    $errors['payment_method'] = 'Metode pembayaran harus cod atau rekber';
}

$codDate = null;
if ($paymentMethod === 'cod') {
    if ($codDateRaw === '') {
        $errors['cod_date'] = 'Tanggal COD wajib diisi';
    } else {
        $dt = date_create($codDateRaw);
        if ($dt === false) {
            $errors['cod_date'] = 'Format tanggal COD tidak valid';
        } elseif ($dt <= new DateTime('now')) {
            $errors['cod_date'] = 'Tanggal COD harus di masa depan';
        } else {
            $codDate = $dt->format('Y-m-d H:i:s');
        }
    }

    if ($codLocation === '') {
        $errors['cod_location'] = 'Lokasi COD wajib diisi';
    } elseif (mb_strlen($codLocation) > 150) {
        $errors['cod_location'] = 'Lokasi COD maksimal 150 karakter';
    }
}

if ($errors) {
    json_error('VALIDATION', 'Data tidak valid', 422, $errors);
}

// ---------- Proses order (satu transaksi DB) ----------
try {
    $pdo->beginTransaction();

    // Kunci baris unit supaya dua pembeli tidak bisa booking unit yang sama
    $st = $pdo->prepare('SELECT id, price, status FROM units WHERE id = ? FOR UPDATE');
    $st->execute([$unitId]);
    $unit = $st->fetch();

    if (!$unit) {
        $pdo->rollBack();
        json_error('NOT_FOUND', 'Unit tidak ditemukan', 404);
    }
    if ($unit['status'] !== 'ready') {
        $pdo->rollBack();
        json_error('UNIT_UNAVAILABLE', 'Unit sudah tidak tersedia', 409);
    }

    // chk_orders_cod: rekber tidak boleh punya cod_date / cod_location
    $st = $pdo->prepare(
        'INSERT INTO orders (user_id, unit_id, payment_method, cod_date, cod_location)
         VALUES (?, ?, ?, ?, ?)'
    );
    $st->execute([
        $userId,
        $unitId,
        $paymentMethod,
        $paymentMethod === 'cod' ? $codDate : null,
        $paymentMethod === 'cod' ? $codLocation : null,
    ]);
    $orderId = (int) $pdo->lastInsertId();

    $pdo->prepare("UPDATE units SET status = 'booked' WHERE id = ?")->execute([$unitId]);

    // Harga dari database, bukan dari request. Pakai $pdo yang sama supaya ikut transaksi ini.
    // TODO: cocokkan key array dengan record_transaction() punya anggota 4.
    record_transaction($pdo, [
        'user_id'  => $userId,
        'order_id' => $orderId,
        'type'     => 'pembelian',
        'amount'   => $unit['price'],
        'method'   => $paymentMethod,
        'status'   => 'menunggu',
    ]);

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $e; // dicatat dan dijawab 500 oleh install_error_handler()
}

json_ok(['order_id' => $orderId, 'status' => 'menunggu'], 201);
