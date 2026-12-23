<?php

namespace App\Controllers;

use App\Models\PenarikanSaldo;
use App\Models\Toko;
use App\Models\User;

class SellerController
{
    public function daftar(): void
    {
        $toko = null;
        if (is_logged_in()) {
            $toko = (new Toko())->findByUserId((int) $_SESSION['user_id']);
        }

        view('seller.daftar', [
            'title' => 'Jadi Penjual',
            'toko'  => $toko,
        ]);
    }

    public function daftarAction(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/seller/daftar');
        }

        require_login();

        if (!verify_csrf()) {
            $this->kembali('Sesi kedaluwarsa. Muat ulang halaman dan coba lagi.');
        }

        $userId    = (int) $_SESSION['user_id'];
        $userModel = new User();
        $role      = $userModel->getRole($userId);

        if ($role === null) {
            session_destroy();
            redirect('/login');
        }

        if ($role === 'admin') {
            $this->kembali('Akun admin tidak bisa mendaftar sebagai penjual.');
        }

        $tokoModel = new Toko();
        $toko      = $tokoModel->findByUserId($userId);

        if ($toko && in_array($toko['status_verifikasi'], ['menunggu', 'terverifikasi'], true)) {
            redirect('/seller/daftar');
        }

        $namaToko     = trim((string) ($_POST['nama_toko'] ?? ''));
        $deskripsi    = trim((string) ($_POST['deskripsi_toko'] ?? ''));
        $provinsi     = trim((string) ($_POST['provinsi'] ?? ''));
        $kota         = trim((string) ($_POST['kota'] ?? ''));
        $kecamatan    = trim((string) ($_POST['kecamatan'] ?? ''));
        $kelurahan    = trim((string) ($_POST['kelurahan'] ?? ''));
        $alamatPickup = trim((string) ($_POST['alamat_pickup'] ?? ''));
        $lokasiInput  = trim((string) ($_POST['lokasi_toko'] ?? ''));
        $lokasi       = $lokasiInput !== '' ? $lokasiInput : trim(implode(', ', array_filter([$kota, $provinsi])));
        $noHp         = trim((string) ($_POST['no_hp'] ?? ''));
        $bank         = trim((string) ($_POST['bank'] ?? ''));
        $noRekening   = trim((string) ($_POST['no_rekening'] ?? ''));
        $namaRekening = trim((string) ($_POST['nama_rekening'] ?? ''));
        $setuju       = isset($_POST['setuju_penjual']);

        $prefix = trim(implode(', ', array_filter([
            $kelurahan !== '' && stripos($alamatPickup, $kelurahan) === false ? 'Kel./Desa ' . $kelurahan : '',
            $kecamatan !== '' && stripos($alamatPickup, $kecamatan) === false ? 'Kec. ' . $kecamatan : '',
        ])));
        if ($prefix !== '') {
            $alamatPickup = $alamatPickup !== '' ? ($prefix . ', ' . $alamatPickup) : $prefix;
        }

        $old = [
            'nama_toko'      => $namaToko,
            'deskripsi_toko' => $deskripsi,
            'lokasi_toko'    => $lokasi,
            'provinsi'       => $provinsi,
            'kota'           => $kota,
            'kecamatan'      => $kecamatan,
            'kelurahan'      => $kelurahan,
            'alamat_pickup'  => $alamatPickup,
            'no_hp'          => $noHp,
            'bank'           => $bank,
            'no_rekening'    => $noRekening,
            'nama_rekening'  => $namaRekening,
        ];

        $daftarBank = $this->daftarBank();

        if (strlen($namaToko) < 2 || strlen($namaToko) > 100) {
            $this->kembali('Nama toko harus 2-100 karakter.', $old);
        }
        if (strlen($lokasi) < 3 || strlen($lokasi) > 150) {
            $this->kembali('Lokasi toko wajib diisi (minimal 3 karakter).', $old);
        }
        if (!preg_match('/^[0-9+ ]{9,15}$/', $noHp)) {
            $this->kembali('Nomor HP tidak valid (9-15 digit).', $old);
        }
        if (!in_array($bank, $daftarBank, true)) {
            $this->kembali('Pilih bank atau e-wallet pencairan yang benar.', $old);
        }
        if (!preg_match('/^[0-9]{6,20}$/', $noRekening)) {
            $this->kembali('Nomor rekening atau nomor HP e-wallet harus 6-20 angka.', $old);
        }
        if (strlen($namaRekening) < 2 || strlen($namaRekening) > 100) {
            $this->kembali('Nama pemilik rekening wajib diisi.', $old);
        }
        if (!$setuju) {
            $this->kembali('Kamu harus menyetujui syarat penjual.', $old);
        }

