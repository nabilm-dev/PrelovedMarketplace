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

function filterProduk(array $produk, array $filter): array
{
    $q         = strtolower(trim($filter["q"] ?? ""));
    $kategori  = $filter["kategori"] ?? "";
    $kondisi   = $filter["kondisi"] ?? "";
    $ukuran    = $filter["ukuran"] ?? "";
    $hargaMin  = (int) ($filter["harga_min"] ?? 0);
    $hargaMax  = (int) ($filter["harga_max"] ?? 0);

    $hasil = [];
    foreach ($produk as $item) {
        if ($q !== "") {
            $teks = strtolower($item["judul"] . " " . $item["deskripsi"] . " " . $item["toko"] . " " . $item["lokasi"]);
            if (strpos($teks, $q) === false) {
                continue;
            }
        }
        if ($kategori !== "" && $item["kategori"] !== $kategori) {
            continue;
        }
        if ($kondisi !== "" && $item["kondisi"] !== $kondisi) {
            continue;
        }
        if ($ukuran !== "" && $item["ukuran"] !== $ukuran) {
            continue;
        }
        if ($hargaMin > 0 && $item["harga"] < $hargaMin) {
            continue;
        }
        if ($hargaMax > 0 && $item["harga"] > $hargaMax) {
            continue;
        }
        $hasil[] = $item;
    }

    return $hasil;
}

function urutkanProduk(array $produk, string $urutan): array
{
    usort($produk, function ($a, $b) use ($urutan) {
        switch ($urutan) {
            case "termurah":
                return $a["harga"] <=> $b["harga"];
            case "termahal":
                return $b["harga"] <=> $a["harga"];
            case "rating":
                return $b["rating_toko"] <=> $a["rating_toko"];
            case "nama":
                return strcmp($a["judul"], $b["judul"]);
            case "terbaru":
            default:
                return strcmp($b["tanggal"], $a["tanggal"]);
        }
    });

    return $produk;
}

function adaDiWishlist(int $id): bool
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    return in_array($id, $_SESSION["wishlist"] ?? [], true);
}

function toggleWishlist(int $id): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!isset($_SESSION["wishlist"])) {
        $_SESSION["wishlist"] = [];
    }

    $posisi = array_search($id, $_SESSION["wishlist"], true);
    if ($posisi === false) {
        $_SESSION["wishlist"][] = $id;
    } else {
        unset($_SESSION["wishlist"][$posisi]);
        $_SESSION["wishlist"] = array_values($_SESSION["wishlist"]);
    }
}

function daftarProduk(): array
{
    return (new \App\Models\Produk())->all();
}

function keranjangSesi(): array
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!isset($_SESSION["keranjang"]) || !is_array($_SESSION["keranjang"])) {
        $_SESSION["keranjang"] = [];
    }
    return $_SESSION["keranjang"];
}

function keranjangTambah(int $id, int $qty = 1): void
{
    keranjangSesi();
    $_SESSION["keranjang"][$id] = 1;
}

function keranjangSetQty(int $id, int $qty): void
{
    $keranjang = keranjangSesi();
    if (!isset($keranjang[$id])) {
        return;
    }
    if ($qty < 1) {
        unset($_SESSION["keranjang"][$id]);
        return;
    }
    $_SESSION["keranjang"][$id] = 1;
}

function keranjangHapus(int $id): void
{
    keranjangSesi();
    unset($_SESSION["keranjang"][$id]);
}

function keranjangKosongkan(): void
{
    keranjangSesi();
    $_SESSION["keranjang"] = [];
}

