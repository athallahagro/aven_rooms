-- Aturan tambahan untuk error handling kesalahan data. Jalankan setelah 001_schema.sql --
USE aven_rooms;

ALTER TABLE units           ADD CONSTRAINT chk_units_price  CHECK (price > 0);
ALTER TABLE consignments    ADD CONSTRAINT chk_consign_net  CHECK (net_price > 0);
ALTER TABLE device_requests ADD CONSTRAINT chk_req_budget   CHECK (budget_max > 0);
ALTER TABLE transactions    ADD CONSTRAINT chk_tx_amount    CHECK (amount > 0);

-- COD wajib ada tanggalnya; rekber tidak boleh punya data COD --
ALTER TABLE orders ADD CONSTRAINT chk_orders_cod CHECK (
    (payment_method = 'cod' AND cod_date IS NOT NULL)
    OR (payment_method = 'rekber' AND cod_date IS NULL AND cod_location IS NULL)
);