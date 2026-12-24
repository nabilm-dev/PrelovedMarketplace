<?php

namespace App\Models;

use App\Core\BaseModel;

class Retur extends BaseModel
{

    public function getPending(): array
    {
        return $this->db->query(
            "SELECT r.*, p.nomor, p.subtotal, p.ongkir, p.biaya_layanan, p.total, p.metode_bayar, u.nama AS pembeli,
                    t.nama_toko, u_penjual.nama AS penjual,
                    COALESCE((SELECT pi.judul FROM pesanan_item pi WHERE pi.pesanan_id = p.id_pesanan LIMIT 1), '-') AS barang,
                    (SELECT pi.foto_path FROM pesanan_item pi WHERE pi.pesanan_id = p.id_pesanan LIMIT 1) AS foto_barang
             FROM retur r
             INNER JOIN pesanan p       ON p.id_pesanan = r.pesanan_id
             INNER JOIN users u         ON u.id_user = r.pembeli_id
             LEFT JOIN toko t           ON t.id_toko = p.toko_id
             LEFT JOIN users u_penjual  ON u_penjual.id_user = p.penjual_id
             WHERE r.status IN ('diajukan', 'diproses')
             ORDER BY FIELD(r.status, 'diajukan', 'diproses'), r.created_at ASC"
        )->fetchAll();
    }

    public function findDetailById(int $idRetur): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT r.*, p.nomor, p.total, p.subtotal, p.ongkir, p.biaya_layanan, p.komisi, p.metode_bayar, p.status AS status_pesanan,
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

    public function hitungNominalRefund(array $retur, ?bool $overrideRefundOngkir = null): int
    {
        $refundOngkir = $overrideRefundOngkir ?? !empty($retur['refund_ongkir']);
        return (int) $retur['subtotal'] + ($refundOngkir ? (int) ($retur['ongkir'] ?? 0) : 0);
    }

    public function approveReturn(int $idRetur, int $pesananId, string $catatan, int $adminId, bool $refundOngkir = false): void
    {
        $this->db->beginTransaction();
        try {
            $this->db->prepare(
                "UPDATE retur SET status = 'diproses', refund_ongkir = ?, catatan_admin = ?, diproses_oleh = ?, diproses_at = NOW()
                 WHERE id_retur = ? AND status = 'diajukan'"
            )->execute([$refundOngkir ? 1 : 0, $catatan, $adminId, $idRetur]);

            $this->db->prepare("UPDATE pesanan SET status = 'retur' WHERE id_pesanan = ?")
                ->execute([$pesananId]);

            $catatanTimeline = $refundOngkir
                ? 'Retur disetujui admin (kesalahan penjual — ongkir ikut dikembalikan). Menunggu pembeli mengirim barang kembali ke penjual.'
                : 'Retur disetujui admin. Menunggu pembeli mengirim barang kembali ke penjual.';
            $this->db->prepare("INSERT INTO pesanan_timeline (pesanan_id, status, catatan) VALUES (?, 'retur', ?)")
                ->execute([$pesananId, $catatanTimeline]);

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function submitReturnShipping(int $idRetur, int $pesananId, string $kurir, string $resi): void
    {
        $this->db->beginTransaction();
        try {
            $this->db->prepare(
                "UPDATE retur SET kurir_retur = ?, resi_retur = ?, dikirim_retur_at = NOW()
                 WHERE id_retur = ? AND status = 'diproses'"
            )->execute([$kurir, $resi, $idRetur]);

            $this->db->prepare("INSERT INTO pesanan_timeline (pesanan_id, status, catatan) VALUES (?, 'retur', ?)")
                ->execute([$pesananId, "Pembeli mengirim barang retur melalui {$kurir} (Resi: {$resi})."]);

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function approveAndRefund(array $retur, string $catatan, int $adminId, ?bool $overrideRefundOngkir = null): bool
    {
        $refundOngkir = $overrideRefundOngkir ?? !empty($retur['refund_ongkir']);

        $this->db->beginTransaction();
        try {
            $updRetur = $this->db->prepare(
                "UPDATE retur SET status = 'diterima', refund_ongkir = ?, catatan_admin = ?, diproses_oleh = ?, diproses_at = NOW()
                 WHERE id_retur = ? AND status = 'diproses'"
            );
            $updRetur->execute([$refundOngkir ? 1 : 0, $catatan, $adminId, (int) $retur['id_retur']]);

            if ($updRetur->rowCount() === 0) {
                $this->db->rollBack();
                return false;
            }

            $pesananId = (int) $retur['pesanan_id'];

            $this->db->prepare("UPDATE pesanan SET status = 'retur' WHERE id_pesanan = ?")
                ->execute([$pesananId]);

            $catatanTimeline = $refundOngkir
                ? 'Barang retur diterima kembali (kesalahan penjual). Harga barang dan ongkir dikembalikan ke pembeli.'
                : 'Barang retur diterima kembali. Dana harga barang dikembalikan ke pembeli.';
            $this->db->prepare("INSERT INTO pesanan_timeline (pesanan_id, status, catatan) VALUES (?, 'retur', ?)")
                ->execute([$pesananId, $catatanTimeline]);

            if ($retur['metode_bayar'] !== 'cod') {
                // Cek ledger pencairan karena pesanan.status sudah berubah menjadi 'retur' saat approveReturn()
                $cekCair = $this->db->prepare(
                    "SELECT COUNT(*) FROM escrow_ledger WHERE pesanan_id = ? AND tipe = 'pencairan' AND status = 'diteruskan'"
                );
                $cekCair->execute([$pesananId]);
                $sudahCair = (int) $cekCair->fetchColumn() > 0;

                $ongkir = (int) ($retur['ongkir'] ?? 0);
                if (!empty($retur['toko_id'])) {
                    $potongToko = 0;
                    if ($sudahCair) {
                        $potongToko += max(0, (int) $retur['subtotal'] - (int) $retur['komisi']);
                    }
                    if ($refundOngkir && $ongkir > 0) {
                        $potongToko += $ongkir;
                    }
                    if ($potongToko > 0) {
                        $this->db->prepare('UPDATE toko SET saldo = GREATEST(0, CAST(saldo AS SIGNED) - ?) WHERE id_toko = ?')
                            ->execute([$potongToko, (int) $retur['toko_id']]);
                    }
                }

                $nominalRefund = $this->hitungNominalRefund($retur, $refundOngkir);

                $this->db->prepare('UPDATE users SET saldo = saldo + ? WHERE id_user = ?')
                    ->execute([$nominalRefund, (int) $retur['pembeli_id']]);

                $this->db->prepare("UPDATE pembayaran SET status = 'dikembalikan', status_escrow = 'direfund' WHERE pesanan_id = ?")
                    ->execute([$pesananId]);

                $this->db->prepare("UPDATE escrow_ledger SET status = 'dikembalikan' WHERE pesanan_id = ? AND tipe = 'dana_masuk'")
                    ->execute([$pesananId]);

                $catatanLedger = $refundOngkir
                    ? 'Refund retur (harga barang + ongkir — kesalahan penjual) ke Saldo Narahika pembeli'
                    : 'Refund harga barang (retur) ke Saldo Narahika pembeli';
                $this->db->prepare(
                    "INSERT INTO escrow_ledger (pesanan_id, tipe, nominal, status, catatan) VALUES (?, 'refund', ?, 'dikembalikan', ?)"
                )->execute([$pesananId, $nominalRefund, $catatanLedger]);
            }

            $this->db->commit();
            return true;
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
