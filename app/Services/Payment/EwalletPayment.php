<?php

namespace App\Services\Payment;

use App\Contracts\MetodeBayarInterface;

// OOP/PBO - Polymorphism: implementasi MetodeBayarInterface khusus E-Wallet
class EwalletPayment implements MetodeBayarInterface
{
    private const DAFTAR_EWALLET = [
        'gopay'     => 'GoPay',
        'ovo'       => 'OVO',
        'dana'      => 'DANA',
        'shopeepay' => 'ShopeePay',
    ];

    public function proses(array $post, array $files, array &$checkout): string
    {
        $kode    = (string) ($post['ewallet'] ?? 'gopay');
        $nama    = self::DAFTAR_EWALLET[$kode] ?? 'GoPay';
        $noHpRaw = trim((string) ($post['no_hp'] ?? ''));

        if (!preg_match('/^[0-9+ ]{9,15}$/', $noHpRaw)) {
            throw new \RuntimeException('Nomor HP e-wallet tidak valid (9-15 digit).');
        }

        $noHp   = (string) preg_replace('/[^0-9]/', '', $noHpRaw);
        $masked = strlen($noHp) >= 7
            ? substr($noHp, 0, 4) . str_repeat('*', max(0, strlen($noHp) - 7)) . substr($noHp, -3)
            : $noHp;

        $checkout['ewallet']       = $nama;
        $checkout['no_hp_ewallet'] = $noHp;

        return $nama . ($masked !== '' ? ' (' . $masked . ')' : '');
    }

    public function redirectErrorPath(): string
    {
        return '/pembayaran/ewallet';
    }
}
