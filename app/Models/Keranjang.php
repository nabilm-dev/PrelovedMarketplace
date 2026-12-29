<?php

namespace App\Models;

use App\Core\BaseModel;

// OOP/PBO - Inheritance: mewarisi koneksi database & helper db() dari BaseModel
class Keranjang extends BaseModel
{
    private ?array $cache = null;

    private function userId(): int
    {
        return function_exists('is_logged_in') && is_logged_in()
            ? (int) ($_SESSION['user_id'] ?? 0)
            : 0;
    }

    private function sesi(): array
    {
        if (!isset($_SESSION['keranjang']) || !is_array($_SESSION['keranjang'])) {
            $_SESSION['keranjang'] = [];
        }

        $uid = $this->userId();
        if ($uid <= 0) {
            return $_SESSION['keranjang'];
        }

        if ($this->cache !== null) {
            return $this->cache;
        }

        $db = $this->db();
        if (!empty($_SESSION['keranjang'])) {
            $ins = $db->getConnection()->prepare(
                'INSERT INTO keranjang (user_id, produk_id, qty) VALUES (?, ?, 1)
                 ON DUPLICATE KEY UPDATE qty = qty'
            );
            foreach (array_keys($_SESSION['keranjang']) as $pid) {
                $pidInt = (int) $pid;
                if ($pidInt > 0) {
                    $ins->execute([$uid, $pidInt]);
                }
            }
        }

        $rows = $db->fetchAll(
            'SELECT produk_id, qty FROM keranjang WHERE user_id = ? ORDER BY id_keranjang ASC',
            [$uid]
        );

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['produk_id']] = max(1, (int) $row['qty']);
        }

        $_SESSION['keranjang'] = $map;
        $this->cache           = $map;
        return $map;
    }

    public function tambah(int $id, int $qty = 1): void
    {
        if ($id <= 0) {
            return;
        }
        $this->sesi();

        $uid = $this->userId();
        if ($uid > 0) {
            $this->db->prepare(
                'INSERT INTO keranjang (user_id, produk_id, qty) VALUES (?, ?, 1)
                 ON DUPLICATE KEY UPDATE qty = 1'
            )->execute([$uid, $id]);
        }

        // Barang preloved stoknya 1 per item
        $_SESSION['keranjang'][$id] = 1;
        $this->cache = null;
    }

    public function setQty(int $id, int $qty): void
    {
        $keranjang = $this->sesi();
        if (!isset($keranjang[$id])) {
            return;
        }
        if ($qty < 1) {
            $this->hapus($id);
            return;
        }
        $_SESSION['keranjang'][$id] = 1;
    }

    public function hapus(int $id): void
    {
        $this->sesi();
        $uid = $this->userId();
        if ($uid > 0) {
            $this->db()->delete(
                'DELETE FROM keranjang WHERE user_id = ? AND produk_id = ?',
                [$uid, $id]
            );
        }
        unset($_SESSION['keranjang'][$id]);
        $this->cache = null;
    }

    public function kosongkan(): void
    {
        $this->sesi();
        $uid = $this->userId();
        if ($uid > 0) {
            $this->db()->delete('DELETE FROM keranjang WHERE user_id = ?', [$uid]);
        }
        $_SESSION['keranjang'] = [];
        $this->cache           = [];
    }

    public function ids(): array
    {
        return array_values(array_filter(
            array_map('intval', array_keys($this->sesi())),
            fn(int $id): bool => $id > 0
        ));
    }

    public function isi(array $semuaProduk): array
    {
        $byId = [];
        foreach ($semuaProduk as $item) {
            $byId[(int) $item['id']] = $item;
        }

        $hasil = [];
        foreach ($this->sesi() as $id => $qty) {
            $produk = $byId[(int) $id] ?? null;
            if ($produk === null) {
                continue;
            }

            $jumlah = 1;
            $hasil[] = [
                'produk'   => $produk,
                'qty'      => $jumlah,
                'subtotal' => (int) $produk['harga'] * $jumlah,
                'berat'    => (int) $produk['berat'] * $jumlah,
            ];
        }
        return $hasil;
    }

    public function jumlahQty(?array $activeIds = null): int
    {
        $total = 0;
        foreach ($this->sesi() as $id => $qty) {
            if ($activeIds !== null && !in_array((int) $id, $activeIds, true)) {
                continue;
            }
            $total += (int) $qty;
        }
        return $total;
    }

    public function subtotal(array $isi): int
    {
        $total = 0;
        foreach ($isi as $baris) {
            $total += (int) $baris['subtotal'];
        }
        return $total;
    }

    public function berat(array $isi): int
    {
        $total = 0;
        foreach ($isi as $baris) {
            $total += (int) $baris['berat'];
        }
        return $total;
    }
}
