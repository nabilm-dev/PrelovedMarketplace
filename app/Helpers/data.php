<?php

function rupiah(int $angka): string
{
    return "Rp" . number_format($angka, 0, ",", ".");
}

function labelKondisi(string $kode): string
{
    $peta = [
        "like_new"   => "Like New",
        "bekas_baik" => "Good Condition",
        "ada_minus"  => "Minus",
    ];
    return $peta[$kode] ?? $kode;
}

function produkById(array $produk, int $id): ?array
{
    foreach ($produk as $item) {
        if ((int) $item["id"] === $id) {
            return $item;
        }
    }
    return null;
}

function adaDiWishlist(int $id): bool
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    return in_array($id, $_SESSION["wishlist"] ?? [], true);
}

function daftarProduk(): array
{
    return (new \App\Models\Produk())->all();
}

function keranjangJumlahQty(): int
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $keranjang = $_SESSION["keranjang"] ?? [];
    if (!is_array($keranjang)) {
        return 0;
    }
    $total = 0;
    foreach ($keranjang as $qty) {
        $total += (int) $qty;
    }
    return $total;
}

function keranjangJumlahItem(array $isi): int
{
    $total = 0;
    foreach ($isi as $baris) {
        $total += (int) $baris["qty"];
    }
    return $total;
}

function keranjangSubtotal(array $isi): int
{
    $total = 0;
    foreach ($isi as $baris) {
        $total += (int) $baris["subtotal"];
    }
    return $total;
}

function keranjangBerat(array $isi): int
{
    $total = 0;
    foreach ($isi as $baris) {
        $total += (int) $baris["berat"];
    }
    return $total;
}

function daftarBankPencairan(): array
{
    return [
        'BCA', 'BRI', 'BNI', 'Mandiri', 'BSI', 'CIMB Niaga', 'Permata', 'SeaBank', 'Bank Jago', 'Blu by BCA',
        'DANA', 'GoPay', 'OVO', 'ShopeePay',
    ];
}

function daftarKurir(): array
{
    return [
        "JNE"      => ["nama" => "JNE Reguler", "dasar" => 9000],
        "JNT"      => ["nama" => "J&T Express", "dasar" => 8000],
        "SICEPAT"  => ["nama" => "SiCepat REG", "dasar" => 7000],
        "ANTERAJA" => ["nama" => "Anteraja Reguler", "dasar" => 8500],
        "POS"      => ["nama" => "POS Indonesia", "dasar" => 6500],
    ];
}

function daftarProvinsi(): array
{
    return [
        "Aceh", "Sumatera Utara", "Sumatera Barat", "Riau", "Kepulauan Riau",
        "Jambi", "Bengkulu", "Sumatera Selatan", "Bangka Belitung", "Lampung",
        "Banten", "DKI Jakarta", "Jawa Barat", "Jawa Tengah", "DI Yogyakarta",
        "Jawa Timur", "Bali", "Nusa Tenggara Barat", "Nusa Tenggara Timur",
        "Kalimantan Barat", "Kalimantan Tengah", "Kalimantan Selatan",
        "Kalimantan Timur", "Kalimantan Utara", "Sulawesi Utara", "Gorontalo",
        "Sulawesi Tengah", "Sulawesi Barat", "Sulawesi Selatan", "Sulawesi Tenggara",
        "Maluku", "Maluku Utara", "Papua", "Papua Barat",
    ];
}

function pulauProvinsi(string $provinsi): string
{
    $peta = [
        "Aceh" => "Sumatera", "Sumatera Utara" => "Sumatera", "Sumatera Barat" => "Sumatera",
        "Riau" => "Sumatera", "Kepulauan Riau" => "Sumatera", "Jambi" => "Sumatera",
        "Bengkulu" => "Sumatera", "Sumatera Selatan" => "Sumatera",
        "Bangka Belitung" => "Sumatera", "Lampung" => "Sumatera",

        "Banten" => "Jawa", "DKI Jakarta" => "Jawa", "Jawa Barat" => "Jawa",
        "Jawa Tengah" => "Jawa", "DI Yogyakarta" => "Jawa", "Jawa Timur" => "Jawa",

        "Bali" => "Bali & Nusa Tenggara", "Nusa Tenggara Barat" => "Bali & Nusa Tenggara",
        "Nusa Tenggara Timur" => "Bali & Nusa Tenggara",

        "Kalimantan Barat" => "Kalimantan", "Kalimantan Tengah" => "Kalimantan",
        "Kalimantan Selatan" => "Kalimantan", "Kalimantan Timur" => "Kalimantan",
        "Kalimantan Utara" => "Kalimantan",

        "Sulawesi Utara" => "Sulawesi", "Gorontalo" => "Sulawesi",
        "Sulawesi Tengah" => "Sulawesi", "Sulawesi Barat" => "Sulawesi",
        "Sulawesi Selatan" => "Sulawesi", "Sulawesi Tenggara" => "Sulawesi",

        "Maluku" => "Maluku", "Maluku Utara" => "Maluku",
        "Papua" => "Papua", "Papua Barat" => "Papua",
    ];

    return $peta[$provinsi] ?? "";
}

