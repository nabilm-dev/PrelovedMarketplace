<?php

namespace App\Models;

use App\Core\BaseModel;

/**
 * Model untuk mengelola pengajuan, konfirmasi, dan penolakan penarikan saldo toko.
 */
class PenarikanSaldo extends BaseModel
{
    /**
     * Mengambil riwayat penarikan saldo milik satu toko dari yang terbaru.
     *
     * @param int $tokoId ID toko.
     * @return array<int, array<string, mixed>>
     */
    public function getByToko(int $tokoId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM penarikan_saldo WHERE toko_id = ? ORDER BY created_at DESC');
        $stmt->execute([$tokoId]);
        return $stmt->fetchAll();
    }

    /**
     * Mengambil daftar pengajuan penarikan saldo berstatus 'diajukan' untuk panel admin.
     *
     * @return array<int, array<string, mixed>>
     */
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

    /**
     * Mencari satu data penarikan saldo beserta informasi pemilik dan nama toko.
     *
     * @param int $idPenarikan ID penarikan saldo.
     * @return array<string, mixed>|null Data penarikan jika ditemukan, atau null.
     */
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

    /**
     * Menandai pengajuan penarikan saldo telah ditransfer oleh admin.
     *
     * @param int $idPenarikan ID penarikan saldo.
     * @param int $adminId     ID admin yang memproses.
     */
    public function konfirmasiTransfer(int $idPenarikan, int $adminId): void
    {
        $this->db->prepare(
            "UPDATE penarikan_saldo
             SET status = 'ditransfer', catatan_admin = 'Dana sudah ditransfer oleh admin.', diproses_oleh = ?, diproses_at = NOW()
             WHERE id_penarikan_saldo = ? AND status = 'diajukan'"
        )->execute([$adminId, $idPenarikan]);
    }

    /**
     * Menolak pengajuan penarikan saldo dan mengembalikan nominalnya ke saldo toko secara atomik.
     *
     * @param array<string, mixed> $penarikan Data penarikan saldo (memuat id_penarikan_saldo, jumlah, toko_id).
     * @param string               $catatan   Alasan penolakan dari admin.
     * @param int                  $adminId   ID admin yang memproses.
     * @throws \Throwable Jika transaksi database gagal.
     */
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

    /**
     * Memotong saldo toko dan membuat pengajuan penarikan baru berstatus 'diajukan'.
     *
     * @param int    $tokoId       ID toko yang mengajukan penarikan.
     * @param int    $jumlah       Nominal penarikan saldo.
     * @param string $bank         Nama bank tujuan (default 'BCA' jika kosong).
     * @param string $noRekening   Nomor rekening tujuan.
     * @param string $namaRekening Nama pemilik rekening tujuan.
     * @throws \RuntimeException Jika saldo toko tidak mencukupi.
     * @throws \Throwable        Jika transaksi database gagal.
     */
    public function tarik(int $tokoId, int $jumlah, string $bank, string $noRekening, string $namaRekening): void
    {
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
                $bank !== '' ? $bank : 'BCA',
                $noRekening !== '' ? $noRekening : '-',
                $namaRekening !== '' ? $namaRekening : '-',
            ]);

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
