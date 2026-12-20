<?php

namespace App\Contracts;

/**
 * [PBO/OOP] Interface & Polymorphism:
 * Kontrak seragam untuk setiap metode pembayaran (QRIS, E-Wallet, Transfer Bank).
 */
interface MetodeBayarInterface
{
    /**
     * Validasi input dan siapkan detail pembayaran sebelum pesanan disimpan.
     *
     * @throws \RuntimeException jika validasi gagal (pesan untuk flash_error).
     */
    public function proses(array $post, array $files, array &$checkout): string;

    public function redirectErrorPath(): string;
}
