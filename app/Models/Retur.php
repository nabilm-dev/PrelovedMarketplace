<?php

namespace App\Models;

use App\Core\BaseModel;

class Retur extends BaseModel
{

    public function getPending(): array
    {
        return $this->db->query(
            "SELECT r.*, p.nomor, p.total, p.metode_bayar, u.nama AS pembeli,
                    COALESCE((SELECT pi.judul FROM pesanan_item pi WHERE pi.pesanan_id = p.id_pesanan LIMIT 1), '-') AS barang,
                    (SELECT pi.foto_path FROM pesanan_item pi WHERE pi.pesanan_id = p.id_pesanan LIMIT 1) AS foto_barang
             FROM retur r
             INNER JOIN pesanan p ON p.id_pesanan = r.pesanan_id
             INNER JOIN users u   ON u.id_user = r.pembeli_id
             WHERE r.status = 'diajukan'
             ORDER BY r.created_at ASC"
        )->fetchAll();
    }

    public function findDetailById(int $idRetur): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT r.*, p.nomor, p.total, p.subtotal, p.komisi, p.metode_bayar, p.status AS status_pesanan,
                    p.penjual_id, p.toko_id
             FROM retur r
             INNER JOIN pesanan p ON p.id_pesanan = r.pesanan_id
             WHERE r.id_retur = ? LIMIT 1"
        );
        $stmt->execute([$idRetur]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(int $pesananId, int $pembeliId, string $alasan, string $deskripsi, ?string $buktiPath): void
    {
        $this->db->prepare(
            "INSERT INTO retur (pesanan_id, pembeli_id, alasan, deskripsi, bukti_path, status)
             VALUES (?, ?, ?, ?, ?, 'diajukan')"
        )->execute([$pesananId, $pembeliId, $alasan, $deskripsi, $buktiPath]);
    }

    public function approveAndRefund(array $retur, string $catatan, int $adminId): void
    {
        $this->db->beginTransaction();
        try {
            $this->db->prepare(
                "UPDATE retur SET status = 'diterima', catatan_admin = ?, diproses_oleh = ?, diproses_at = NOW() WHERE id_retur = ?"
            )->execute([$catatan, $adminId, (int) $retur['id_retur']]);

            $this->db->prepare("UPDATE pesanan SET status = 'retur' WHERE id_pesanan = ?")
                ->execute([(int) $retur['pesanan_id']]);

            $this->db->prepare("INSERT INTO pesanan_timeline (pesanan_id, status, catatan) VALUES (?, 'retur', ?)")
                ->execute([(int) $retur['pesanan_id'], 'Retur disetujui admin. Dana dikembalikan ke pembeli.']);

            if ($retur['metode_bayar'] !== 'cod') {
                if ($retur['status_pesanan'] === 'selesai' && !empty($retur['toko_id'])) {
                    $danaPenjual = max(0, (int) $retur['subtotal'] - (int) $retur['komisi']);
                    $this->db->prepare('UPDATE toko SET saldo = GREATEST(0, CAST(saldo AS SIGNED) - ?) WHERE id_toko = ?')
                        ->execute([$danaPenjual, (int) $retur['toko_id']]);
                }

                $this->db->prepare('UPDATE users SET saldo = saldo + ? WHERE id_user = ?')
                    ->execute([(int) $retur['total'], (int) $retur['pembeli_id']]);

                $this->db->prepare("UPDATE pembayaran SET status = 'dikembalikan', status_escrow = 'direfund' WHERE pesanan_id = ?")
                    ->execute([(int) $retur['pesanan_id']]);

                $this->db->prepare("UPDATE escrow_ledger SET status = 'dikembalikan' WHERE pesanan_id = ? AND tipe = 'dana_masuk'")
                    ->execute([(int) $retur['pesanan_id']]);

                $this->db->prepare(
                    "INSERT INTO escrow_ledger (pesanan_id, tipe, nominal, status, catatan) VALUES (?, 'refund', ?, 'dikembalikan', 'Refund retur ke Saldo Narahika pembeli')"
                )->execute([(int) $retur['pesanan_id'], (int) $retur['total']]);
            }

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function reject(int $idRetur, string $catatan, int $adminId): void
    {
        $this->db->prepare(
            "UPDATE retur SET status = 'ditolak', catatan_admin = ?, diproses_oleh = ?, diproses_at = NOW() WHERE id_retur = ?"
        )->execute([$catatan, $adminId, $idRetur]);
    }
}
