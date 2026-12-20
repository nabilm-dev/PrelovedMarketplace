<?php

namespace App\Controllers;

use App\Models\Kategori;
use App\Models\PenarikanSaldo;
use App\Models\Produk;
use App\Models\Retur;
use App\Models\Toko;

class AdminController
{
    public function index(): void
    {
        require_role('admin');

        $pendingToko      = (new Toko())->getPendingVerification();
        $produkPending    = (new Produk())->getPendingValidation();
        $pendingRetur     = (new Retur())->getPending();
        $pendingPenarikan = (new PenarikanSaldo())->getPending();
        $daftarKategori   = (new Kategori())->all();

        view('admin.index', [
            'title'            => 'Panel Admin',
            'pendingToko'      => $pendingToko,
            'pendingProduk'    => $produkPending['produk'],
            'fotoProdukMap'    => $produkPending['fotoMap'],
            'pendingRetur'     => $pendingRetur,
            'pendingPenarikan' => $pendingPenarikan,
            'daftarKategori'   => $daftarKategori,
        ]);
    }

    public function verifikasiSeller(): void
    {
        require_role('admin');
        require_post_csrf('/admin');

        $adminId = (int) $_SESSION['user_id'];
        $tokoId  = (int) ($_POST['toko_id'] ?? 0);
        $aksi    = (string) ($_POST['aksi'] ?? '');
        $alasan  = trim((string) ($_POST['alasan_tolak'] ?? ''));

        $tokoModel = new Toko();
        $toko      = $tokoModel->findById($tokoId);

        if (!$toko) {
            $_SESSION['flash_error'] = 'Data toko tidak ditemukan.';
            redirect('/admin');
        }

        try {
            if ($aksi === 'setujui') {
                $tokoModel->approve($tokoId, (int) $toko['user_id'], $adminId);
                simpan_notifikasi(
                    (int) $toko['user_id'],
                    'Toko Disetujui',
                    "Toko \"{$toko['nama_toko']}\" sudah diverifikasi. Kamu sekarang bisa memposting barang.",
                    '/produk/posting'
                );
                $_SESSION['flash_success'] = "Toko \"{$toko['nama_toko']}\" berhasil disetujui.";
            } elseif ($aksi === 'tolak') {
                $alasanFinal = $alasan !== '' ? $alasan : 'Data belum lengkap.';
                $tokoModel->reject($tokoId, $alasanFinal, $adminId);
                simpan_notifikasi(
                    (int) $toko['user_id'],
                    'Pengajuan Toko Ditolak',
                    "Pengajuan toko \"{$toko['nama_toko']}\" ditolak: {$alasanFinal}",
                    '/seller/daftar'
                );
                $_SESSION['flash_success'] = "Toko \"{$toko['nama_toko']}\" ditolak.";
            }
        } catch (\Throwable $e) {
            error_log('AdminController::verifikasiSeller error: ' . $e->getMessage());
            $_SESSION['flash_error'] = 'Gagal memproses verifikasi toko. Silakan coba lagi.';
        }

        redirect('/admin');
    }

    public function validasiProduk(): void
    {
        require_role('admin');
        require_post_csrf('/admin');

        $adminId  = (int) $_SESSION['user_id'];
        $produkId = (int) ($_POST['produk_id'] ?? 0);
        $aksi     = (string) ($_POST['aksi'] ?? '');
        $alasan   = trim((string) ($_POST['alasan_tolak'] ?? ''));

        $produkModel = new Produk();
        $produk      = $produkModel->findBasic($produkId);

        if (!$produk) {
            $_SESSION['flash_error'] = 'Produk tidak ditemukan.';
            redirect('/admin');
        }

        try {
            if ($aksi === 'setujui') {
                $produkModel->approve($produkId, $adminId);
                simpan_notifikasi(
                    (int) $produk['user_id'],
                    'Produk Lolos Validasi',
                    "Produk \"{$produk['judul']}\" sudah tampil di katalog.",
                    '/produk/detail?id=' . $produkId
                );
                $_SESSION['flash_success'] = "Produk \"{$produk['judul']}\" disetujui dan tampil di katalog.";
            } elseif ($aksi === 'tolak') {
                $alasanFinal = $alasan !== '' ? $alasan : 'Data atau foto produk belum sesuai ketentuan.';
                $produkModel->reject($produkId, $alasanFinal, $adminId);
                simpan_notifikasi(
                    (int) $produk['user_id'],
                    'Produk Ditolak',
                    "Produk \"{$produk['judul']}\" ditolak: {$alasanFinal}",
                    '/produk/posting'
                );
                $_SESSION['flash_success'] = "Produk \"{$produk['judul']}\" ditolak.";
            }
        } catch (\Throwable $e) {
            error_log('AdminController::validasiProduk error: ' . $e->getMessage());
            $_SESSION['flash_error'] = 'Gagal memproses validasi produk. Silakan coba lagi.';
        }

        redirect('/admin');
    }

