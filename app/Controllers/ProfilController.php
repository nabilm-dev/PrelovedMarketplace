<?php

namespace App\Controllers;

use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\Toko;
use App\Models\Ulasan;
use App\Models\User;

class ProfilController
{
    public function pembeli(): void
    {
        if (is_role('admin')) {
            redirect('/admin');
        }

        $sudahLogin      = is_logged_in();
        $profil          = null;
        $stats           = ['total_beli' => 0, 'pesanan_aktif' => 0, 'total_ulasan' => 0, 'rating_diberi' => 0.0];
        $ulasanDiberikan = [];
        $pesananTerbaru  = [];

        if ($sudahLogin) {
            $uid             = (int) $_SESSION['user_id'];
            $profil          = (new User())->getProfile($uid);
            $pesananModel    = new Pesanan();
            $pesananStats    = $pesananModel->getBuyerStats($uid);
            $ulasanModel     = new Ulasan();
            $ulasanStats     = $ulasanModel->getStatsByBuyer($uid);
            $stats           = array_merge($pesananStats, $ulasanStats);
            $ulasanDiberikan = $ulasanModel->getByBuyer($uid, 10);
            $pesananTerbaru  = array_slice($pesananModel->getHistory($uid, 'pembeli'), 0, 5);
        }

        view('profil.pembeli', [
            'title'           => 'Profil Pembeli',
            'profil'          => $profil,
            'stats'           => $stats,
            'ulasanDiberikan' => $ulasanDiberikan,
            'pesananTerbaru'  => $pesananTerbaru,
        ]);
    }

    public function penjual(): void
    {
        $sudahLogin       = is_logged_in();
        $userId           = (int) ($_SESSION['user_id'] ?? 0);
        $tokoIdParam      = (int) ($_GET['id'] ?? 0);
        $tokoModel        = new Toko();
        $toko             = null;
        $produkToko       = [];
        $ulasanPembeli    = [];
        $pesananPenjual   = [];
        $transaksiSelesai = 0;

        if ($tokoIdParam > 0) {
            $toko = $tokoModel->findById($tokoIdParam);
            if ($toko !== null && (!$sudahLogin || (int) $toko['user_id'] !== $userId)) {
                redirect('/toko/detail?id=' . $tokoIdParam);
            }
        } elseif ($sudahLogin) {
            $toko = $tokoModel->findByUserId($userId);
        }

        if ($toko !== null) {
            $produkToko       = (new Produk())->getByTokoId((int) $toko['id_toko']);
            $pesananModel     = new Pesanan();
            $transaksiSelesai = $pesananModel->countCompletedByToko((int) $toko['id_toko']);
            $ulasanPembeli    = (new Ulasan())->getBySeller((int) $toko['user_id']);
            if ($sudahLogin && (int) $toko['user_id'] === $userId) {
                $pesananPenjual = $pesananModel->getHistory((int) $toko['user_id'], 'penjual');
            }
        }

        view('profil.penjual', [
            'title'            => 'Profil Penjual',
            'toko'             => $toko,
            'produkToko'       => $produkToko,
            'ulasanPembeli'    => $ulasanPembeli,
            'pesananPenjual'   => $pesananPenjual,
            'transaksiSelesai' => $transaksiSelesai,
        ]);
    }

    public function edit(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->simpanProfil();
            return;
        }

        $profil = is_logged_in() ? (new User())->getProfile((int) $_SESSION['user_id']) : null;
        $toko   = is_logged_in() ? (new Toko())->findByUserId((int) $_SESSION['user_id']) : null;

