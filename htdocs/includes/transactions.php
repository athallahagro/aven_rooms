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

// Buat satu baris transaksi. $t: user_id, source+source_id (atau order_id/consignment_id/request_id),
// type, amount, method, status, note.
// status 'berhasil' otomatis mengisi paid_at dengan waktu sekarang. Balik id transaksi.
function resolve_transaction_source(array $t): array {
    if (isset($t['source']) && $t['source'] !== '') {
        $col      = tx_column((string) $t['source']);
        $sourceId = filter_var($t['source_id'] ?? null, FILTER_VALIDATE_INT);
        if ($sourceId === false || $sourceId <= 0) {
            throw new InvalidArgumentException('source_id harus lebih dari 0');
        }
        return [$col, (int) $sourceId];
    }

    // Fallback untuk pemanggil yang mengirim kolom sumber langsung (mis. order_id)
    $found = [];
    foreach (TX_SOURCE_COLUMNS as $col) {
        if (isset($t[$col]) && $t[$col] !== '') {
            $id = filter_var($t[$col], FILTER_VALIDATE_INT);
            if ($id === false || $id <= 0) {
                throw new InvalidArgumentException("$col harus lebih dari 0");
            }
            $found[] = [$col, (int) $id];
        }
    }

    if (count($found) !== 1) {
        throw new InvalidArgumentException('Transaksi harus memiliki tepat satu sumber');
    }

    return $found[0];
}

function record_transaction(PDO $pdo, array $t): int {
    [$col, $sourceId] = resolve_transaction_source($t);
    $userId = filter_var($t['user_id'] ?? null, FILTER_VALIDATE_INT);
    $amount = filter_var($t['amount'] ?? null, FILTER_VALIDATE_INT);
    $status = $t['status'] ?? 'menunggu';

    if ($userId === false || $userId <= 0)                throw new InvalidArgumentException('user_id harus lebih dari 0');
    if ($amount === false || $amount <= 0)                throw new InvalidArgumentException('amount harus lebih dari 0');
    if (!in_array($t['type'] ?? '', TX_TYPES, true))     throw new InvalidArgumentException('type tidak valid');
    if (!in_array($t['method'] ?? '', TX_METHODS, true)) throw new InvalidArgumentException('method tidak valid');
    if (!in_array($status, TX_STATUSES, true))           throw new InvalidArgumentException('status tidak valid');

    $pdo->prepare(
        "INSERT INTO transactions (user_id, $col, type, amount, method, status, paid_at, note)
         VALUES (?, ?, ?, ?, ?, ?, CASE WHEN ? = 'berhasil' THEN NOW() ELSE NULL END, ?)"
    )->execute([
        (int) $userId, $sourceId, $t['type'], (int) $amount,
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