    public function prosesRetur(): void
    {
        require_role('admin');
        require_post_csrf('/admin');

        $adminId = (int) $_SESSION['user_id'];
        $returId = (int) ($_POST['retur_id'] ?? 0);
        $aksi    = (string) ($_POST['aksi'] ?? '');
        $catatan = trim((string) ($_POST['catatan_admin'] ?? ''));

        $returModel = new Retur();
        $retur      = $returModel->findDetailById($returId);

        if (!$retur) {
            $_SESSION['flash_error'] = 'Data retur tidak ditemukan.';
            redirect('/admin');
        }

        try {
            if ($aksi === 'setujui') {
                $catatanFinal = $catatan !== '' ? $catatan : 'Retur disetujui admin.';
                $returModel->approveAndRefund($retur, $catatanFinal, $adminId);

                if ($retur['metode_bayar'] !== 'cod') {
                    $pesanBuyer  = "Pengajuan retur pesanan {$retur['nomor']} disetujui. Dana sebesar " . rupiah((int) $retur['total']) . ' sudah masuk ke Saldo Narahika kamu.';
                    $pesanSeller = "Retur pesanan {$retur['nomor']} disetujui admin. Dana dikembalikan ke Saldo Narahika (Dompet Narahika) pembeli (tidak masuk ke saldo toko / dipotong dari saldo toko), dan barang akan dikembalikan ke penjual.";
                } else {
                    $pesanBuyer  = "Pengajuan retur pesanan COD {$retur['nomor']} disetujui. Pengembalian dana diselesaikan langsung dengan penjual.";
                    $pesanSeller = "Retur pesanan COD {$retur['nomor']} disetujui admin. Karena tanpa escrow, pengembalian dana tunai/transfer diselesaikan langsung antara penjual dan pembeli saat barang retur diterima kembali.";
                }

                simpan_notifikasi(
                    (int) $retur['pembeli_id'],
                    'Retur Disetujui',
                    $pesanBuyer,
                    '/pembayaran/status?nomor=' . urlencode($retur['nomor'])
                );
                simpan_notifikasi(
                    (int) $retur['penjual_id'],
                    'Retur Pesanan Disetujui',
                    $pesanSeller,
                    '/pembayaran/status?nomor=' . urlencode($retur['nomor'])
                );
                $_SESSION['flash_success'] = "Retur pesanan {$retur['nomor']} disetujui.";
            } elseif ($aksi === 'tolak') {
                $catatanFinal = $catatan !== '' ? $catatan : 'Bukti retur belum memenuhi syarat.';
                $returModel->reject($returId, $catatanFinal, $adminId);

                simpan_notifikasi(
                    (int) $retur['pembeli_id'],
                    'Retur Ditolak',
                    "Pengajuan retur untuk pesanan {$retur['nomor']} ditolak: {$catatanFinal}",
                    '/pembayaran/status?nomor=' . urlencode($retur['nomor'])
                );
                simpan_notifikasi(
                    (int) $retur['penjual_id'],
                    'Pengajuan Retur Ditolak',
                    "Pengajuan retur pesanan {$retur['nomor']} ditolak admin.",
                    '/pembayaran/status?nomor=' . urlencode($retur['nomor'])
                );
                $_SESSION['flash_success'] = "Retur pesanan {$retur['nomor']} ditolak.";
            }
        } catch (\Throwable $e) {
            error_log('AdminController::prosesRetur error: ' . $e->getMessage());
            $_SESSION['flash_error'] = 'Gagal memproses retur. Silakan coba lagi.';
        }

        redirect('/admin');
    }

