<?php

namespace App\Models;

use App\Core\BaseModel;
use PDO;

// OOP/PBO - Inheritance: mewarisi koneksi database ($this->db) dari BaseModel
class Notifikasi extends BaseModel
{

    public function simpan(int $userId, string $judul, string $pesan, ?string $link = null): void
    {
        $stmt = $this->db->prepare('INSERT INTO notifikasi (user_id, judul, pesan, link) VALUES (?, ?, ?, ?)');
        $stmt->execute([$userId, $judul, $pesan, $link]);
    }

    public function terbaruUntukUser(int $userId, int $limit = 8, bool $tandaiDibaca = true): array
    {
        if ($userId <= 0) {
            return [];
        }

        $stmt = $this->db->prepare(
            'SELECT id_notifikasi, judul, pesan, link, dibaca, created_at
             FROM notifikasi
             WHERE user_id = ?
             ORDER BY created_at DESC
             LIMIT ?'
        );
        $stmt->bindValue(1, $userId, PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->execute();
        $notifikasi = $stmt->fetchAll();

        if ($tandaiDibaca && $notifikasi) {
            $this->db->prepare('UPDATE notifikasi SET dibaca = 1 WHERE user_id = ? AND dibaca = 0')
                ->execute([$userId]);
        }

        return $notifikasi;
    }

    public function countUnread(int $userId): int
    {
        if ($userId <= 0) {
            return 0;
        }
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM notifikasi WHERE user_id = ? AND dibaca = 0');
        $stmt->execute([$userId]);
        return (int) ($stmt->fetchColumn() ?: 0);
    }

    public function hapusUntukUser(int $idNotif, int $userId): bool
    {
        if ($idNotif <= 0 || $userId <= 0) {
            return false;
        }
        $stmt = $this->db->prepare('DELETE FROM notifikasi WHERE id_notifikasi = ? AND user_id = ?');
        $stmt->execute([$idNotif, $userId]);
        return $stmt->rowCount() > 0;
    }
}
