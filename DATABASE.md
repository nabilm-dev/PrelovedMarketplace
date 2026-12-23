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
| Pembeli (`buyer`) | `buyer@narahika.web.id` | Akun pembeli |
| Penjual (`seller`) | `seller@narahika.web.id` | Pemilik **Toko Narahika** (sudah terverifikasi) |
| Admin (`admin`) | `admin@narahika.web.id` | Admin panel (`/admin`) — **ganti password saat online** |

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
| `wishlist` | `Wishlist` |
| `pesanan` | `Pesanan` |
| `pesanan_item` | Detail item pesanan |
| `pembayaran` | `Pembayaran` + `status_escrow` |
| `escrow_ledger` | `EscrowLedger` (riwayat tahan / cair / refund dana escrow) |
| `pengiriman` | `Pengiriman` (`kurir`, `no_resi`, `status`) |
| `pesanan_timeline` | `PesananTimeline` (riwayat perubahan status pesanan) |
| `retur` | `Retur` |
| `ulasan` | `Ulasan` |
| `chat` | `PesanChat` + `harga_tawaran`, `status_tawaran` |
| `laporan` | `Laporan` (pengelolaan laporan & sengketa) |
| `penarikan_saldo` | `PenarikanSaldo` |
| `notifikasi` | `Notifikasi` |

---

## Relasi Antar Tabel Utama

Seluruh tabel menggunakan primary key berformat `id_<nama_tabel>` dan menjaga integritas referensi melalui *foreign key* sesuai `database/database.sql`:

| Tabel | Kolom Foreign Key | Referensi | Kardinalitas | Perilaku `ON DELETE` |
|---|---|---|---|---|
| `toko` | `user_id` | `users(id_user)` | 1:1 (`UNIQUE`) | `CASCADE` |
| `toko` | `diverifikasi_oleh` | `users(id_user)` | N:1 (nullable) | `SET NULL` |
| `produk` | `toko_id` | `toko(id_toko)` | N:1 | `CASCADE` |
| `produk` | `user_id` | `users(id_user)` | N:1 | `CASCADE` |
| `produk` | `kategori_id` | `kategori(id_kategori)` | N:1 | `RESTRICT` |
| `produk` | `divalidasi_oleh` | `users(id_user)` | N:1 (nullable) | `SET NULL` |
| `produk_foto` | `produk_id` | `produk(id_produk)` | N:1 | `CASCADE` |
| `keranjang` | `user_id`, `produk_id` | `users(id_user)`, `produk(id_produk)` | N:M (`UNIQUE` pasangan) | `CASCADE` |
| `wishlist` | `user_id`, `produk_id` | `users(id_user)`, `produk(id_produk)` | N:M (`UNIQUE` pasangan) | `CASCADE` |
| `pesanan` | `pembeli_id`, `penjual_id` | `users(id_user)` | N:1 | `RESTRICT` |
| `pesanan` | `toko_id` | `toko(id_toko)` | N:1 (nullable) | `SET NULL` |
| `pesanan_item` | `pesanan_id` | `pesanan(id_pesanan)` | N:1 | `CASCADE` |
| `pesanan_item` | `produk_id` | `produk(id_produk)` | N:1 (nullable) | `SET NULL` |
| `pembayaran` | `pesanan_id` | `pesanan(id_pesanan)` | N:1 | `CASCADE` |
| `pengiriman` | `pesanan_id` | `pesanan(id_pesanan)` | 1:1 (`UNIQUE`) | `CASCADE` |
| `pesanan_timeline` | `pesanan_id` | `pesanan(id_pesanan)` | N:1 | `CASCADE` |
| `escrow_ledger` | `pesanan_id` | `pesanan(id_pesanan)` | N:1 | `CASCADE` |
| `retur` | `pesanan_id` | `pesanan(id_pesanan)` | 1:1 (`UNIQUE`) | `CASCADE` |
| `retur` | `pembeli_id`, `diproses_oleh` | `users(id_user)` | N:1 (`diproses_oleh` nullable) | `CASCADE` / `SET NULL` |
| `ulasan` | `pesanan_id` | `pesanan(id_pesanan)` | N:1 (`UNIQUE` dgn `pembeli_id`) | `CASCADE` |
| `ulasan` | `pembeli_id`, `penjual_id` | `users(id_user)` | N:1 | `CASCADE` |
| `ulasan` | `produk_id` | `produk(id_produk)` | N:1 (nullable) | `SET NULL` |
| `chat` | `pengirim_id`, `penerima_id` | `users(id_user)` | N:1 | `CASCADE` |
| `chat` | `produk_id` | `produk(id_produk)` | N:1 (nullable) | `SET NULL` |
| `laporan` | `pelapor_id` | `users(id_user)` | N:1 | `CASCADE` |
| `penarikan_saldo` | `toko_id` | `toko(id_toko)` | N:1 | `CASCADE` |
| `penarikan_saldo` | `diproses_oleh` | `users(id_user)` | N:1 (nullable) | `SET NULL` |
| `notifikasi` | `user_id` | `users(id_user)` | N:1 | `CASCADE` |

Ringkasan alur relasi inti:
- **Pengguna & Toko:** satu `users` dapat memiliki paling banyak satu `toko` (`UNIQUE uq_toko_user`), dan admin memverifikasi toko melalui `diverifikasi_oleh`.
- **Katalog Produk:** setiap `produk` terhubung ke `toko`, pemilik (`users`), dan satu `kategori` (`RESTRICT` agar kategori terpakai tidak terhapus), serta memiliki banyak `produk_foto`.
- **Transaksi & Escrow:** `pesanan` menjadi pusat dari `pesanan_item`, `pembayaran`, `pengiriman` (1:1), `pesanan_timeline`, `escrow_ledger`, `retur` (1:1), dan `ulasan`. Relasi `produk_id` pada `pesanan_item` memakai `SET NULL` sehingga riwayat transaksi tetap aman meski produk dihapus.
- **Keuangan Penjual:** `penarikan_saldo` mencatat pengajuan pencairan saldo dari `toko` dan admin pemroses melalui `diproses_oleh`.
- **Interaksi & Moderasi:** `chat` menghubungkan dua `users` (dengan konteks `produk_id` opsional), `notifikasi` mengacu ke penerima (`users`), sedangkan `laporan` menyimpan referensi polimorfik (`tipe` + `target_id`) ke `produk`, `toko`, atau `pengguna` tanpa *foreign key* langsung.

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
