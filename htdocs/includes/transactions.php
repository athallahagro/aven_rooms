<?php
// Catatan uang masuk dan keluar. Dipakai lintas endpoint.
// Panggil di dalam beginTransaction() milik pemanggil, jangan di sini.

const TX_SOURCE_COLUMNS = [
    'order'       => 'order_id',
    'consignment' => 'consignment_id',
    'request'     => 'request_id',
];
const TX_TYPES    = ['pembelian', 'biaya_layanan', 'pencairan_titip_jual', 'refund'];
const TX_METHODS  = ['cod', 'rekber', 'transfer'];
const TX_STATUSES = ['menunggu', 'berhasil', 'gagal', 'dikembalikan'];

// Nama kolom diambil dari daftar tetap di atas, bukan dari input, jadi aman disisipkan ke SQL.
function tx_column(string $source): string {
    if (!isset(TX_SOURCE_COLUMNS[$source])) {
        throw new InvalidArgumentException("source transaksi tidak dikenal: $source");
    }
    return TX_SOURCE_COLUMNS[$source];
}

// Buat satu baris transaksi. $t: user_id, source, source_id, type, amount, method, status, note
// status 'berhasil' otomatis mengisi paid_at dengan waktu sekarang. Balik id transaksi.
function record_transaction(PDO $pdo, array $t): int {
    $col    = tx_column($t['source'] ?? '');
    $amount = (int) ($t['amount'] ?? 0);
    $status = $t['status'] ?? 'menunggu';

    if ($amount <= 0)                                    throw new InvalidArgumentException('amount harus lebih dari 0');
    if (!in_array($t['type'] ?? '', TX_TYPES, true))     throw new InvalidArgumentException('type tidak valid');
    if (!in_array($t['method'] ?? '', TX_METHODS, true)) throw new InvalidArgumentException('method tidak valid');
    if (!in_array($status, TX_STATUSES, true))           throw new InvalidArgumentException('status tidak valid');

    $pdo->prepare(
        "INSERT INTO transactions (user_id, $col, type, amount, method, status, paid_at, note)
         VALUES (?, ?, ?, ?, ?, ?, CASE WHEN ? = 'berhasil' THEN NOW() ELSE NULL END, ?)"
    )->execute([
        (int) $t['user_id'], (int) $t['source_id'], $t['type'], $amount,
        $t['method'], $status, $status, $t['note'] ?? null,
    ]);
    return (int) $pdo->lastInsertId();
}

// Cari transaksi yang masih 'menunggu' untuk satu sumber dan jenis. Balik baris, atau null.
function find_open_transaction(PDO $pdo, string $source, int $sourceId, string $type) {
    $col = tx_column($source);
    $st = $pdo->prepare(
        "SELECT id, amount FROM transactions
         WHERE $col = ? AND type = ? AND status = 'menunggu'
         ORDER BY id DESC LIMIT 1 FOR UPDATE"
    );
    $st->execute([$sourceId, $type]);
    return $st->fetch() ?: null;
}

// 'menunggu' jadi 'berhasil'. Balik true kalau memang berubah.
function mark_transaction_paid(PDO $pdo, int $txId): bool {
    $st = $pdo->prepare(
        "UPDATE transactions SET status = 'berhasil', paid_at = NOW()
         WHERE id = ? AND status = 'menunggu'"
    );
    $st->execute([$txId]);
    return $st->rowCount() > 0;
}

// Tandai semua transaksi 'menunggu' jenis tertentu jadi 'gagal' (misal karena dibatalkan).
function close_open_transactions(PDO $pdo, string $source, int $sourceId, string $type, string $note): int {
    $col = tx_column($source);
    $st = $pdo->prepare(
        "UPDATE transactions SET status = 'gagal', note = ?
         WHERE $col = ? AND type = ? AND status = 'menunggu'"
    );
    $st->execute([mb_substr($note, 0, 255), $sourceId, $type]);
    return $st->rowCount();
}