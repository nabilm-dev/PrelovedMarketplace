<?php

namespace App\Services\Payment;

use App\Contracts\MetodeBayarInterface;

// OOP/PBO - Polymorphism: implementasi MetodeBayarInterface khusus Transfer Bank
class TransferPayment implements MetodeBayarInterface
{
    private const DAFTAR_BANK = ['BCA', 'BRI', 'BNI', 'Mandiri', 'CIMB Niaga', 'Lainnya'];

    public function proses(array $post, array $files, array &$checkout): string
    {
        $bank = trim((string) ($post['bank_pengirim'] ?? 'BCA'));
        if (!in_array($bank, self::DAFTAR_BANK, true)) {
            throw new \RuntimeException('Pilih bank pengirim yang valid.');
        }

        $checkout['bank_pengirim'] = $bank;

        if (!empty($files['bukti_bayar']['name'])) {
            $buktiPath = upload_gambar($files['bukti_bayar'], 'bukti', 5 * 1024 * 1024);
            if ($buktiPath !== null) {
                $checkout['bukti_path'] = $buktiPath;
            }
        }

        return 'BCA Virtual Account dari ' . $bank;
    }

    public function redirectErrorPath(): string
    {
        return '/pembayaran/transfer';
    }
}
