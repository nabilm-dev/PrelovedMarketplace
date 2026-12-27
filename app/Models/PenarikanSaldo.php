<?php

namespace App\Models;

use App\Core\BaseModel;

// OOP/PBO - Inheritance: mewarisi koneksi database ($this->db) dari BaseModel
class PenarikanSaldo extends BaseModel
{
    public function getByToko(int $tokoId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM penarikan_saldo WHERE toko_id = ? ORDER BY created_at DESC');
        $stmt->execute([$tokoId]);
        return $stmt->fetchAll();
    }

    public function getPending(): array
    {
        return $this->db->query(
            "SELECT ps.*, t.nama_toko, t.user_id AS penjual_id, u.nama AS penjual
             FROM penarikan_saldo ps
             INNER JOIN toko t  ON t.id_toko = ps.toko_id
             INNER JOIN users u ON u.id_user = t.user_id
             WHERE ps.status = 'diajukan'
             ORDER BY ps.created_at ASC"
        )->fetchAll();
    }

    public function findById(int $idPenarikan): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT ps.*, t.user_id AS penjual_id, t.nama_toko
             FROM penarikan_saldo ps
             INNER JOIN toko t ON t.id_toko = ps.toko_id
             WHERE ps.id_penarikan_saldo = ? LIMIT 1"
        );
        $stmt->execute([$idPenarikan]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function konfirmasiTransfer(int $idPenarikan, int $adminId): void
    {
        $this->db->prepare(
            "UPDATE penarikan_saldo
             SET status = 'ditransfer', catatan_admin = 'Dana sudah ditransfer oleh admin.', diproses_oleh = ?, diproses_at = NOW()
             WHERE id_penarikan_saldo = ? AND status = 'diajukan'"
        )->execute([$adminId, $idPenarikan]);
    }

    public function tolakDanKembalikan(array $penarikan, string $catatan, int $adminId): void
    {
        $this->db->beginTransaction();
        try {
            $upd = $this->db->prepare(
                "UPDATE penarikan_saldo
                 SET status = 'ditolak', catatan_admin = ?, diproses_oleh = ?, diproses_at = NOW()
                 WHERE id_penarikan_saldo = ? AND status = 'diajukan'"
            );
            $upd->execute([$catatan, $adminId, (int) $penarikan['id_penarikan_saldo']]);

            if ($upd->rowCount() > 0) {
                $this->db->prepare('UPDATE toko SET saldo = saldo + ? WHERE id_toko = ?')
                    ->execute([(int) $penarikan['jumlah'], (int) $penarikan['toko_id']]);
            }

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function tarik(int $tokoId, int $jumlah, string $bank, string $noRekening, string $namaRekening): void
    {
        if (trim($bank) === '' || trim($noRekening) === '' || trim($namaRekening) === '') {
            throw new \RuntimeException('Data rekening pencairan belum lengkap.');
        }

        $this->db->beginTransaction();
        try {
            $upd = $this->db->prepare('UPDATE toko SET saldo = saldo - ? WHERE id_toko = ? AND saldo >= ?');
            $upd->execute([$jumlah, $tokoId, $jumlah]);
            if ($upd->rowCount() === 0) {
                throw new \RuntimeException('Saldo tidak mencukupi.');
            }

            $ins = $this->db->prepare(
                "INSERT INTO penarikan_saldo (toko_id, jumlah, bank, no_rekening, nama_rekening, status)
                 VALUES (?, ?, ?, ?, ?, 'diajukan')"
            );
            $ins->execute([
                $tokoId,
                $jumlah,
                trim($bank),
                trim($noRekening),
                trim($namaRekening),
            ]);

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
