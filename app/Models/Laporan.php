<?php

namespace App\Models;

use App\Core\BaseModel;

// OOP/PBO - Inheritance: mewarisi koneksi database ($this->db) dari BaseModel
class Laporan extends BaseModel
{
    public function hasRecentPending(int $pelaporId, string $tipe, int $targetId): bool
    {
        $stmt = $this->db->prepare(
            "SELECT id_laporan FROM laporan
             WHERE pelapor_id = ? AND tipe = ? AND target_id = ? AND status IN ('baru', 'diproses')
             LIMIT 1"
        );
        $stmt->execute([$pelaporId, $tipe, $targetId]);
        return (bool) $stmt->fetch();
    }

    public function create(int $pelaporId, string $tipe, int $targetId, string $alasan, ?string $deskripsi = null): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO laporan (pelapor_id, tipe, target_id, alasan, deskripsi, status)
             VALUES (?, ?, ?, ?, ?, 'baru')"
        );
        $stmt->execute([
            $pelaporId,
            $tipe,
            $targetId,
            $alasan,
            $deskripsi !== '' ? $deskripsi : null,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function getPending(): array
    {
        return $this->db->query(
            "SELECT l.*, u.nama AS pelapor, u.email AS email_pelapor,
                    CASE
                        WHEN l.tipe = 'produk' THEN COALESCE(p.judul, CONCAT('Produk #', l.target_id))
                        WHEN l.tipe = 'toko' THEN COALESCE(t.nama_toko, CONCAT('Toko #', l.target_id))
                        ELSE COALESCE(ut.nama, CONCAT('Pengguna #', l.target_id))
                    END AS target_nama,
                    CASE
                        WHEN l.tipe = 'produk' THEN (
                            SELECT pf.path FROM produk_foto pf
                            WHERE pf.produk_id = p.id_produk
                            ORDER BY pf.urutan ASC, pf.id_produk_foto ASC LIMIT 1
                        )
                        WHEN l.tipe = 'toko' THEN t.logo
                        ELSE ut.foto
                    END AS target_foto,
                    p.harga AS target_harga
             FROM laporan l
             INNER JOIN users u ON u.id_user = l.pelapor_id
             LEFT JOIN produk p ON l.tipe = 'produk' AND p.id_produk = l.target_id
             LEFT JOIN toko t   ON l.tipe = 'toko' AND t.id_toko = l.target_id
             LEFT JOIN users ut ON l.tipe = 'pengguna' AND ut.id_user = l.target_id
             WHERE l.status IN ('baru', 'diproses')
             ORDER BY FIELD(l.status, 'baru', 'diproses'), l.created_at ASC"
        )->fetchAll();
    }

    public function findById(int $idLaporan): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM laporan WHERE id_laporan = ? LIMIT 1');
        $stmt->execute([$idLaporan]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function updateStatus(int $idLaporan, string $status): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE laporan SET status = ? WHERE id_laporan = ? AND status IN ('baru', 'diproses')"
        );
        $stmt->execute([$status, $idLaporan]);
        return $stmt->rowCount() > 0;
    }
}
