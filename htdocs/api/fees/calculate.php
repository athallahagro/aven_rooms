<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/fees.php';
install_error_handler();
require_method('GET');

$price = filter_var($_GET['price'] ?? null, FILTER_VALIDATE_INT);
if ($price === false || $price === null || $price <= 0 || $price > 999999999999) {
    json_error('VALIDATION', 'price harus angka antara 1 sampai 999999999999', 422, ['price' => 'wajib']);
}

$fee = fee_for_price(db(), $price);
if ($fee === null) {
    error_log("Tarif tidak ditemukan untuk price=$price (cek service_fee_tiers)");
    json_error('INTERNAL', 'Terjadi kesalahan server', 500);
}
json_ok(['price' => $price, 'fee' => $fee]);