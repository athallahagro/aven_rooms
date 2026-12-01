CREATE DATABASE IF NOT EXISTS aven_rooms
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE aven_rooms;

-- ---------- Akun ----------
CREATE TABLE users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(100) NOT NULL,
  email         VARCHAR(150) NOT NULL UNIQUE,
  phone         VARCHAR(20)  NULL,
  password_hash VARCHAR(255) NOT NULL,            -- isi dengan password_hash() dari PHP
  role          ENUM('customer','admin') NOT NULL DEFAULT 'customer',
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------- Katalog ----------
CREATE TABLE categories (
  id   TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE units (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id     TINYINT UNSIGNED NOT NULL,
  name            VARCHAR(120) NOT NULL,          -- contoh: iPhone 13 128GB
  storage         VARCHAR(30)  NULL,
  color           VARCHAR(40)  NULL,
  price           DECIMAL(12,0) NOT NULL,
  battery_health  TINYINT UNSIGNED NULL,          -- persen, 0-100
  completeness    VARCHAR(60)  NULL,              -- Fullset / Unit saja
  origin          VARCHAR(40)  NULL,              -- Eks iBox / Inter
  network         VARCHAR(40)  NULL,              -- All operator / WiFi only
  condition_notes TEXT NULL,                      -- minus ditulis jujur
  status          ENUM('ready','booked','sold') NOT NULL DEFAULT 'ready',
  created_by      INT UNSIGNED NULL,
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT chk_units_bh CHECK (battery_health IS NULL OR battery_health BETWEEN 0 AND 100),
  CONSTRAINT fk_units_category FOREIGN KEY (category_id) REFERENCES categories(id),
  CONSTRAINT fk_units_creator  FOREIGN KEY (created_by)  REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_units_status_category (status, category_id),
  INDEX idx_units_price (price)
) ENGINE=InnoDB;

CREATE TABLE unit_photos (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  unit_id    INT UNSIGNED NOT NULL,
  file_path  VARCHAR(255) NOT NULL,
  media_type ENUM('photo','video') NOT NULL DEFAULT 'photo',
  sort_order TINYINT UNSIGNED NOT NULL DEFAULT 0,
  CONSTRAINT fk_photos_unit FOREIGN KEY (unit_id) REFERENCES units(id) ON DELETE CASCADE,
  INDEX idx_photos_unit (unit_id, sort_order)
) ENGINE=InnoDB;

CREATE TABLE unit_qc_items (                      -- checklist QC per unit
  id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  unit_id   INT UNSIGNED NOT NULL,
  label     VARCHAR(120) NOT NULL,                -- contoh: Face ID normal
  is_passed TINYINT(1) NOT NULL DEFAULT 1,        -- 0 = minus
  note      VARCHAR(255) NULL,
  CONSTRAINT fk_qc_unit FOREIGN KEY (unit_id) REFERENCES units(id) ON DELETE CASCADE,
  INDEX idx_qc_unit (unit_id)
) ENGINE=InnoDB;

-- ---------- Fitur 1: beli unit ----------
CREATE TABLE orders (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id        INT UNSIGNED NOT NULL,
  unit_id        INT UNSIGNED NOT NULL,
  payment_method ENUM('cod','rekber') NOT NULL,
  cod_date       DATETIME NULL,                   -- hanya untuk COD
  cod_location   VARCHAR(150) NULL,
  status         ENUM('menunggu','dikonfirmasi','selesai','dibatalkan') NOT NULL DEFAULT 'menunggu',
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id),
  CONSTRAINT fk_orders_unit FOREIGN KEY (unit_id) REFERENCES units(id),
  INDEX idx_orders_user (user_id, created_at),
  INDEX idx_orders_unit_status (unit_id, status)
) ENGINE=InnoDB;

