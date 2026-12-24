<?php


function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string
{
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

function verify_csrf(): bool
{
    $token = $_POST['csrf_token'] ?? '';
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function redirect(string $url): void
{
    if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
        $base = defined('BASE_URL') ? BASE_URL : '';
        if ($base !== '' && $url !== $base && !str_starts_with($url, $base . '/')) {
            $url = $base . $url;
        }
    }
    header('Location: ' . $url);
    exit;
}

function is_logged_in(): bool
{
    return isset($_SESSION['user_id']);
}

function is_role(string $role): bool
{
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

function require_login(): void
{
    if (!is_logged_in()) {
        $_SESSION['flash_error'] = 'Silakan masuk terlebih dahulu.';
        redirect('/login');
    }
}

function require_role(string ...$roles): void
{
    require_login();
    if (!in_array($_SESSION['role'] ?? '', $roles, true)) {
        $_SESSION['flash_error'] = 'Kamu tidak memiliki akses ke halaman tersebut.';
        redirect('/');
    }
}

function block_admin_shopping(bool $isAjax = false): void
{
    if (!is_role('admin')) {
        return;
    }
    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Akun admin tidak dapat melakukan pembelian.']);
        exit;
    }
    $_SESSION['flash_error'] = 'Akun admin tidak dapat melakukan pembelian atau transaksi.';
    redirect('/admin');
}

function require_post_csrf(string $redirectTo = '/'): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        redirect($redirectTo);
    }
    if (!verify_csrf()) {
        $_SESSION['flash_error'] = 'Sesi kedaluwarsa. Muat ulang halaman dan coba lagi.';
        redirect($redirectTo);
    }
}

function sync_session_user(bool $force = false): void
{
    if (!is_logged_in()) {
        return;
    }

    $now = time();
    if (!$force && ($now - (int) ($_SESSION['_user_synced_at'] ?? 0)) < 30) {
        return;
    }

    $user = (new \App\Models\User())->find((int) $_SESSION['user_id']);

    if (!$user || $user['status'] !== 'aktif') {
        $_SESSION = [];
        return;
    }

    $_SESSION['_user_synced_at'] = $now;
    $_SESSION['nama']            = $user['nama'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role']  = $user['role'];
    $_SESSION['user']  = [
        'id'    => (int) $user['id'],
        'nama'  => $user['nama'],
        'email' => $user['email'],
        'role'  => $user['role'],
    ];
}

function validate_email(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function url(string $path = '', array $params = []): string
{
    $basePrefix = defined('BASE_URL') ? BASE_URL : '';
    $clean      = ltrim($path, '/');
    $base       = $clean === '' ? ($basePrefix !== '' ? $basePrefix . '/' : '/') : $basePrefix . '/' . $clean;
    return $base . (!empty($params) ? '?' . http_build_query($params) : '');
}

function query_url(array $perubahan = []): string
{
    $params = array_filter(
        array_merge($_GET, $perubahan),
        fn($nilai) => $nilai !== '' && $nilai !== null
    );

    $basePrefix = defined('BASE_URL') ? BASE_URL : '';
    return $basePrefix . '/' . (!empty($params) ? '?' . http_build_query($params) : '');
}

function simpan_notifikasi(int $userId, string $judul, string $pesan, ?string $link = null): void
{
    (new \App\Models\Notifikasi())->simpan($userId, $judul, $pesan, $link);
}

function ambil_notifikasi_terbaru(int $userId, int $limit = 8, bool $tandaiDibaca = true): array
{
    return (new \App\Models\Notifikasi())->terbaruUntukUser($userId, $limit, $tandaiDibaca);
}

function upload_gambar(array $file, string $folder, int $maxBytes = 2097152): ?string
{
    $allowedFolders = ['produk', 'profil', 'ktp', 'retur', 'ulasan', 'bukti'];
    if (!in_array($folder, $allowedFolders, true)) {
        throw new \RuntimeException('Folder upload tidak valid.');
    }

    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new \RuntimeException('Upload file gagal.');
    }
    if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        throw new \RuntimeException('Sumber file upload tidak valid.');
    }
    if (($file['size'] ?? 0) > $maxBytes) {
        $maxMb = (int) round($maxBytes / (1024 * 1024));
        throw new \RuntimeException("Ukuran file maksimal {$maxMb} MB.");
    }

    $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $ext  = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;

    if ($ext === null || @getimagesize($file['tmp_name']) === false) {
        throw new \RuntimeException('Format file harus gambar JPG, PNG, atau WEBP yang valid.');
    }

    $isPrivate = ($folder === 'ktp');
    $dir       = $isPrivate
        ? BASE_PATH . '/storage/' . $folder
        : BASE_PATH . '/public/uploads/' . $folder;
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }

    $nama = bin2hex(random_bytes(16)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $nama)) {
        throw new \RuntimeException('Gagal menyimpan file.');
    }

    return ($isPrivate ? 'storage/' : 'uploads/') . $folder . '/' . $nama;
}

