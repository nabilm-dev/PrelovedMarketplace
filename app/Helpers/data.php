<?php

function rupiah(int $angka): string
{
    return "Rp" . number_format($angka, 0, ",", ".");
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

/**
 * Ambil isi keranjang lengkap dengan data produk.
 * Produk yang sudah tidak ada di data (mis. dihapus penjual) otomatis dilewati.
 */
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

/**
 * Hitung ongkos kirim: tarif_dasar_kurir x berat_kg (ceil) x faktor_zona, dibulatkan ke atas per Rp500.
 */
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

/**
 * Buat pesanan dari data checkout, lalu simpan di session.
 * Mengembalikan data pesanan lengkap.
 */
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