        $adaKtp        = ($_FILES['foto_ktp']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        $sudahPunyaKtp = !empty($toko['foto_ktp']);
        if (!$adaKtp && !$sudahPunyaKtp) {
            $this->kembali('Foto KTP wajib diunggah untuk verifikasi penjual.', $old);
        }
        if (($adaKtp || !$sudahPunyaKtp) && !isset($_POST['izin_ktp'])) {
            $this->kembali('Centang persetujuan penggunaan data KTP untuk verifikasi.', $old);
        }

        $logo = null;
        try {
            $logo = upload_gambar($_FILES['foto_toko'] ?? [], 'profil');
            $ktp  = upload_gambar($_FILES['foto_ktp'] ?? [], 'ktp');
        } catch (\RuntimeException $e) {
            if ($logo !== null && is_file(BASE_PATH . '/public/' . $logo)) {
                @unlink(BASE_PATH . '/public/' . $logo);
            }
            $this->kembali($e->getMessage(), $old);
        }

        if ($provinsi === '' || $kota === '') {
            $bagian   = array_map('trim', explode(',', $lokasi));
            $provinsi = $provinsi !== '' ? $provinsi : (count($bagian) > 1 ? array_pop($bagian) : '');
            $kota     = $kota !== '' ? $kota : ($bagian ? implode(', ', $bagian) : $lokasi);
        }
        $alamatFinal = $alamatPickup !== '' ? $alamatPickup : $lokasi;

        $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($namaToko)), '-');
        $slug = ($slug !== '' ? $slug : 'toko') . '-' . $userId;

        $tokoModel->registerOrUpdate($userId, [
            'nama_toko'     => $namaToko,
            'slug'          => $slug,
            'deskripsi'     => $deskripsi,
            'logo'          => $logo,
            'foto_ktp'      => $ktp,
            'provinsi'      => $provinsi,
            'kota'          => $kota,
            'alamat_pickup' => $alamatFinal,
            'no_hp'         => $noHp,
            'bank'          => $bank,
            'no_rekening'   => $noRekening,
            'nama_rekening' => $namaRekening,
        ], (bool) $toko);

        foreach ($userModel->getActiveAdminIds() as $adminId) {
            simpan_notifikasi(
                $adminId,
                'Pengajuan Penjual Baru',
                "Toko \"{$namaToko}\" mengajukan verifikasi penjual.",
                '/admin'
            );
        }

        $_SESSION['flash_success'] = 'Pengajuan toko terkirim. Tunggu verifikasi admin.';
        redirect('/seller/daftar');
    }

    public function saldo(): void
    {
        require_role('seller');

        $toko      = (new Toko())->findByUserId((int) $_SESSION['user_id']);
        $penarikan = $toko ? (new PenarikanSaldo())->getByToko((int) $toko['id_toko']) : [];

        view('seller.saldo', [
            'title'     => 'Saldo & Penarikan',
            'toko'      => $toko,
            'penarikan' => $penarikan,
        ]);
    }

    public function tarikSaldoAction(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/seller/saldo');
        }

        require_role('seller');
        if (!verify_csrf()) {
            $_SESSION['flash_error'] = 'Sesi kedaluwarsa. Coba lagi.';
            redirect('/seller/saldo');
        }

        $userId = (int) $_SESSION['user_id'];
        $jumlah = (int) ($_POST['jumlah'] ?? 0);
        $toko   = (new Toko())->findByUserId($userId);

        if (!$toko) {
            $_SESSION['flash_error'] = 'Data toko tidak ditemukan.';
            redirect('/seller/saldo');
        }

        if ($jumlah < 10000) {
            $_SESSION['flash_error'] = 'Minimal penarikan saldo adalah Rp10.000.';
            redirect('/seller/saldo');
        }

        if ($jumlah > (int) $toko['saldo']) {
            $_SESSION['flash_error'] = 'Saldo tidak mencukupi.';
            redirect('/seller/saldo');
        }

        $bank         = trim((string) ($toko['bank'] ?? ''));
        $noRekening   = trim((string) ($toko['no_rekening'] ?? ''));
        $namaRekening = trim((string) ($toko['nama_rekening'] ?? ''));
        if ($bank === '' || $noRekening === '' || $namaRekening === '') {
            $_SESSION['flash_error'] = 'Lengkapi data rekening pencairan toko terlebih dahulu.';
            redirect('/seller/saldo');
        }

        try {
            (new PenarikanSaldo())->tarik(
                (int) $toko['id_toko'],
                $jumlah,
                $bank,
                $noRekening,
                $namaRekening
            );
            $_SESSION['flash_success'] = 'Pengajuan penarikan saldo berhasil dikirim.';
        } catch (\Throwable $e) {
            error_log('SellerController::tarikSaldoAction error: ' . $e->getMessage());
            $_SESSION['flash_error'] = 'Gagal memproses penarikan saldo. Silakan coba lagi.';
        }

        redirect('/seller/saldo');
    }

    public function updateToko(): void
    {
        require_login();
        require_post_csrf('/profil/penjual');

        $userId    = (int) $_SESSION['user_id'];
        $tokoModel = new Toko();
        $toko      = $tokoModel->findByUserId($userId);

        $redirectTo = ($_POST['redirect_to'] ?? '') === '/profil/penjual' ? '/profil/penjual' : '/profil/edit';

        if (!$toko || ($toko['status_verifikasi'] ?? '') !== 'terverifikasi') {
            $_SESSION['flash_error'] = 'Toko tidak ditemukan atau belum terverifikasi.';
            redirect($redirectTo);
        }

        $namaToko    = trim((string) ($_POST['nama_toko'] ?? ''));
        $namaPemilik = trim((string) ($_POST['nama_pemilik'] ?? ''));
        $deskripsi   = trim((string) ($_POST['deskripsi'] ?? ''));
        $noHp        = trim((string) ($_POST['no_hp'] ?? ''));
        $provinsi    = (string) ($toko['provinsi'] ?? '');
        $kota        = (string) ($toko['kota'] ?? '');
        $alamat      = (string) ($toko['alamat_pickup'] ?? '');

        if (mb_strlen($namaToko) < 3 || mb_strlen($namaToko) > 100) {
            $_SESSION['flash_error'] = 'Nama toko harus 3 sampai 100 karakter.';
            redirect($redirectTo);
        }
        if ($namaPemilik !== '' && (mb_strlen($namaPemilik) < 2 || mb_strlen($namaPemilik) > 100)) {
            $_SESSION['flash_error'] = 'Nama akun pemilik harus 2 sampai 100 karakter.';
            redirect($redirectTo);
        }

        $logo = null;
        try {
            $logo = upload_gambar($_FILES['foto_toko'] ?? [], 'profil');
        } catch (\RuntimeException $e) {
            $_SESSION['flash_error'] = $e->getMessage();
            redirect($redirectTo);
        }

        $slugDasar = trim((string) preg_replace('/[^a-z0-9]+/i', '-', strtolower($namaToko)), '-');
        $slug      = ($slugDasar !== '' ? $slugDasar : 'toko') . '-' . (int) $toko['id_toko'];

        try {
            $tokoModel->updateStoreInfo((int) $toko['id_toko'], [
                'nama_toko'     => $namaToko,
                'slug'          => $slug,
                'deskripsi'     => $deskripsi,
                'logo'          => $logo,
                'provinsi'      => $provinsi !== '' ? $provinsi : (string) ($toko['provinsi'] ?? ''),
                'kota'          => $kota !== '' ? $kota : (string) ($toko['kota'] ?? ''),
                'alamat_pickup' => $alamat !== '' ? $alamat : (string) ($toko['alamat_pickup'] ?? ''),
                'no_hp'         => $noHp !== '' ? $noHp : (string) ($toko['no_hp'] ?? ''),
            ]);
            if ($namaPemilik !== '') {
                (new User())->updateName($userId, $namaPemilik);
                $_SESSION['nama'] = $namaPemilik;
                if (isset($_SESSION['user']) && is_array($_SESSION['user'])) {
                    $_SESSION['user']['nama'] = $namaPemilik;
                }
            }
            $_SESSION['flash_success'] = 'Profil toko berhasil diperbarui.';
        } catch (\Throwable $e) {
            error_log('SellerController::updateToko error: ' . $e->getMessage());
            $_SESSION['flash_error'] = 'Gagal memperbarui profil toko. Coba lagi.';
        }

        redirect($redirectTo);
    }

    public function updateFotoToko(): void
    {
        require_login();
        require_post_csrf('/profil/penjual');

        $userId    = (int) $_SESSION['user_id'];
        $tokoModel = new Toko();
        $toko      = $tokoModel->findByUserId($userId);

        if (!$toko) {
            $_SESSION['flash_error'] = 'Toko tidak ditemukan.';
            redirect('/profil/penjual');
        }

        try {
            $logo = upload_gambar($_FILES['foto_toko'] ?? [], 'profil');
            if ($logo !== null) {
                $tokoModel->updateLogo((int) $toko['id_toko'], $logo);
                $_SESSION['flash_success'] = 'Foto profil toko berhasil diperbarui.';
            }
        } catch (\RuntimeException $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }

        redirect('/profil/penjual');
    }

    public function updateRekening(): void
    {
        require_login();
        require_post_csrf('/seller/saldo');

        $userId    = (int) $_SESSION['user_id'];
        $tokoModel = new Toko();
        $toko      = $tokoModel->findByUserId($userId);

        if (!$toko || ($toko['status_verifikasi'] ?? '') !== 'terverifikasi') {
            $_SESSION['flash_error'] = 'Toko tidak ditemukan atau belum terverifikasi.';
            redirect('/seller/saldo');
        }

        $bank         = trim((string) ($_POST['bank'] ?? ''));
        $noRekening   = preg_replace('/\s+/', '', trim((string) ($_POST['no_rekening'] ?? '')));
        $namaRekening = trim((string) ($_POST['nama_rekening'] ?? ''));

        if (!in_array($bank, $this->daftarBank(), true)) {
            $_SESSION['flash_error'] = 'Pilih bank atau e-wallet pencairan yang valid.';
            redirect('/seller/saldo');
        }
        if (!preg_match('/^[0-9]{6,20}$/', $noRekening)) {
            $_SESSION['flash_error'] = 'Nomor rekening atau e-wallet harus 6-20 digit angka.';
            redirect('/seller/saldo');
        }
        if (mb_strlen($namaRekening) < 2 || mb_strlen($namaRekening) > 100) {
            $_SESSION['flash_error'] = 'Nama pemilik rekening harus 2-100 karakter.';
            redirect('/seller/saldo');
        }

        try {
            $tokoModel->updateBankAccount((int) $toko['id_toko'], $userId, $bank, $noRekening, $namaRekening);
            simpan_notifikasi(
                $userId,
                'Rekening Pencairan Diubah',
                "Rekening tujuan pencairan toko diubah ke {$bank} ({$noRekening} a.n. {$namaRekening}).",
                '/seller/saldo'
            );
            $_SESSION['flash_success'] = 'Rekening pencairan berhasil diperbarui.';
        } catch (\Throwable $e) {
            error_log('SellerController::updateRekening error: ' . $e->getMessage());
            $_SESSION['flash_error'] = 'Gagal memperbarui rekening pencairan. Coba lagi.';
        }

        redirect('/seller/saldo');
    }

    private function daftarBank(): array
    {
        return daftarBankPencairan();
    }

    private function kembali(string $pesan, array $old = []): void
    {
        $_SESSION['flash_error'] = $pesan;
        if ($old !== []) {
            $_SESSION['flash_old'] = $old;
        }
        redirect('/seller/daftar');
    }
}
