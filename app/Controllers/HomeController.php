<?php

namespace App\Controllers;

use App\Models\Keranjang;
use App\Models\Produk;
use App\Models\Toko;
use App\Models\Wishlist;

class HomeController
{
    public function index(): void
    {
        $produkModel    = new Produk();
        $keranjangModel = new Keranjang();
        $wishlistModel  = new Wishlist();

        $q        = trim((string) ($_GET['q'] ?? ''));
        $kategori = (string) ($_GET['kategori'] ?? '');
        $urutan   = (string) ($_GET['urutan'] ?? 'terbaru');

        if (!in_array($kategori, $produkModel->kategori(), true)) {
            $kategori = '';
        }

        $daftarUrutan = [
            'terbaru'  => 'Terbaru',
            'termurah' => 'Termurah',
            'termahal' => 'Termahal',
            'rating'   => 'Rating Tertinggi',
            'nama'     => 'Nama A-Z',
        ];
        if (!array_key_exists($urutan, $daftarUrutan)) {
            $urutan = 'terbaru';
        }

        $filter = [
            'q'         => $q,
            'kategori'  => $kategori,
            'kondisi'   => '',
            'ukuran'    => '',
            'harga_min' => '',
            'harga_max' => '',
        ];

        $semuaProduk = $produkModel->all();
        $activeIds   = array_column($semuaProduk, 'id');

        // [DAA] Pipeline Linear Search / Filtering O(n) dilanjutkan Quick Sort O(n log n)
        $tStart      = hrtime(true);
        $terfilter   = $produkModel->filter($semuaProduk, $filter);
        $hasil       = $produkModel->sort($terfilter, $urutan);
        $durasiMs    = round((hrtime(true) - $tStart) / 1_000_000, 3);
        $arahUrutan  = $produkModel->sortDirection($urutan);

        // [DAA] Array Slicing / Pagination O(k): ambil subset produk untuk halaman aktif
        $perHalaman   = 6;
        $totalHasil   = count($hasil);
        $totalHalaman = max(1, (int) ceil($totalHasil / $perHalaman));
        $halaman      = min(max(1, (int) ($_GET['hal'] ?? 1)), $totalHalaman);
        $produkTampil = array_slice($hasil, ($halaman - 1) * $perHalaman, $perHalaman);

        $sudahLogin    = is_logged_in();
        $adalahPenjual = $sudahLogin && is_role('seller');
        $namaDepan     = $sudahLogin ? explode(' ', (string) ($_SESSION['nama'] ?? 'Akun'))[0] : '';
        $adaCari       = $q !== '' || $kategori !== '';
        $tokoCocok     = $q !== '' ? (new Toko())->searchVerified($q) : [];

        view('home.index', [
            'q'               => $q,
            'kategori'        => $kategori,
            'urutan'          => $urutan,
            'arahUrutan'      => $arahUrutan,
            'durasiMs'        => $durasiMs,
            'daftarUrutan'    => $daftarUrutan,
            'daftarKategori'  => $produkModel->kategori(),
            'produkTampil'    => $produkTampil,
            'tokoCocok'       => $tokoCocok,
            'totalHasil'      => $totalHasil,
            'totalHalaman'    => $totalHalaman,
            'halaman'         => $halaman,
            'sudahLogin'      => $sudahLogin,
            'adalahPenjual'   => $adalahPenjual,
            'namaDepan'       => $namaDepan,
            'adaCari'         => $adaCari,
            'jumlahWishlist'  => $wishlistModel->count($activeIds),
            'jumlahKeranjang' => $keranjangModel->jumlahQty($activeIds),
        ]);
    }

    /**
     * Halaman pencarian dan direktori toko terverifikasi.
     */
    public function toko(): void
    {
        $produkModel    = new Produk();
        $tokoModel      = new Toko();
        $keranjangModel = new Keranjang();
        $wishlistModel  = new Wishlist();

        $qToko = trim((string) ($_GET['q'] ?? ''));

        $tStart   = hrtime(true);
        $tokoList = $tokoModel->searchVerified($qToko);
        $durasiMs = round((hrtime(true) - $tStart) / 1_000_000, 3);

        $activeIds     = array_column($produkModel->all(), 'id');
        $sudahLogin    = is_logged_in();
        $adalahPenjual = $sudahLogin && is_role('seller');
        $namaDepan     = $sudahLogin ? explode(' ', (string) ($_SESSION['nama'] ?? 'Akun'))[0] : '';

        view('home.toko', [
            'qToko'           => $qToko,
            'tokoList'        => $tokoList,
            'durasiMs'        => $durasiMs,
            'sudahLogin'      => $sudahLogin,
            'adalahPenjual'   => $adalahPenjual,
            'namaDepan'       => $namaDepan,
            'jumlahWishlist'  => $wishlistModel->count($activeIds),
            'jumlahKeranjang' => $keranjangModel->jumlahQty($activeIds),
        ]);
    }

