<?php

namespace App\Contracts;

// OOP/PBO - Abstraction (Interface): kontrak bersama untuk semua metode pembayaran
interface MetodeBayarInterface
{
    public function proses(array $post, array $files, array &$checkout): string;

    public function redirectErrorPath(): string;
}
