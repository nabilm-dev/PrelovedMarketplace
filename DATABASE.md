# Database Narahika

## File

- `database/database.sql` — schema lengkap + data awal (19 tabel, 3 akun demo, 1 toko terverifikasi, 8 kategori).
- `docs/diagrams/Class Diagram/Class Diagram - NRHK.png` — referensi Class Diagram yang dipetakan ke tabel database.

---

## Cara Import lewat phpMyAdmin (Lokal / Laragon)

1. Jalankan **Laragon → Start All**.
2. Buka `http://localhost/phpmyadmin`.
3. Klik tab **Import**.
4. Pilih file `database/database.sql`.
5. Klik **Go / Kirim**.

File ini sudah membuat database `narahika_db` secara otomatis.

> **Catatan untuk Shared Hosting (cPanel):**  
> Buat database terlebih dahulu lewat menu *MySQL Databases* di panel hosting, pilih database tersebut di phpMyAdmin, lalu hapus baris `CREATE DATABASE ...` dan `USE narahika_db;` (baris 14–18) di `database/database.sql` sebelum import.

---

## Cara Import lewat Terminal (Laragon)

Dari folder project:

```powershell
Get-Content database\database.sql -Raw | & "C:\laragon\bin\mysql\mysql-8.0.30-winx64\bin\mysql.exe" -u root
```

Kalau MySQL memakai password:

```powershell
Get-Content database\database.sql -Raw | & "C:\laragon\bin\mysql\mysql-8.0.30-winx64\bin\mysql.exe" -u root -p
```

> **Peringatan:** File SQL ini menjalankan `DROP TABLE IF EXISTS` untuk semua tabel. Jangan import ulang kalau sudah ada data penting.

---

## Akun Demo Awal

Semua akun demo memakai password: `password123`

| Role | Email | Keterangan |
|---|---|---|
| Pembeli (`buyer`) | `buyer@example.com` | Akun pembeli |
| Penjual (`seller`) | `seller@example.com` | Pemilik **Toko Narahika** (sudah terverifikasi) |
| Admin (`admin`) | `admin@example.com` | Admin panel (`/admin`) — **ganti password saat online** |

---

## Cek Hasil Import

```sql
USE narahika_db;
SHOW TABLES;
SELECT id_user, nama, email, role FROM users;
```

Harus muncul **19 tabel**, **3 user**, **1 toko**, dan **8 kategori** (produk awal kosong; silakan posting lewat web).

---

## Daftar Tabel dan Padanan Class Diagram

| Tabel | Padanan Class Diagram |
|---|---|
| `users` | `Buyer`, `AdminWeb` (dibedakan lewat kolom `role`, termasuk `reset_token`) |
| `toko` | `Seller` (turunan Buyer) + `status_verifikasi` & `saldo` |
| `kategori` | `Kategori` |
| `produk` | `Produk` + `status` sebagai `statusValidasi` |
| `produk_foto` | `FotoProduk` |
| `keranjang` | Keranjang belanja |
| `wishlist` | Daftar simpan barang |
| `pesanan` | `Pesanan` |
| `pesanan_item` | Detail item pesanan |
| `pembayaran` | `Pembayaran` + `status_escrow` |
| `escrow_ledger` | Riwayat tahan / cair / refund dana escrow |
| `pengiriman` | `Pengiriman` (`kurir`, `no_resi`, `status`) |
| `pesanan_timeline` | Riwayat perubahan status pesanan |
| `retur` | `Retur` |
| `ulasan` | `Ulasan` |
| `chat` | `PesanChat` + `harga_tawaran`, `status_tawaran` |
| `laporan` | Pengelolaan sengketa |
| `penarikan_saldo` | `PenarikanSaldo` |
| `notifikasi` | Notifikasi ke user |

---

## Status Produk

| Status | Arti |
|---|---|
| `menunggu` | Baru diposting seller, menunggu validasi admin |
| `aktif` | Sudah disetujui admin, tampil di katalog |
| `ditolak` | Ditolak admin (`alasan_tolak` diisi admin) |
| `terjual` | Sudah dibeli |
| `dihapus` | Dihapus oleh seller |

---

## Tes Koneksi Database

Konfigurasi database dibaca dari `.env` oleh `app/Core/Database.php`:

```powershell
& "C:\laragon\bin\php\php-8.3.37-Win32-vs16-x64\php.exe" -r "define('BASE_PATH', __DIR__); require 'app/Helpers/helpers.php'; require 'app/Core/Database.php'; load_env('.env'); \App\Core\Database::getInstance(); echo 'Koneksi OK';"
```

Jika muncul `Koneksi OK`, database siap digunakan.
