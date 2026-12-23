<?php

// Shim untuk `php -S`: layani file statis apa adanya.
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . urldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
    if (is_file($file)) {
        return false;
    }
}

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

define('BASE_PATH', dirname(__DIR__));

// Deteksi otomatis base URL sub-folder (root docroot, /FP-NARAHIKA/, atau /FP-NARAHIKA/public)
$rawUri    = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/');
$baseUrl   = $scriptDir;

if ($scriptDir !== '' && !str_starts_with($rawUri, $scriptDir) && str_ends_with($scriptDir, '/public')) {
    $parentDir = substr($scriptDir, 0, -strlen('/public'));
    if ($parentDir === '' || str_starts_with($rawUri, $parentDir)) {
        $baseUrl = $parentDir;
    }
}
define('BASE_URL', $baseUrl);

$autoloadPath = BASE_PATH . '/vendor/autoload.php';
$pakaiComposer = file_exists($autoloadPath);

if ($pakaiComposer) {
    require $autoloadPath;
} else {
    spl_autoload_register(function (string $class): void {
        $prefix = 'App\\';
        if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
            return;
        }

        $relative = substr($class, strlen($prefix));
        $file     = BASE_PATH . '/app/' . str_replace('\\', '/', $relative) . '.php';

        if (is_file($file)) {
            require $file;
        }
    });

    require BASE_PATH . '/app/Helpers/helpers.php';
}

require BASE_PATH . '/app/Helpers/data.php';

load_env(BASE_PATH . '/.env');

$isProduction = !filter_var($_ENV['APP_DEBUG'] ?? 'true', FILTER_VALIDATE_BOOLEAN);

if ($isProduction) {
    error_reporting(0);
    ini_set('display_errors', '0');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
}

