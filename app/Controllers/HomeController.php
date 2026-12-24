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

        $q              = trim((string) ($_GET['q'] ?? ''));
        $kategori       = (string) ($_GET['kategori'] ?? '');
        $kondisi        = (string) ($_GET['kondisi'] ?? '');
        $urutan         = (string) ($_GET['urutan'] ?? 'terbaru');
        $daftarKategori = $produkModel->kategori();
        $daftarKondisi  = $produkModel->kondisi();

        if (!in_array($kategori, $daftarKategori, true)) {
            $kategori = '';
        }
        if (!in_array($kondisi, $daftarKondisi, true)) {
            $kondisi = '';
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
            'kondisi'   => $kondisi,
            'ukuran'    => '',
            'harga_min' => '',
            'harga_max' => '',
        ];

        $perHalaman = 10;
        $halamanReq = max(1, (int) ($_GET['hal'] ?? 1));

        $tStart       = hrtime(true);
        $katalog      = $produkModel->paginateCatalog($filter, $urutan, $halamanReq, $perHalaman);
        $durasiMs     = round((hrtime(true) - $tStart) / 1_000_000, 3);
        $arahUrutan   = $produkModel->sortDirection($urutan);

        $produkTampil = $katalog['items'];
        $totalHasil   = $katalog['total'];
        $totalHalaman = $katalog['totalHalaman'];
        $halaman      = $katalog['halaman'];
        $activeIds    = $produkModel->filterActiveIds(array_merge($wishlistModel->ids(), $keranjangModel->ids()));

        $sudahLogin    = is_logged_in();
        $adalahPenjual = $sudahLogin && is_role('seller');
        $namaDepan     = $sudahLogin ? explode(' ', (string) ($_SESSION['nama'] ?? 'Akun'))[0] : '';
        $adaCari       = $q !== '' || $kategori !== '' || $kondisi !== '';

        view('home.index', [
            'q'               => $q,
            'kategori'        => $kategori,
            'kondisi'         => $kondisi,
            'urutan'          => $urutan,
            'arahUrutan'      => $arahUrutan,
            'durasiMs'        => $durasiMs,
            'daftarUrutan'    => $daftarUrutan,
            'daftarKategori'  => $daftarKategori,
            'daftarKondisi'   => $daftarKondisi,
            'produkTampil'    => $produkTampil,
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

        $activeIds     = $produkModel->filterActiveIds(array_merge($wishlistModel->ids(), $keranjangModel->ids()));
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

        $produkTokoSemua = $produkModel->getActiveByTokoId($idToko);
        $activeIds       = $produkModel->filterActiveIds(array_merge($wishlistModel->ids(), $keranjangModel->ids()));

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
            'kondisi'   => $kondisi,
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
