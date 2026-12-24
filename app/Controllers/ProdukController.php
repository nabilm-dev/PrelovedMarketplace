<?php

namespace App\Controllers;

use App\Models\Keranjang;
use App\Models\Laporan;
use App\Models\Produk;
use App\Models\Toko;
use App\Models\User;
use App\Models\Wishlist;

class ProdukController
{
    public function index(): void
    {
        redirect('/');
    }

    public function detail(): void
    {
        $produkModel    = new Produk();
        $wishlistModel  = new Wishlist();
        $keranjangModel = new Keranjang();

        $id             = (int) ($_GET['id'] ?? 0);
        $produk         = $id > 0 ? $produkModel->findForDetail($id, (int) ($_SESSION['user_id'] ?? 0), is_role('admin')) : null;
        $produkTokoLain = $produk !== null
            ? $produkModel->getRelatedByToko((int) $produk['toko_id'], (int) $produk['id'], 3)
            : [];
        $activeIds = $produkModel->filterActiveIds(array_merge($wishlistModel->ids(), $keranjangModel->ids()));

        view('produk.detail', [
            'title'           => 'Detail Produk',
            'produk'          => $produk,
            'produkTokoLain'  => $produkTokoLain,
            'jumlahWishlist'  => $wishlistModel->count($activeIds),
            'jumlahKeranjang' => $keranjangModel->jumlahQty($activeIds),
        ]);
    }

    public function wishlist(): void
    {
        require_login();
        block_admin_shopping();

        $produkModel    = new Produk();
        $wishlistModel  = new Wishlist();
        $keranjangModel = new Keranjang();

        $wishlistIds    = $wishlistModel->ids();
        $produkByIdMap  = [];
        foreach ($produkModel->findByIds($wishlistIds) as $item) {
            $produkByIdMap[(int) $item['id']] = $item;
        }
        $produkWishlist = [];
        foreach ($wishlistIds as $wid) {
            if (isset($produkByIdMap[$wid])) {
                $produkWishlist[] = $produkByIdMap[$wid];
            }
        }

        $activeIds = $produkModel->filterActiveIds(array_merge($wishlistIds, $keranjangModel->ids()));

        view('produk.wishlist', [
            'title'           => 'Wishlist',
            'produkWishlist'  => $produkWishlist,
            'jumlahWishlist'  => $wishlistModel->count($activeIds),
            'jumlahKeranjang' => $keranjangModel->jumlahQty($activeIds),
        ]);
    }

    public function posting(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->simpanPosting();
            return;
        }