    public function prosesPenarikan(): void
    {
        require_role('admin');
        require_post_csrf('/admin');

        $adminId     = (int) $_SESSION['user_id'];
        $penarikanId = (int) ($_POST['id_penarikan_saldo'] ?? 0);
        $aksi        = (string) ($_POST['aksi'] ?? '');
        $catatan     = trim((string) ($_POST['catatan_admin'] ?? ''));

        $model     = new PenarikanSaldo();
        $penarikan = $penarikanId > 0 ? $model->findById($penarikanId) : null;

        if (!$penarikan || $penarikan['status'] !== 'diajukan') {
            $_SESSION['flash_error'] = 'Pengajuan penarikan tidak ditemukan atau sudah diproses.';
            redirect('/admin');
        }

        try {
            if ($aksi === 'setujui') {
                $model->konfirmasiTransfer($penarikanId, $adminId);
                simpan_notifikasi(
                    (int) $penarikan['penjual_id'],
                    'Penarikan Saldo Ditransfer',
                    'Penarikan saldo sebesar ' . rupiah((int) $penarikan['jumlah']) . " untuk {$penarikan['nama_toko']} telah ditransfer.",
                    '/seller/saldo'
                );
                $_SESSION['flash_success'] = "Penarikan saldo {$penarikan['nama_toko']} dikonfirmasi sudah ditransfer.";
            } elseif ($aksi === 'tolak') {
                $catatanFinal = $catatan !== '' ? $catatan : 'Data rekening tidak sesuai.';
                $model->tolakDanKembalikan($penarikan, $catatanFinal, $adminId);
                simpan_notifikasi(
                    (int) $penarikan['penjual_id'],
                    'Penarikan Saldo Ditolak',
                    'Pengajuan penarikan saldo ' . rupiah((int) $penarikan['jumlah']) . " ditolak ({$catatanFinal}) dan saldo dikembalikan ke toko.",
                    '/seller/saldo'
                );
                $_SESSION['flash_success'] = "Penarikan saldo {$penarikan['nama_toko']} ditolak dan saldo dikembalikan.";
            }
        } catch (\Throwable $e) {
            error_log('AdminController::prosesPenarikan error: ' . $e->getMessage());
            $_SESSION['flash_error'] = 'Gagal memproses penarikan saldo.';
        }

        redirect('/admin');
    }

    public function tambahKategori(): void
    {
        require_role('admin');
        require_post_csrf('/admin');

        $nama = trim((string) ($_POST['nama'] ?? ''));
        if (mb_strlen($nama) < 2 || mb_strlen($nama) > 50) {
            $_SESSION['flash_error'] = 'Nama kategori harus 2-50 karakter.';
            redirect('/admin');
        }

        try {
            (new Kategori())->create($nama);
            $_SESSION['flash_success'] = "Kategori \"{$nama}\" berhasil ditambahkan.";
        } catch (\Throwable $e) {
            error_log('AdminController::tambahKategori error: ' . $e->getMessage());
            $_SESSION['flash_error'] = 'Kategori sudah ada atau gagal disimpan.';
        }

        redirect('/admin');
    }

    public function hapusKategori(): void
    {
        require_role('admin');
        require_post_csrf('/admin');

        $idKategori = (int) ($_POST['id_kategori'] ?? 0);
        if ($idKategori > 0 && (new Kategori())->delete($idKategori)) {
            $_SESSION['flash_success'] = 'Kategori berhasil dihapus.';
        } else {
            $_SESSION['flash_error'] = 'Kategori tidak bisa dihapus karena masih dipakai oleh produk.';
        }

        redirect('/admin');
    }
}
