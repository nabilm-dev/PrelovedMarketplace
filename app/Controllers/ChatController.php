<?php

namespace App\Controllers;

use App\Models\Chat;
use App\Models\Produk;
use App\Models\User;

class ChatController
{
    public function index(): void
    {
        require_login();

        $userId   = (int) ($_SESSION['user_id'] ?? 0);
        $lawan    = (int) ($_GET['user'] ?? 0);
        $produkId = (int) ($_GET['produk'] ?? 0);

        $chatModel   = new Chat();
        $kontak      = $chatModel->getKontakList($userId);
        $penerima    = null;
        $pesanChat   = [];
        $produkTanya = null;
        $produkLawan = [];

        if ($lawan > 0 && $lawan !== $userId) {
            $penerima = $chatModel->findActiveUser($lawan);

            if ($penerima !== null) {
                $chatModel->markRead($lawan, $userId);
                $pesanChat   = $chatModel->getConversation($userId, $lawan);
                $produkLawan = (new Produk())->getActiveByUser($lawan);

                if ($produkId <= 0 && $pesanChat) {
                    for ($i = count($pesanChat) - 1; $i >= 0; $i--) {
                        if (!empty($pesanChat[$i]['produk_id'])) {
                            $produkId = (int) $pesanChat[$i]['produk_id'];
                            break;
                        }
                    }
                }

                if ($produkId > 0) {
                    $produkTanya = (new Produk())->findForChat($produkId);
                }
            }
        }

        view('chat.index', [
            'title'       => 'Pesan',
            'userId'      => $userId,
            'lawan'       => $lawan,
            'produkId'    => $produkId,
            'kontak'      => $kontak,
            'penerima'    => $penerima,
            'pesanChat'   => $pesanChat,
            'produkTanya' => $produkTanya,
            'produkLawan' => $produkLawan,
        ]);
    }

    /**
     * Endpoint polling JSON untuk memperbarui daftar pesan chat secara berkala tanpa refresh.
     */
    public function poll(): void
    {
        require_login();
        header('Content-Type: application/json; charset=utf-8');

        $userId = (int) ($_SESSION['user_id'] ?? 0);
        $lawan  = (int) ($_GET['user'] ?? 0);
        if ($lawan <= 0 || $lawan === $userId) {
            echo json_encode(['ok' => false]);
            exit;
        }

        $chatModel = new Chat();
        $penerima  = $chatModel->findActiveUser($lawan);
        if ($penerima === null) {
            echo json_encode(['ok' => false]);
            exit;
        }

        $chatModel->markRead($lawan, $userId);
        $pesanChat = $chatModel->getConversation($userId, $lawan);

        ob_start();
        require BASE_PATH . '/views/chat/_messages.php';
        $html = (string) ob_get_clean();

        echo json_encode([
            'ok'   => true,
            'hash' => md5($html),
            'html' => $html,
        ]);
        exit;
    }

    public function kirim(): void
    {
        require_login();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/chat');
        }

        if (!verify_csrf()) {
            $_SESSION['flash_error'] = 'Sesi kedaluwarsa. Coba lagi.';
            redirect('/chat');
        }

        $userId       = (int) $_SESSION['user_id'];
        $penerimaId   = (int) ($_POST['penerima_id'] ?? 0);
        $produkId     = (int) ($_POST['produk_id'] ?? 0);
        $hargaTawaran = (int) ($_POST['harga_tawaran'] ?? 0);
        $pesan        = trim((string) ($_POST['pesan'] ?? ''));

        $redirectUrl = '/chat?user=' . $penerimaId . ($produkId > 0 ? '&produk=' . $produkId : '');

        if ($penerimaId <= 0 || $penerimaId === $userId || mb_strlen($pesan) > 1000) {
            redirect('/chat');
        }

        if (!(new User())->findActiveId($penerimaId)) {
            redirect('/chat');
        }

        $produkValid   = null;
        $statusTawaran = 'tidak_ada';
        $tawaranFinal  = null;

        if ($produkId > 0) {
            $produkValid = (new Produk())->findBasic($produkId);
            if (!$produkValid) {
                $produkId = 0;
            }
        }