        $produkModel = new Produk();
        $toko        = is_logged_in() ? (new Toko())->findByUserId((int) $_SESSION['user_id']) : null;
        view('produk.posting', [
            'title'          => 'Posting Barang',
            'toko'           => $toko,
            'daftarKategori' => $produkModel->kategori(),
            'daftarUkuran'   => $produkModel->ukuran(),
            'ukuranMap'      => $produkModel->ukuranMap(),
        ]);
    }

    private function simpanPosting(): void
    {
        require_role('seller');

        if (!verify_csrf()) {
            $_SESSION['flash_error'] = 'Sesi kedaluwarsa. Muat ulang halaman dan coba lagi.';
            redirect('/produk/posting');
        }

        $userId      = (int) $_SESSION['user_id'];
        $produkModel = new Produk();
        $kategoriMap = $produkModel->kategoriMap();
        $toko        = (new Toko())->findByUserId($userId);

        if (!$toko || $toko['status_verifikasi'] !== 'terverifikasi') {
            $_SESSION['flash_error'] = 'Toko kamu belum terverifikasi.';
            redirect('/produk/posting');
        }

        $old     = [];
        $kembali = function (string $pesan) use (&$old): void {
            $_SESSION['flash_error'] = $pesan;
            $_SESSION['flash_old']   = $old;
            redirect('/produk/posting');
        };

        $payload = $this->validasiInputProduk(
            $produkModel,
            $kategoriMap,
            $kembali,
            $old,
            (string) ($toko['provinsi'] ?? ''),
            (string) ($toko['kota'] ?? '')
        );

        // Validasi dan upload 1-8 foto
        $filesRaw = $_FILES['foto'] ?? null;
        $fotoList = [];
        if (is_array($filesRaw) && isset($filesRaw['name']) && is_array($filesRaw['name'])) {
            $jumlah = count($filesRaw['name']);
            for ($i = 0; $i < $jumlah; $i++) {
                if (($filesRaw['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                $fotoList[] = [
                    'name'     => $filesRaw['name'][$i],
                    'type'     => $filesRaw['type'][$i],
                    'tmp_name' => $filesRaw['tmp_name'][$i],
                    'error'    => $filesRaw['error'][$i],
                    'size'     => $filesRaw['size'][$i],
                ];
            }
        }

        if (count($fotoList) < 1 || count($fotoList) > 8) {
            $kembali('Unggah 1 sampai 8 foto/video barang.');
        }

        $uploadedPaths = [];
        try {
            foreach ($fotoList as $f) {
                $path = upload_media_retur($f, 'produk', 5 * 1024 * 1024, 25 * 1024 * 1024);
                if ($path !== null) {
                    $uploadedPaths[] = $path;
                }
            }
        } catch (\RuntimeException $e) {
            foreach ($uploadedPaths as $p) {
                if (is_file(BASE_PATH . '/public/' . $p)) {
                    @unlink(BASE_PATH . '/public/' . $p);
                }
            }
            $kembali($e->getMessage());
        }

        // Pastikan minimal ada 1 foto untuk sampul katalog (urutkan foto pertama ke indeks 0)
        $firstImageIdx = null;
        foreach ($uploadedPaths as $idx => $p) {
            if (!is_video_path($p)) {
                $firstImageIdx = $idx;
                break;
            }
        }
        if ($firstImageIdx === null) {
            foreach ($uploadedPaths as $p) {
                if (is_file(BASE_PATH . '/public/' . $p)) {
                    @unlink(BASE_PATH . '/public/' . $p);
                }
            }
            $kembali('Unggah minimal 1 foto barang sebagai sampul katalog.');
        }
        if ($firstImageIdx > 0) {
            $cover = $uploadedPaths[$firstImageIdx];
            unset($uploadedPaths[$firstImageIdx]);
            array_unshift($uploadedPaths, $cover);
            $uploadedPaths = array_values($uploadedPaths);
        }

        if ($produkModel->hasRecentDuplicate((int) $toko['id_toko'], $payload['judul'], (int) $payload['harga'])) {
            $_SESSION['flash_success'] = 'Barang berhasil diunggah dan menunggu validasi admin.';
            redirect('/produk/posting');
        }

        try {
            $produkModel->createListing($payload + [
                'toko_id' => (int) $toko['id_toko'],
                'user_id' => $userId,
            ], $uploadedPaths);

            foreach ((new User())->getActiveAdminIds() as $adminId) {
                simpan_notifikasi(
                    $adminId,
                    'Validasi Barang Baru',
                    "Produk \"{$payload['judul']}\" menunggu validasi admin.",
                    '/admin'
                );
            }

            $_SESSION['flash_success'] = 'Barang berhasil diunggah dan menunggu validasi admin.';
            redirect('/produk/posting');
        } catch (\Throwable $e) {
            foreach ($uploadedPaths as $p) {
                if (is_file(BASE_PATH . '/public/' . $p)) {
                    @unlink(BASE_PATH . '/public/' . $p);
                }
            }
            error_log('ProdukController::simpanPosting error: ' . $e->getMessage());
            $kembali('Gagal menyimpan barang. Silakan coba lagi.');
        }
    }

    public function wishlistAction(): void
    {
        $isAjax = (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch')
            || str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');

        if ($isAjax && !is_logged_in()) {
            $_SESSION['flash_error'] = 'Silakan masuk terlebih dahulu.';
            header('Content-Type: application/json; charset=utf-8');
            http_response_code(401);
            echo json_encode(['ok' => false, 'redirect' => url('login')]);
            exit;
        }

        require_login();
        block_admin_shopping($isAjax);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/');
        }

        if (!verify_csrf()) {
            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                http_response_code(419);
                echo json_encode(['ok' => false, 'error' => 'Sesi kedaluwarsa. Muat ulang halaman.']);
                exit;
            }
            $_SESSION['flash_error'] = 'Sesi kedaluwarsa. Coba lagi.';
            redirect('/');
        }

        $aksi     = (string) ($_POST['aksi'] ?? '');
        $id       = (int) ($_POST['id'] ?? 0);
        $produk   = $id > 0 ? (new Produk())->find($id) : null;
        $errorMsg = '';

        if ($produk !== null) {
            if ($aksi === 'wishlist') {
                (new Wishlist())->toggle($id);
            } elseif ($aksi === 'cart' || $aksi === 'buy_now') {
                if (is_logged_in() && (int) $produk['user_id'] === (int) $_SESSION['user_id']) {
                    $errorMsg = 'Kamu tidak bisa membeli produk milikmu sendiri.';
                    if (!$isAjax) {
                        $_SESSION['flash_error'] = $errorMsg;
                    }
                } else {
                    (new Keranjang())->tambah($id, (int) ($_POST['qty'] ?? 1));
                    if ($aksi === 'buy_now') {
                        redirect('/keranjang/checkout');
                    }
                }
            }
        }

        if ($isAjax) {
            $wishlistModel  = new Wishlist();
            $keranjangModel = new Keranjang();
            $activeIds      = (new Produk())->filterActiveIds(array_merge($wishlistModel->ids(), $keranjangModel->ids()));
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'ok'              => $errorMsg === '',
                'aksi'            => $aksi,
                'id'              => $id,
                'disimpan'        => $wishlistModel->has($id),
                'jumlahWishlist'  => $wishlistModel->count($activeIds),
                'jumlahKeranjang' => $keranjangModel->jumlahQty($activeIds),
                'error'           => $errorMsg,
            ]);
            exit;
        }

        $kembali = $_SERVER['HTTP_REFERER'] ?? '';
        $host    = parse_url($kembali, PHP_URL_HOST);

        if ($kembali === '' || ($host !== null && $host !== ($_SERVER['HTTP_HOST'] ?? ''))) {
            redirect('/');
        }

        redirect($kembali);
    }

    public function edit(): void
    {
        require_role('seller');

        $userId      = (int) $_SESSION['user_id'];
        $produkId    = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
        $produkModel = new Produk();
        $produk      = $produkId > 0 ? $produkModel->findOwnedByUser($produkId, $userId) : null;

        if (!$produk) {
            $_SESSION['flash_error'] = 'Produk tidak ditemukan atau bukan milik tokomu.';
            redirect('/profil/penjual');
        }

        if ($produk['status'] === 'terjual') {
            $_SESSION['flash_error'] = 'Produk yang sudah terjual tidak dapat diedit.';
            redirect('/profil/penjual');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->simpanEdit($produkModel, $produk, $userId);
            return;
        }

        view('produk.edit', [
            'title'          => 'Edit Barang',
            'produk'         => $produk,
            'daftarKategori' => $produkModel->kategori(),
            'daftarUkuran'   => $produkModel->ukuran(),
            'ukuranMap'      => $produkModel->ukuranMap(),
        ]);
    }

    private function simpanEdit(Produk $produkModel, array $produk, int $userId): void
    {
        if (!verify_csrf()) {
            $_SESSION['flash_error'] = 'Sesi kedaluwarsa. Muat ulang halaman dan coba lagi.';
            redirect('/produk/edit?id=' . (int) $produk['id_produk']);
        }

        $produkId    = (int) $produk['id_produk'];
        $kategoriMap = $produkModel->kategoriMap();
        $old         = [];
        $kembali     = function (string $pesan) use ($produkId): void {
            $_SESSION['flash_error'] = $pesan;
            redirect('/produk/edit?id=' . $produkId);
        };

        $payload = $this->validasiInputProduk(
            $produkModel,
            $kategoriMap,
            $kembali,
            $old,
            (string) ($produk['provinsi'] ?? 'Jawa Barat'),
            (string) ($produk['kota'] ?? '')
        );

        $produkModel->updateListing($produkId, $userId, $payload);

        if (($produk['status'] ?? '') === 'ditolak') {
            foreach ((new User())->getActiveAdminIds() as $adminId) {
                simpan_notifikasi(
                    $adminId,
                    'Validasi Ulang Barang',
                    "Produk \"{$payload['judul']}\" diperbaiki penjual dan menunggu validasi admin.",
                    '/admin'
                );
            }
            $_SESSION['flash_success'] = 'Data barang berhasil diperbarui dan diajukan ulang ke admin.';
        } else {
            $_SESSION['flash_success'] = 'Data barang berhasil diperbarui.';
        }
        redirect('/profil/penjual');
    }

    private function validasiInputProduk(
        Produk $produkModel,
        array $kategoriMap,
        callable $kembali,
        array &$old,
        string $fallbackProvinsi = 'Jawa Barat',
        string $fallbackKota = ''
    ): array {
        $judul        = trim((string) ($_POST['judul'] ?? ''));
        $kategori     = trim((string) ($_POST['kategori'] ?? ''));
        $ukuranInput  = trim((string) ($_POST['ukuran'] ?? ''));
        $ukuranCustom = trim((string) ($_POST['ukuran_custom'] ?? ''));
        $ukuran       = $ukuranInput === '__custom__' ? $ukuranCustom : $ukuranInput;
        $berat        = (int) ($_POST['berat'] ?? 0);
        $kondisi   = trim((string) ($_POST['kondisi'] ?? ''));
        $deskripsi = trim((string) ($_POST['deskripsi'] ?? ''));
        $harga     = (int) ($_POST['harga'] ?? 0);
        $bisaNego  = isset($_POST['bisa_nego']) ? 1 : 0;
        $provinsi  = trim((string) ($_POST['provinsi'] ?? ''));
        $kota      = trim((string) ($_POST['kota'] ?? ''));
        $lokasi    = trim((string) ($_POST['lokasi'] ?? ''));
        if ($lokasi === '' && ($kota !== '' || $provinsi !== '')) {
            $lokasi = trim(implode(', ', array_filter([$kota, $provinsi])));
        }
        $metode    = trim((string) ($_POST['metode'] ?? ''));

        $old = compact('judul', 'kategori', 'ukuran', 'berat', 'kondisi', 'deskripsi', 'harga', 'bisaNego', 'provinsi', 'kota', 'lokasi', 'metode');

        if (mb_strlen($judul) < 3 || mb_strlen($judul) > 150) {
            $kembali('Judul barang harus 3-150 karakter.');
        }
        if (!isset($kategoriMap[$kategori])) {
            $kembali('Pilih kategori yang valid.');
        }
        if ($ukuran === '' || mb_strlen($ukuran) > 20) {
            $kembali('Ukuran wajib diisi (maksimal 20 karakter, misal: L, 42, 256GB, atau -).');
        }
        if ($berat < 1 || $berat > 50000) {
            $kembali('Berat barang harus antara 1 - 50.000 gram.');
        }
        if (!in_array($kondisi, ['like_new', 'bekas_baik', 'ada_minus'], true)) {
            $kembali('Pilih kondisi barang.');
        }
        if (mb_strlen($deskripsi) < 5 || mb_strlen($deskripsi) > 2000) {
            $kembali('Deskripsi barang harus 5-2000 karakter.');
        }
        if ($harga < 1000) {
            $kembali('Harga minimal Rp1.000.');
        }
        if ($provinsi !== '' || $kota !== '') {
            if (!in_array($provinsi, daftarProvinsi(), true)) {
                $kembali('Pilih provinsi asal barang yang valid.');
            }
            if ($kota === '' || mb_strlen($kota) > 100) {
                $kembali('Pilih kota / kabupaten asal barang.');
            }
            $lokasi = mb_substr($kota . ', ' . $provinsi, 0, 150);
        } else {
            if (mb_strlen($lokasi) < 3 || mb_strlen($lokasi) > 150) {
                $kembali('Lokasi barang wajib diisi (minimal 3 karakter).');
            }
            $bagian   = array_map('trim', explode(',', $lokasi));
            $provinsi = count($bagian) > 1 ? array_pop($bagian) : $fallbackProvinsi;
            $kota     = $bagian ? implode(', ', $bagian) : ($fallbackKota !== '' ? $fallbackKota : $lokasi);
        }
        if (!in_array($metode, ['kirim', 'cod', 'keduanya'], true)) {
            $kembali('Pilih metode penyerahan.');
        }

        return [
            'kategori_id' => $kategoriMap[$kategori],
            'judul'       => $judul,
            'ukuran'      => $ukuran,
            'kondisi'     => $kondisi,
            'harga'       => $harga,
            'berat_gram'  => $berat,
            'lokasi'      => $lokasi,
            'provinsi'    => $provinsi ?: 'Jawa Barat',
            'kota'        => $kota ?: $lokasi,
            'bisa_nego'   => $bisaNego,
            'metode'      => $metode,
            'deskripsi'   => $deskripsi,
        ];
    }

    public function hapusAction(): void
    {
        require_role('seller');
        require_post_csrf('/profil/penjual');

        $userId   = (int) $_SESSION['user_id'];
        $produkId = (int) ($_POST['id_produk'] ?? 0);

        if ($produkId > 0 && (new Produk())->softDeleteOwned($produkId, $userId)) {
            $_SESSION['flash_success'] = 'Barang berhasil dihapus dari toko.';
        } else {
            $_SESSION['flash_error'] = 'Barang tidak dapat dihapus (tidak ditemukan atau sudah terjual).';
        }

        redirect('/profil/penjual');
    }

    public function laporkanAction(): void
    {
        require_login();
        require_post_csrf('/');

        if (is_role('admin')) {
            $_SESSION['flash_error'] = 'Akun admin tidak dapat mengirim laporan.';
            redirect('/');
        }

        $userId    = (int) $_SESSION['user_id'];
        $tipe      = (string) ($_POST['tipe'] ?? 'produk');
        $targetId  = (int) ($_POST['target_id'] ?? 0);
        $alasan    = trim((string) ($_POST['alasan'] ?? ''));
        $deskripsi = trim((string) ($_POST['deskripsi'] ?? ''));

        $backUrl = $tipe === 'toko'
            ? '/toko/detail?id=' . $targetId
            : '/produk/detail?id=' . $targetId;

        if (!in_array($tipe, ['produk', 'toko'], true) || $targetId <= 0) {
            $_SESSION['flash_error'] = 'Target laporan tidak valid.';
            redirect('/');
        }

        if (mb_strlen($alasan) < 3 || mb_strlen($alasan) > 100) {
            $_SESSION['flash_error'] = 'Alasan laporan wajib diisi (3-100 karakter).';
            redirect($backUrl);
        }

        if ($tipe === 'produk') {
            $target = (new Produk())->findBasic($targetId);
            if (!$target) {
                $_SESSION['flash_error'] = 'Produk tidak ditemukan.';
                redirect('/');
            }
            if ((int) $target['user_id'] === $userId) {
                $_SESSION['flash_error'] = 'Kamu tidak bisa melaporkan produk milikmu sendiri.';
                redirect($backUrl);
            }
            $labelTarget = $target['judul'];
        } else {
            $target = (new Toko())->findById($targetId);
            if (!$target) {
                $_SESSION['flash_error'] = 'Toko tidak ditemukan.';
                redirect('/');
            }
            if ((int) $target['user_id'] === $userId) {
                $_SESSION['flash_error'] = 'Kamu tidak bisa melaporkan tokomu sendiri.';
                redirect($backUrl);
            }
            $labelTarget = $target['nama_toko'];
        }

        $laporanModel = new Laporan();
        if ($laporanModel->hasRecentPending($userId, $tipe, $targetId)) {
            $_SESSION['flash_error'] = 'Kamu sudah memiliki laporan yang sedang diproses untuk item ini.';
            redirect($backUrl);
        }

        $laporanModel->create($userId, $tipe, $targetId, $alasan, mb_substr($deskripsi, 0, 1000));

        foreach ((new User())->getActiveAdminIds() as $adminId) {
            simpan_notifikasi(
                $adminId,
                'Laporan Baru Masuk',
                "Ada laporan {$tipe} \"{$labelTarget}\" ({$alasan}).",
                '/admin'
            );
        }

        $_SESSION['flash_success'] = 'Laporan berhasil dikirim dan akan ditinjau oleh admin.';
        redirect($backUrl);
    }
}