$routes = [
    ''                        => [\App\Controllers\HomeController::class, 'index'],
    'home'                    => [\App\Controllers\HomeController::class, 'index'],
    'toko'                    => [\App\Controllers\HomeController::class, 'toko'],
    'toko/detail'             => [\App\Controllers\HomeController::class, 'tokoDetail'],

    'login'                   => [\App\Controllers\AuthController::class, 'showLogin'],
    'login/submit'            => [\App\Controllers\AuthController::class, 'login'],
    'register'                => [\App\Controllers\AuthController::class, 'showRegister'],
    'register/submit'         => [\App\Controllers\AuthController::class, 'register'],
    'forgot-password'         => [\App\Controllers\AuthController::class, 'showForgotPassword'],
    'forgot-password/submit'  => [\App\Controllers\AuthController::class, 'forgotPassword'],
    'reset-password'          => [\App\Controllers\AuthController::class, 'showResetPassword'],
    'reset-password/submit'   => [\App\Controllers\AuthController::class, 'resetPassword'],
    'logout'                  => [\App\Controllers\AuthController::class, 'logout'],
    'auth/google'             => [\App\Controllers\AuthController::class, 'google'],
    'auth/google/callback'    => [\App\Controllers\AuthController::class, 'googleCallback'],

    'dashboard'               => [\App\Controllers\DashboardController::class, 'index'],

    'produk'                  => [\App\Controllers\ProdukController::class, 'index'],
    'produk/detail'           => [\App\Controllers\ProdukController::class, 'detail'],
    'produk/posting'          => [\App\Controllers\ProdukController::class, 'posting'],
    'produk/edit'             => [\App\Controllers\ProdukController::class, 'edit'],
    'wishlist'                => [\App\Controllers\ProdukController::class, 'wishlist'],

    'keranjang'               => [\App\Controllers\KeranjangController::class, 'index'],
    'keranjang/checkout'      => [\App\Controllers\KeranjangController::class, 'checkout'],
    'keranjang/ongkir'        => [\App\Controllers\KeranjangController::class, 'ongkir'],
    'keranjang/ringkasan'     => [\App\Controllers\KeranjangController::class, 'ringkasan'],

    'pembayaran'              => [\App\Controllers\PembayaranController::class, 'index'],
    'pembayaran/qris'         => [\App\Controllers\PembayaranController::class, 'qris'],
    'pembayaran/ewallet'      => [\App\Controllers\PembayaranController::class, 'ewallet'],
    'pembayaran/transfer'     => [\App\Controllers\PembayaranController::class, 'transfer'],
    'pembayaran/status'       => [\App\Controllers\PembayaranController::class, 'status'],

    'profil/pembeli'          => [\App\Controllers\ProfilController::class, 'pembeli'],
    'profil/penjual'          => [\App\Controllers\ProfilController::class, 'penjual'],
    'profil/edit'             => [\App\Controllers\ProfilController::class, 'edit'],
    'profil/alamat'           => [\App\Controllers\ProfilController::class, 'alamat'],
    'profil/riwayat'          => [\App\Controllers\ProfilController::class, 'riwayat'],
    'profil/rating'           => [\App\Controllers\ProfilController::class, 'rating'],

    'seller/daftar'           => [\App\Controllers\SellerController::class, 'daftar'],
    'seller/saldo'            => [\App\Controllers\SellerController::class, 'saldo'],
    'chat'                    => [\App\Controllers\ChatController::class, 'index'],
    'chat/poll'               => [\App\Controllers\ChatController::class, 'poll'],

    'admin'                       => [\App\Controllers\AdminController::class, 'index'],
    'admin/ktp'                   => [\App\Controllers\AdminController::class, 'lihatKtp'],
    'aksi/admin/seller'           => [\App\Controllers\AdminController::class, 'verifikasiSeller'],
    'aksi/admin/produk'           => [\App\Controllers\AdminController::class, 'validasiProduk'],
    'aksi/admin/retur'            => [\App\Controllers\AdminController::class, 'prosesRetur'],
    'aksi/admin/penarikan'        => [\App\Controllers\AdminController::class, 'prosesPenarikan'],
    'aksi/admin/laporan'          => [\App\Controllers\AdminController::class, 'prosesLaporan'],
    'aksi/admin/kategori/tambah'  => [\App\Controllers\AdminController::class, 'tambahKategori'],
    'aksi/admin/kategori/hapus'   => [\App\Controllers\AdminController::class, 'hapusKategori'],

    'aksi/wishlist'           => [\App\Controllers\ProdukController::class, 'wishlistAction'],
    'aksi/laporan'            => [\App\Controllers\ProdukController::class, 'laporkanAction'],
    'aksi/produk/hapus'       => [\App\Controllers\ProdukController::class, 'hapusAction'],
    'aksi/keranjang'          => [\App\Controllers\KeranjangController::class, 'action'],
    'aksi/checkout'           => [\App\Controllers\KeranjangController::class, 'checkout'],
    'aksi/pilih-metode'       => [\App\Controllers\PembayaranController::class, 'pilihMetode'],
    'aksi/bayar'              => [\App\Controllers\PembayaranController::class, 'bayar'],
    'aksi/status-pesanan'     => [\App\Controllers\PembayaranController::class, 'statusAction'],
    'aksi/retur'              => [\App\Controllers\PembayaranController::class, 'returAction'],
    'aksi/retur/kirim'        => [\App\Controllers\PembayaranController::class, 'returKirimAction'],
    'aksi/retur/terima'       => [\App\Controllers\PembayaranController::class, 'returTerimaAction'],
    'aksi/notifikasi/hapus'   => [\App\Controllers\ProfilController::class, 'hapusNotifikasi'],
    'aksi/toko/update'        => [\App\Controllers\SellerController::class, 'updateToko'],
    'aksi/toko/rekening'      => [\App\Controllers\SellerController::class, 'updateRekening'],
    'aksi/profil/foto'        => [\App\Controllers\ProfilController::class, 'updateFoto'],
    'aksi/profil/nama'        => [\App\Controllers\ProfilController::class, 'updateNama'],
    'aksi/toko/foto'          => [\App\Controllers\SellerController::class, 'updateFotoToko'],
    'aksi/chat'               => [\App\Controllers\ChatController::class, 'kirim'],
    'aksi/chat/tawaran'       => [\App\Controllers\ChatController::class, 'responTawaran'],
    'aksi/jadi-penjual'       => [\App\Controllers\SellerController::class, 'daftarAction'],
    'aksi/tarik-saldo'        => [\App\Controllers\SellerController::class, 'tarikSaldoAction'],
];

$uri = $rawUri;

if (BASE_URL !== '' && str_starts_with($uri, BASE_URL)) {
    $uri = substr($uri, strlen(BASE_URL));
}

$path = trim($uri, '/');

if (!isset($routes[$path])) {
    http_response_code(404);
    view('errors.404', ['title' => 'Halaman Tidak Ditemukan']);
    exit;
}

if ($path !== 'chat/poll') {
    sync_session_user();
}

[$controllerClass, $method] = $routes[$path];

try {
    $controller = new $controllerClass();
    $controller->$method();
} catch (\Throwable $e) {
    http_response_code(500);
    $homeUrl = BASE_URL !== '' ? BASE_URL . '/' : '/';

    if ($isProduction) {
        echo '<h1>Terjadi kesalahan</h1><p>Silakan coba lagi nanti.</p>';
    } else {
        echo '<h1>Error</h1><pre>' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</pre>';
        echo '<p><a href="' . $homeUrl . '">Kembali ke Beranda</a></p>';
    }
}