function keranjangIsi(array $semuaProduk): array
{
    $userId = (int) ($_SESSION["user_id"] ?? 0);
    $pdo    = $GLOBALS["pdo"] ?? null;
    $hasil  = [];

    foreach (keranjangSesi() as $id => $qty) {
        $produk = produkById($semuaProduk, (int) $id);
        if ($produk === null) {
            continue;
        }

        // Jika pembeli punya tawaran nego yang diterima penjual, pakai harga nego
        if ($userId > 0 && $pdo instanceof \PDO) {
            $qNego = $pdo->prepare(
                "SELECT harga_tawaran FROM chat
                 WHERE pengirim_id = ? AND produk_id = ? AND status_tawaran = 'diterima' AND harga_tawaran > 0
                 ORDER BY id_chat DESC LIMIT 1"
            );
            $qNego->execute([$userId, (int) $produk["id"]]);
            $hargaNego = $qNego->fetchColumn();
            if ($hargaNego !== false && (int) $hargaNego > 0) {
                $produk["harga_asli"] = (int) $produk["harga"];
                $produk["harga"]      = (int) $hargaNego;
            }
        }

        $jumlah = 1;
        $hasil[] = [
            "produk"   => $produk,
            "qty"      => $jumlah,
            "subtotal" => (int) $produk["harga"] * $jumlah,
            "berat"    => (int) $produk["berat"] * $jumlah,
        ];
    }
    return $hasil;
}

function keranjangJumlahQty(): int
{
    $total = 0;
    foreach (keranjangSesi() as $qty) {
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

function pesananSesi(): array
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!isset($_SESSION["pesanan"]) || !is_array($_SESSION["pesanan"])) {
        $_SESSION["pesanan"] = [];
    }
    return $_SESSION["pesanan"];
}

function pesananAmbil(string $nomor): ?array
{
    $semua = pesananSesi();
    return $semua[$nomor] ?? null;
}