        if ($hargaTawaran > 0) {
            if (!$produkValid || $produkValid['status'] !== 'aktif' || !(bool) $produkValid['bisa_nego']) {
                $_SESSION['flash_error'] = 'Produk tidak tersedia atau tidak bisa dinegosiasi.';
                redirect($redirectUrl);
            }
            if ((int) $produkValid['user_id'] !== $penerimaId) {
                $_SESSION['flash_error'] = 'Hanya pembeli yang dapat mengajukan penawaran harga ke penjual.';
                redirect($redirectUrl);
            }
            if ($hargaTawaran < 1000 || $hargaTawaran >= (int) $produkValid['harga']) {
                $_SESSION['flash_error'] = 'Harga tawaran harus antara Rp1.000 dan di bawah harga asli (' . rupiah((int) $produkValid['harga']) . ').';
                redirect($redirectUrl);
            }

            $statusTawaran = 'diajukan';
            $tawaranFinal  = $hargaTawaran;
            if ($pesan === '') {
                $pesan = 'Mengajukan tawaran harga ' . rupiah($hargaTawaran) . ' untuk "' . $produkValid['judul'] . '".';
            }
        } elseif ($pesan === '') {
            $_SESSION['flash_error'] = 'Pesan gagal terkirim. Tulis pesan atau ajukan tawaran terlebih dahulu.';
            redirect($redirectUrl);
        }

        (new Chat())->send(
            $userId,
            $penerimaId,
            $produkId > 0 ? $produkId : null,
            $pesan,
            $tawaranFinal,
            $statusTawaran
        );

        if ($statusTawaran === 'diajukan') {
            simpan_notifikasi(
                $penerimaId,
                'Tawaran Harga Baru',
                "Ada tawaran " . rupiah($tawaranFinal) . " untuk \"{$produkValid['judul']}\".",
                '/chat?user=' . $userId . '&produk=' . $produkId
            );
        }

        redirect($redirectUrl);
    }

    public function responTawaran(): void
    {
        require_login();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/chat');
        }

        if (!verify_csrf()) {
            $_SESSION['flash_error'] = 'Sesi kedaluwarsa. Coba lagi.';
            redirect('/chat');
        }

        $userId = (int) $_SESSION['user_id'];
        $chatId = (int) ($_POST['id_chat'] ?? 0);
        $aksi   = (string) ($_POST['aksi'] ?? '');

        if ($chatId <= 0 || !in_array($aksi, ['terima', 'tolak'], true)) {
            redirect('/chat');
        }

        $chatModel = new Chat();
        $chat      = $chatModel->findPendingOffer($chatId, $userId);

        if (!$chat) {
            $_SESSION['flash_error'] = 'Tawaran tidak ditemukan atau sudah direspon.';
            redirect('/chat');
        }

        $statusBaru = $aksi === 'terima' ? 'diterima' : 'ditolak';
        $chatModel->updateOfferStatus($chatId, $statusBaru);

        $judulProduk = $chat['judul'] ?? 'produk';
        $nominal     = rupiah((int) $chat['harga_tawaran']);
        $pesanBalas  = $aksi === 'terima'
            ? "Penjual menerima tawaran harga {$nominal} untuk \"{$judulProduk}\". Kamu bisa langsung checkout dengan harga nego!"
            : "Penjual menolak tawaran harga {$nominal} untuk \"{$judulProduk}\".";

        $chatModel->send(
            $userId,
            (int) $chat['pengirim_id'],
            $chat['produk_id'] ? (int) $chat['produk_id'] : null,
            $pesanBalas,
            null,
            'tidak_ada'
        );

        simpan_notifikasi(
            (int) $chat['pengirim_id'],
            $aksi === 'terima' ? 'Tawaran Nego Diterima' : 'Tawaran Nego Ditolak',
            $pesanBalas,
            '/chat?user=' . $userId . ($chat['produk_id'] ? '&produk=' . (int) $chat['produk_id'] : '')
        );

        $redirectUrl = '/chat?user=' . (int) $chat['pengirim_id'] . ($chat['produk_id'] ? '&produk=' . (int) $chat['produk_id'] : '');
        redirect($redirectUrl);
    }
}
