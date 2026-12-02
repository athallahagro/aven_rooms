<?php
// Cari tarif layanan dari harga. Int, kalo tarif ga ada jadi null.
function fee_for_price(PDO $pdo, int $price) {
    $st = $pdo->prepare(
        'SELECT fee FROM service_fee_tiers
        WHERE ? BETWEEN min_price AND COALESCE(max_price, 999999999999) LIMIT 1'
    );
    $st->execute([$price]);
    $fee = $st->fetchColumn();
    return $fee === false ? null : (int) $fee;
}