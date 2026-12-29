-- ============================================================
-- Narahika Preloved Store - Schema Database
-- MySQL 8 / MariaDB (Laragon)
--
-- Primary key setiap tabel memakai format id_<nama_tabel>
-- (id_user, id_toko, id_produk, id_pesanan, dst.)
--
-- Data awal:
--   - 3 akun dummy: buyer, seller, admin (@narahika.web.id / password123)
--   - 1 toko terverifikasi (Toko Narahika)
--   - 8 master kategori
--   - Tabel transaksi dikosongkan
-- ============================================================

CREATE DATABASE IF NOT EXISTS narahika_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE narahika_db;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS notifikasi;
DROP TABLE IF EXISTS penarikan_saldo;
DROP TABLE IF EXISTS laporan;
DROP TABLE IF EXISTS chat;
DROP TABLE IF EXISTS retur;
DROP TABLE IF EXISTS ulasan;
DROP TABLE IF EXISTS escrow_ledger;
DROP TABLE IF EXISTS pesanan_timeline;
DROP TABLE IF EXISTS pengiriman;
DROP TABLE IF EXISTS pembayaran;
DROP TABLE IF EXISTS pesanan_item;
DROP TABLE IF EXISTS pesanan;
DROP TABLE IF EXISTS wishlist;
DROP TABLE IF EXISTS keranjang;
DROP TABLE IF EXISTS produk_foto;
DROP TABLE IF EXISTS produk;
DROP TABLE IF EXISTS kategori;
DROP TABLE IF EXISTS toko;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- 1. USERS  (Buyer + Seller + Admin)
-- ============================================================
CREATE TABLE users (
  id_user       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama          VARCHAR(100) NOT NULL,
  email         VARCHAR(150) NOT NULL,
  password      VARCHAR(255) NOT NULL,
  role          ENUM('buyer', 'seller', 'admin') NOT NULL DEFAULT 'buyer',
  no_hp         VARCHAR(20) NULL,
  foto          VARCHAR(255) NULL,
  bio           TEXT NULL,
  alamat        TEXT NULL,
  provinsi      VARCHAR(100) NULL,
  kota          VARCHAR(100) NULL,
  kecamatan     VARCHAR(100) NULL,
  kode_pos      CHAR(5) NULL,
  status           ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif',
  saldo            INT UNSIGNED NOT NULL DEFAULT 0,
  reset_token      VARCHAR(64) NULL,
  reset_expires_at DATETIME NULL,
  created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_user),
  UNIQUE KEY uq_users_email (email),
  KEY idx_users_role (role),
  KEY idx_users_reset (reset_token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 2. TOKO  (data Seller yang tidak dimiliki Buyer)
-- ============================================================
CREATE TABLE toko (
  id_toko           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id           INT UNSIGNED NOT NULL,
  nama_toko         VARCHAR(100) NOT NULL,
  slug              VARCHAR(120) NOT NULL,
  deskripsi         TEXT NULL,
  logo              VARCHAR(255) NULL,
  foto_ktp          VARCHAR(255) NULL,
  provinsi          VARCHAR(100) NULL,
  kota              VARCHAR(100) NULL,
  alamat_pickup     TEXT NULL,
  jam_operasional   VARCHAR(50) NULL,
  no_hp             VARCHAR(20) NULL,
  bank              VARCHAR(50) NULL,
  no_rekening       VARCHAR(30) NULL,
  nama_rekening     VARCHAR(100) NULL,
  saldo             INT UNSIGNED NOT NULL DEFAULT 0,
  rating            DECIMAL(2,1) NOT NULL DEFAULT 0.0,
  jumlah_ulasan     INT UNSIGNED NOT NULL DEFAULT 0,
  status_verifikasi ENUM('menunggu', 'terverifikasi', 'ditolak') NOT NULL DEFAULT 'menunggu',
  alasan_tolak      TEXT NULL,
  diverifikasi_oleh INT UNSIGNED NULL,
  diverifikasi_at   DATETIME NULL,
  created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_toko),
  UNIQUE KEY uq_toko_user (user_id),
  UNIQUE KEY uq_toko_slug (slug),
  KEY idx_toko_kota (kota),
  KEY idx_toko_verifikasi (status_verifikasi),
  CONSTRAINT fk_toko_user FOREIGN KEY (user_id) REFERENCES users (id_user) ON DELETE CASCADE,
  CONSTRAINT fk_toko_admin FOREIGN KEY (diverifikasi_oleh) REFERENCES users (id_user) ON DELETE SET NULL,
  CONSTRAINT chk_toko_rating CHECK (rating BETWEEN 0 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 3. KATEGORI  (master kategori)
-- ============================================================
CREATE TABLE kategori (
  id_kategori   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama          VARCHAR(50) NOT NULL,
  slug          VARCHAR(60) NOT NULL,
  urutan        TINYINT UNSIGNED NOT NULL DEFAULT 1,
  aktif         TINYINT(1) NOT NULL DEFAULT 1,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_kategori),
  UNIQUE KEY uq_kategori_nama (nama),
  UNIQUE KEY uq_kategori_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 4. PRODUK
-- ============================================================
CREATE TABLE produk (
  id_produk       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  toko_id         INT UNSIGNED NOT NULL,
  user_id         INT UNSIGNED NOT NULL,
  kategori_id     INT UNSIGNED NOT NULL,
  judul           VARCHAR(150) NOT NULL,
  ukuran          VARCHAR(20) NOT NULL,
  kondisi         ENUM('like_new', 'bekas_baik', 'ada_minus') NOT NULL,
  harga           INT UNSIGNED NOT NULL,
  berat_gram      INT UNSIGNED NOT NULL,
  lokasi          VARCHAR(150) NOT NULL,
  provinsi        VARCHAR(100) NOT NULL,
  kota            VARCHAR(100) NOT NULL,
  bisa_nego       TINYINT(1) NOT NULL DEFAULT 0,
  metode          ENUM('kirim', 'cod', 'keduanya') NOT NULL DEFAULT 'kirim',
  deskripsi       TEXT NOT NULL,
  status          ENUM('menunggu', 'aktif', 'ditolak', 'terjual', 'dihapus') NOT NULL DEFAULT 'menunggu',
  alasan_tolak    TEXT NULL,
  divalidasi_oleh INT UNSIGNED NULL,
  divalidasi_at   DATETIME NULL,
  dilihat         INT UNSIGNED NOT NULL DEFAULT 0,
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_produk),
  KEY idx_produk_toko (toko_id),
  KEY idx_produk_user (user_id),
  KEY idx_produk_kategori (kategori_id),
  KEY idx_produk_status (status),
  KEY idx_produk_harga (harga),
  KEY idx_produk_created (created_at),
  CONSTRAINT fk_produk_toko FOREIGN KEY (toko_id) REFERENCES toko (id_toko) ON DELETE CASCADE,
  CONSTRAINT fk_produk_user FOREIGN KEY (user_id) REFERENCES users (id_user) ON DELETE CASCADE,
  CONSTRAINT fk_produk_kategori FOREIGN KEY (kategori_id) REFERENCES kategori (id_kategori) ON DELETE RESTRICT,
  CONSTRAINT fk_produk_admin FOREIGN KEY (divalidasi_oleh) REFERENCES users (id_user) ON DELETE SET NULL,
  CONSTRAINT chk_produk_harga CHECK (harga >= 1000),
  CONSTRAINT chk_produk_berat CHECK (berat_gram > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 5. FOTO PRODUK
-- ============================================================
CREATE TABLE produk_foto (
  id_produk_foto INT UNSIGNED NOT NULL AUTO_INCREMENT,
  produk_id      INT UNSIGNED NOT NULL,
  path           VARCHAR(255) NOT NULL,
  urutan         TINYINT UNSIGNED NOT NULL DEFAULT 1,
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_produk_foto),
  KEY idx_foto_produk (produk_id, urutan),
  CONSTRAINT fk_foto_produk FOREIGN KEY (produk_id) REFERENCES produk (id_produk) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 6. KERANJANG
-- ============================================================
CREATE TABLE keranjang (
  id_keranjang INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id      INT UNSIGNED NOT NULL,
  produk_id    INT UNSIGNED NOT NULL,
  qty          SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_keranjang),
  UNIQUE KEY uq_keranjang_user_produk (user_id, produk_id),
  KEY idx_keranjang_produk (produk_id),
  CONSTRAINT fk_keranjang_user FOREIGN KEY (user_id) REFERENCES users (id_user) ON DELETE CASCADE,
  CONSTRAINT fk_keranjang_produk FOREIGN KEY (produk_id) REFERENCES produk (id_produk) ON DELETE CASCADE,
  CONSTRAINT chk_keranjang_qty CHECK (qty > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 7. WISHLIST
-- ============================================================
CREATE TABLE wishlist (
  id_wishlist INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id     INT UNSIGNED NOT NULL,
  produk_id   INT UNSIGNED NOT NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_wishlist),
  UNIQUE KEY uq_wishlist_user_produk (user_id, produk_id),
  KEY idx_wishlist_produk (produk_id),
  CONSTRAINT fk_wishlist_user FOREIGN KEY (user_id) REFERENCES users (id_user) ON DELETE CASCADE,
  CONSTRAINT fk_wishlist_produk FOREIGN KEY (produk_id) REFERENCES produk (id_produk) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 8. PESANAN
-- ============================================================
CREATE TABLE pesanan (
  id_pesanan        BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  nomor             VARCHAR(30) NOT NULL,
  pembeli_id        INT UNSIGNED NOT NULL,
  penjual_id        INT UNSIGNED NOT NULL,
  toko_id           INT UNSIGNED NULL,
  status            ENUM(
                      'menunggu_pembayaran',
                      'dibayar',
                      'diproses',
                      'dikirim',
                      'selesai',
                      'retur',
                      'dibatalkan'
                    ) NOT NULL DEFAULT 'menunggu_pembayaran',
  metode_bayar      ENUM('qris', 'ewallet', 'transfer', 'cod', 'saldo') NOT NULL DEFAULT 'qris',
  metode_detail     VARCHAR(150) NULL,
  asal_provinsi     VARCHAR(100) NULL,
  subtotal          INT UNSIGNED NOT NULL DEFAULT 0,
  ongkir            INT UNSIGNED NOT NULL DEFAULT 0,
  biaya_layanan     INT UNSIGNED NOT NULL DEFAULT 0,
  total             INT UNSIGNED NOT NULL DEFAULT 0,
  komisi            INT UNSIGNED NOT NULL DEFAULT 0,
  nama_penerima     VARCHAR(100) NOT NULL,
  no_hp_penerima    VARCHAR(20) NOT NULL,
  alamat            TEXT NOT NULL,
  provinsi          VARCHAR(100) NOT NULL,
  kota              VARCHAR(100) NOT NULL,
  kecamatan         VARCHAR(100) NOT NULL,
  kode_pos          CHAR(5) NULL,
  catatan           TEXT NULL,
  batas_bayar       DATETIME NULL,
  created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_pesanan),
  UNIQUE KEY uq_pesanan_nomor (nomor),
  KEY idx_pesanan_pembeli (pembeli_id),
  KEY idx_pesanan_penjual (penjual_id),
  KEY idx_pesanan_status (status),
  KEY idx_pesanan_created (created_at),
  CONSTRAINT fk_pesanan_pembeli FOREIGN KEY (pembeli_id) REFERENCES users (id_user) ON DELETE RESTRICT,
  CONSTRAINT fk_pesanan_penjual FOREIGN KEY (penjual_id) REFERENCES users (id_user) ON DELETE RESTRICT,
  CONSTRAINT fk_pesanan_toko FOREIGN KEY (toko_id) REFERENCES toko (id_toko) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 9. ITEM PESANAN
-- ============================================================
CREATE TABLE pesanan_item (
  id_pesanan_item BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  pesanan_id      BIGINT UNSIGNED NOT NULL,
  produk_id       INT UNSIGNED NULL,
  judul           VARCHAR(150) NOT NULL,
  toko            VARCHAR(100) NULL,
  harga           INT UNSIGNED NOT NULL,
  qty             SMALLINT UNSIGNED NOT NULL,
  subtotal        INT UNSIGNED NOT NULL,
  berat_gram      INT UNSIGNED NOT NULL DEFAULT 0,
  foto_path       VARCHAR(255) NULL,
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_pesanan_item),
  KEY idx_item_pesanan (pesanan_id),
  KEY idx_item_produk (produk_id),
  CONSTRAINT fk_item_pesanan FOREIGN KEY (pesanan_id) REFERENCES pesanan (id_pesanan) ON DELETE CASCADE,
  CONSTRAINT fk_item_produk FOREIGN KEY (produk_id) REFERENCES produk (id_produk) ON DELETE SET NULL,
  CONSTRAINT chk_item_qty CHECK (qty > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 10. PEMBAYARAN
-- ============================================================
CREATE TABLE pembayaran (
  id_pembayaran   BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  pesanan_id      BIGINT UNSIGNED NOT NULL,
  metode          ENUM('qris', 'ewallet', 'transfer', 'cod', 'saldo') NOT NULL,
  nominal         INT UNSIGNED NOT NULL,
  status          ENUM('menunggu', 'terverifikasi', 'gagal', 'dikembalikan') NOT NULL DEFAULT 'menunggu',
  status_escrow   ENUM('belum', 'tertahan', 'dicairkan', 'direfund') NOT NULL DEFAULT 'belum',
  referensi       VARCHAR(100) NULL,
  bukti_path      VARCHAR(255) NULL,
  bank_pengirim   VARCHAR(50) NULL,
  ewallet         VARCHAR(50) NULL,
  no_hp           VARCHAR(20) NULL,
  dibayar_at      DATETIME NULL,
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_pembayaran),
  KEY idx_pembayaran_pesanan (pesanan_id),
  KEY idx_pembayaran_status (status),
  CONSTRAINT fk_pembayaran_pesanan FOREIGN KEY (pesanan_id) REFERENCES pesanan (id_pesanan) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 11. PENGIRIMAN
-- ============================================================
CREATE TABLE pengiriman (
  id_pengiriman   BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  pesanan_id      BIGINT UNSIGNED NOT NULL,
  kurir           VARCHAR(30) NOT NULL,
  layanan         VARCHAR(50) NULL,
  no_resi         VARCHAR(50) NULL,
  status          ENUM('menunggu', 'dikemas', 'dikirim', 'diterima', 'gagal') NOT NULL DEFAULT 'menunggu',
  tanggal_kirim   DATETIME NULL,
  tanggal_terima  DATETIME NULL,
  catatan         TEXT NULL,
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_pengiriman),
  UNIQUE KEY uq_pengiriman_pesanan (pesanan_id),
  KEY idx_pengiriman_resi (no_resi),
  CONSTRAINT fk_pengiriman_pesanan FOREIGN KEY (pesanan_id) REFERENCES pesanan (id_pesanan) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 12. TIMELINE STATUS PESANAN
-- ============================================================
CREATE TABLE pesanan_timeline (
  id_pesanan_timeline BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  pesanan_id          BIGINT UNSIGNED NOT NULL,
  status              VARCHAR(30) NOT NULL,
  catatan             TEXT NULL,
  created_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_pesanan_timeline),
  KEY idx_timeline_pesanan (pesanan_id, created_at),
  CONSTRAINT fk_timeline_pesanan FOREIGN KEY (pesanan_id) REFERENCES pesanan (id_pesanan) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 13. ESCROW LEDGER
-- ============================================================
CREATE TABLE escrow_ledger (
  id_escrow_ledger BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  pesanan_id       BIGINT UNSIGNED NOT NULL,
  tipe             ENUM('dana_masuk', 'komisi', 'pencairan', 'refund') NOT NULL,
  nominal          INT UNSIGNED NOT NULL,
  status           ENUM('tertahan', 'diteruskan', 'dikembalikan') NOT NULL DEFAULT 'tertahan',
  catatan          TEXT NULL,
  created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_escrow_ledger),
  KEY idx_escrow_pesanan (pesanan_id),
  KEY idx_escrow_status (status),
  CONSTRAINT fk_escrow_pesanan FOREIGN KEY (pesanan_id) REFERENCES pesanan (id_pesanan) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 14. RETUR
-- ============================================================
CREATE TABLE retur (
  id_retur        BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  pesanan_id      BIGINT UNSIGNED NOT NULL,
  pembeli_id      INT UNSIGNED NOT NULL,
  alasan          VARCHAR(150) NOT NULL,
  deskripsi       TEXT NULL,
  bukti_path       VARCHAR(255) NULL,
  kurir_retur      VARCHAR(50) NULL,
  resi_retur       VARCHAR(100) NULL,
  dikirim_retur_at DATETIME NULL,
  status           ENUM('diajukan', 'diproses', 'diterima', 'ditolak') NOT NULL DEFAULT 'diajukan',
  catatan_admin   TEXT NULL,
  diproses_oleh   INT UNSIGNED NULL,
  diproses_at     DATETIME NULL,
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_retur),
  UNIQUE KEY uq_retur_pesanan (pesanan_id),
  KEY idx_retur_status (status),
  CONSTRAINT fk_retur_pesanan FOREIGN KEY (pesanan_id) REFERENCES pesanan (id_pesanan) ON DELETE CASCADE,
  CONSTRAINT fk_retur_pembeli FOREIGN KEY (pembeli_id) REFERENCES users (id_user) ON DELETE CASCADE,
  CONSTRAINT fk_retur_admin FOREIGN KEY (diproses_oleh) REFERENCES users (id_user) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 15. ULASAN
-- ============================================================
CREATE TABLE ulasan (
  id_ulasan   BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  pesanan_id  BIGINT UNSIGNED NOT NULL,
  pembeli_id  INT UNSIGNED NOT NULL,
  penjual_id  INT UNSIGNED NOT NULL,
  produk_id   INT UNSIGNED NULL,
  rating      TINYINT UNSIGNED NOT NULL,
  komentar    TEXT NULL,
  foto_path   VARCHAR(255) NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_ulasan),
  UNIQUE KEY uq_ulasan_pesanan (pesanan_id, pembeli_id),
  KEY idx_ulasan_penjual (penjual_id),
  KEY idx_ulasan_produk (produk_id),
  CONSTRAINT fk_ulasan_pesanan FOREIGN KEY (pesanan_id) REFERENCES pesanan (id_pesanan) ON DELETE CASCADE,
  CONSTRAINT fk_ulasan_pembeli FOREIGN KEY (pembeli_id) REFERENCES users (id_user) ON DELETE CASCADE,
  CONSTRAINT fk_ulasan_penjual FOREIGN KEY (penjual_id) REFERENCES users (id_user) ON DELETE CASCADE,
  CONSTRAINT fk_ulasan_produk FOREIGN KEY (produk_id) REFERENCES produk (id_produk) ON DELETE SET NULL,
  CONSTRAINT chk_ulasan_rating CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 16. CHAT
-- ============================================================
CREATE TABLE chat (
  id_chat        BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  pengirim_id    INT UNSIGNED NOT NULL,
  penerima_id    INT UNSIGNED NOT NULL,
  produk_id      INT UNSIGNED NULL,
  pesan          TEXT NOT NULL,
  harga_tawaran  INT UNSIGNED NULL,
  status_tawaran ENUM('tidak_ada', 'diajukan', 'diterima', 'ditolak') NOT NULL DEFAULT 'tidak_ada',
  dibaca         TINYINT(1) NOT NULL DEFAULT 0,
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_chat),
  KEY idx_chat_pengirim (pengirim_id),
  KEY idx_chat_penerima (penerima_id),
  KEY idx_chat_produk (produk_id),
  CONSTRAINT fk_chat_pengirim FOREIGN KEY (pengirim_id) REFERENCES users (id_user) ON DELETE CASCADE,
  CONSTRAINT fk_chat_penerima FOREIGN KEY (penerima_id) REFERENCES users (id_user) ON DELETE CASCADE,
  CONSTRAINT fk_chat_produk FOREIGN KEY (produk_id) REFERENCES produk (id_produk) ON DELETE SET NULL,
  CONSTRAINT chk_chat_tawaran CHECK (harga_tawaran IS NULL OR harga_tawaran >= 1000)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 17. LAPORAN
-- ============================================================
CREATE TABLE laporan (
  id_laporan   BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  pelapor_id   INT UNSIGNED NOT NULL,
  tipe         ENUM('produk', 'toko', 'pengguna') NOT NULL,
  target_id    INT UNSIGNED NOT NULL,
  alasan       VARCHAR(100) NOT NULL,
  deskripsi    TEXT NULL,
  status       ENUM('baru', 'diproses', 'selesai', 'ditolak') NOT NULL DEFAULT 'baru',
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_laporan),
  KEY idx_laporan_status (status),
  KEY idx_laporan_target (tipe, target_id),
  CONSTRAINT fk_laporan_pelapor FOREIGN KEY (pelapor_id) REFERENCES users (id_user) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 18. PENARIKAN SALDO
-- ============================================================
CREATE TABLE penarikan_saldo (
  id_penarikan_saldo BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  toko_id            INT UNSIGNED NOT NULL,
  jumlah             INT UNSIGNED NOT NULL,
  bank               VARCHAR(50) NOT NULL,
  no_rekening        VARCHAR(30) NOT NULL,
  nama_rekening      VARCHAR(100) NOT NULL,
  status             ENUM('diajukan', 'diproses', 'ditransfer', 'ditolak') NOT NULL DEFAULT 'diajukan',
  catatan_admin      TEXT NULL,
  diproses_oleh      INT UNSIGNED NULL,
  tanggal_tarik      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  diproses_at        DATETIME NULL,
  created_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_penarikan_saldo),
  KEY idx_penarikan_toko (toko_id),
  KEY idx_penarikan_status (status),
  CONSTRAINT fk_penarikan_toko FOREIGN KEY (toko_id) REFERENCES toko (id_toko) ON DELETE CASCADE,
  CONSTRAINT fk_penarikan_admin FOREIGN KEY (diproses_oleh) REFERENCES users (id_user) ON DELETE SET NULL,
  CONSTRAINT chk_penarikan_jumlah CHECK (jumlah >= 10000)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 19. NOTIFIKASI
-- ============================================================
CREATE TABLE notifikasi (
  id_notifikasi BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id       INT UNSIGNED NOT NULL,
  judul         VARCHAR(150) NOT NULL,
  pesan         TEXT NOT NULL,
  link          VARCHAR(255) NULL,
  dibaca        TINYINT(1) NOT NULL DEFAULT 0,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_notifikasi),
  KEY idx_notifikasi_user (user_id, dibaca),
  CONSTRAINT fk_notifikasi_user FOREIGN KEY (user_id) REFERENCES users (id_user) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- DATA AWAL (1 akun per aktor: Buyer, Seller, Admin + master kategori)
-- Password semua akun: password123
-- ============================================================
INSERT INTO users (nama, email, password, role, no_hp, provinsi, kota) VALUES
  (
    'Pembeli Narahika',
    'buyer@narahika.web.id',
    '$2y$10$8DqmxxLLDn0zVFkZ0uGoNOFhHxZyZaXR93E8yxI1q6hyflgDSLkeK',
    'buyer',
    '081234567890',
    'Jawa Barat',
    'Kota Bandung'
  ),
  (
    'Penjual Narahika',
    'seller@narahika.web.id',
    '$2y$10$8DqmxxLLDn0zVFkZ0uGoNOFhHxZyZaXR93E8yxI1q6hyflgDSLkeK',
    'seller',
    '081298765432',
    'Jawa Barat',
    'Kota Bandung'
  ),
  (
    'Admin Narahika',
    'admin@narahika.web.id',
    '$2y$10$8DqmxxLLDn0zVFkZ0uGoNOFhHxZyZaXR93E8yxI1q6hyflgDSLkeK',
    'admin',
    '081200000000',
    'Jawa Barat',
    'Kota Bandung'
  );

SET @seller_id = (SELECT id_user FROM users WHERE email = 'seller@narahika.web.id');
SET @admin_id  = (SELECT id_user FROM users WHERE email = 'admin@narahika.web.id');

INSERT INTO toko (
  user_id, nama_toko, slug, deskripsi, provinsi, kota,
  alamat_pickup, jam_operasional, no_hp, bank, no_rekening, nama_rekening,
  saldo, rating, jumlah_ulasan, status_verifikasi, diverifikasi_oleh, diverifikasi_at
) VALUES (
  @seller_id,
  'Toko Narahika',
  'toko-narahika',
  'Toko preloved terpercaya.',
  'Jawa Barat',
  'Kota Bandung',
  'Jl. Contoh No. 12, Bandung',
  '09.00 - 17.00',
  '081298765432',
  'BCA',
  '1234567890',
  'Penjual Narahika',
  0,
  0.0,
  0,
  'terverifikasi',
  @admin_id,
  NOW()
);

INSERT INTO kategori (nama, slug, urutan, aktif) VALUES
  ('Atasan', 'atasan', 1, 1),
  ('Bawahan', 'bawahan', 2, 1),
  ('Dress', 'dress', 3, 1),
  ('Outerwear', 'outerwear', 4, 1),
  ('Sepatu', 'sepatu', 5, 1),
  ('Tas', 'tas', 6, 1),
  ('Aksesoris', 'aksesoris', 7, 1),
  ('Lainnya', 'lainnya', 8, 1);