function upload_media_retur(array $file, string $folder = 'retur', int $maxImageBytes = 5242880, int $maxVideoBytes = 26214400): ?string
{
    $err = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($err === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($err !== UPLOAD_ERR_OK) {
        $maxIni = ini_get('upload_max_filesize') ?: 'batas server';
        $pesanErr = match ($err) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => "Ukuran file melebihi batas server (maks. {$maxIni}).",
            UPLOAD_ERR_PARTIAL => 'File hanya terunggah sebagian. Silakan coba lagi.',
            UPLOAD_ERR_NO_TMP_DIR => 'Folder sementara server tidak tersedia.',
            UPLOAD_ERR_CANT_WRITE => 'Server gagal menulis file upload.',
            default => "Upload file gagal (kode error {$err}).",
        };
        throw new \RuntimeException($pesanErr);
    }
    if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        throw new \RuntimeException('Sumber file upload tidak valid.');
    }

    $mime     = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $imgMap   = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $videoMap = ['video/mp4' => 'mp4', 'video/webm' => 'webm', 'video/quicktime' => 'mov'];

    if (isset($imgMap[$mime])) {
        if (($file['size'] ?? 0) > $maxImageBytes) {
            $mb = (int) round($maxImageBytes / 1048576);
            throw new \RuntimeException("Ukuran foto maksimal {$mb} MB.");
        }
        if (@getimagesize($file['tmp_name']) === false) {
            throw new \RuntimeException('File gambar tidak valid.');
        }
        $ext = $imgMap[$mime];
    } elseif (isset($videoMap[$mime])) {
        if (($file['size'] ?? 0) > $maxVideoBytes) {
            $mb = (int) round($maxVideoBytes / 1048576);
            throw new \RuntimeException("Ukuran video maksimal {$mb} MB.");
        }
        $ext = $videoMap[$mime];
    } else {
        throw new \RuntimeException('Format file harus gambar (JPG, PNG, WEBP) atau video (MP4, WEBM, MOV).');
    }

    $dir = BASE_PATH . '/public/uploads/' . $folder;
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }

    $nama = bin2hex(random_bytes(16)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $nama)) {
        throw new \RuntimeException('Gagal menyimpan file yang diunggah.');
    }

    return 'uploads/' . $folder . '/' . $nama;
}

function is_video_path(?string $path): bool
{
    if (!$path) {
        return false;
    }
    return in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['mp4', 'webm', 'mov'], true);
}

function view(string $viewPath, array $data = []): void
{
    if (!isset($data['jumlahWishlist']) || !isset($data['jumlahKeranjang'])) {
        $wishlistModel     = class_exists('\App\Models\Wishlist') ? new \App\Models\Wishlist() : null;
        $keranjangModel    = class_exists('\App\Models\Keranjang') ? new \App\Models\Keranjang() : null;
        $cekIds            = array_merge(
            $wishlistModel ? $wishlistModel->ids() : [],
            $keranjangModel ? $keranjangModel->ids() : []
        );
        $activeIdsHeader   = ($cekIds && class_exists('\App\Models\Produk'))
            ? (new \App\Models\Produk())->filterActiveIds($cekIds)
            : [];

        if (!isset($data['jumlahWishlist']) && $wishlistModel) {
            $data['jumlahWishlist'] = $wishlistModel->count($activeIdsHeader);
        }
        if (!isset($data['jumlahKeranjang']) && $keranjangModel) {
            $data['jumlahKeranjang'] = $keranjangModel->jumlahQty($activeIdsHeader);
        }
    }

    if (is_logged_in() && class_exists('\App\Models\Notifikasi')) {
        $notifModel = new \App\Models\Notifikasi();
        $uid        = (int) $_SESSION['user_id'];
        if (!isset($data['jumlahNotifUnread'])) {
            $data['jumlahNotifUnread'] = $notifModel->countUnread($uid);
        }
        if (!isset($data['notifHeaderList'])) {
            $data['notifHeaderList'] = $notifModel->terbaruUntukUser($uid, 5, false);
        }
    }

    extract($data);
    $viewFile = dirname(__DIR__, 2) . '/views/' . str_replace('.', '/', $viewPath) . '.php';

    if (!file_exists($viewFile)) {
        throw new \RuntimeException('View tidak ditemukan: ' . $viewPath);
    }

    require $viewFile;
}

function load_env(string $path): void
{
    if (!is_file($path)) {
        return;
    }

    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = explode('=', $line, 2);
        $key   = trim($key);
        $value = trim($value);

        if (strlen($value) >= 2) {
            $first = $value[0];
            $last  = substr($value, -1);
            if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                $value = substr($value, 1, -1);
            }
        }

        $_ENV[$key]    = $value;
        $_SERVER[$key] = $value;
    }
}