function zonaOngkir(string $asal, string $tujuan): array
{
    if ($asal !== "" && $asal === $tujuan) {
        return ["faktor" => 1.0, "label" => "Dalam provinsi"];
    }

    $pulauAsal   = pulauProvinsi($asal);
    $pulauTujuan = pulauProvinsi($tujuan);

    if ($pulauAsal !== "" && $pulauAsal === $pulauTujuan) {
        return ["faktor" => 1.3, "label" => "Lintas provinsi (satu pulau)"];
    }

    if (in_array($pulauTujuan, ["Maluku", "Papua"], true)) {
        return ["faktor" => 2.2, "label" => "Antar pulau (Papua/Maluku)"];
    }

    return ["faktor" => 1.8, "label" => "Antar pulau"];
}

function hitungOngkir(string $asal, string $tujuan, int $beratGram, string $kurir): int
{
    $daftar = daftarKurir();
    if (!isset($daftar[$kurir])) {
        $kurir = "JNE";
    }

    $beratGram = max(1, $beratGram);
    $kilogram  = (int) ceil($beratGram / 1000);   // 900 g tetap dihitung 1 kg
    $zona      = zonaOngkir($asal, $tujuan);

    $biaya = $daftar[$kurir]["dasar"] * $kilogram * $zona["faktor"];
    $biaya = (int) (ceil($biaya / 500) * 500);

    return max(6000, $biaya);
}

function estimasiKirim(string $asal, string $tujuan, string $kurir): string
{
    $pulauAsal   = pulauProvinsi($asal);
    $pulauTujuan = pulauProvinsi($tujuan);

    if ($asal !== "" && $asal === $tujuan) {
        $hari = [1, 2];
    } elseif ($pulauAsal !== "" && $pulauAsal === $pulauTujuan) {
        $hari = [2, 4];
    } elseif (in_array($pulauTujuan, ["Maluku", "Papua"], true)) {
        $hari = [5, 9];
    } else {
        $hari = [4, 7];
    }

    // Kurir murah biasanya sedikit lebih lama
    if (in_array($kurir, ["POS", "SICEPAT"], true)) {
        $hari[1] += 1;
    }

    return $hari[0] . "&ndash;" . $hari[1] . " hari";
}

function ongkirSemuaKurir(string $asal, string $tujuan, int $beratGram): array
{
    $hasil = [];
    foreach (daftarKurir() as $kode => $info) {
        $hasil[$kode] = [
            "nama"      => $info["nama"],
            "biaya"     => hitungOngkir($asal, $tujuan, $beratGram, $kode),
            "estimasi"  => estimasiKirim($asal, $tujuan, $kode),
        ];
    }
    return $hasil;
}

function statusPesananLabel(string $status): string
{
    $daftar = [
        "menunggu_pembayaran" => "Menunggu Pembayaran",
        "dibayar"             => "Dibayar - Dana Ditahan",
        "diproses"            => "Diproses",
        "dikirim"             => "Dikirim",
        "selesai"             => "Selesai - Dana Diteruskan",
        "retur"               => "Diretur",
        "dibatalkan"          => "Dibatalkan",
    ];
    return $daftar[$status] ?? $status;
}

function statusPesananLangkah(): array
{
    // Urutan tahap yang ditampilkan di timeline
    return ["dibayar", "diproses", "dikirim", "selesai"];
}

function komisiPlatform(int $subtotal): int
{
    // Komisi platform 5% dari subtotal, dibulatkan ke atas per Rp100
    $komisi = $subtotal * 0.05;
    return (int) (ceil($komisi / 100) * 100);
}

function labelMetodeBayar(string $metode): string
{
    $daftar = [
        "qris"     => "QRIS",
        "ewallet"  => "E-Wallet",
        "transfer" => "Rekening Bersama (Escrow)",
        "cod"      => "COD (Bayar di Tempat)",
        "saldo"    => "Saldo Narahika",
    ];
    return $daftar[$metode] ?? $metode;
}

function pesananDanaPenjual(array $pesanan): int
{
    return max(0, (int) $pesanan["subtotal"] - (int) $pesanan["komisi"]);
}

