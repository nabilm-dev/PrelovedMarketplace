<?php

namespace App\Models;

use App\Core\BaseModel;

// OOP/PBO - Inheritance: mewarisi koneksi database & helper db() dari BaseModel
class Pesanan extends BaseModel
{
    public function buatDariCheckout(int $pembeliId, array $checkout): string
    {
        $items = $checkout['items'] ?? [];
        if (empty($items)) {
            throw new \RuntimeException('Keranjang kosong.');
        }

        // Kelompokkan item per penjual agar penjual_id & toko_id pada tabel pesanan akurat
        $grupPenjual = [];
        foreach ($items as $baris) {
            $penjualId = (int) ($baris['produk']['user_id'] ?? 0);
            $grupPenjual[$penjualId][] = $baris;
        }

        $pdo       = $this->db()->getConnection();
        $metode    = $checkout['metode_bayar'] ?? 'qris';
        $detail    = $checkout['metode_detail'] ?? '';
        $alamat    = $checkout['alamat'] ?? [];
        $kurir     = $checkout['kurir'] ?? 'JNE';
        $jumlahGrup = count($grupPenjual);

        $pdo->beginTransaction();
        try {
            $nomorPertama = '';
            $cekProd = $pdo->prepare('SELECT id_produk, judul, harga, berat_gram, status FROM produk WHERE id_produk = ? FOR UPDATE');
            $cekNego = $pdo->prepare(
                "SELECT harga_tawaran FROM chat
                 WHERE pengirim_id = ? AND produk_id = ? AND status_tawaran = 'diterima' AND harga_tawaran > 0
                 ORDER BY id_chat DESC LIMIT 1"
            );
            $updProd = $pdo->prepare("UPDATE produk SET status = 'terjual' WHERE id_produk = ? AND status = 'aktif'");

            foreach ($grupPenjual as $penjualId => $grupItems) {
                $tokoId   = (int) ($grupItems[0]['produk']['toko_id'] ?? 0);
                $asalProv = (string) ($grupItems[0]['produk']['provinsi'] ?? ($checkout['asal'] ?? ''));

                // Kunci & validasi setiap produk dari DB sebelum membuat baris pesanan
                $subtotal     = 0;
                $berat        = 0;
                $itemTervalid = [];
                foreach ($grupItems as $b) {
                    $p   = $b['produk'];
                    $pid = (int) $p['id'];

                    $cekProd->execute([$pid]);
                    $rowProd = $cekProd->fetch();
                    if (!$rowProd || $rowProd['status'] !== 'aktif') {
                        throw new \RuntimeException('Produk "' . $p['judul'] . '" sudah terjual atau tidak tersedia.');
                    }

                    $hargaSatuan = (int) $rowProd['harga'];
                    $cekNego->execute([$pembeliId, $pid]);
                    $nego = $cekNego->fetchColumn();
                    if ($nego !== false && (int) $nego > 0 && (int) $nego < $hargaSatuan) {
                        $hargaSatuan = (int) $nego;
                    }

                    $beratSatuan = (int) ($rowProd['berat_gram'] ?? $p['berat']);
                    $subtotal   += $hargaSatuan;
                    $berat      += $beratSatuan;
                    $itemTervalid[] = [
                        'id'        => $pid,
                        'judul'     => (string) $rowProd['judul'],
                        'toko'      => (string) $p['toko'],
                        'harga'     => $hargaSatuan,
                        'berat'     => $beratSatuan,
                        'foto_path' => $p['foto_utama'] ?? null,
                    ];
                }

                $ongkir = $jumlahGrup === 1
                    ? (int) ($checkout['ongkir'] ?? 0)
                    : hitungOngkir($asalProv, (string) ($alamat['provinsi'] ?? ''), $berat, $kurir);
                $biayaLayanan = (int) ($checkout['biaya_layanan'] ?? 2000);
                $total        = $subtotal + $ongkir + $biayaLayanan;
                $komisi       = komisiPlatform($subtotal);

                $nomor = $jumlahGrup === 1 && !empty($checkout['nomor'])
                    ? (string) $checkout['nomor']
                    : ('NRH-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3))));

                if ($nomorPertama === '') {
                    $nomorPertama = $nomor;
                }

                // Setelah bayar atau konfirmasi COD, status pesanan menjadi 'diproses'
                $stmt = $pdo->prepare(
                    "INSERT INTO pesanan
                        (nomor, pembeli_id, penjual_id, toko_id, status, metode_bayar, metode_detail,
                         asal_provinsi, subtotal, ongkir, biaya_layanan, total, komisi,
                         nama_penerima, no_hp_penerima, alamat, provinsi, kota, kecamatan, kode_pos, catatan)
                     VALUES (?, ?, ?, ?, 'diproses', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );
                $stmt->execute([
                    $nomor,
                    $pembeliId,
                    $penjualId,
                    $tokoId ?: null,
                    $metode,
                    $detail !== '' ? $detail : null,
                    $asalProv !== '' ? $asalProv : null,
                    $subtotal,
                    $ongkir,
                    $biayaLayanan,
                    $total,
                    $komisi,
                    (string) ($alamat['nama'] ?? ''),
                    (string) ($alamat['no_hp'] ?? ''),
                    (string) ($alamat['alamat'] ?? ''),
                    (string) ($alamat['provinsi'] ?? ''),
                    (string) ($alamat['kota'] ?? ''),
                    (string) ($alamat['kecamatan'] ?? ''),
                    ($alamat['kode_pos'] ?? '') !== '' ? (string) $alamat['kode_pos'] : null,
                    ($alamat['catatan'] ?? '') !== '' ? (string) $alamat['catatan'] : null,
                ]);
                $pesananId = (int) $pdo->lastInsertId();

                $insItem = $pdo->prepare(
                    'INSERT INTO pesanan_item (pesanan_id, produk_id, judul, toko, harga, qty, subtotal, berat_gram, foto_path)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                foreach ($itemTervalid as $item) {
                    $updProd->execute([$item['id']]);
                    if ($updProd->rowCount() === 0) {
                        throw new \RuntimeException('Produk "' . $item['judul'] . '" sudah terjual atau tidak tersedia.');
                    }
                    $insItem->execute([
                        $pesananId,
                        $item['id'],
                        $item['judul'],
                        $item['toko'],
                        $item['harga'],
                        1,
                        $item['harga'],
                        $item['berat'],
                        $item['foto_path'],
                    ]);
                }

                $statusBayar  = $metode === 'cod' ? 'menunggu' : 'terverifikasi';
                $statusEscrow = $metode === 'cod' ? 'belum' : 'tertahan';

                if ($metode === 'saldo') {
                    $qSaldo = $pdo->prepare('SELECT saldo FROM users WHERE id_user = ? FOR UPDATE');
                    $qSaldo->execute([$pembeliId]);
                    $saldoUser = (int) ($qSaldo->fetchColumn() ?: 0);
                    if ($saldoUser < $total) {
                        throw new \RuntimeException('Saldo Narahika tidak mencukupi untuk membayar pesanan ini.');
                    }
                    $pdo->prepare('UPDATE users SET saldo = saldo - ? WHERE id_user = ?')
                        ->execute([$total, $pembeliId]);
                }

                $referensi = $metode === 'cod' ? null : ('TRX-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3))));

                $pdo->prepare(
                    'INSERT INTO pembayaran (pesanan_id, metode, nominal, status, status_escrow, referensi, bukti_path, bank_pengirim, ewallet, no_hp, dibayar_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                )->execute([
                    $pesananId,
                    $metode,
                    $total,
                    $statusBayar,
                    $statusEscrow,
                    $referensi,
                    $checkout['bukti_path'] ?? null,
                    $checkout['bank_pengirim'] ?? null,
                    $checkout['ewallet'] ?? null,
                    $checkout['no_hp_ewallet'] ?? null,
                    $metode === 'cod' ? null : date('Y-m-d H:i:s'),
                ]);

                $pdo->prepare(
                    "INSERT INTO pengiriman (pesanan_id, kurir, status) VALUES (?, ?, 'menunggu')"
                )->execute([$pesananId, $kurir]);

                $lewat = labelMetodeBayar($metode) . ($detail !== '' ? ' - ' . $detail : '');
                $catatan = $metode === 'cod'
                    ? 'Pesanan COD dikonfirmasi. Bayar langsung saat barang diterima.'
                    : "Pembayaran diterima via {$lewat}. Dana ditahan Narahika sampai barang dikonfirmasi diterima.";

                $pdo->prepare(
                    'INSERT INTO pesanan_timeline (pesanan_id, status, catatan) VALUES (?, ?, ?)'
                )->execute([$pesananId, 'diproses', $catatan]);

                if ($metode !== 'cod') {
                    $pdo->prepare(
                        "INSERT INTO escrow_ledger (pesanan_id, tipe, nominal, status, catatan)
                         VALUES (?, 'dana_masuk', ?, 'tertahan', ?)"
                    )->execute([$pesananId, $total, "Dana masuk via {$lewat}"]);
                }

                if ($penjualId > 0) {
                    simpan_notifikasi(
                        $penjualId,
                        'Pesanan Baru Masuk',
                        "Pesanan {$nomor} menunggu pengirimanmu.",
                        '/pembayaran/status?nomor=' . urlencode($nomor)
                    );
                }
            }

            $pdo->commit();
            return $nomorPertama;
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public function findByNomor(string $nomor): ?array
    {
        $row = $this->db()->fetch(
            "SELECT p.*,
                    t.nama_toko, t.kota AS asal_kota, t.provinsi AS toko_provinsi,
                    t.alamat_pickup AS toko_alamat, t.no_hp AS toko_hp,
                    pg.kurir, pg.no_resi, pg.status AS status_kirim, pg.tanggal_kirim, pg.tanggal_terima,
                    pb.status AS status_bayar, pb.status_escrow,
                    r.id_retur AS retur_id, r.status AS retur_status, r.alasan AS retur_alasan,
                    r.deskripsi AS retur_deskripsi, r.bukti_path AS retur_bukti_path, r.catatan_admin AS retur_catatan_admin,
                    r.kurir_retur AS retur_kurir, r.resi_retur AS retur_resi, r.dikirim_retur_at AS retur_dikirim_at
             FROM pesanan p
             LEFT JOIN toko t        ON t.id_toko = p.toko_id
             LEFT JOIN pengiriman pg ON pg.pesanan_id = p.id_pesanan
             LEFT JOIN pembayaran pb ON pb.pesanan_id = p.id_pesanan
             LEFT JOIN retur r       ON r.pesanan_id = p.id_pesanan
             WHERE p.nomor = ?
             LIMIT 1",
            [$nomor]
        );

        if (!$row) {
            return null;
        }

        $items = $this->db()->fetchAll(
            'SELECT * FROM pesanan_item WHERE pesanan_id = ? ORDER BY id_pesanan_item ASC',
            [(int) $row['id_pesanan']]
        );
        $timeline = $this->db()->fetchAll(
            'SELECT status, catatan, created_at FROM pesanan_timeline WHERE pesanan_id = ? ORDER BY id_pesanan_timeline ASC',
            [(int) $row['id_pesanan']]
        );

        $row['items']    = $items;
        $row['timeline'] = $timeline;
        return $row;
    }

    public function kirim(array $pesanan, string $noResi = ''): bool
    {
        $pdo = $this->db()->getConnection();
        $id  = (int) $pesanan['id_pesanan'];
        $kurirNama = daftarKurir()[$pesanan['kurir'] ?? 'JNE']['nama'] ?? ($pesanan['kurir'] ?? 'Kurir');
        $catatan = "Penjual mengirim barang via {$kurirNama}" . ($noResi !== '' ? " (Resi: {$noResi})." : '.');

        $pdo->beginTransaction();
        try {
            $upd = $pdo->prepare(
                "UPDATE pesanan SET status = 'dikirim'
                 WHERE id_pesanan = ? AND status IN ('dibayar', 'diproses')"
            );
            $upd->execute([$id]);
            if ($upd->rowCount() === 0) {
                $pdo->rollBack();
                return false;
            }
            $pdo->prepare("UPDATE pengiriman SET status = 'dikirim', no_resi = ?, tanggal_kirim = NOW() WHERE pesanan_id = ?")
                ->execute([$noResi !== '' ? $noResi : null, $id]);
            $pdo->prepare("INSERT INTO pesanan_timeline (pesanan_id, status, catatan) VALUES (?, 'dikirim', ?)")
                ->execute([$id, $catatan]);

            simpan_notifikasi(
                (int) $pesanan['pembeli_id'],
                'Pesanan Dikirim',
                "Pesanan {$pesanan['nomor']} sudah dikirim oleh penjual.",
                '/pembayaran/status?nomor=' . urlencode($pesanan['nomor'])
            );

            $pdo->commit();
            return true;
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public function selesai(array $pesanan): bool
    {
        $pdo = $this->db()->getConnection();
        $id  = (int) $pesanan['id_pesanan'];
        $danaPenjual = max(0, (int) $pesanan['subtotal'] - (int) $pesanan['komisi']);

        $pdo->beginTransaction();
        try {
            $upd = $pdo->prepare(
                "UPDATE pesanan SET status = 'selesai'
                 WHERE id_pesanan = ? AND status = 'dikirim'"
            );
            $upd->execute([$id]);
            if ($upd->rowCount() === 0) {
                $pdo->rollBack();
                return false;
            }
            $pdo->prepare("UPDATE pengiriman SET status = 'diterima', tanggal_terima = NOW() WHERE pesanan_id = ?")->execute([$id]);
            $pdo->prepare("INSERT INTO pesanan_timeline (pesanan_id, status, catatan) VALUES (?, 'selesai', ?)")
                ->execute([$id, 'Barang diterima pembeli. Dana diteruskan ke penjual.']);

            if ($pesanan['metode_bayar'] !== 'cod') {
                $pdo->prepare("UPDATE pembayaran SET status_escrow = 'dicairkan' WHERE pesanan_id = ?")->execute([$id]);
                $pdo->prepare("UPDATE escrow_ledger SET status = 'diteruskan' WHERE pesanan_id = ? AND tipe = 'dana_masuk'")->execute([$id]);
                $pdo->prepare(
                    "INSERT INTO escrow_ledger (pesanan_id, tipe, nominal, status, catatan) VALUES (?, 'komisi', ?, 'diteruskan', 'Komisi platform 5%')"
                )->execute([$id, (int) $pesanan['komisi']]);
                $pdo->prepare(
                    "INSERT INTO escrow_ledger (pesanan_id, tipe, nominal, status, catatan) VALUES (?, 'pencairan', ?, 'diteruskan', 'Dana dicairkan ke saldo toko')"
                )->execute([$id, $danaPenjual]);

                if (!empty($pesanan['toko_id'])) {
                    $pdo->prepare('UPDATE toko SET saldo = saldo + ? WHERE id_toko = ?')
                        ->execute([$danaPenjual, (int) $pesanan['toko_id']]);
                }
            } else {
                $pdo->prepare("UPDATE pembayaran SET status = 'terverifikasi', dibayar_at = NOW() WHERE pesanan_id = ?")->execute([$id]);
            }

            simpan_notifikasi(
                (int) $pesanan['penjual_id'],
                'Pesanan Selesai',
                "Pesanan {$pesanan['nomor']} selesai. Dana sudah diteruskan ke saldo tokomu.",
                '/seller/saldo'
            );

            $pdo->commit();
            return true;
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public function batal(array $pesanan): void
    {
        $pdo = $this->db()->getConnection();
        $id  = (int) $pesanan['id_pesanan'];

        $pdo->beginTransaction();
        try {
            $upd = $pdo->prepare(
                "UPDATE pesanan SET status = 'dibatalkan'
                 WHERE id_pesanan = ? AND status IN ('menunggu_pembayaran', 'dibayar', 'diproses')"
            );
            $upd->execute([$id]);
            if ($upd->rowCount() === 0) {
                $pdo->rollBack();
                return;
            }

            $pdo->prepare(
                "UPDATE produk p
                 INNER JOIN pesanan_item pi ON pi.produk_id = p.id_produk
                 SET p.status = 'aktif'
                 WHERE pi.pesanan_id = ? AND p.status = 'terjual'"
            )->execute([$id]);

            $cekBayar = $pdo->prepare('SELECT status, status_escrow FROM pembayaran WHERE pesanan_id = ? LIMIT 1');
            $cekBayar->execute([$id]);
            $bayar = $cekBayar->fetch();

            $sudahBayar = $pesanan['metode_bayar'] !== 'cod'
                && $bayar
                && ($bayar['status'] === 'terverifikasi' || $bayar['status_escrow'] === 'tertahan');

            $catatanBatal = $sudahBayar
                ? 'Pesanan dibatalkan. Dana dikembalikan ke pembeli.'
                : 'Pesanan dibatalkan.';

            $pdo->prepare("INSERT INTO pesanan_timeline (pesanan_id, status, catatan) VALUES (?, 'dibatalkan', ?)")
                ->execute([$id, $catatanBatal]);

            if ($sudahBayar) {
                $pdo->prepare('UPDATE users SET saldo = saldo + ? WHERE id_user = ?')
                    ->execute([(int) $pesanan['total'], (int) $pesanan['pembeli_id']]);
                $pdo->prepare("UPDATE pembayaran SET status = 'dikembalikan', status_escrow = 'direfund' WHERE pesanan_id = ?")
                    ->execute([$id]);
                $pdo->prepare("UPDATE escrow_ledger SET status = 'dikembalikan' WHERE pesanan_id = ? AND tipe = 'dana_masuk'")
                    ->execute([$id]);
                $pdo->prepare(
                    "INSERT INTO escrow_ledger (pesanan_id, tipe, nominal, status, catatan) VALUES (?, 'refund', ?, 'dikembalikan', 'Refund pembatalan ke Saldo Narahika pembeli')"
                )->execute([$id, (int) $pesanan['total']]);
            }

            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public function getBuyerStats(int $buyerId): array
    {
        $pdo  = $this->db()->getConnection();
        $stmt = $pdo->prepare(
            "SELECT
                COUNT(*) AS total_beli,
                SUM(CASE WHEN status IN ('menunggu_pembayaran','dibayar','diproses','dikirim') THEN 1 ELSE 0 END) AS pesanan_aktif
             FROM pesanan WHERE pembeli_id = ?"
        );
        $stmt->execute([$buyerId]);
        $row = $stmt->fetch() ?: [];
        return [
            'total_beli'    => (int) ($row['total_beli'] ?? 0),
            'pesanan_aktif' => (int) ($row['pesanan_aktif'] ?? 0),
        ];
    }

    public function countCompletedByToko(int $tokoId): int
    {
        $pdo  = $this->db()->getConnection();
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM pesanan WHERE toko_id = ? AND status = 'selesai'");
        $stmt->execute([$tokoId]);
        return (int) ($stmt->fetchColumn() ?: 0);
    }

    public function getEligibleForReview(int $buyerId): array
    {
        $pdo  = $this->db()->getConnection();
        $stmt = $pdo->prepare(
            "SELECT p.nomor, p.total,
                    COALESCE(t.nama_toko, u.nama) AS toko,
                    COALESCE((SELECT pi.judul FROM pesanan_item pi WHERE pi.pesanan_id = p.id_pesanan LIMIT 1), '-') AS produk
             FROM pesanan p
             INNER JOIN users u ON u.id_user = p.penjual_id
             LEFT JOIN toko t   ON t.id_toko = p.toko_id
             LEFT JOIN ulasan ul ON ul.pesanan_id = p.id_pesanan AND ul.pembeli_id = p.pembeli_id
             WHERE p.pembeli_id = ? AND p.status = 'selesai' AND ul.id_ulasan IS NULL
             ORDER BY p.created_at DESC"
        );
        $stmt->execute([$buyerId]);
        return $stmt->fetchAll();
    }

    public function findForReview(string $nomorPesanan, int $buyerId): ?array
    {
        $pdo  = $this->db()->getConnection();
        $stmt = $pdo->prepare(
            "SELECT p.id_pesanan, p.penjual_id, p.toko_id,
                    (SELECT pi.produk_id FROM pesanan_item pi WHERE pi.pesanan_id = p.id_pesanan LIMIT 1) AS produk_id
             FROM pesanan p
             WHERE p.nomor = ? AND p.pembeli_id = ? AND p.status = 'selesai'
             LIMIT 1"
        );
        $stmt->execute([$nomorPesanan, $buyerId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function getHistory(int $userId, string $peran = 'pembeli', string $statusFilter = ''): array
    {
        $pdo       = $this->db()->getConnection();
        $kolomUser = $peran === 'penjual' ? 'p.penjual_id' : 'p.pembeli_id';
        $kolomLawan = $peran === 'penjual' ? 'p.pembeli_id' : 'p.penjual_id';
        $params    = [$userId];

        $sql = "SELECT p.nomor, p.created_at, p.total, p.status,
                       u_lawan.nama AS lawan,
                       COALESCE((SELECT pi.judul FROM pesanan_item pi WHERE pi.pesanan_id = p.id_pesanan LIMIT 1), '-') AS barang,
                       (SELECT COUNT(*) FROM ulasan ul WHERE ul.pesanan_id = p.id_pesanan AND ul.pembeli_id = p.pembeli_id) AS sudah_ulas
                FROM pesanan p
                INNER JOIN users u_lawan ON u_lawan.id_user = {$kolomLawan}
                WHERE {$kolomUser} = ?";

        if ($statusFilter !== '' && $statusFilter !== 'semua') {
            $sql     .= ' AND p.status = ?';
            $params[] = $statusFilter;
        }
        $sql .= ' ORDER BY p.created_at DESC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getOrdersBetween(int $userId, int $lawanId, int $limit = 10): array
    {
        $pdo  = $this->db()->getConnection();
        $stmt = $pdo->prepare(
            "SELECT p.nomor, p.total, p.status, pg.kurir, pg.no_resi, p.created_at,
                    COALESCE((SELECT pi.judul FROM pesanan_item pi WHERE pi.pesanan_id = p.id_pesanan LIMIT 1), '-') AS barang,
                    (SELECT pi.foto_path FROM pesanan_item pi WHERE pi.pesanan_id = p.id_pesanan LIMIT 1) AS foto_barang
             FROM pesanan p
             LEFT JOIN pengiriman pg ON pg.pesanan_id = p.id_pesanan
             WHERE (p.pembeli_id = ? AND p.penjual_id = ?)
                OR (p.pembeli_id = ? AND p.penjual_id = ?)
             ORDER BY p.created_at DESC
             LIMIT ?"
        );
        $stmt->bindValue(1, $userId, \PDO::PARAM_INT);
        $stmt->bindValue(2, $lawanId, \PDO::PARAM_INT);
        $stmt->bindValue(3, $lawanId, \PDO::PARAM_INT);
        $stmt->bindValue(4, $userId, \PDO::PARAM_INT);
        $stmt->bindValue(5, $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