    /**
     * Halaman profil & katalog khusus satu toko (ala Shopee).
     */
    public function tokoDetail(): void
    {
        $produkModel    = new Produk();
        $tokoModel      = new Toko();
        $keranjangModel = new Keranjang();
        $wishlistModel  = new Wishlist();

        $idToko = (int) ($_GET['id'] ?? 0);
        $toko   = $idToko > 0 ? $tokoModel->findById($idToko) : null;

        if ($toko === null || ($toko['status_verifikasi'] ?? '') !== 'terverifikasi') {
            $_SESSION['flash_error'] = 'Toko tidak ditemukan atau belum terverifikasi.';
            redirect('/toko');
        }

        $semuaProduk     = $produkModel->all();
        $activeIds       = array_column($semuaProduk, 'id');
        $produkTokoSemua = array_values(array_filter(
            $semuaProduk,
            fn(array $p): bool => (int) ($p['toko_id'] ?? 0) === $idToko
        ));

        $kategoriToko = [];
        foreach ($produkTokoSemua as $p) {
            $kat = (string) ($p['kategori'] ?? '');
            if ($kat !== '' && !in_array($kat, $kategoriToko, true)) {
                $kategoriToko[] = $kat;
            }
        }

        $q        = trim((string) ($_GET['q'] ?? ''));
        $kategori = (string) ($_GET['kategori'] ?? '');
        $urutan   = (string) ($_GET['urutan'] ?? 'terbaru');

        if (!in_array($kategori, $kategoriToko, true)) {
            $kategori = '';
        }

        $daftarUrutan = [
            'terbaru'  => 'Terbaru',
            'termurah' => 'Harga Terendah',
            'termahal' => 'Harga Tertinggi',
            'nama'     => 'Nama A-Z',
        ];
        if (!array_key_exists($urutan, $daftarUrutan)) {
            $urutan = 'terbaru';
        }

        $filter = [
            'q'         => $q,
            'kategori'  => $kategori,
            'kondisi'   => '',
            'ukuran'    => '',
            'harga_min' => '',
            'harga_max' => '',
        ];

        $tStart       = hrtime(true);
        $terfilter    = $produkModel->filter($produkTokoSemua, $filter);
        $produkTampil = $produkModel->sort($terfilter, $urutan);
        $durasiMs     = round((hrtime(true) - $tStart) / 1_000_000, 3);

        $sudahLogin       = is_logged_in();
        $adalahPenjual    = $sudahLogin && is_role('seller');
        $namaDepan        = $sudahLogin ? explode(' ', (string) ($_SESSION['nama'] ?? 'Akun'))[0] : '';
        $transaksiSelesai = (new \App\Models\Pesanan())->countCompletedByToko($idToko);
        $ulasanPembeli    = (new \App\Models\Ulasan())->getBySeller((int) $toko['user_id']);

        view('home.toko_detail', [
            'toko'             => $toko,
            'produkTokoSemua'  => $produkTokoSemua,
            'produkTampil'     => $produkTampil,
            'kategoriToko'     => $kategoriToko,
            'transaksiSelesai' => $transaksiSelesai,
            'ulasanPembeli'    => $ulasanPembeli,
            'q'                => $q,
            'kategori'         => $kategori,
            'urutan'           => $urutan,
            'daftarUrutan'     => $daftarUrutan,
            'durasiMs'         => $durasiMs,
            'sudahLogin'       => $sudahLogin,
            'adalahPenjual'    => $adalahPenjual,
            'namaDepan'        => $namaDepan,
            'jumlahWishlist'   => $wishlistModel->count($activeIds),
            'jumlahKeranjang'  => $keranjangModel->jumlahQty($activeIds),
        ]);
    }
}
