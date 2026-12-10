<?php
// POST /admin/orders_update.php
// Body JSON: { "order_id": 1, "status": "dikonfirmasi"|"selesai"|"dibatalkan" }

require_once __DIR__ . '/../../includes/response.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth_guard.php';

install_error_handler();
require_method('POST');
require_admin();
$input = read_json();
$pdo   = db();

$orderId   = filter_var($input['order_id'] ?? null, FILTER_VALIDATE_INT);
$newStatus = $input['status'] ?? '';

if ($orderId === false || $orderId === null || $orderId < 1) {
    json_error('VALIDATION', 'Data tidak valid', 422, ['order_id' => 'order_id tidak valid']);
}
if (!in_array($newStatus, ['dikonfirmasi', 'selesai', 'dibatalkan'], true)) {
    json_error('VALIDATION', 'Data tidak valid', 422, [
        'status' => 'Status harus dikonfirmasi, selesai, atau dibatalkan',
    ]);
}

// Alur status yang diperbolehkan
$allowed = [
    'menunggu'     => ['dikonfirmasi', 'dibatalkan'],
    'dikonfirmasi' => ['selesai', 'dibatalkan'],
    'selesai'      => [],
    'dibatalkan'   => [],
];

try {
    $pdo->beginTransaction();

    $st = $pdo->prepare('SELECT id, unit_id, status FROM orders WHERE id = ? FOR UPDATE');
    $st->execute([$orderId]);
    $order = $st->fetch();

    if (!$order) {
        $pdo->rollBack();
        json_error('NOT_FOUND', 'Order tidak ditemukan', 404);
    }
    if (!in_array($newStatus, $allowed[$order['status']], true)) {
        $pdo->rollBack();
        json_error(
            'INVALID_TRANSITION',
            "Status {$order['status']} tidak bisa diubah ke $newStatus",
            409
        );
    }

    $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$newStatus, $orderId]);

    if ($newStatus === 'selesai') {
        // Unit terjual, pembayaran berhasil
        $pdo->prepare("UPDATE units SET status = 'sold' WHERE id = ?")->execute([$order['unit_id']]);
        $pdo->prepare(
            "UPDATE transactions SET status = 'berhasil', paid_at = NOW()
             WHERE order_id = ? AND type = 'pembelian' AND status = 'menunggu'"
        )->execute([$orderId]);
    } elseif ($newStatus === 'dibatalkan') {
        // Unit dibuka lagi, pembayaran gagal
        $pdo->prepare("UPDATE units SET status = 'ready' WHERE id = ?")->execute([$order['unit_id']]);
        $pdo->prepare(
            "UPDATE transactions SET status = 'gagal'
             WHERE order_id = ? AND type = 'pembelian' AND status = 'menunggu'"
        )->execute([$orderId]);
    }
    // dikonfirmasi: hanya status order yang berubah

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $e;
}

json_ok(['order_id' => $orderId, 'status' => $newStatus]);
