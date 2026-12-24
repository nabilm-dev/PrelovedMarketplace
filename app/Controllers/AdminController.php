<?php

namespace App\Controllers;

use App\Models\Kategori;
use App\Models\Laporan;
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
        $pendingLaporan   = (new Laporan())->getPending();
        $daftarKategori   = (new Kategori())->all();

        $ringkasan = \App\Core\Database::getInstance()->fetch(
            "SELECT
                (SELECT COUNT(*) FROM users WHERE status = 'aktif') AS total_user,
                (SELECT COUNT(*) FROM toko WHERE status_verifikasi = 'terverifikasi') AS total_toko,
                (SELECT COUNT(*) FROM produk WHERE status = 'aktif') AS total_produk,
                (SELECT COUNT(*) FROM pesanan WHERE status = 'selesai') AS total_selesai"
        ) ?: ['total_user' => 0, 'total_toko' => 0, 'total_produk' => 0, 'total_selesai' => 0];

        view('admin.index', [
            'title'            => 'Panel Admin',
            'pendingToko'      => $pendingToko,
            'pendingProduk'    => $produkPending['produk'],
            'fotoProdukMap'    => $produkPending['fotoMap'],
            'pendingRetur'     => $pendingRetur,
            'pendingPenarikan' => $pendingPenarikan,
            'pendingLaporan'   => $pendingLaporan,
            'daftarKategori'   => $daftarKategori,
            'ringkasan'        => $ringkasan,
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
            if ($aksi === 'setujui' && ($retur['status'] ?? '') === 'diajukan') {
                $catatanFinal = $catatan !== '' ? $catatan : 'Retur disetujui. Silakan kirim barang kembali ke alamat penjual dan input nomor resi.';
                $returModel->approveReturn((int) $retur['id_retur'], (int) $retur['pesanan_id'], $catatanFinal, $adminId);

                simpan_notifikasi(
                    (int) $retur['pembeli_id'],
                    'Retur Disetujui — Kirim Barang Balik',
                    "Pengajuan retur pesanan {$retur['nomor']} disetujui admin. Silakan kirim barang kembali ke penjual dan isi kurir + nomor resi di halaman status pesanan.",
                    '/pembayaran/status?nomor=' . urlencode($retur['nomor'])
                );
                simpan_notifikasi(
                    (int) $retur['penjual_id'],
                    'Retur Disetujui — Menunggu Kirim Balik',
                    "Retur pesanan {$retur['nomor']} disetujui admin. Pembeli diminta mengirim barang kembali ke alamat tokomu sebelum dana direfund.",
                    '/pembayaran/status?nomor=' . urlencode($retur['nomor'])
                );
                $_SESSION['flash_success'] = "Retur {$retur['nomor']} disetujui. Menunggu pembeli mengisi resi pengembalian.";
            } elseif ($aksi === 'selesai_retur' && ($retur['status'] ?? '') === 'diproses') {
                $catatanFinal = $catatan !== '' ? $catatan : ((string) ($retur['catatan_admin'] ?: 'Barang retur diterima kembali, dana dikembalikan.'));
                if (!$returModel->approveAndRefund($retur, $catatanFinal, $adminId)) {
                    $_SESSION['flash_error'] = 'Retur sudah diproses sebelumnya.';
                    redirect('/admin');
                }

                if ($retur['metode_bayar'] !== 'cod') {
                    $pesanBuyer  = "Barang retur pesanan {$retur['nomor']} dikonfirmasi diterima. Dana sebesar " . rupiah((int) $retur['subtotal']) . ' (harga barang) sudah masuk ke Saldo Narahika kamu.';
                    $pesanSeller = "Retur pesanan {$retur['nomor']} selesai. Dana dikembalikan ke Saldo Narahika pembeli.";
                } else {
                    $pesanBuyer  = "Retur pesanan COD {$retur['nomor']} selesai. Pengembalian dana diselesaikan langsung dengan penjual.";
                    $pesanSeller = "Retur pesanan COD {$retur['nomor']} selesai. Pengembalian dana tunai/transfer diselesaikan langsung dengan pembeli.";
                }

                simpan_notifikasi(
                    (int) $retur['pembeli_id'],
                    'Retur Selesai & Refund Cair',
                    $pesanBuyer,
                    '/pembayaran/status?nomor=' . urlencode($retur['nomor'])
                );
                simpan_notifikasi(
                    (int) $retur['penjual_id'],
                    'Retur Pesanan Selesai',
                    $pesanSeller,
                    '/pembayaran/status?nomor=' . urlencode($retur['nomor'])
                );
                $_SESSION['flash_success'] = "Retur pesanan {$retur['nomor']} selesai dan dana telah direfund ke pembeli.";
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

    public function lihatKtp(): void
    {
        require_role('admin');

        $tokoId = (int) ($_GET['toko_id'] ?? 0);
        $toko   = $tokoId > 0 ? (new Toko())->findById($tokoId) : null;
        $path   = (string) ($toko['foto_ktp'] ?? '');

        if ($path === '' || str_contains($path, '..')) {
            http_response_code(404);
            exit('Foto KTP tidak ditemukan.');
        }

        $full = null;
        if (str_starts_with($path, 'storage/ktp/')) {
            $full = BASE_PATH . '/' . $path;
        } elseif (str_starts_with($path, 'uploads/ktp/')) {
            $full = BASE_PATH . '/public/' . $path;
        }

        if ($full === null || !is_file($full)) {
            http_response_code(404);
            exit('Foto KTP tidak ditemukan.');
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($full) ?: 'application/octet-stream';
        header('Content-Type: ' . $mime);
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($full);
        exit;
    }

    public function prosesLaporan(): void
    {
        require_role('admin');
        require_post_csrf('/admin');

        $laporanId = (int) ($_POST['id_laporan'] ?? 0);
        $aksi      = (string) ($_POST['aksi'] ?? '');
        $statusMap = [
            'proses'  => 'diproses',
            'selesai' => 'selesai',
            'tolak'   => 'ditolak',
        ];

        $model   = new Laporan();
        $laporan = $laporanId > 0 ? $model->findById($laporanId) : null;

        if (!$laporan || !isset($statusMap[$aksi])) {
            $_SESSION['flash_error'] = 'Data laporan atau aksi tidak valid.';
            redirect('/admin');
        }

        $statusBaru = $statusMap[$aksi];
        if ($model->updateStatus($laporanId, $statusBaru)) {
            $infoTakedown = '';
            if ($statusBaru === 'selesai' && ($laporan['tipe'] ?? '') === 'produk') {
                $db    = \App\Core\Database::getInstance()->getConnection();
                $stmtP = $db->prepare('SELECT id_produk, user_id, judul, status FROM produk WHERE id_produk = ? LIMIT 1');
                $stmtP->execute([(int) $laporan['target_id']]);
                $produkTarget = $stmtP->fetch();
                if ($produkTarget && in_array($produkTarget['status'], ['aktif', 'menunggu'], true)) {
                    $alasanTakedown = 'Diturunkan admin berdasarkan laporan: ' . (string) $laporan['alasan'];
                    $db->prepare("UPDATE produk SET status = 'dihapus', alasan_tolak = ? WHERE id_produk = ?")
                        ->execute([$alasanTakedown, (int) $produkTarget['id_produk']]);
                    simpan_notifikasi(
                        (int) $produkTarget['user_id'],
                        'Produk Diturunkan Admin',
                        "Produk \"{$produkTarget['judul']}\" telah diturunkan karena laporan ({$laporan['alasan']}).",
                        '/profil/penjual'
                    );
                    $infoTakedown = ' Produk telah diturunkan dari katalog.';
                }
            }

            $pesan = match ($statusBaru) {
                'diproses' => "Laporan {$laporan['tipe']} (#{$laporanId}) sedang ditinjau oleh admin.",
                'selesai'  => "Laporan {$laporan['tipe']} (#{$laporanId}) telah ditindaklanjuti dan diselesaikan admin.{$infoTakedown}",
                default    => "Laporan {$laporan['tipe']} (#{$laporanId}) ditolak karena belum memenuhi ketentuan.",
            };
            simpan_notifikasi(
                (int) $laporan['pelapor_id'],
                'Pembaruan Laporan',
                $pesan,
                '/'
            );
            $_SESSION['flash_success'] = "Status laporan #{$laporanId} diperbarui menjadi {$statusBaru}.{$infoTakedown}";
        } else {
            $_SESSION['flash_error'] = 'Laporan sudah selesai diproses sebelumnya.';
        }

        redirect('/admin');
    }
}