function qr_svg(string $seed, int $size = 210, int $n = 25): string
{
    $hash = hash('sha256', $seed);
    $bit  = '';
    for ($i = 0; $i < strlen($hash); $i++) {
        $bit .= str_pad(decbin(hexdec($hash[$i])), 4, '0', STR_PAD_LEFT);
    }
    $panjang = strlen($bit);
    $pad     = 2;
    $total   = $n + ($pad * 2);
    $rects   = '';

    for ($y = 0; $y < $n; $y++) {
        for ($x = 0; $x < $n; $x++) {
            $diFinder = ($x < 7 && $y < 7) || ($x >= $n - 7 && $y < 7) || ($x < 7 && $y >= $n - 7);

            if ($diFinder) {
                $lx      = $x >= $n - 7 ? $x - ($n - 7) : $x;
                $ly      = $y >= $n - 7 ? $y - ($n - 7) : $y;
                $bingkai = $lx === 0 || $lx === 6 || $ly === 0 || $ly === 6;
                $tengah  = $lx >= 2 && $lx <= 4 && $ly >= 2 && $ly <= 4;
                $hitam   = $bingkai || $tengah;
            } elseif (($x === 6 || $y === 6) && $x >= 8 && $y >= 8) {
                $hitam = (($x + $y) % 2) === 0;
            } else {
                $hitam = $bit[($y * $n + $x) % $panjang] === '1';
            }

            if ($hitam) {
                $rx = $x + $pad;
                $ry = $y + $pad;
                $rects .= "<rect x=\"{$rx}\" y=\"{$ry}\" width=\"1\" height=\"1\"/>";
            }
        }
    }

    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $total . ' ' . $total . '" width="' . $size . '" height="' . $size . '" shape-rendering="crispEdges" role="img" aria-label="Kode QRIS Narahika">'
        . '<rect width="' . $total . '" height="' . $total . '" fill="#ffffff"/>'
        . '<g fill="#111827">' . $rects . '</g>'
        . '</svg>';
}

function nomor_virtual_account(string $nomorPesanan, string $bank = "8808"): string
{
    $angka = preg_replace('/[^0-9]/', '', md5($nomorPesanan));
    $angka = str_pad($angka, 12, "0");

    return $bank . " " . substr($angka, 0, 4) . " " . substr($angka, 4, 4) . " " . substr($angka, 8, 4);
}

function simulasiTrackingPengiriman(array $pesanan): array
{
    $asalKota   = trim((string) ($pesanan['asal_kota'] ?? ''));
    $asalProv   = trim((string) ($pesanan['asal_provinsi'] ?? ($pesanan['toko_provinsi'] ?? 'DKI Jakarta')));
    $tujuanKota = trim((string) ($pesanan['kota'] ?? ''));
    $tujuanProv = trim((string) ($pesanan['provinsi'] ?? 'DKI Jakarta'));

    $asalLabel   = $asalKota !== '' ? "{$asalKota}, {$asalProv}" : ($asalProv !== '' ? $asalProv : 'Jakarta');
    $tujuanLabel = $tujuanKota !== '' ? "{$tujuanKota}, {$tujuanProv}" : ($tujuanProv !== '' ? $tujuanProv : 'Jakarta');

    $kurirKode = (string) ($pesanan['kurir'] ?? 'JNE');
    $kurirNama = daftarKurir()[$kurirKode]['nama'] ?? $kurirKode;
    $estimasi  = html_entity_decode(estimasiKirim($asalProv, $tujuanProv, $kurirKode), ENT_QUOTES, 'UTF-8');

    $status     = (string) ($pesanan['status'] ?? 'menunggu_pembayaran');
    $progress   = 0;
    $statusTeks = 'Menunggu pembayaran sebelum paket disiapkan';

    if ($status === 'dibayar') {
        $progress   = 5;
        $statusTeks = 'Pembayaran diterima, menunggu penjual memproses paket';
    } elseif ($status === 'diproses') {
        $progress   = 12;
        $statusTeks = "Paket sedang dikemas di {$asalLabel}";
    } elseif ($status === 'dikirim') {
        $mulai       = !empty($pesanan['tanggal_kirim']) ? strtotime((string) $pesanan['tanggal_kirim']) : time();
        $jamBerjalan = max(0, (time() - $mulai) / 3600);
        $progress    = (int) min(92, max(28, round(28 + ($jamBerjalan / 48) * 64)));

        if ($progress < 50) {
            $statusTeks = "Paket berangkat dari {$asalLabel} menuju pusat sortir {$kurirKode}";
        } elseif ($progress < 78) {
            $statusTeks = "Paket tiba di pusat sortir, dalam perjalanan ke {$tujuanLabel}";
        } else {
            $statusTeks = "Kurir {$kurirNama} sedang mengantar paket di area {$tujuanLabel}";
        }
    } elseif ($status === 'selesai' || $status === 'retur') {
        $progress   = 100;
        $statusTeks = "Paket telah tiba di {$tujuanLabel}";
    } elseif ($status === 'dibatalkan') {
        $progress   = 0;
        $statusTeks = 'Pesanan dibatalkan';
    }

    return [
        'asal'        => ['label' => $asalLabel],
        'tujuan'      => ['label' => $tujuanLabel],
        'progress'    => $progress,
        'status_teks' => $statusTeks,
        'kurir_nama'  => $kurirNama,
        'estimasi'    => $estimasi,
        'no_resi'     => (string) ($pesanan['no_resi'] ?? ''),
    ];
}

