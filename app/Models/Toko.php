<?php

namespace App\Models;

use App\Core\BaseModel;

// OOP/PBO - Inheritance: mewarisi koneksi database ($this->db) dari BaseModel
class Toko extends BaseModel
{

    public function findByUserId(int $userId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM toko WHERE user_id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findById(int $idToko): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM toko WHERE id_toko = ? LIMIT 1');
        $stmt->execute([$idToko]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function getPendingVerification(): array
    {
        return $this->db->query(
            "SELECT t.*, u.nama AS nama_user, u.email
             FROM toko t
             INNER JOIN users u ON u.id_user = t.user_id
             WHERE t.status_verifikasi = 'menunggu'
             ORDER BY t.created_at ASC"
        )->fetchAll();
    }

    private function deleteKtpFile(int $idToko): void
    {
        $stmt = $this->db->prepare('SELECT foto_ktp FROM toko WHERE id_toko = ? LIMIT 1');
        $stmt->execute([$idToko]);
        $path = (string) ($stmt->fetchColumn() ?: '');
        if ($path === '') {
            return;
        }

        $full = null;
        if (str_starts_with($path, 'storage/ktp/')) {
            $full = BASE_PATH . '/' . $path;
        } elseif (str_starts_with($path, 'uploads/ktp/')) {
            $full = BASE_PATH . '/public/' . $path;
        }

        if ($full !== null && is_file($full)) {
            @unlink($full);
        }
    }

    public function approve(int $idToko, int $userId, int $adminId): void
    {
        $this->db->beginTransaction();
        try {
            $this->deleteKtpFile($idToko);
            $this->db->prepare(
                "UPDATE toko SET status_verifikasi = 'terverifikasi', foto_ktp = NULL, alasan_tolak = NULL, diverifikasi_oleh = ?, diverifikasi_at = NOW() WHERE id_toko = ?"
            )->execute([$adminId, $idToko]);

            $this->db->prepare("UPDATE users SET role = 'seller' WHERE id_user = ? AND role = 'buyer'")
                ->execute([$userId]);

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function reject(int $idToko, string $alasan, int $adminId): void
    {
        $this->deleteKtpFile($idToko);
        $this->db->prepare(
            "UPDATE toko SET status_verifikasi = 'ditolak', foto_ktp = NULL, alasan_tolak = ?, diverifikasi_oleh = ?, diverifikasi_at = NOW() WHERE id_toko = ?"
        )->execute([$alasan, $adminId, $idToko]);
    }

    public function registerOrUpdate(int $userId, array $data, bool $isUpdate): void
    {
        if ($isUpdate) {
            $sql = "UPDATE toko SET
                        nama_toko = ?, slug = ?, deskripsi = ?,
                        logo = COALESCE(?, logo), foto_ktp = COALESCE(?, foto_ktp),
                        provinsi = ?, kota = ?, alamat_pickup = ?, no_hp = ?,
                        bank = ?, no_rekening = ?, nama_rekening = ?,
                        status_verifikasi = 'menunggu', alasan_tolak = NULL,
                        diverifikasi_oleh = NULL, diverifikasi_at = NULL
                    WHERE user_id = ?";
            $this->db->prepare($sql)->execute([
                $data['nama_toko'],
                $data['slug'],
                $data['deskripsi'],
                $data['logo'],
                $data['foto_ktp'],
                $data['provinsi'],
                $data['kota'],
                $data['alamat_pickup'],
                $data['no_hp'],
                $data['bank'],
                $data['no_rekening'],
                $data['nama_rekening'],
                $userId,
            ]);
            return;
        }

        $sql = "INSERT INTO toko
                    (user_id, nama_toko, slug, deskripsi, logo, foto_ktp,
                     provinsi, kota, alamat_pickup, no_hp, bank, no_rekening, nama_rekening, status_verifikasi)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'menunggu')";
        $this->db->prepare($sql)->execute([
            $userId,
            $data['nama_toko'],
            $data['slug'],
            $data['deskripsi'],
            $data['logo'],
            $data['foto_ktp'],
            $data['provinsi'],
            $data['kota'],
            $data['alamat_pickup'],
            $data['no_hp'],
            $data['bank'],
            $data['no_rekening'],
            $data['nama_rekening'],
        ]);
    }

    public function updateRatingStats(int $idToko, float $avgRating, int $count): void
    {
        $this->db->prepare('UPDATE toko SET rating = ?, jumlah_ulasan = ? WHERE id_toko = ?')
            ->execute([$avgRating, $count, $idToko]);
    }

    public function updateStoreInfo(int $idToko, array $data): void
    {
        $sql = "UPDATE toko SET
                    nama_toko = ?, slug = ?, deskripsi = ?,
                    logo = COALESCE(?, logo),
                    provinsi = ?, kota = ?, alamat_pickup = ?, no_hp = ?
                WHERE id_toko = ?";
        $this->db->prepare($sql)->execute([
            $data['nama_toko'],
            $data['slug'],
            $data['deskripsi'],
            $data['logo'],
            $data['provinsi'],
            $data['kota'],
            $data['alamat_pickup'],
            $data['no_hp'],
            $idToko,
        ]);
    }

    public function updateLogo(int $idToko, string $logo): void
    {
        $this->db->prepare('UPDATE toko SET logo = ? WHERE id_toko = ?')
            ->execute([$logo, $idToko]);
    }

    public function updateBankAccount(int $idToko, int $userId, string $bank, string $noRekening, string $namaRekening): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE toko SET bank = ?, no_rekening = ?, nama_rekening = ? WHERE id_toko = ? AND user_id = ?'
        );
        $stmt->execute([$bank, $noRekening, $namaRekening, $idToko, $userId]);
        return $stmt->rowCount() > 0;
    }

    public function searchVerified(string $q = ''): array
    {
        $sql = "SELECT t.*, u.nama AS nama_pemilik,
                       COUNT(p.id_produk) AS jumlah_produk
                FROM toko t
                INNER JOIN users u ON u.id_user = t.user_id
                LEFT JOIN produk p ON p.toko_id = t.id_toko AND p.status = 'aktif'
                WHERE t.status_verifikasi = 'terverifikasi'";
        $params = [];

        if ($q !== '') {
            $like = '%' . $q . '%';
            $sql .= " AND (t.nama_toko LIKE ? OR t.kota LIKE ? OR t.provinsi LIKE ? OR t.deskripsi LIKE ?)";
            $params = [$like, $like, $like, $like];
        }

        $sql .= " GROUP BY t.id_toko ORDER BY t.rating DESC, jumlah_produk DESC, t.nama_toko ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
