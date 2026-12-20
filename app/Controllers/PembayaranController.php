<?php

namespace App\Controllers;

use App\Contracts\MetodeBayarInterface;
use App\Models\Pesanan;
use App\Models\Retur;
use App\Models\User;
use App\Services\Payment\EwalletPayment;
use App\Services\Payment\QrisPayment;
use App\Services\Payment\TransferPayment;

class PembayaranController
{
    public function index(): void
    {
        require_login();
        $saldoUser = (new User())->getSaldo((int) ($_SESSION['user_id'] ?? 0));
        view('pembayaran.pembayaran', [
            'title'     => 'Pembayaran',
            'saldoUser' => $saldoUser,
        ]);
    }

    public function qris(): void
    {
        require_login();
        view('pembayaran.qris', ['title' => 'Bayar QRIS']);
    }

    public function ewallet(): void
    {
        require_login();
        view('pembayaran.ewallet', ['title' => 'Bayar E-Wallet']);
    }

    public function transfer(): void
    {
        require_login();
        view('pembayaran.transfer', ['title' => 'Transfer Bank']);
    }

    public function status(): void
    {
        require_login();
        $userId      = (int) ($_SESSION['user_id'] ?? 0);
        $adalahAdmin = is_role('admin');
        $nomor       = trim((string) ($_GET['nomor'] ?? ''));
        $pesanan     = $nomor !== '' ? (new Pesanan())->findByNomor($nomor) : null;

        if ($pesanan !== null && $userId > 0) {
            $bolehLihat = $adalahAdmin
                || (int) $pesanan['pembeli_id'] === $userId
                || (int) $pesanan['penjual_id'] === $userId;
            if (!$bolehLihat) {
                $pesanan = null;
            }
        }

        view('pembayaran.status', [
            'title'   => 'Status Pesanan',
            'nomor'   => $nomor,
            'pesanan' => $pesanan,
        ]);
    }

    /**
     * Pilih metode bayar. Aksi: pilih (arahkan ke halaman metode / buat COD), batal.
     */
    public function pilihMetode(): void
    {
        require_login();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/pembayaran');
        }

        if (!verify_csrf()) {
            $_SESSION['flash_error'] = 'Sesi kedaluwarsa. Coba lagi.';
            redirect('/pembayaran');
        }

        $checkout = $_SESSION['checkout'] ?? null;
        $aksi     = (string) ($_POST['aksi'] ?? '');

        if ($checkout === null) {
            redirect('/pembayaran');
        }

        if ($aksi === 'batal') {
            $_SESSION['keranjang'] = [];
            foreach ($checkout['items'] as $baris) {
                $_SESSION['keranjang'][(int) $baris['produk']['id']] = (int) $baris['qty'];
            }
            unset($_SESSION['checkout']);
            redirect('/keranjang');
        }

        if ($aksi !== 'pilih') {
            redirect('/pembayaran');
        }

        $daftarMetode = ['qris', 'ewallet', 'transfer', 'cod', 'saldo'];
        $metode       = (string) ($_POST['metode'] ?? 'qris');
        if (!in_array($metode, $daftarMetode, true)) {
            $metode = 'qris';
        }

        $_SESSION['checkout']['metode_bayar'] = $metode;

        if ($metode === 'cod' || $metode === 'saldo') {
            if ($metode === 'saldo') {
                $_SESSION['checkout']['metode_detail'] = 'Dompet Narahika';
            }
            try {
                $nomor = (new Pesanan())->buatDariCheckout((int) $_SESSION['user_id'], $_SESSION['checkout']);
                unset($_SESSION['checkout']);
                redirect('/pembayaran/status?nomor=' . urlencode($nomor));
            } catch (\RuntimeException $e) {
                $_SESSION['flash_error'] = $e->getMessage();
                if (str_contains($e->getMessage(), 'Saldo Narahika')) {
                    redirect('/pembayaran');
                }
                unset($_SESSION['checkout']);
                redirect('/keranjang');
            }
        }

