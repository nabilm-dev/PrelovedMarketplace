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
        $lokasi       = trim((string) ($_POST['lokasi_toko'] ?? ''));
        $noHp         = trim((string) ($_POST['no_hp'] ?? ''));
        $bank         = trim((string) ($_POST['bank'] ?? ''));
        $noRekening   = trim((string) ($_POST['no_rekening'] ?? ''));
        $namaRekening = trim((string) ($_POST['nama_rekening'] ?? ''));
        $setuju       = isset($_POST['setuju_penjual']);

        $old = [
            'nama_toko'      => $namaToko,
            'deskripsi_toko' => $deskripsi,
            'lokasi_toko'    => $lokasi,
            'no_hp'          => $noHp,
            'bank'           => $bank,
            'no_rekening'    => $noRekening,
            'nama_rekening'  => $namaRekening,
        ];

        $daftarBank = [
            'BCA', 'BRI', 'BNI', 'Mandiri', 'BSI', 'CIMB Niaga', 'Permata', 'SeaBank', 'Bank Jago', 'Blu by BCA',
            'DANA', 'GoPay', 'OVO', 'ShopeePay',
        ];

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

        $bagian   = array_map('trim', explode(',', $lokasi));
        $provinsi = count($bagian) > 1 ? array_pop($bagian) : '';
        $kota     = $bagian ? implode(', ', $bagian) : $lokasi;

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
            'alamat_pickup' => $lokasi,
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

        try {
            (new PenarikanSaldo())->tarik(
                (int) $toko['id_toko'],
                $jumlah,
                (string) ($toko['bank'] ?? ''),
                (string) ($toko['no_rekening'] ?? ''),
                (string) ($toko['nama_rekening'] ?? '')
            );
            $_SESSION['flash_success'] = 'Pengajuan penarikan saldo berhasil dikirim.';
        } catch (\Throwable $e) {
            error_log('SellerController::tarikSaldoAction error: ' . $e->getMessage());
            $_SESSION['flash_error'] = 'Gagal memproses penarikan saldo. Silakan coba lagi.';
        }

        redirect('/seller/saldo');
    }

    private function kembali(string $pesan, array $old = []): void
    {
        $_SESSION['flash_error'] = $pesan;
        if ($old !== []) {
            $_SESSION['old_seller'] = $old;
        }
        redirect('/seller/daftar');
    }
}
