<?php

namespace App\Controllers;

use App\Models\Chat;
use App\Models\Keranjang;
use App\Models\Produk;
use App\Models\User;
use App\Models\Wishlist;

class KeranjangController
{
    public function index(): void
    {
        require_login();
        block_admin_shopping();

        $produkModel    = new Produk();
        $keranjangModel = new Keranjang();
        $wishlistModel  = new Wishlist();

        $produkCart = $produkModel->findByIds($keranjangModel->ids());
        $isi        = $keranjangModel->isi($produkCart);
        $activeIds  = $produkModel->filterActiveIds(array_merge($wishlistModel->ids(), $keranjangModel->ids()));

        view('keranjang.keranjang', [
            'title'           => 'Keranjang',
            'isi'             => $isi,
            'jumlahItem'      => keranjangJumlahItem($isi),
            'subtotal'        => keranjangSubtotal($isi),
            'berat'           => keranjangBerat($isi),
            'jumlahKeranjang' => $keranjangModel->jumlahQty($activeIds),
            'jumlahWishlist'  => $wishlistModel->count($activeIds),
        ]);
    }

    public function ongkir(): void
    {
        view('keranjang.ongkir', ['title' => 'Cek Ongkir']);
    }

    public function ringkasan(): void
    {
        require_login();
        view('keranjang.ringkasan', ['title' => 'Ringkasan']);
    }

    public function action(): void
    {
        require_login();
        block_admin_shopping();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/keranjang');
        }

        if (!verify_csrf()) {
            $_SESSION['flash_error'] = 'Sesi kedaluwarsa. Coba lagi.';
            redirect('/keranjang');
        }

        $aksi = (string) ($_POST['aksi'] ?? '');
        $id   = (int) ($_POST['id'] ?? 0);

        $keranjang = new Keranjang();

        if ($aksi === 'ubah') {
            $keranjang->setQty($id, (int) ($_POST['qty'] ?? 1));
        } elseif ($aksi === 'hapus') {
            $keranjang->hapus($id);
        } elseif ($aksi === 'tambah') {
            $produk = $id > 0 ? (new Produk())->find($id) : null;
            if ($produk !== null) {
                if (is_logged_in() && (int) $produk['user_id'] === (int) $_SESSION['user_id']) {
                    $_SESSION['flash_error'] = 'Kamu tidak bisa membeli produk milikmu sendiri.';
                } else {
                    $keranjang->tambah($id, (int) ($_POST['qty'] ?? 1));
                }
            }
        } elseif ($aksi === 'kosongkan') {
            $keranjang->kosongkan();
        }

