<?php

namespace App\Models;

use App\Core\BaseModel;
use PDO;

// OOP/PBO - Inheritance: mewarisi koneksi database ($this->db) dari BaseModel
class Ulasan extends BaseModel
{

    public function existsForOrder(int $pesananId, int $pembeliId): bool
    {
        $stmt = $this->db->prepare('SELECT id_ulasan FROM ulasan WHERE pesanan_id = ? AND pembeli_id = ? LIMIT 1');
        $stmt->execute([$pesananId, $pembeliId]);
        return (bool) $stmt->fetch();
    }

    public function create(array $data): void
    {
        $this->db->prepare(
            'INSERT INTO ulasan (pesanan_id, pembeli_id, penjual_id, produk_id, rating, komentar, foto_path)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $data['pesanan_id'],
            $data['pembeli_id'],
            $data['penjual_id'],
            $data['produk_id'],
            $data['rating'],
            $data['komentar'],
            $data['foto_path'],
        ]);
    }

    public function getStatsBySeller(int $penjualId): array
    {
        $stmt = $this->db->prepare(
            'SELECT COALESCE(AVG(rating), 0) AS avg_rating, COUNT(*) AS cnt
             FROM ulasan WHERE penjual_id = ?'
        );
        $stmt->execute([$penjualId]);
        $row = $stmt->fetch() ?: [];
        return [
            'avg_rating' => round((float) ($row['avg_rating'] ?? 0), 1),
            'cnt'        => (int) ($row['cnt'] ?? 0),
        ];
    }

    public function getBySeller(int $penjualId): array
    {
        $stmt = $this->db->prepare(
            "SELECT u.rating, u.komentar, u.created_at, usr.nama AS pembeli, pr.judul AS produk
             FROM ulasan u
             INNER JOIN users usr ON usr.id_user = u.pembeli_id
             LEFT JOIN produk pr  ON pr.id_produk = u.produk_id
             WHERE u.penjual_id = ?
             ORDER BY u.created_at DESC"
        );
        $stmt->execute([$penjualId]);
        return $stmt->fetchAll();
    }

    public function getStatsByBuyer(int $buyerId): array
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) AS total_ulasan, COALESCE(AVG(rating), 0) AS rating_diberi FROM ulasan WHERE pembeli_id = ?');
        $stmt->execute([$buyerId]);
        $row = $stmt->fetch() ?: [];
        return [
            'total_ulasan'  => (int) ($row['total_ulasan'] ?? 0),
            'rating_diberi' => round((float) ($row['rating_diberi'] ?? 0), 1),
        ];
    }

    public function getByBuyer(int $buyerId, int $limit = 10): array
    {
        $stmt = $this->db->prepare(
            "SELECT u.created_at, u.rating, u.komentar, t.nama_toko AS toko, pr.judul AS produk,
                    p.nomor AS kode_pesanan
             FROM ulasan u
             INNER JOIN pesanan p ON p.id_pesanan = u.pesanan_id
             LEFT JOIN toko t     ON t.id_toko = p.toko_id
             LEFT JOIN produk pr  ON pr.id_produk = u.produk_id
             WHERE u.pembeli_id = ?
             ORDER BY u.created_at DESC
             LIMIT ?"
        );
        $stmt->bindValue(1, $buyerId, PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getByToko(int $tokoId, int $limit = 10): array
    {
        $stmt = $this->db->prepare(
            "SELECT u.rating, u.komentar, u.created_at, usr.nama AS pembeli, pr.judul AS produk
             FROM ulasan u
             INNER JOIN pesanan p ON p.id_pesanan = u.pesanan_id
             INNER JOIN users usr ON usr.id_user = u.pembeli_id
             LEFT JOIN produk pr  ON pr.id_produk = u.produk_id
             WHERE p.toko_id = ?
             ORDER BY u.created_at DESC
             LIMIT ?"
        );
        $stmt->bindValue(1, $tokoId, PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
