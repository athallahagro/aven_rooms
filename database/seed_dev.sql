-- ============================================================
-- seed_dev.sql: data contoh buat DEV LOKAL. Jangan dipakai di produksi.
-- Jalankan SETELAH 001_schema.sql dan 002_hardening.sql.
-- Aman dijalankan ulang: tabel data dikosongkan dulu.
-- categories dan service_fee_tiers TIDAK disentuh (datanya dari 001).
--
-- Akun contoh:
--   admin@avenrooms.test  / admin123  (admin)
--   budi@example.com      / user123   (customer)
--   sari@example.com      / user123   (customer)
-- ============================================================

USE aven_rooms;

DELETE FROM transactions;
DELETE FROM request_status_logs;
DELETE FROM device_requests;
DELETE FROM consignments;
DELETE FROM orders;
DELETE FROM unit_qc_items;
DELETE FROM unit_photos;
DELETE FROM units;
DELETE FROM users;

-- reset nomor id otomatis (tabel lain id-nya sudah ditulis manual di INSERT)
ALTER TABLE transactions        AUTO_INCREMENT = 1;
ALTER TABLE request_status_logs AUTO_INCREMENT = 1;
ALTER TABLE unit_qc_items       AUTO_INCREMENT = 1;
ALTER TABLE unit_photos         AUTO_INCREMENT = 1;

-- ---------- Users ----------
INSERT INTO users (id, name, email, phone, password_hash, role) VALUES
(1, 'Admin Aven',  'admin@avenrooms.test', '081200000001', '$2b$10$EYpoXn72h8Vtdsv4XF.9NOnxaRfm1SvBtqGNpzIhgzwgRZvv3H14i', 'admin'),
(2, 'Budi Santoso','budi@example.com',     '081200000002', '$2b$10$AAW4EWhPd1/EZLePHgeixewOMoIxpornLjL7EkU5qA4RILHhI0oVS', 'customer'),
(3, 'Sari Wulandari','sari@example.com',   '081200000003', '$2b$10$AAW4EWhPd1/EZLePHgeixewOMoIxpornLjL7EkU5qA4RILHhI0oVS', 'customer');

-- ---------- Units ----------
-- category_id: 1 iPhone, 2 iPad, 3 MacBook, 4 Android, 5 Laptop (urutan dari 001)
INSERT INTO units
(id, category_id, name, storage, color, price, battery_health, completeness, origin, network, condition_notes, status, created_by) VALUES
(1, 1, 'iPhone 13',            '128GB',  'Midnight',      7200000,  88,   'Fullset',   'Eks iBox', 'All operator', 'Goresan halus di frame samping, layar mulus.', 'ready',  1),
(2, 1, 'iPhone 11',            '64GB',   'Hitam',         3900000,  82,   'Unit saja', 'Inter',    'All operator', 'Bekas pemakaian normal, ada lecet tipis di bodi belakang.', 'ready', 1),
(3, 1, 'iPhone 14 Pro',        '256GB',  'Deep Purple',  14500000,  91,   'Fullset',   'Eks iBox', 'All operator', 'Mulus, tanpa minus.', 'booked', 1),
(4, 1, 'iPhone 12',            '128GB',  'Biru',          5800000,  85,   'Fullset',   'Eks iBox', 'All operator', 'Mulus, baterai servis tidak pernah.', 'sold',   1),
(5, 2, 'iPad Air 5',           '64GB',   'Starlight',     7900000,  92,   'Fullset',   'Eks iBox', 'WiFi only',    'Layar mulus, ada bekas pakai tipis di sudut.', 'ready', 1),
(6, 2, 'iPad 9',               '64GB',   'Space Gray',    3600000,  NULL, 'Unit saja', 'Inter',    'WiFi only',    'Lecet halus di bagian belakang.', 'ready', 1),
(7, 3, 'MacBook Air M1',       '256GB',  'Silver',        9800000,  89,   'Fullset',   'Eks iBox', 'WiFi only',    'Cycle count rendah, keyboard normal.', 'ready', 1),
(8, 4, 'Samsung Galaxy S22',   '128GB',  'Phantom Black', 5200000,  87,   'Unit saja', 'Inter',    'All operator', 'Layar ada burn-in samar di pojok kiri bawah.', 'ready', 1),
(9, 4, 'Xiaomi 13T',           '256GB',  'Biru',          4300000,  90,   'Fullset',   'Inter',    'All operator', 'Mulus.', 'ready', 1),
(10,5, 'ThinkPad T14 Gen 2',   '512GB SSD','Hitam',       8500000,  NULL, 'Unit saja', 'Inter',    'WiFi only',    'Keyboard bagus, ada goresan tipis di cover atas.', 'ready', 1),
(11,1, 'iPhone 8 Plus',        '64GB',   'Gold',          2400000,  79,   'Unit saja', 'Inter',    'All operator', 'Baterai sudah turun, tombol home normal.', 'ready', 1),
(12,1, 'iPhone XR',            '64GB',   'Putih',         3100000,  80,   'Unit saja', 'Inter',    'All operator', 'Bekas pakai normal.', 'sold', 1);

