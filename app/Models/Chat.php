<?php

namespace App\Models;

use App\Core\BaseModel;

// OOP/PBO - Inheritance: mewarisi koneksi database ($this->db) dari BaseModel
class Chat extends BaseModel
{

    public function getKontakList(int $userId): array
    {
        $stmt = $this->db->prepare(
            "SELECT u.id_user,
                    COALESCE(t.nama_toko, u.nama) AS nama_tampil,
                    agg.last_id,
                    c_last.pesan      AS pesan_terakhir,
                    c_last.created_at AS waktu_terakhir,
                    agg.unread
             FROM (
                 SELECT CASE WHEN pengirim_id = ? THEN penerima_id ELSE pengirim_id END AS lawan_id,
                        MAX(id_chat) AS last_id,
                        SUM(CASE WHEN penerima_id = ? AND dibaca = 0 THEN 1 ELSE 0 END) AS unread
                 FROM chat
                 WHERE pengirim_id = ? OR penerima_id = ?
                 GROUP BY lawan_id
             ) agg
             INNER JOIN chat c_last ON c_last.id_chat = agg.last_id
             INNER JOIN users u     ON u.id_user = agg.lawan_id
             LEFT JOIN toko t       ON t.user_id = u.id_user
             ORDER BY agg.last_id DESC"
        );
        $stmt->execute([$userId, $userId, $userId, $userId]);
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

    public function getConversationSignature(int $userId, int $lawanId): string
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) AS total,
                    COALESCE(MAX(id_chat), 0) AS max_id,
                    COALESCE(SUM(status_tawaran = 'diajukan'), 0) AS pending_offers
             FROM chat
             WHERE (pengirim_id = ? AND penerima_id = ?)
                OR (pengirim_id = ? AND penerima_id = ?)"
        );
        $stmt->execute([$userId, $lawanId, $lawanId, $userId]);
        $row = $stmt->fetch() ?: [];
        return ((int) ($row['total'] ?? 0))
            . ':' . ((int) ($row['max_id'] ?? 0))
            . ':' . ((int) ($row['pending_offers'] ?? 0));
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

    public function getAcceptedOffersForProducts(int $buyerId, array $produkIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $produkIds), fn(int $id): bool => $id > 0)));
        if ($buyerId <= 0 || !$ids) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare(
            "SELECT produk_id, harga_tawaran
             FROM chat
             WHERE pengirim_id = ? AND status_tawaran = 'diterima' AND harga_tawaran > 0
               AND produk_id IN ({$placeholders})
             ORDER BY id_chat ASC"
        );
        $stmt->execute(array_merge([$buyerId], $ids));

        $offers = [];
        foreach ($stmt->fetchAll() as $row) {
            $offers[(int) $row['produk_id']] = (int) $row['harga_tawaran'];
        }
        return $offers;
    }
}
