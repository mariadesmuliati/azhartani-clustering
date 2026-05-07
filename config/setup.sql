-- ============================================================
-- SETUP DATABASE — Azhar Tani Mandiri
-- Jalankan file ini di phpMyAdmin sekali saja
-- ============================================================

CREATE DATABASE IF NOT EXISTS azhar_tani_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE azhar_tani_db;

-- ------------------------------------------------------------
-- 1. Tabel admin
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tb_admin (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  username   VARCHAR(50)  NOT NULL UNIQUE,
  password   VARCHAR(255) NOT NULL,
  nama       VARCHAR(100),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Admin default: username=admin | password=admin123
INSERT IGNORE INTO tb_admin (username, password, nama)
VALUES ('admin', MD5('admin123'), 'Administrator');

-- ------------------------------------------------------------
-- 2. Tabel sesi clustering (header tiap kali proses dijalankan)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tb_sesi (
  id                  INT AUTO_INCREMENT PRIMARY KEY,
  nama_periode        VARCHAR(100),
  nama_file           VARCHAR(255),
  jumlah_data_mentah  INT DEFAULT 0,
  jumlah_data_bersih  INT DEFAULT 0,
  jumlah_produk       INT DEFAULT 0,
  centroid_awal       JSON,
  centroid_akhir      JSON,
  total_iterasi       INT DEFAULT 0,
  sse_akhir           DECIMAL(10,4),
  silhouette_score    DECIMAL(10,4),
  status              ENUM('proses','selesai','gagal') DEFAULT 'proses',
  created_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ------------------------------------------------------------
-- 3. Tabel data mentah hasil upload Excel
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tb_upload (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  sesi_id     INT NOT NULL,
  no          INT,
  tanggal     DATE,
  nama_barang VARCHAR(255),
  qty         DECIMAL(10,2),
  harga       DECIMAL(15,2),
  total       DECIMAL(15,2),
  FOREIGN KEY (sesi_id) REFERENCES tb_sesi(id) ON DELETE CASCADE
);

-- ------------------------------------------------------------
-- 4. Tabel pivot (groupby nama_barang, sum qty & total)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tb_pivot (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  sesi_id     INT NOT NULL,
  no          INT,
  nama_barang VARCHAR(255),
  qty         DECIMAL(10,2),
  total       DECIMAL(15,2),
  qty_norm    DECIMAL(10,4),
  total_norm  DECIMAL(10,4),
  FOREIGN KEY (sesi_id) REFERENCES tb_sesi(id) ON DELETE CASCADE
);

-- ------------------------------------------------------------
-- 5. Tabel log tiap iterasi K-Means
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tb_iterasi (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  sesi_id      INT NOT NULL,
  iterasi      INT,
  sse_total    DECIMAL(10,4),
  sse_c1       DECIMAL(10,4),
  sse_c2       DECIMAL(10,4),
  sse_c3       DECIMAL(10,4),
  jumlah_c1    INT,
  jumlah_c2    INT,
  jumlah_c3    INT,
  centroid_c1  JSON,
  centroid_c2  JSON,
  centroid_c3  JSON,
  FOREIGN KEY (sesi_id) REFERENCES tb_sesi(id) ON DELETE CASCADE
);

-- ------------------------------------------------------------
-- 6. Tabel hasil clustering akhir tiap produk
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tb_hasil (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  sesi_id     INT NOT NULL,
  no          INT,
  nama_barang VARCHAR(255),
  qty         DECIMAL(10,2),
  total       DECIMAL(15,2),
  qty_norm    DECIMAL(10,4),
  total_norm  DECIMAL(10,4),
  jarak_c1    DECIMAL(10,4),
  jarak_c2    DECIMAL(10,4),
  jarak_c3    DECIMAL(10,4),
  jarak_min   DECIMAL(10,4),
  cluster     VARCHAR(5),
  kategori    VARCHAR(20),
  FOREIGN KEY (sesi_id) REFERENCES tb_sesi(id) ON DELETE CASCADE
);

-- ============================================================
-- Selesai. Semua tabel siap, tinggal jalankan sistem.
-- ============================================================
