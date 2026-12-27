# Narahika Preloved Store

Marketplace barang preloved berbasis **PHP 8.3 (MVC Native)** dengan sistem **Rekening Bersama (Escrow)** untuk **Pembeli (Buyer)**, **Penjual (Seller)**, dan **Admin**.

- **Video Demo Presentasi:** [Demo Presentasi Final Project Website Narahika](https://www.youtube.com/watch?v=k7TJ07p77Os)

---

## Struktur Proyek

```text
app/
  Contracts/       MetodeBayarInterface
  Controllers/     Logika per fitur (Admin, Auth, Chat, Dashboard, Home, Keranjang, Pembayaran, Produk, Profil, Seller)
  Core/            Database (PDO singleton), BaseModel
  Helpers/         helpers.php (CSRF, flash, upload, view, url), data.php (ongkir, kurir, provinsi, QRIS SVG)
  Models/          User, Produk, Kategori, Toko, Pesanan, Keranjang, Wishlist, Retur, Ulasan, Chat, Laporan, PenarikanSaldo, Notifikasi
  Services/        AuthService, Payment/ (QrisPayment, EwalletPayment, TransferPayment)
database/          database.sql (schema lengkap + data awal)
docs/diagrams/     Diagram UML (.drawio & .png)
public/            Document root: index.php (front controller) + assets/ + uploads/
storage/ktp/       Penyimpanan privat foto KTP penjual (hanya diakses admin lewat /admin/ktp)
views/             Tampilan per halaman, dirender lewat view()
.env.example       Contoh konfigurasi environment
```

Semua request masuk ke `public/index.php`, dicocokkan dengan tabel `$routes`, diproses oleh Controller & Model, lalu ditampilkan melalui View.

---

## Cara Menjalankan (Lokal / Laragon)

1. **Siapkan Environment:**
   Salin `.env.example` menjadi `.env`, lalu sesuaikan kredensial MySQL (`DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`).
2. **Import Database:**
   Import `database/database.sql` (panduan lengkap ada di `DATABASE.md`).
3. **Jalankan Server:**
   - **Laragon (Apache):** Arahkan document root ke `public/`, atau buka `http://localhost/FP-NARAHIKA/`.
   - **Tanpa Apache (PHP Built-in Server, PHP >= 8.3):**
     ```powershell
     & "C:\laragon\bin\php\php-8.3.37-Win32-vs16-x64\php.exe" -S 127.0.0.1:8100 -t public
     ```

---

## Panduan Penggunaan Web (Alur 3 Aktor)

1. **Pembeli (Buyer)**
   - Jelajahi katalog di `/`, gunakan pencarian, filter kategori/kondisi (`Like New`, `Good Condition`, `Minus`), dan urutkan harga.
   - Simpan barang ke `/wishlist` atau ajukan tawaran harga di `/chat` (tersedia pilihan cepat, tombol `+`/`−`, dan input Rupiah manual).
   - Tambahkan ke `/keranjang` (atau **Beli Harga Nego**), isi alamat & pilih kurir di `/keranjang/checkout`, konfirmasi ringkasan, lalu pilih metode bayar (`QRIS`, `E-Wallet`, `Rekening Bersama`, `COD`, atau `Saldo Narahika`) di `/pembayaran`.
   - Setelah barang dikirim penjual, konfirmasi **Barang Diterima** di `/pembayaran/status` untuk meneruskan dana escrow ke penjual, lalu beri rating di `/profil/rating`. Jika barang bermasalah, ajukan retur dari halaman status pesanan.

2. **Penjual (Seller)**
   - Ajukan pendaftaran toko di `/seller/daftar` (mengunggah foto toko & KTP) hingga diverifikasi Admin.
   - Posting barang di `/produk/posting` (mendukung *drag & drop* 1–8 foto, atur urutan sampul, dan crop), serta edit/hapus barang dari `/profil/penjual`.
   - Balas pesan & terima/tolak tawaran nego di `/chat`, isi **Nomor Resi** saat mengirim pesanan di `/pembayaran/status`, konfirmasi barang retur diterima, dan tarik saldo hasil penjualan di `/seller/saldo`.

3. **Admin**
   - Khusus moderasi & verifikasi (dipisahkan dari alur belanja pembeli/penjual): kelola verifikasi toko baru (akses foto KTP privat via `/admin/ktp`), validasi barang baru, proses retur/sengketa, penarikan saldo penjual, kategori, dan laporan produk/pengguna di `/admin`.

### Ringkasan Tahapan Status Pesanan (Escrow)

1. **`diproses`**: Pesanan dibuat setelah pembayaran terverifikasi (dana non-COD ditahan di *escrow* Narahika) atau konfirmasi COD, menunggu penjual mengirim barang.
2. **`dikirim`**: Penjual mengisi nomor resi melalui `/pembayaran/status`; pembeli menunggu paket tiba.
3. **`selesai`**: Pembeli mengonfirmasi **Barang Diterima** — status pengiriman menjadi `diterima` dan dana *escrow* (dikurangi komisi platform 5%) diteruskan ke saldo toko penjual.
4. **`dibatalkan`**: Pesanan dibatalkan; produk dikembalikan ke status `aktif` dan dana non-COD dikembalikan (*refund*) ke Saldo Narahika pembeli.

---

## Rute Utama

| URL | Halaman / Fungsi |
|---|---|
| `/` | Katalog produk + filter & pencarian |
| `/login`, `/register`, `/forgot-password`, `/reset-password` | Autentikasi & reset password |
| `/produk/detail?id=1` | Detail produk |
| `/produk/posting`, `/produk/edit?id=1` | Posting & edit barang (Seller) |
| `/wishlist`, `/keranjang` | Wishlist & keranjang belanja |
| `/keranjang/checkout` → `/keranjang/ringkasan` | Alamat, ongkir, & ringkasan pesanan |
| `/pembayaran` → `/pembayaran/status` | Pilih metode bayar, instruksi, & lacak/retur pesanan |
| `/profil/pembeli`, `/profil/penjual`, `/profil/edit`, `/profil/alamat`, `/profil/riwayat`, `/profil/rating` | Profil, alamat, riwayat transaksi, & ulasan |
| `/seller/daftar`, `/seller/saldo` | Pendaftaran toko & penarikan saldo |
| `/chat` | Pesan & negosiasi harga |
| `/admin`, `/admin/ktp` | Panel verifikasi toko, validasi produk, retur, laporan, saldo, kategori, & akses KTP privat |

Aksi `POST` memakai awalan `/aksi/...` (wishlist, keranjang, checkout, bayar, status-pesanan, retur, laporan, chat, profil/nama, produk/hapus, jadi-penjual, tarik-saldo, admin/*).

---

## Tim / Kontributor

| Nama | NIM | GitHub | Bagian / Mata Kuliah |
|---|---|---|---|
| Nabil Maliqi Ramadhan | 2541655201028 | [@nabilm-dev](https://github.com/nabilm-dev) | Front-End, Back-End, Database, Diagram & Dokumentasi (Pemweb, PBO, Basis Data, ADBO & DAA) |
| Kaka Muhamad Dahlan | 2541655201044 | [@KakaMuhamadDahlan](https://github.com/KakaMuhamadDahlan) | Diagram (Analisis & Desain Berorientasi Objek) |
| Muhamad Rafi Fadhillah | 2541655201025 | [@rafifdhllh99](https://github.com/rafifdhllh99) | Database (Basis Data) |
| Hildan Hendawan | 2541655201054 | [@hildanhendawan](https://github.com/hildanhendawan) | Diagram (Analisis & Desain Berorientasi Objek) |