-- ---------- Foto (file aslinya belum ada, frontend perlu gambar cadangan) ----------
INSERT INTO unit_photos (unit_id, file_path, media_type, sort_order) VALUES
(1,  'uploads/units/u01-1.jpg', 'photo', 0),
(1,  'uploads/units/u01-2.jpg', 'photo', 1),
(2,  'uploads/units/u02-1.jpg', 'photo', 0),
(3,  'uploads/units/u03-1.jpg', 'photo', 0),
(3,  'uploads/units/u03-2.jpg', 'photo', 1),
(4,  'uploads/units/u04-1.jpg', 'photo', 0),
(5,  'uploads/units/u05-1.jpg', 'photo', 0),
(6,  'uploads/units/u06-1.jpg', 'photo', 0),
(7,  'uploads/units/u07-1.jpg', 'photo', 0),
(7,  'uploads/units/u07-2.jpg', 'photo', 1),
(8,  'uploads/units/u08-1.jpg', 'photo', 0),
(9,  'uploads/units/u09-1.jpg', 'photo', 0),
(10, 'uploads/units/u10-1.jpg', 'photo', 0),
(11, 'uploads/units/u11-1.jpg', 'photo', 0),
(12, 'uploads/units/u12-1.jpg', 'photo', 0);

-- ---------- Checklist QC (is_passed 0 = minus) ----------
INSERT INTO unit_qc_items (unit_id, label, is_passed, note) VALUES
(1, 'Face ID normal',        1, NULL),
(1, 'Kamera depan belakang', 1, NULL),
(1, 'Speaker dan mic',       1, NULL),
(1, 'Layar dan touchscreen', 1, NULL),
(1, 'Bodi dan frame',        0, 'Goresan halus di frame samping'),
(2, 'Face ID normal',        1, NULL),
(2, 'Kamera depan belakang', 1, NULL),
(2, 'Speaker dan mic',       1, NULL),
(2, 'Bodi dan frame',        0, 'Lecet tipis di bodi belakang'),
(3, 'Face ID normal',        1, NULL),
(3, 'Kamera depan belakang', 1, NULL),
(3, 'Speaker dan mic',       1, NULL),
(3, 'Layar dan touchscreen', 1, NULL),
(3, 'Bodi dan frame',        1, NULL),
(5, 'Layar dan touchscreen', 1, NULL),
(5, 'Kamera',                1, NULL),
(5, 'Speaker dan mic',       1, NULL),
(5, 'Bodi dan frame',        0, 'Bekas pakai tipis di sudut'),
(7, 'Keyboard dan trackpad', 1, NULL),
(7, 'Layar',                 1, NULL),
(7, 'Port dan charging',     1, NULL),
(7, 'Cycle count baterai',   1, 'Rendah'),
(8, 'Layar dan touchscreen', 0, 'Burn-in samar di pojok kiri bawah'),
(8, 'Kamera',                1, NULL),
(8, 'Sinyal dan SIM',        1, NULL),
(8, 'Speaker dan mic',       1, NULL);

