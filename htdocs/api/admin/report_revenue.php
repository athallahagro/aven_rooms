<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth_guard.php';
install_error_handler();
require_method('GET');
require_admin();

$errors = [];

$fromRaw = isset($_GET['from']) ? trim((string) $_GET['from']) : '';
$toRaw   = isset($_GET['to']) ? trim((string) $_GET['to']) : '';

$from = null;
if ($fromRaw !== '') {
    $dtFrom = DateTime::createFromFormat('Y-m-d', $fromRaw);
    if (!$dtFrom || $dtFrom->format('Y-m-d') !== $fromRaw) {
        $errors['from'] = 'Format tanggal harus YYYY-MM-DD';
    } else {
        $from = $fromRaw;
    }
}

$to = null;
if ($toRaw !== '') {
    $dtTo = DateTime::createFromFormat('Y-m-d', $toRaw);
    if (!$dtTo || $dtTo->format('Y-m-d') !== $toRaw) {
        $errors['to'] = 'Format tanggal harus YYYY-MM-DD';
    } else {
        $to = $toRaw;
    }
}

if ($from !== null && $to !== null && $from > $to) {
    $errors['to'] = 'Tanggal akhir tidak boleh sebelum tanggal mulai';
}

if ($errors) {
    json_error('VALIDATION', 'Input tidak valid', 422, $errors);
}

$pdo = db();

$paidWhere  = '';
$paidParams = [];
if ($from !== null) {
    $paidWhere   .= ' AND paid_at >= ?';
    $paidParams[] = $from . ' 00:00:00';
}
if ($to !== null) {
    $paidWhere   .= ' AND paid_at <= ?';
    $paidParams[] = $to . ' 23:59:59';
}

// 1. Ringkasan pendapatan berhasil & transaksi keluar/refund
$st = $pdo->prepare(
    "SELECT
        COALESCE(SUM(CASE WHEN type IN ('pembelian', 'biaya_layanan') THEN amount ELSE 0 END), 0) AS total_revenue,
        COALESCE(SUM(CASE WHEN type = 'pembelian' THEN amount ELSE 0 END), 0) AS pembelian_revenue,
        COALESCE(SUM(CASE WHEN type = 'biaya_layanan' THEN amount ELSE 0 END), 0) AS biaya_layanan_revenue,
        COALESCE(SUM(CASE WHEN type IN ('pembelian', 'biaya_layanan') THEN 1 ELSE 0 END), 0) AS total_transactions,
        COALESCE(SUM(CASE WHEN type = 'refund' THEN amount ELSE 0 END), 0) AS total_refund,
        COALESCE(SUM(CASE WHEN type = 'pencairan_titip_jual' THEN amount ELSE 0 END), 0) AS total_payout
     FROM transactions
     WHERE status = 'berhasil' $paidWhere"
);
$st->execute($paidParams);
$paidSummary = $st->fetch() ?: [];

// Transaksi yang masih menunggu pembayaran (tidak terikat paid_at)
$st = $pdo->query(
    "SELECT COALESCE(SUM(amount), 0) AS pending_amount,
            COUNT(*) AS pending_count
     FROM transactions
     WHERE status = 'menunggu' AND type IN ('pembelian', 'biaya_layanan')"
);
$pendingSummary = $st->fetch() ?: [];

$summary = [
    'total_revenue'         => (int) ($paidSummary['total_revenue'] ?? 0),
    'pembelian_revenue'     => (int) ($paidSummary['pembelian_revenue'] ?? 0),
    'biaya_layanan_revenue' => (int) ($paidSummary['biaya_layanan_revenue'] ?? 0),
    'total_transactions'    => (int) ($paidSummary['total_transactions'] ?? 0),
    'total_refund'          => (int) ($paidSummary['total_refund'] ?? 0),
    'total_payout'          => (int) ($paidSummary['total_payout'] ?? 0),
    'pending_amount'        => (int) ($pendingSummary['pending_amount'] ?? 0),
    'pending_count'         => (int) ($pendingSummary['pending_count'] ?? 0),
];

// 2. Pendapatan per bulan
$st = $pdo->prepare(
    "SELECT DATE_FORMAT(paid_at, '%Y-%m') AS bulan,
            COALESCE(SUM(amount), 0) AS total,
            COALESCE(SUM(CASE WHEN type = 'pembelian' THEN amount ELSE 0 END), 0) AS pembelian,
            COALESCE(SUM(CASE WHEN type = 'biaya_layanan' THEN amount ELSE 0 END), 0) AS biaya_layanan,
            COUNT(*) AS transaksi_count
     FROM transactions
     WHERE status = 'berhasil'
       AND type IN ('pembelian', 'biaya_layanan')
       AND paid_at IS NOT NULL $paidWhere
     GROUP BY bulan
     ORDER BY bulan DESC"
);
$st->execute($paidParams);
$monthly = $st->fetchAll();
foreach ($monthly as &$row) {
    $row['total']           = (int) $row['total'];
    $row['pembelian']       = (int) $row['pembelian'];
    $row['biaya_layanan']   = (int) $row['biaya_layanan'];
    $row['transaksi_count'] = (int) $row['transaksi_count'];
}
unset($row);

// 3. Ringkasan per metode pembayaran
$st = $pdo->prepare(
    "SELECT method,
            COALESCE(SUM(amount), 0) AS total,
            COUNT(*) AS transaksi_count
     FROM transactions
     WHERE status = 'berhasil'
       AND type IN ('pembelian', 'biaya_layanan') $paidWhere
     GROUP BY method
     ORDER BY total DESC"
);
$st->execute($paidParams);
$byMethod = $st->fetchAll();
foreach ($byMethod as &$row) {
    $row['total']           = (int) $row['total'];
    $row['transaksi_count'] = (int) $row['transaksi_count'];
}
unset($row);

// 4. 50 transaksi terbaru (filter berdasarkan tanggal bayar atau dibuat jika belum dibayar)
$recentWhere  = 'WHERE 1=1';
$recentParams = [];
if ($from !== null) {
    $recentWhere   .= ' AND COALESCE(t.paid_at, t.created_at) >= ?';
    $recentParams[] = $from . ' 00:00:00';
}
if ($to !== null) {
    $recentWhere   .= ' AND COALESCE(t.paid_at, t.created_at) <= ?';
    $recentParams[] = $to . ' 23:59:59';
}

$st = $pdo->prepare(
    "SELECT t.id, u.name AS customer_name, t.type, t.amount, t.method, t.status, t.paid_at, t.note, t.created_at
     FROM transactions t
     JOIN users u ON u.id = t.user_id
     $recentWhere
     ORDER BY t.id DESC
     LIMIT 50"
);
$st->execute($recentParams);
$recent = $st->fetchAll();
foreach ($recent as &$row) {
    $row['id']     = (int) $row['id'];
    $row['amount'] = (int) $row['amount'];
}
unset($row);

json_ok([
    'summary'             => $summary,
    'monthly'             => $monthly,
    'by_method'           => $byMethod,
    'recent_transactions' => $recent,
]);
