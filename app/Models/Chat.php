<?php

namespace App\Models;

use App\Core\BaseModel;

class Chat extends BaseModel
{

    public function getKontakList(int $userId): array
    {
        $stmt = $this->db->prepare(
            "SELECT u.id_user,
                    COALESCE(t.nama_toko, u.nama) AS nama_tampil,
                    (SELECT c2.id_chat FROM chat c2
                     WHERE (c2.pengirim_id = u.id_user AND c2.penerima_id = ?)
                        OR (c2.pengirim_id = ? AND c2.penerima_id = u.id_user)
                     ORDER BY c2.id_chat DESC LIMIT 1) AS last_id,
                    (SELECT c2.pesan FROM chat c2
                     WHERE (c2.pengirim_id = u.id_user AND c2.penerima_id = ?)
                        OR (c2.pengirim_id = ? AND c2.penerima_id = u.id_user)
                     ORDER BY c2.id_chat DESC LIMIT 1) AS pesan_terakhir,
                    (SELECT c2.created_at FROM chat c2
                     WHERE (c2.pengirim_id = u.id_user AND c2.penerima_id = ?)
                        OR (c2.pengirim_id = ? AND c2.penerima_id = u.id_user)
                     ORDER BY c2.id_chat DESC LIMIT 1) AS waktu_terakhir,
                    (SELECT COUNT(*) FROM chat c3
                     WHERE c3.pengirim_id = u.id_user AND c3.penerima_id = ? AND c3.dibaca = 0) AS unread
             FROM users u
             LEFT JOIN toko t ON t.user_id = u.id_user
             WHERE u.id_user <> ?
               AND EXISTS (
                   SELECT 1 FROM chat c
                   WHERE (c.pengirim_id = u.id_user AND c.penerima_id = ?)
                      OR (c.pengirim_id = ? AND c.penerima_id = u.id_user)
               )
             ORDER BY last_id DESC"
        );
        $stmt->execute([
            $userId, $userId,
            $userId, $userId,
            $userId, $userId,
            $userId, $userId,
            $userId, $userId,
        ]);
        return $stmt->fetchAll();
    }

    public function findActiveUser(int $userId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT u.id_user, COALESCE(t.nama_toko, u.nama) AS nama_tampil
             FROM users u
             LEFT JOIN toko t ON t.user_id = u.id_user
             WHERE u.id_user = ? AND u.status = 'aktif' LIMIT 1"
        );
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function markRead(int $pengirimId, int $penerimaId): void
    {
        $this->db->prepare('UPDATE chat SET dibaca = 1 WHERE pengirim_id = ? AND penerima_id = ? AND dibaca = 0')
            ->execute([$pengirimId, $penerimaId]);
    }

    public function getConversation(int $userId, int $lawanId): array
    {
        $stmt = $this->db->prepare(
            "SELECT c.*, p.judul AS produk_judul, p.harga AS produk_harga, p.status AS produk_status
             FROM chat c
             LEFT JOIN produk p ON p.id_produk = c.produk_id
             WHERE (c.pengirim_id = ? AND c.penerima_id = ?)
                OR (c.pengirim_id = ? AND c.penerima_id = ?)
             ORDER BY c.created_at ASC, c.id_chat ASC"
        );
        $stmt->execute([$userId, $lawanId, $lawanId, $userId]);
        return $stmt->fetchAll();
    }

    public function send(int $pengirimId, int $penerimaId, ?int $produkId, string $pesan, ?int $hargaTawaran = null, ?string $statusTawaran = 'tidak_ada'): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO chat (pengirim_id, penerima_id, produk_id, pesan, harga_tawaran, status_tawaran)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $pengirimId,
            $penerimaId,
            $produkId ?: null,
            $pesan,
            $hargaTawaran,
            $statusTawaran ?: 'tidak_ada',
        ]);
    }

    public function findPendingOffer(int $chatId, int $penerimaId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT c.*, p.judul
             FROM chat c
             LEFT JOIN produk p ON p.id_produk = c.produk_id
             WHERE c.id_chat = ? AND c.penerima_id = ? AND c.status_tawaran = 'diajukan'
             LIMIT 1"
        );
        $stmt->execute([$chatId, $penerimaId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function updateOfferStatus(int $chatId, string $status): void
    {
        $this->db->prepare('UPDATE chat SET status_tawaran = ? WHERE id_chat = ?')
            ->execute([$status, $chatId]);
    }
}
