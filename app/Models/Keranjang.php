<?php

namespace App\Models;

class Keranjang
{
    private function sesi(): array
    {
        if (!isset($_SESSION['keranjang']) || !is_array($_SESSION['keranjang'])) {
            $_SESSION['keranjang'] = [];
        }
        return $_SESSION['keranjang'];
    }

    public function tambah(int $id, int $qty = 1): void
    {
        $this->sesi();
        // Barang preloved stoknya 1 per item
        $_SESSION['keranjang'][$id] = 1;
    }

    public function setQty(int $id, int $qty): void
    {
        $keranjang = $this->sesi();
        if (!isset($keranjang[$id])) {
            return;
        }
        if ($qty < 1) {
            unset($_SESSION['keranjang'][$id]);
            return;
        }
        $_SESSION['keranjang'][$id] = 1;
    }

    public function hapus(int $id): void
    {
        $this->sesi();
        unset($_SESSION['keranjang'][$id]);
    }

    public function kosongkan(): void
    {
        $this->sesi();
        $_SESSION['keranjang'] = [];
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