        redirect('/pembayaran/' . $metode);
    }

    /**
     * Proses pembayaran (QRIS / e-wallet / transfer) dan pembatalan.
     */
    public function bayar(): void
    {
        require_login();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/pembayaran');
        }

        if (!verify_csrf()) {
            $_SESSION['flash_error'] = 'Sesi kedaluwarsa. Coba lagi.';
            redirect('/pembayaran');
        }

        $checkout = $_SESSION['checkout'] ?? null;
        $aksi     = (string) ($_POST['aksi'] ?? '');

        if ($aksi === 'batal') {
            if ($checkout !== null) {
                $_SESSION['keranjang'] = [];
                foreach ($checkout['items'] as $baris) {
                    $_SESSION['keranjang'][(int) $baris['produk']['id']] = (int) $baris['qty'];
                }
                unset($_SESSION['checkout']);
            }
            redirect('/keranjang');
        }

        if ($aksi !== 'bayar' || $checkout === null) {
            redirect('/pembayaran');
        }

        $metode = (string) ($_POST['metode'] ?? $checkout['metode_bayar'] ?? 'qris');
        if (!in_array($metode, ['qris', 'ewallet', 'transfer', 'cod'], true)) {
            $metode = 'qris';
        }

        $detail  = '';
        $handler = $this->resolveMetodeHandler($metode);

        if ($handler !== null) {
            try {
                $detail = $handler->proses($_POST, $_FILES, $_SESSION['checkout']);
            } catch (\RuntimeException $e) {
                $_SESSION['flash_error'] = $e->getMessage();
                redirect($handler->redirectErrorPath());
            }
        }

        $_SESSION['checkout']['metode_bayar']  = $metode;
        $_SESSION['checkout']['metode_detail'] = $detail;

        try {
            $nomor = (new Pesanan())->buatDariCheckout((int) $_SESSION['user_id'], $_SESSION['checkout']);
            unset($_SESSION['checkout']);
            redirect('/pembayaran/status?nomor=' . urlencode($nomor));
        } catch (\RuntimeException $e) {
            unset($_SESSION['checkout']);
            $_SESSION['flash_error'] = $e->getMessage();
            redirect('/keranjang');
        }
    }

    private function resolveMetodeHandler(string $metode): ?MetodeBayarInterface
    {
        return match ($metode) {
            'qris'     => new QrisPayment(),
            'ewallet'  => new EwalletPayment(),
            'transfer' => new TransferPayment(),
            default    => null,
        };
    }

    /**
     * Aksi status pesanan: kirim (seller) / terima (buyer) / batal.
     */
    public function statusAction(): void
    {
        require_login();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/profil/riwayat');
        }

        if (!verify_csrf()) {
            $_SESSION['flash_error'] = 'Sesi kedaluwarsa. Coba lagi.';
            redirect('/profil/riwayat');
        }

        $nomor        = trim((string) ($_POST['nomor'] ?? ''));
        $pesananModel = new Pesanan();
        $pesanan      = $nomor !== '' ? $pesananModel->findByNomor($nomor) : null;
        $aksi         = (string) ($_POST['aksi'] ?? '');
        $userId       = (int) $_SESSION['user_id'];
        $role         = $_SESSION['role'] ?? 'buyer';

        if ($pesanan === null) {
            redirect('/profil/riwayat');
        }

        $adalahPembeli = (int) $pesanan['pembeli_id'] === $userId;
        $adalahPenjual = (int) $pesanan['penjual_id'] === $userId;
        $adalahAdmin   = $role === 'admin';

        if (!$adalahPembeli && !$adalahPenjual && !$adalahAdmin) {
            $_SESSION['flash_error'] = 'Kamu tidak berhak mengakses pesanan ini.';
            redirect('/profil/riwayat');
        }

        if ($aksi === 'kirim' && ($adalahPenjual || $adalahAdmin) && in_array($pesanan['status'], ['dibayar', 'diproses'], true)) {
            $noResi = trim((string) ($_POST['no_resi'] ?? ''));
            if ($noResi === '' || mb_strlen($noResi) < 4) {
                $_SESSION['flash_error'] = 'Nomor resi pengiriman wajib diisi (minimal 4 karakter).';
                redirect('/pembayaran/status?nomor=' . urlencode($nomor));
            }
            $pesananModel->kirim($pesanan, $noResi);
            $_SESSION['flash_success'] = 'Status pesanan diubah menjadi Dikirim.';
        } elseif ($aksi === 'terima' && ($adalahPembeli || $adalahAdmin) && $pesanan['status'] === 'dikirim') {
            $pesananModel->selesai($pesanan);
            $_SESSION['flash_success'] = 'Pesanan selesai. Terima kasih!';
        } elseif ($aksi === 'batal' && in_array($pesanan['status'], ['menunggu_pembayaran', 'dibayar', 'diproses'], true)) {
            $pesananModel->batal($pesanan);
            $_SESSION['flash_success'] = 'Pesanan berhasil dibatalkan.';
        }

        redirect('/pembayaran/status?nomor=' . urlencode($nomor));
    }

    /**
     * Pengajuan retur oleh pembeli.
     */
    public function returAction(): void
    {
        require_login();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/profil/riwayat');
        }

        if (!verify_csrf()) {
            $_SESSION['flash_error'] = 'Sesi kedaluwarsa. Coba lagi.';
            redirect('/profil/riwayat');
        }

        $nomor   = trim((string) ($_POST['nomor'] ?? ''));
        $alasan  = trim((string) ($_POST['alasan'] ?? ''));
        $desk    = trim((string) ($_POST['deskripsi'] ?? ''));
        $userId  = (int) $_SESSION['user_id'];
        $pesanan = $nomor !== '' ? (new Pesanan())->findByNomor($nomor) : null;

        if ($pesanan === null || (int) $pesanan['pembeli_id'] !== $userId) {
            $_SESSION['flash_error'] = 'Pesanan tidak ditemukan.';
            redirect('/profil/riwayat');
        }

        if (!in_array($pesanan['status'], ['dikirim', 'selesai'], true) || !empty($pesanan['retur_id'])) {
            $_SESSION['flash_error'] = 'Pesanan ini tidak dapat diajukan retur.';
            redirect('/pembayaran/status?nomor=' . urlencode($nomor));
        }

        if (mb_strlen($alasan) < 3 || mb_strlen($alasan) > 150) {
            $_SESSION['flash_error'] = 'Alasan retur wajib diisi (3-150 karakter).';
            redirect('/pembayaran/status?nomor=' . urlencode($nomor));
        }

        $buktiPath = null;
        try {
            $buktiPath = upload_gambar($_FILES['bukti_retur'] ?? [], 'retur', 5 * 1024 * 1024);
        } catch (\RuntimeException $e) {
            $_SESSION['flash_error'] = $e->getMessage();
            redirect('/pembayaran/status?nomor=' . urlencode($nomor));
        }

        (new Retur())->create(
            (int) $pesanan['id_pesanan'],
            $userId,
            $alasan,
            $desk !== '' ? $desk : '',
            $buktiPath
        );

        foreach ((new User())->getActiveAdminIds() as $adminId) {
            simpan_notifikasi(
                $adminId,
                'Pengajuan Retur Baru',
                "Pembeli mengajukan retur untuk pesanan {$nomor}.",
                '/admin'
            );
        }

        $infoDanaSeller = $pesanan['metode_bayar'] === 'cod'
            ? 'Pesanan COD: pengembalian dana diselesaikan langsung jika retur disetujui.'
            : 'Dana pesanan ditahan di Escrow Narahika selama peninjauan admin.';
        simpan_notifikasi(
            (int) $pesanan['penjual_id'],
            'Pembeli Mengajukan Retur',
            "Pesanan {$nomor} diajukan retur ({$alasan}). {$infoDanaSeller}",
            '/pembayaran/status?nomor=' . urlencode($nomor)
        );

        $_SESSION['flash_success'] = 'Pengajuan retur berhasil dikirim dan menunggu validasi admin.';
        redirect('/pembayaran/status?nomor=' . urlencode($nomor));
    }
}