        redirect('/keranjang');
    }

    public function checkout(): void
    {
        require_login();
        block_admin_shopping();

        $produkModel    = new Produk();
        $keranjangModel = new Keranjang();
        $wishlistModel  = new Wishlist();
        $produkCart     = $produkModel->findByIds($keranjangModel->ids());
        $activeIds      = $produkModel->filterActiveIds(array_merge($wishlistModel->ids(), $keranjangModel->ids()));
        $isiSemua       = $keranjangModel->isi($produkCart);

        if (isset($_GET['pilih'])) {
            $pilihIds = array_values(array_filter(array_map('intval', explode(',', (string) $_GET['pilih']))));
            $_SESSION['checkout_pilih'] = $pilihIds;
        } elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
            unset($_SESSION['checkout_pilih']);
        }
        $pilihIds = is_array($_SESSION['checkout_pilih'] ?? null) ? $_SESSION['checkout_pilih'] : [];

        $isi = $pilihIds
            ? array_values(array_filter($isiSemua, fn(array $b): bool => in_array((int) $b['produk']['id'], $pilihIds, true)))
            : $isiSemua;

        if (!$isi && $isiSemua) {
            $isi = $isiSemua;
        }

        if ($isi) {
            $checkoutProdIds = array_map(fn(array $b): int => (int) $b['produk']['id'], $isi);
            $acceptedOffers  = (new Chat())->getAcceptedOffersForProducts((int) $_SESSION['user_id'], $checkoutProdIds);
            foreach ($isi as &$baris) {
                $pid        = (int) $baris['produk']['id'];
                $hargaAsli  = (int) $baris['produk']['harga'];
                $hargaNego  = $acceptedOffers[$pid] ?? 0;
                if ($hargaNego > 0 && $hargaNego < $hargaAsli) {
                    $baris['produk']['harga'] = $hargaNego;
                    $baris['subtotal']        = $hargaNego * (int) $baris['qty'];
                }
            }
            unset($baris);
        }

        $tokoIdsCheckout = array_unique(array_map(
            fn(array $b): int => (int) ($b['produk']['toko_id'] ?? 0),
            $isi
        ));
        if (count($tokoIdsCheckout) > 1) {
            $_SESSION['flash_error'] = 'Checkout hanya bisa dilakukan untuk 1 toko per transaksi karena asal pengiriman dan beratnya berbeda. Silakan pilih barang dari satu toko saja.';
            redirect('/keranjang');
        }

        $jumlahItem  = keranjangJumlahItem($isi);
        $subtotal    = keranjangSubtotal($isi);
        $berat       = keranjangBerat($isi);
        $jumlahNav   = (new Keranjang())->jumlahQty($activeIds);

        $asalProvinsi = '';
        if (count($isi) > 0) {
            $asalProvinsi = trim((string) ($isi[0]['produk']['provinsi'] ?? ''));
            if ($asalProvinsi === '') {
                $bagian       = explode(',', $isi[0]['produk']['lokasi']);
                $asalProvinsi = trim((string) end($bagian));
            }
        }

        $profilUser = (new User())->getAddress((int) $_SESSION['user_id']) ?? [];

        $daftarProvinsi = daftarProvinsi();

        $data = [
            'nama'      => $profilUser['nama'] ?? ($_SESSION['nama'] ?? ''),
            'no_hp'     => (string) ($profilUser['no_hp'] ?? ''),
            'alamat'    => (string) ($profilUser['alamat'] ?? ''),
            'provinsi'  => (string) ($profilUser['provinsi'] ?? ''),
            'kota'      => (string) ($profilUser['kota'] ?? ''),
            'kecamatan' => (string) ($profilUser['kecamatan'] ?? ''),
            'kode_pos'  => (string) ($profilUser['kode_pos'] ?? ''),
            'catatan'   => '',
            'kurir'     => 'JNE',
        ];

        $errors    = [];
        $tahap     = 'alamat';
        $opsiKurir = [];

        $alamatProfilLengkap = $data['nama'] !== ''
            && preg_match('/^[0-9+ ]{9,15}$/', $data['no_hp']) === 1
            && mb_strlen($data['alamat']) >= 10
            && in_array($data['provinsi'], $daftarProvinsi, true)
            && $data['kota'] !== ''
            && $data['kecamatan'] !== '';

        if ($_SERVER['REQUEST_METHOD'] === 'GET' && $alamatProfilLengkap) {
            $tahap = 'kirim';
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verify_csrf()) {
                $errors[] = 'Sesi kedaluwarsa. Muat ulang halaman dan coba lagi.';
            }

            if ($jumlahItem === 0) {
                $_SESSION['flash_error'] = 'Keranjang kosong. Pilih barang dulu sebelum checkout.';
                redirect('/keranjang');
            }

            $aksi = (string) ($_POST['aksi'] ?? '');

            foreach ($data as $kunci => $nilai) {
                $data[$kunci] = trim((string) ($_POST[$kunci] ?? $nilai));
            }
            $kelurahan = trim((string) ($_POST['kelurahan'] ?? ''));
            if ($kelurahan !== '') {
                $alamatBersih   = (string) preg_replace('/^Kel\.\/Desa\s+[^,]+(?:,\s*)?/i', '', $data['alamat']);
                $data['alamat'] = $alamatBersih !== '' ? ('Kel./Desa ' . $kelurahan . ', ' . $alamatBersih) : ('Kel./Desa ' . $kelurahan);
            }

            if ($data['nama'] === '') {
                $errors[] = 'Nama penerima wajib diisi.';
            }
            if (!preg_match('/^[0-9+ ]{9,15}$/', $data['no_hp'])) {
                $errors[] = 'Nomor HP tidak valid (9-15 digit).';
            }
            if (mb_strlen($data['alamat']) < 10) {
                $errors[] = 'Alamat terlalu pendek, tulis nama jalan dan nomor rumah.';
            }
            if (!in_array($data['provinsi'], $daftarProvinsi, true)) {
                $errors[] = 'Pilih provinsi tujuan yang benar.';
            }
            if ($data['kota'] === '') {
                $errors[] = 'Kota / kabupaten wajib diisi.';
            }
            if ($data['kecamatan'] === '') {
                $errors[] = 'Kecamatan wajib diisi.';
            }
            if ($data['kode_pos'] !== '' && !preg_match('/^[0-9]{5}$/', $data['kode_pos'])) {
                $errors[] = 'Kode pos harus 5 angka.';
            }
            if (!array_key_exists($data['kurir'], daftarKurir())) {
                $data['kurir'] = 'JNE';
            }

            if ($aksi === 'hitung' && count($errors) === 0) {
                if (!$alamatProfilLengkap || isset($_POST['simpan_alamat'])) {
                    (new User())->saveAddress((int) $_SESSION['user_id'], $data);
                }
                $tahap = 'kirim';
            }

            if ($aksi === 'buat') {
                if (count($errors) > 0) {
                    $tahap = 'alamat';
                } else {
                    if (!$alamatProfilLengkap || isset($_POST['simpan_alamat'])) {
                        (new User())->saveAddress((int) $_SESSION['user_id'], $data);
                    }
                    $ongkir = hitungOngkir($asalProvinsi, $data['provinsi'], $berat, $data['kurir']);

                    $_SESSION['checkout'] = [
                        'nomor'         => 'NRH-' . date('Ymd') . '-' . random_int(1000, 9999),
                        'waktu'         => date('Y-m-d H:i'),
                        'items'         => $isi,
                        'jumlah_item'   => $jumlahItem,
                        'berat'         => $berat,
                        'subtotal'      => $subtotal,
                        'ongkir'        => $ongkir,
                        'biaya_layanan' => 2000,
                        'total'         => $subtotal + $ongkir + 2000,
                        'asal'          => $asalProvinsi,
                        'alamat'        => $data,
                        'kurir'         => $data['kurir'],
                        'metode_bayar'  => 'qris',
                    ];

                    $keranjangModel = new Keranjang();
                    foreach ($isi as $bCheckout) {
                        $keranjangModel->hapus((int) $bCheckout['produk']['id']);
                    }
                    unset($_SESSION['checkout_pilih']);
                    redirect('/keranjang/ringkasan');
                }
            }
        }

        if ($tahap === 'kirim') {
            $opsiKurir = ongkirSemuaKurir($asalProvinsi, $data['provinsi'], $berat);
        }

        $ongkirTerpilih = isset($opsiKurir[$data['kurir']])
            ? (int) $opsiKurir[$data['kurir']]['biaya']
            : 0;

        $jumlahWishlist  = $wishlistModel->count($activeIds);
        $jumlahKeranjang = $jumlahNav;

        view('keranjang.checkout', compact(
            'isi',
            'jumlahItem',
            'subtotal',
            'berat',
            'jumlahKeranjang',
            'jumlahWishlist',
            'asalProvinsi',
            'daftarProvinsi',
            'data',
            'errors',
            'tahap',
            'opsiKurir',
            'ongkirTerpilih'
        ));
    }
}