        view('profil.edit', [
            'title'  => 'Edit Akun',
            'profil' => $profil,
            'toko'   => $toko,
        ]);
    }

    public function alamat(): void
    {
        if (is_role('admin')) {
            redirect('/admin');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->simpanAlamat();
            return;
        }

        $profil = is_logged_in() ? (new User())->getProfile((int) $_SESSION['user_id']) : null;
        $toko   = is_logged_in() ? (new Toko())->findByUserId((int) $_SESSION['user_id']) : null;

        view('profil.alamat', [
            'title'  => 'Edit Alamat',
            'profil' => $profil,
            'toko'   => $toko,
        ]);
    }

    private function simpanAlamat(): void
    {
        require_login();

        if (!verify_csrf()) {
            $_SESSION['flash_error'] = 'Sesi kedaluwarsa. Coba lagi.';
            redirect('/profil/alamat');
        }

        $userId    = (int) $_SESSION['user_id'];
        $alamat    = trim((string) ($_POST['alamat'] ?? ''));
        $provinsi  = trim((string) ($_POST['provinsi'] ?? ''));
        $kota      = trim((string) ($_POST['kota'] ?? ''));
        $kecamatan = trim((string) ($_POST['kecamatan'] ?? ''));
        $kelurahan = trim((string) ($_POST['kelurahan'] ?? ''));
        $kodePos   = trim((string) ($_POST['kode_pos'] ?? ''));

        $alamatBersih = (string) preg_replace('/^(?:(?:Kec\.|Kel\.\/Desa)\s+[^,]+(?:,\s*)?)+/i', '', $alamat);
        if ($kelurahan !== '') {
            $alamat = $alamatBersih !== '' ? ('Kel./Desa ' . $kelurahan . ', ' . $alamatBersih) : ('Kel./Desa ' . $kelurahan);
        } else {
            $alamat = $alamatBersih !== '' ? $alamatBersih : $alamat;
        }

        if ($provinsi !== '' && !in_array($provinsi, daftarProvinsi(), true)) {
            $_SESSION['flash_error'] = 'Provinsi tidak valid.';
            redirect('/profil/alamat');
        }
        if ($kodePos !== '' && !preg_match('/^[0-9]{5}$/', $kodePos)) {
            $_SESSION['flash_error'] = 'Kode pos harus 5 angka.';
            redirect('/profil/alamat');
        }

        (new User())->updateAddress($userId, [
            'alamat'    => $alamat !== '' ? $alamat : null,
            'provinsi'  => $provinsi !== '' ? $provinsi : null,
            'kota'      => $kota !== '' ? $kota : null,
            'kecamatan' => $kecamatan !== '' ? $kecamatan : null,
            'kode_pos'  => $kodePos !== '' ? $kodePos : null,
        ]);

        if (!empty($_POST['sync_toko'])) {
            $tokoModel = new Toko();
            $toko      = $tokoModel->findByUserId($userId);
            if ($toko && ($toko['status_verifikasi'] ?? '') === 'terverifikasi') {
                $alamatToko = $alamat;
                if ($kecamatan !== '' && stripos($alamatToko, $kecamatan) === false) {
                    $alamatToko = $alamatToko !== '' ? ('Kec. ' . $kecamatan . ', ' . $alamatToko) : ('Kec. ' . $kecamatan);
                }
                $tokoModel->updateStoreInfo((int) $toko['id_toko'], [
                    'nama_toko'     => (string) $toko['nama_toko'],
                    'slug'          => (string) $toko['slug'],
                    'deskripsi'     => (string) ($toko['deskripsi'] ?? ''),
                    'logo'          => null,
                    'provinsi'      => $provinsi !== '' ? $provinsi : (string) ($toko['provinsi'] ?? ''),
                    'kota'          => $kota !== '' ? $kota : (string) ($toko['kota'] ?? ''),
                    'alamat_pickup' => $alamatToko !== '' ? $alamatToko : (string) ($toko['alamat_pickup'] ?? ''),
                    'no_hp'         => (string) ($toko['no_hp'] ?? ''),
                ]);
            }
        }

        $_SESSION['flash_success'] = 'Alamat berhasil diperbarui.';
        redirect('/profil/alamat');
    }

    private function simpanProfil(): void
    {
        require_login();

        if (!verify_csrf()) {
            $_SESSION['flash_error'] = 'Sesi kedaluwarsa. Coba lagi.';
            redirect('/profil/edit');
        }

        $userId    = (int) $_SESSION['user_id'];
        $userModel = new User();

        $nama  = trim((string) ($_POST['nama'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $noHp  = trim((string) ($_POST['no_hp'] ?? ''));
        $bio   = trim((string) ($_POST['bio'] ?? ''));

        if (mb_strlen($nama) < 2 || mb_strlen($nama) > 100) {
            $_SESSION['flash_error'] = 'Nama lengkap harus 2-100 karakter.';
            redirect('/profil/edit');
        }
        if (!validate_email($email) || strlen($email) > 150) {
            $_SESSION['flash_error'] = 'Format email tidak valid.';
            redirect('/profil/edit');
        }

        if ($userModel->emailExistsExcept($email, $userId)) {
            $_SESSION['flash_error'] = 'Email sudah digunakan akun lain.';
            redirect('/profil/edit');
        }

        if ($noHp !== '' && !preg_match('/^[0-9+ ]{9,15}$/', $noHp)) {
            $_SESSION['flash_error'] = 'Nomor HP tidak valid (9-15 digit).';
            redirect('/profil/edit');
        }

        $fotoPath = null;
        try {
            $fotoPath = upload_gambar($_FILES['foto_profil'] ?? [], 'profil');
        } catch (\RuntimeException $e) {
            $_SESSION['flash_error'] = $e->getMessage();
            redirect('/profil/edit');
        }

        $userModel->updateAccount($userId, [
            'nama'  => $nama,
            'email' => $email,
            'no_hp' => $noHp !== '' ? $noHp : null,
            'bio'   => $bio !== '' ? mb_substr($bio, 0, 300) : null,
            'foto'  => $fotoPath,
        ]);

        if (isset($_POST['nama_toko'])) {
            $tokoModel = new Toko();
            $toko      = $tokoModel->findByUserId($userId);
            if ($toko && ($toko['status_verifikasi'] ?? '') === 'terverifikasi') {
                $namaToko      = trim((string) ($_POST['nama_toko'] ?? ''));
                $tokoNoHp      = trim((string) ($_POST['toko_no_hp'] ?? ''));
                $tokoDeskripsi = trim((string) ($_POST['toko_deskripsi'] ?? ''));

                if (mb_strlen($namaToko) < 3 || mb_strlen($namaToko) > 100) {
                    $_SESSION['flash_error'] = 'Nama toko harus 3 sampai 100 karakter.';
                    redirect('/profil/edit');
                }

                $slugDasar = trim((string) preg_replace('/[^a-z0-9]+/i', '-', strtolower($namaToko)), '-');
                $slug      = ($slugDasar !== '' ? $slugDasar : 'toko') . '-' . (int) $toko['id_toko'];

                $tokoModel->updateStoreInfo((int) $toko['id_toko'], [
                    'nama_toko'     => $namaToko,
                    'slug'          => $slug,
                    'deskripsi'     => mb_substr($tokoDeskripsi, 0, 500),
                    'logo'          => null,
                    'provinsi'      => (string) ($toko['provinsi'] ?? ''),
                    'kota'          => (string) ($toko['kota'] ?? ''),
                    'alamat_pickup' => (string) ($toko['alamat_pickup'] ?? ''),
                    'no_hp'         => $tokoNoHp !== '' ? $tokoNoHp : (string) ($toko['no_hp'] ?? ''),
                ]);
            }
        }

        $_SESSION['nama']          = $nama;
        $_SESSION['email']         = $email;
        $_SESSION['flash_success'] = 'Data akun berhasil diperbarui.';
        redirect('/profil/edit');
    }

    public function updateFoto(): void
    {
        require_login();
        require_post_csrf('/profil/pembeli');

        $userId = (int) $_SESSION['user_id'];
        try {
            $foto = upload_gambar($_FILES['foto_profil'] ?? [], 'profil');
            if ($foto !== null) {
                (new User())->updateFoto($userId, $foto);
                $_SESSION['flash_success'] = 'Foto profil berhasil diperbarui.';
            }
        } catch (\RuntimeException $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }

        redirect('/profil/pembeli');
    }

    public function updateNama(): void
    {
        require_login();
        require_post_csrf('/profil/pembeli');

        $userId = (int) $_SESSION['user_id'];
        $nama   = trim((string) ($_POST['nama'] ?? ''));
        $bio    = trim((string) ($_POST['bio'] ?? ''));

        if (mb_strlen($nama) < 2 || mb_strlen($nama) > 100) {
            $_SESSION['flash_error'] = 'Nama lengkap harus 2-100 karakter.';
            redirect('/profil/pembeli');
        }

        (new User())->updateNameAndBio($userId, $nama, $bio !== '' ? mb_substr($bio, 0, 300) : null);
        $_SESSION['nama'] = $nama;
        if (isset($_SESSION['user']) && is_array($_SESSION['user'])) {
            $_SESSION['user']['nama'] = $nama;
        }

        $_SESSION['flash_success'] = 'Nama & bio profil berhasil diperbarui.';
        redirect('/profil/pembeli');
    }

    public function riwayat(): void
    {
        if (is_role('admin')) {
            redirect('/admin');
        }

        $sudahLogin    = is_logged_in();
        $role          = $_SESSION['role'] ?? 'buyer';
        $adalahPenjual = $sudahLogin && $role === 'seller';
        $userId        = (int) ($_SESSION['user_id'] ?? 0);

        $peran = (string) ($_GET['peran'] ?? ($adalahPenjual ? 'penjual' : 'pembeli'));
        if (!in_array($peran, ['pembeli', 'penjual'], true) || (!$adalahPenjual && $peran === 'penjual')) {
            $peran = 'pembeli';
        }

        $daftarStatus = [
            'semua'               => 'Semua Status',
            'menunggu_pembayaran' => 'Menunggu Pembayaran',
            'dibayar'             => 'Dibayar',
            'diproses'            => 'Diproses',
            'dikirim'             => 'Dikirim',
            'selesai'             => 'Selesai',
            'retur'               => 'Diretur',
            'dibatalkan'          => 'Dibatalkan',
        ];

        $filterStatus = (string) ($_GET['status'] ?? 'semua');
        if (!array_key_exists($filterStatus, $daftarStatus)) {
            $filterStatus = 'semua';
        }

        $dataTampil = $sudahLogin ? (new Pesanan())->getHistory($userId, $peran, $filterStatus) : [];

        view('profil.riwayat', [
            'title'        => 'Riwayat',
            'peran'        => $peran,
            'daftarStatus' => $daftarStatus,
            'filterStatus' => $filterStatus,
            'dataTampil'   => $dataTampil,
        ]);
    }

    public function rating(): void
    {
        if (is_role('admin')) {
            redirect('/admin');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->simpanRating();
            return;
        }

        $pesananSelesai = [];
        $ratingTerkirim = [];

        if (is_logged_in()) {
            $userId = (int) $_SESSION['user_id'];
            foreach ((new Pesanan())->getEligibleForReview($userId) as $row) {
                $pesananSelesai[$row['nomor']] = $row['produk'] . ' - ' . $row['toko'] . ' - ' . rupiah((int) $row['total']);
            }
            $ratingTerkirim = (new Ulasan())->getByBuyer($userId, 50);
        }

        view('profil.rating', [
            'title'          => 'Beri Rating',
            'pesananSelesai' => $pesananSelesai,
            'ratingTerkirim' => $ratingTerkirim,
        ]);
    }

    private function simpanRating(): void
    {
        require_login();

        if (!verify_csrf()) {
            $_SESSION['flash_error'] = 'Sesi kedaluwarsa. Coba lagi.';
            redirect('/profil/rating');
        }

        $userId  = (int) $_SESSION['user_id'];
        $kode    = trim((string) ($_POST['kode_pesanan'] ?? ''));
        $bintang = (int) ($_POST['bintang'] ?? 0);
        $ulasan  = trim((string) ($_POST['ulasan'] ?? ''));

        if ($kode === '' || $bintang < 1 || $bintang > 5) {
            $_SESSION['flash_error'] = 'Pilih pesanan dan rating bintang (1-5).';
            redirect('/profil/rating');
        }
        if (mb_strlen($ulasan) < 10 || mb_strlen($ulasan) > 1000) {
            $_SESSION['flash_error'] = 'Ulasan minimal 10 karakter dan maksimal 1000 karakter.';
            redirect('/profil/rating');
        }

        $pesanan = (new Pesanan())->findForReview($kode, $userId);
        if (!$pesanan) {
            $_SESSION['flash_error'] = 'Pesanan tidak ditemukan atau belum selesai.';
            redirect('/profil/rating');
        }

        $ulasanModel = new Ulasan();
        if ($ulasanModel->existsForOrder((int) $pesanan['id_pesanan'], $userId)) {
            $_SESSION['flash_error'] = 'Kamu sudah memberi ulasan untuk pesanan ini.';
            redirect('/profil/rating');
        }

        $fotoPath = null;
        if (!empty($_FILES['foto_ulasan']['name'][0])) {
            try {
                $fotoPath = upload_gambar([
                    'name'     => $_FILES['foto_ulasan']['name'][0],
                    'type'     => $_FILES['foto_ulasan']['type'][0],
                    'tmp_name' => $_FILES['foto_ulasan']['tmp_name'][0],
                    'error'    => $_FILES['foto_ulasan']['error'][0],
                    'size'     => $_FILES['foto_ulasan']['size'][0],
                ], 'ulasan', 5 * 1024 * 1024);
            } catch (\RuntimeException $e) {
                $_SESSION['flash_error'] = $e->getMessage();
                redirect('/profil/rating?kode=' . urlencode($kode));
            }
        }

        try {
            $ulasanModel->create([
                'pesanan_id' => (int) $pesanan['id_pesanan'],
                'pembeli_id' => $userId,
                'penjual_id' => (int) $pesanan['penjual_id'],
                'produk_id'  => $pesanan['produk_id'] ?: null,
                'rating'     => $bintang,
                'komentar'   => $ulasan,
                'foto_path'  => $fotoPath,
            ]);

            if (!empty($pesanan['toko_id'])) {
                $s = $ulasanModel->getStatsBySeller((int) $pesanan['penjual_id']);
                (new Toko())->updateRatingStats((int) $pesanan['toko_id'], $s['avg_rating'], $s['cnt']);
            }

            $_SESSION['flash_success'] = 'Terima kasih! Rating dan ulasan kamu sudah tersimpan.';
        } catch (\Throwable $e) {
            error_log('ProfilController::simpanRating error: ' . $e->getMessage());
            $_SESSION['flash_error'] = 'Gagal menyimpan ulasan. Silakan coba lagi.';
        }

        redirect('/profil/rating');
    }

    public function hapusNotifikasi(): void
    {
        require_login();
        require_post_csrf('/');

        $userId  = (int) ($_SESSION['user_id'] ?? 0);
        $idNotif = (int) ($_POST['id_notifikasi'] ?? 0);
        $model   = new \App\Models\Notifikasi();
        $ok      = $model->hapusUntukUser($idNotif, $userId);
        $unread  = $model->countUnread($userId);

        $isAjax = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest'
            || str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');

        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => $ok, 'unread' => $unread]);
            exit;
        }

        redirect('/');
    }
}
