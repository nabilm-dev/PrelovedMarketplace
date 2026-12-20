<?php

namespace App\Services\Payment;

use App\Contracts\MetodeBayarInterface;

class QrisPayment implements MetodeBayarInterface
{
    public function proses(array $post, array $files, array &$checkout): string
    {
        return 'QRIS';
    }

    public function redirectErrorPath(): string
    {
        return '/pembayaran/qris';
    }
}