-- ---------- Orders ----------
-- 002_hardening: COD wajib ada cod_date
INSERT INTO orders (id, user_id, unit_id, payment_method, cod_date, cod_location, status, created_at) VALUES
(1, 2, 3,  'cod',    DATE_ADD(NOW(), INTERVAL 3 DAY), 'Stasiun Pondok Cina', 'menunggu', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(2, 3, 4,  'rekber', NULL, NULL, 'selesai', DATE_SUB(NOW(), INTERVAL 7 DAY)),
(3, 2, 12, 'rekber', NULL, NULL, 'selesai', DATE_SUB(NOW(), INTERVAL 40 DAY));

-- ---------- Titip jual ----------
INSERT INTO consignments (id, user_id, device_name, storage, condition_desc, net_price, service_fee, status) VALUES
(1, 3, 'iPhone 12 Pro', '128GB', 'Fullset, baterai 84 persen, ada retak halus di kaca belakang.', 6500000, 200000, 'qc');

-- ---------- Jasa cari device ----------
-- service_fee dihitung dari budget_max lewat service_fee_tiers
INSERT INTO device_requests
(id, user_id, device_name, storage, color, origin_pref, budget_max, criteria, service_fee, status, found_unit_id, created_at) VALUES
(1, 2, 'iPhone 14 Pro', '256GB', 'Hitam',  'Eks iBox', 14000000, 'Baterai minimal 90 persen, fullset.', 500000, 'qc',       NULL, DATE_SUB(NOW(), INTERVAL 7 DAY)),
(2, 3, 'iPad Air',      '64GB',  'Biru',   'Bebas',     6000000, 'WiFi only tidak masalah.',             200000, 'diterima', NULL, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(3, 3, 'iPhone 12',     '128GB', 'Biru',   'Eks iBox',  6000000, 'Mulus, fullset.',                      200000, 'selesai',  4,    DATE_SUB(NOW(), INTERVAL 12 DAY));

-- ---------- Timeline status ----------
INSERT INTO request_status_logs (request_id, status, note, changed_by, created_at) VALUES
(1, 'diterima', 'Request diterima',               2, DATE_SUB(NOW(), INTERVAL 7 DAY)),
(1, 'dicari',   'Mulai cari ke supplier',         1, DATE_SUB(NOW(), INTERVAL 5 DAY)),
(1, 'qc',       'Unit ketemu, sedang dicek QC',   1, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(2, 'diterima', 'Request diterima',               3, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(3, 'diterima', 'Request diterima',               3, DATE_SUB(NOW(), INTERVAL 12 DAY)),
(3, 'dicari',   'Mulai cari',                     1, DATE_SUB(NOW(), INTERVAL 11 DAY)),
(3, 'qc',       'Unit ketemu, QC',                1, DATE_SUB(NOW(), INTERVAL 9 DAY)),
(3, 'siap_cod', 'Siap COD',                       1, DATE_SUB(NOW(), INTERVAL 8 DAY)),
(3, 'selesai',  'Transaksi selesai',              1, DATE_SUB(NOW(), INTERVAL 7 DAY));

-- ---------- Transaksi (tepat satu sumber per baris, lihat chk_tx_one_source) ----------
INSERT INTO transactions (user_id, order_id, consignment_id, request_id, type, amount, method, status, paid_at, note) VALUES
(3, 2,    NULL, NULL, 'pembelian',     5800000,  'rekber',   'berhasil', DATE_SUB(NOW(), INTERVAL 7 DAY),  'Pembelian iPhone 12'),
(3, NULL, NULL, 3,    'biaya_layanan', 200000,   'transfer', 'berhasil', DATE_SUB(NOW(), INTERVAL 7 DAY),  'Biaya jasa cari device'),
(2, 3,    NULL, NULL, 'pembelian',     3100000,  'rekber',   'berhasil', DATE_SUB(NOW(), INTERVAL 40 DAY), 'Pembelian iPhone XR'),
(2, 1,    NULL, NULL, 'pembelian',     14500000, 'cod',      'menunggu', NULL,                             'COD belum dilakukan'),
(2, NULL, NULL, 1,    'biaya_layanan', 500000,   'transfer', 'menunggu', NULL,                             'Biaya jasa cari device');