function pesananSimpan(array $pesanan): void
{
    pesananSesi();
    $_SESSION["pesanan"][$pesanan["nomor"]] = $pesanan;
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

function pesananBuat(array $checkout): array
{
    $metode = $checkout["metode_bayar"] ?? "transfer";
    $statusAwal = $metode === "cod" ? "diproses" : "dibayar";
    $nomor = $checkout["nomor"] ?? ("NRH-" . date("Ymd") . "-" . random_int(100, 999));

    $detail = $checkout["metode_detail"] ?? "";
    $lewat  = labelMetodeBayar($metode) . ($detail !== "" ? " - " . $detail : "");

    $catatanAwal = $metode === "cod"
        ? "Pesanan COD dikonfirmasi. Bayar langsung saat barang diterima."
        : "Pembayaran diterima via " . $lewat . ". Dana ditahan Narahika sampai barang dikonfirmasi diterima.";

    $pesanan = [
        "nomor"         => $nomor,
        "waktu"         => $checkout["waktu"] ?? date("Y-m-d H:i"),
        "items"         => $checkout["items"] ?? [],
        "jumlah_item"   => $checkout["jumlah_item"] ?? 0,
        "berat"         => $checkout["berat"] ?? 0,
        "subtotal"      => $checkout["subtotal"] ?? 0,
        "ongkir"        => $checkout["ongkir"] ?? 0,
        "biaya_layanan" => $checkout["biaya_layanan"] ?? 0,
        "total"         => $checkout["total"] ?? 0,
        "asal"          => $checkout["asal"] ?? "",
        "alamat"        => $checkout["alamat"] ?? [],
        "kurir"         => $checkout["kurir"] ?? "JNE",
        "metode_bayar"  => $metode,
        "metode_detail" => $detail,
        "status"        => $statusAwal,
        "komisi"        => komisiPlatform((int) ($checkout["subtotal"] ?? 0)),
        "timeline"      => [
            [
                "waktu"   => date("d M Y H:i"),
                "status"  => $statusAwal,
                "catatan" => $catatanAwal,
            ],
        ],
    ];

    pesananSimpan($pesanan);
    return $pesanan;
}

function pesananUbahStatus(string $nomor, string $status, string $catatan = ""): void
{
    $pesanan = pesananAmbil($nomor);
    if ($pesanan === null) {
        return;
    }

    $pesanan["status"] = $status;
    $pesanan["timeline"][] = [
        "waktu"   => date("d M Y H:i"),
        "status"  => $status,
        "catatan" => $catatan,
    ];

    pesananSimpan($pesanan);
}

function pesananDanaPenjual(array $pesanan): int
{
    return max(0, (int) $pesanan["subtotal"] - (int) $pesanan["komisi"]);
}

function qr_palsu(string $seed, int $n = 21): string
{
    $hash = md5($seed);
    $bit  = "";
    for ($i = 0; $i < strlen($hash); $i++) {
        $bit .= str_pad(decbin(hexdec($hash[$i])), 4, "0", STR_PAD_LEFT);
    }
    $panjang = strlen($bit);

    $baris = [];
    for ($y = 0; $y < $n; $y++) {
        $line = "";
        for ($x = 0; $x < $n; $x++) {
            $diFinder = ($x < 7 && $y < 7) || ($x >= $n - 7 && $y < 7) || ($x < 7 && $y >= $n - 7);

            if ($diFinder) {
                $lx = $x >= $n - 7 ? $x - ($n - 7) : $x;
                $ly = $y >= $n - 7 ? $y - ($n - 7) : $y;
                $bingkai = $lx === 0 || $lx === 6 || $ly === 0 || $ly === 6;
                $tengah  = $lx >= 2 && $lx <= 4 && $ly >= 2 && $ly <= 4;
                $hitam   = $bingkai || $tengah;
            } else {
                $hitam = $bit[($y * $n + $x) % $panjang] === "1";
            }

            $line .= $hitam ? "██" : "  ";
        }
        $baris[] = $line;
    }

    return implode("\n", $baris);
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

function koordinatWilayah(string $kota = '', string $provinsi = ''): array
{
    $kotaMap = [
        'jakarta'        => [-6.2088, 106.8456, 'Jakarta'],
        'bogor'          => [-6.5971, 106.8060, 'Bogor'],
        'depok'          => [-6.4025, 106.7942, 'Depok'],
        'tangerang'      => [-6.1783, 106.6319, 'Tangerang'],
        'bekasi'         => [-6.2383, 106.9756, 'Bekasi'],
        'bandung'        => [-6.9175, 107.6191, 'Bandung'],
        'cimahi'         => [-6.8722, 107.5425, 'Cimahi'],
        'cirebon'        => [-6.7320, 108.5523, 'Cirebon'],
        'tasikmalaya'    => [-7.3274, 108.2207, 'Tasikmalaya'],
        'semarang'       => [-6.9667, 110.4167, 'Semarang'],
        'solo'           => [-7.5755, 110.8243, 'Surakarta'],
        'surakarta'      => [-7.5755, 110.8243, 'Surakarta'],
        'magelang'       => [-7.4797, 110.2177, 'Magelang'],
        'purwokerto'     => [-7.4243, 109.2396, 'Purwokerto'],
        'yogyakarta'     => [-7.7956, 110.3695, 'Yogyakarta'],
        'sleman'         => [-7.7162, 110.3556, 'Sleman'],
        'bantul'         => [-7.8880, 110.3289, 'Bantul'],
        'surabaya'       => [-7.2575, 112.7521, 'Surabaya'],
        'sidoarjo'       => [-7.4478, 112.7183, 'Sidoarjo'],
        'gresik'         => [-7.1566, 112.6555, 'Gresik'],
        'malang'         => [-7.9666, 112.6326, 'Malang'],
        'kediri'         => [-7.8480, 112.0178, 'Kediri'],
        'jember'         => [-8.1845, 113.6681, 'Jember'],
        'denpasar'       => [-8.6705, 115.2126, 'Denpasar'],
        'badung'         => [-8.5819, 115.1771, 'Badung'],
        'medan'          => [3.5952, 98.6722, 'Medan'],
        'binjai'         => [3.6001, 98.4854, 'Binjai'],
        'padang'         => [-0.9471, 100.4172, 'Padang'],
        'pekanbaru'      => [0.5071, 101.4478, 'Pekanbaru'],
        'batam'          => [1.0456, 104.0305, 'Batam'],
        'palembang'      => [-2.9761, 104.7754, 'Palembang'],
        'lampung'        => [-5.4292, 105.2610, 'Bandar Lampung'],
        'jambi'          => [-1.6101, 103.6131, 'Jambi'],
        'bengkulu'       => [-3.7928, 102.2608, 'Bengkulu'],
        'pontianak'      => [-0.0263, 109.3425, 'Pontianak'],
        'banjarmasin'    => [-3.3194, 114.5908, 'Banjarmasin'],
        'balikpapan'     => [-1.2379, 116.8529, 'Balikpapan'],
        'samarinda'      => [-0.5022, 117.1536, 'Samarinda'],
        'makassar'       => [-5.1477, 119.4327, 'Makassar'],
        'manado'         => [1.4748, 124.8421, 'Manado'],
        'palu'           => [-0.8917, 119.8707, 'Palu'],
        'kendari'        => [-3.9985, 122.5129, 'Kendari'],
        'gorontalo'      => [0.5435, 123.0568, 'Gorontalo'],
        'mataram'        => [-8.5833, 116.1167, 'Mataram'],
        'kupang'         => [-10.1772, 123.6070, 'Kupang'],
        'ambon'          => [-3.6954, 128.1814, 'Ambon'],
        'ternate'        => [0.7893, 127.3840, 'Ternate'],
        'jayapura'       => [-2.5916, 140.6690, 'Jayapura'],
        'sorong'         => [-0.8762, 131.2558, 'Sorong'],
        'manokwari'      => [-0.8615, 134.0620, 'Manokwari'],
        'serang'         => [-6.1200, 106.1503, 'Serang'],
    ];

    $provMap = [
        'Aceh'                => [5.5483, 95.3238, 'Banda Aceh'],
        'Sumatera Utara'      => [3.5952, 98.6722, 'Medan'],
        'Sumatera Barat'      => [-0.9471, 100.4172, 'Padang'],
        'Riau'                => [0.5071, 101.4478, 'Pekanbaru'],
        'Kepulauan Riau'      => [1.0456, 104.0305, 'Batam'],
        'Jambi'               => [-1.6101, 103.6131, 'Jambi'],
        'Bengkulu'            => [-3.7928, 102.2608, 'Bengkulu'],
        'Sumatera Selatan'    => [-2.9761, 104.7754, 'Palembang'],
        'Bangka Belitung'     => [-2.1316, 106.1169, 'Pangkal Pinang'],
        'Lampung'             => [-5.4292, 105.2610, 'Bandar Lampung'],
        'Banten'              => [-6.1200, 106.1503, 'Serang'],
        'DKI Jakarta'         => [-6.2088, 106.8456, 'Jakarta'],
        'Jawa Barat'          => [-6.9175, 107.6191, 'Bandung'],
        'Jawa Tengah'         => [-6.9667, 110.4167, 'Semarang'],
        'DI Yogyakarta'       => [-7.7956, 110.3695, 'Yogyakarta'],
        'Jawa Timur'          => [-7.2575, 112.7521, 'Surabaya'],
        'Bali'                => [-8.6705, 115.2126, 'Denpasar'],
        'Nusa Tenggara Barat' => [-8.5833, 116.1167, 'Mataram'],
        'Nusa Tenggara Timur' => [-10.1772, 123.6070, 'Kupang'],
        'Kalimantan Barat'    => [-0.0263, 109.3425, 'Pontianak'],
        'Kalimantan Tengah'   => [-2.2136, 113.9108, 'Palangka Raya'],
        'Kalimantan Selatan'  => [-3.3194, 114.5908, 'Banjarmasin'],
        'Kalimantan Timur'    => [-0.5022, 117.1536, 'Samarinda'],
        'Kalimantan Utara'    => [2.8375, 117.3653, 'Tanjung Selor'],
        'Sulawesi Utara'      => [1.4748, 124.8421, 'Manado'],
        'Gorontalo'           => [0.5435, 123.0568, 'Gorontalo'],
        'Sulawesi Tengah'     => [-0.8917, 119.8707, 'Palu'],
        'Sulawesi Barat'      => [-2.6772, 118.8869, 'Mamuju'],
        'Sulawesi Selatan'    => [-5.1477, 119.4327, 'Makassar'],
        'Sulawesi Tenggara'   => [-3.9985, 122.5129, 'Kendari'],
        'Maluku'              => [-3.6954, 128.1814, 'Ambon'],
        'Maluku Utara'        => [0.7893, 127.3840, 'Ternate'],
        'Papua'               => [-2.5916, 140.6690, 'Jayapura'],
        'Papua Barat'         => [-0.8615, 134.0620, 'Manokwari'],
    ];

    $kotaLower = strtolower(trim($kota));
    if ($kotaLower !== '') {
        foreach ($kotaMap as $kunci => $coord) {
            if (strpos($kotaLower, $kunci) !== false) {
                return ['lat' => $coord[0], 'lng' => $coord[1], 'label' => $kota !== '' ? $kota : $coord[2]];
            }
        }
    }

    $provTrim = trim($provinsi);
    if ($provTrim !== '' && isset($provMap[$provTrim])) {
        $c = $provMap[$provTrim];
        return ['lat' => $c[0], 'lng' => $c[1], 'label' => $kota !== '' ? "{$kota}, {$provTrim}" : $c[2]];
    }

    return ['lat' => -6.2088, 'lng' => 106.8456, 'label' => $kota !== '' ? $kota : ($provTrim !== '' ? $provTrim : 'Jakarta')];
}

function simulasiTrackingPengiriman(array $pesanan): array
{
    $asalKota   = (string) ($pesanan['asal_kota'] ?? '');
    $asalProv   = (string) ($pesanan['asal_provinsi'] ?? ($pesanan['toko_provinsi'] ?? 'DKI Jakarta'));
    $tujuanKota = (string) ($pesanan['kota'] ?? '');
    $tujuanProv = (string) ($pesanan['provinsi'] ?? 'DKI Jakarta');

    $asal   = koordinatWilayah($asalKota, $asalProv);
    $tujuan = koordinatWilayah($tujuanKota, $tujuanProv);

    // Jika koordinat asal dan tujuan identik (satu kota), geser sedikit agar rute garis tetap terlihat di peta
    if (abs($asal['lat'] - $tujuan['lat']) < 0.01 && abs($asal['lng'] - $tujuan['lng']) < 0.01) {
        $tujuan['lat'] += 0.045;
        $tujuan['lng'] += 0.055;
    }

    $kurirKode = (string) ($pesanan['kurir'] ?? 'JNE');
    $kurirNama = daftarKurir()[$kurirKode]['nama'] ?? $kurirKode;
    $estimasi  = html_entity_decode(estimasiKirim($asalProv, $tujuanProv, $kurirKode), ENT_QUOTES, 'UTF-8');

    // Tentukan 1-2 titik transit hub realistis di antara asal dan tujuan
    $hubs = [];
    $pulauAsal   = pulauProvinsi($asalProv);
    $pulauTujuan = pulauProvinsi($tujuanProv);
    $jarak       = hypot($tujuan['lat'] - $asal['lat'], $tujuan['lng'] - $asal['lng']);

    if ($pulauAsal !== '' && $pulauTujuan !== '' && $pulauAsal !== $pulauTujuan) {
        $hubs[] = ['lat' => -6.1200, 'lng' => 106.8700, 'label' => 'Hub Sortir Jakarta'];
        if (in_array($pulauTujuan, ['Sulawesi', 'Maluku', 'Papua'], true)) {
            $hubs[] = ['lat' => -5.1477, 'lng' => 119.4327, 'label' => 'Hub Transit Makassar'];
        } elseif ($pulauTujuan === 'Kalimantan') {
            $hubs[] = ['lat' => -7.2575, 'lng' => 112.7521, 'label' => 'Hub Pelabuhan Surabaya'];
        }
    } elseif ($jarak > 0.25) {
        $hubs[] = [
            'lat'   => round(($asal['lat'] + $tujuan['lat']) / 2 + 0.08, 4),
            'lng'   => round(($asal['lng'] + $tujuan['lng']) / 2, 4),
            'label' => "Hub Sortir {$kurirKode}",
        ];
    }

    $waypoints = array_merge([$asal], $hubs, [$tujuan]);

    // Hitung progres (0 - 100) berdasarkan status & waktu kirim
    $status = (string) ($pesanan['status'] ?? 'menunggu_pembayaran');
    $progress = 0;
    $statusTeks = 'Menunggu pembayaran sebelum paket disiapkan';

    if ($status === 'dibayar') {
        $progress   = 5;
        $statusTeks = 'Pembayaran diterima, menunggu penjual memproses paket';
    } elseif ($status === 'diproses') {
        $progress   = 12;
        $statusTeks = "Paket sedang dikemas di {$asal['label']}";
    } elseif ($status === 'dikirim') {
        // Simulasikan progres antara 25% s.d. 92% berdasarkan waktu sejak tanggal_kirim
        $mulai = !empty($pesanan['tanggal_kirim']) ? strtotime((string) $pesanan['tanggal_kirim']) : time();
        $jamBerjalan = max(0, (time() - $mulai) / 3600);
        // Dalam 48 jam progres naik bertahap dari 28% menuju 92%
        $progress = (int) min(92, max(28, round(28 + ($jamBerjalan / 48) * 64)));

        if ($progress < 50) {
            $statusTeks = "Paket berangkat dari {$asal['label']} menuju " . ($hubs[0]['label'] ?? $tujuan['label']);
        } elseif ($progress < 78) {
            $hubLabel = $hubs[count($hubs) - 1]['label'] ?? 'pusat sortir';
            $statusTeks = "Paket tiba di {$hubLabel}, dalam perjalanan ke {$tujuan['label']}";
        } else {
            $statusTeks = "Kurir {$kurirNama} sedang mengantar paket di area {$tujuan['label']}";
        }
    } elseif ($status === 'selesai' || $status === 'retur') {
        $progress   = 100;
        $statusTeks = "Paket telah tiba di {$tujuan['label']}";
    } elseif ($status === 'dibatalkan') {
        $progress   = 0;
        $statusTeks = 'Pesanan dibatalkan';
    }

    // Interpolasi koordinat saat ini di sepanjang polyline waypoints
    $segmenCount = count($waypoints) - 1;
    $posisi = $asal;
    if ($progress >= 100) {
        $posisi = $tujuan;
    } elseif ($progress > 0 && $segmenCount > 0) {
        $scaled = ($progress / 100) * $segmenCount;
        $idx    = min($segmenCount - 1, (int) floor($scaled));
        $t      = $scaled - $idx;
        $p1     = $waypoints[$idx];
        $p2     = $waypoints[$idx + 1];
        $posisi = [
            'lat'   => round($p1['lat'] + ($p2['lat'] - $p1['lat']) * $t, 5),
            'lng'   => round($p1['lng'] + ($p2['lng'] - $p1['lng']) * $t, 5),
            'label' => $statusTeks,
        ];
    }

    return [
        'asal'        => $asal,
        'tujuan'      => $tujuan,
        'hubs'        => $hubs,
        'waypoints'   => $waypoints,
        'progress'    => $progress,
        'posisi'      => $posisi,
        'status_teks' => $statusTeks,
        'kurir_nama'  => $kurirNama,
        'estimasi'    => $estimasi,
        'no_resi'     => (string) ($pesanan['no_resi'] ?? ''),
    ];
}