-- ---------- Fitur 2: titip jual dan jasa cari device ----------
CREATE TABLE service_fee_tiers (                  -- tarif flat berdasarkan harga
  id        TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  min_price DECIMAL(12,0) NOT NULL,
  max_price DECIMAL(12,0) NULL,                   -- NULL = tanpa batas atas
  fee       DECIMAL(12,0) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE consignments (                       -- titip jual
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id        INT UNSIGNED NOT NULL,
  device_name    VARCHAR(120) NOT NULL,
  storage        VARCHAR(30)  NULL,
  condition_desc TEXT NOT NULL,
  net_price      DECIMAL(12,0) NOT NULL,          -- harga bersih untuk pemilik
  service_fee    DECIMAL(12,0) NOT NULL DEFAULT 0,
  status         ENUM('diajukan','qc','dipasarkan','terjual','dikembalikan') NOT NULL DEFAULT 'diajukan',
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_consign_user FOREIGN KEY (user_id) REFERENCES users(id),
  INDEX idx_consign_user_status (user_id, status)
) ENGINE=InnoDB;

CREATE TABLE device_requests (                    -- jasa cari device
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id       INT UNSIGNED NOT NULL,
  device_name   VARCHAR(120) NOT NULL,
  storage       VARCHAR(30)  NULL,
  color         VARCHAR(40)  NULL,
  origin_pref   VARCHAR(40)  NULL,                -- Eks iBox / Inter / bebas
  budget_max    DECIMAL(12,0) NOT NULL,
  criteria      TEXT NULL,
  service_fee   DECIMAL(12,0) NOT NULL DEFAULT 0,
  status        ENUM('diterima','dicari','qc','siap_cod','selesai','dibatalkan') NOT NULL DEFAULT 'diterima',
  found_unit_id INT UNSIGNED NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_req_user  FOREIGN KEY (user_id)       REFERENCES users(id),
  CONSTRAINT fk_req_unit  FOREIGN KEY (found_unit_id) REFERENCES units(id) ON DELETE SET NULL,
  INDEX idx_req_user_status (user_id, status)
) ENGINE=InnoDB;

CREATE TABLE request_status_logs (                -- timeline di halaman Detail Status
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  request_id INT UNSIGNED NOT NULL,
  status     ENUM('diterima','dicari','qc','siap_cod','selesai','dibatalkan') NOT NULL,
  note       VARCHAR(255) NULL,
  changed_by INT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_log_req  FOREIGN KEY (request_id) REFERENCES device_requests(id) ON DELETE CASCADE,
  CONSTRAINT fk_log_user FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_log_request (request_id, created_at)
) ENGINE=InnoDB;

-- ---------- Transaksi (uang masuk dan keluar) ----------
-- orders / consignments / device_requests = proses bisnisnya.
-- transactions = catatan pembayaran dari proses itu (satu proses bisa punya banyak pembayaran).
CREATE TABLE transactions (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id        INT UNSIGNED NOT NULL,
  order_id       INT UNSIGNED NULL,
  consignment_id INT UNSIGNED NULL,
  request_id     INT UNSIGNED NULL,
  type           ENUM('pembelian','biaya_layanan','pencairan_titip_jual','refund') NOT NULL,
  amount         DECIMAL(12,0) NOT NULL,
  method         ENUM('cod','rekber','transfer') NOT NULL,
  status         ENUM('menunggu','berhasil','gagal','dikembalikan') NOT NULL DEFAULT 'menunggu',
  paid_at        DATETIME NULL,
  note           VARCHAR(255) NULL,
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_tx_user    FOREIGN KEY (user_id)        REFERENCES users(id),
  CONSTRAINT fk_tx_order   FOREIGN KEY (order_id)       REFERENCES orders(id),
  CONSTRAINT fk_tx_consign FOREIGN KEY (consignment_id) REFERENCES consignments(id),
  CONSTRAINT fk_tx_request FOREIGN KEY (request_id)     REFERENCES device_requests(id),
  -- tepat satu sumber per transaksi
  CONSTRAINT chk_tx_one_source CHECK (
    (order_id IS NOT NULL) + (consignment_id IS NOT NULL) + (request_id IS NOT NULL) = 1
  ),
  INDEX idx_tx_user (user_id, created_at),
  INDEX idx_tx_status_paid (status, paid_at)
) ENGINE=InnoDB;

-- ---------- Data awal ----------
INSERT INTO categories (name) VALUES ('iPhone'),('iPad'),('MacBook'),('Android'),('Laptop');

INSERT INTO service_fee_tiers (min_price, max_price, fee) VALUES
  (0,        2999999,  100000),
  (3000000,  6999999,  200000),
  (7000000,  11999999, 350000),
  (12000000, NULL,     500000);

-- Akun admin dibuat dari PHP (password_hash), jangan simpan password polos di file ini.

-- ============================================================
-- Contoh query (pakai prepared statement di PHP, tanda ? = parameter)
-- ============================================================

-- Katalog: unit ready per kategori beserta foto sampul
-- SELECT u.id, u.name, u.price, u.battery_health, c.name AS category,
--        (SELECT p.file_path FROM unit_photos p
--          WHERE p.unit_id = u.id ORDER BY p.sort_order LIMIT 1) AS cover
-- FROM units u
-- JOIN categories c ON c.id = u.category_id
-- WHERE u.status = 'ready' AND u.category_id = ?
-- ORDER BY u.created_at DESC;

-- Detail unit: checklist QC
-- SELECT label, is_passed, note FROM unit_qc_items WHERE unit_id = ?;

-- Timeline status sebuah request milik pengguna
-- SELECT l.status, l.note, l.created_at
-- FROM request_status_logs l
-- JOIN device_requests r ON r.id = l.request_id
-- WHERE r.id = ? AND r.user_id = ?
-- ORDER BY l.created_at;

-- Tarif layanan berdasarkan harga
-- SELECT fee FROM service_fee_tiers
-- WHERE ? BETWEEN min_price AND COALESCE(max_price, 999999999999) LIMIT 1;

-- Riwayat transaksi milik pengguna (halaman Profil > Riwayat Transaksi)
-- SELECT t.type, t.amount, t.method, t.status, t.paid_at
-- FROM transactions t
-- WHERE t.user_id = ?
-- ORDER BY t.created_at DESC;

-- Pendapatan per bulan (laporan admin)
-- SELECT DATE_FORMAT(paid_at, '%Y-%m') AS bulan, SUM(amount) AS total
-- FROM transactions
-- WHERE status = 'berhasil' AND type IN ('pembelian','biaya_layanan')
-- GROUP BY bulan
-- ORDER BY bulan;
