<?php

namespace App\Controllers;

use App\Services\AuthService;

class AuthController
{
    private AuthService $auth;

    public function __construct()
    {
        $this->auth = new AuthService();
    }

    public function showLogin(): void
    {
        if ($this->auth->isLoggedIn()) {
            redirect('/');
        }
        view('auth.login', ['title' => 'Masuk']);
    }

    public function login(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/login');
        }

        if (!verify_csrf()) {
            $_SESSION['flash_error'] = 'Sesi kedaluwarsa. Coba lagi.';
            redirect('/login');
        }

        $email    = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');

        if ($email === '' || $password === '') {
            $_SESSION['flash_error'] = 'Email dan password wajib diisi.';
            $_SESSION['flash_email'] = $email;
            redirect('/login');
        }

        $hasil = $this->auth->login($email, $password);

        if (!$hasil['success']) {
            $_SESSION['flash_error'] = $hasil['message'];
            $_SESSION['flash_email'] = $email;
            redirect('/login');
        }

        redirect('/');
    }

    public function showRegister(): void
    {
        if ($this->auth->isLoggedIn()) {
            redirect('/');
        }
        view('auth.register', ['title' => 'Daftar']);
    }

    public function register(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/register');
        }

        if (!verify_csrf()) {
            $_SESSION['flash_error'] = 'Sesi kedaluwarsa. Coba lagi.';
            redirect('/register');
        }

        $nama     = trim((string) ($_POST['nama'] ?? ''));
        $email    = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');

        $errors = [];
        if (mb_strlen($nama) < 2 || mb_strlen($nama) > 100) {
            $errors[] = 'Nama lengkap harus 2-100 karakter.';
        }
        if (!validate_email($email) || strlen($email) > 150) {
            $errors[] = 'Format email tidak valid atau terlalu panjang.';
        }
        if (strlen($password) < 8) {
            $errors[] = 'Password minimal 8 karakter.';
        }

        if (!empty($errors)) {
            $_SESSION['flash_error'] = implode(' ', $errors);
            $_SESSION['flash_nama']  = $nama;
            $_SESSION['flash_email'] = $email;
            redirect('/register');
        }

        $hasil = $this->auth->register($nama, $email, $password);

        if (!$hasil['success']) {
            $_SESSION['flash_error'] = $hasil['message'];
            $_SESSION['flash_nama']  = $nama;
            $_SESSION['flash_email'] = $email;
            redirect('/register');
        }

        $_SESSION['flash_success'] = 'Akun berhasil dibuat. Silakan masuk.';
        $_SESSION['flash_email']   = $email;
        redirect('/login');
    }

    public function showForgotPassword(): void
    {
        view('auth.forgot_password', ['title' => 'Lupa Sandi']);
    }

    public function forgotPassword(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/forgot-password');
        }

        if (!verify_csrf()) {
            $_SESSION['flash_error'] = 'Sesi kedaluwarsa. Coba lagi.';
            redirect('/forgot-password');
        }

        $email = strtolower(trim((string) ($_POST['email'] ?? '')));

        if (!validate_email($email)) {
            $_SESSION['flash_error'] = 'Format email tidak valid.';
            redirect('/forgot-password');
        }

        $token = (new \App\Models\User())->createPasswordResetToken($email);
        if ($token !== null) {
            $resetPath = url('reset-password', ['token' => $token]);
            $appUrl    = trim((string) (getenv('APP_URL') ?: ($_ENV['APP_URL'] ?? '')));
            $fullLink  = $appUrl !== '' ? rtrim($appUrl, '/') . '/reset-password?token=' . urlencode($token) : $resetPath;

            @mail(
                $email,
                'Reset Password - Narahika',
                "Klik tautan berikut untuk mereset password akun Narahika kamu (berlaku 1 jam):\n\n{$fullLink}"
            );

            $isDebug = filter_var($_ENV['APP_DEBUG'] ?? 'false', FILTER_VALIDATE_BOOLEAN);
            if ($isDebug) {
                $_SESSION['flash_reset_link'] = $resetPath;
            }
        }

        // Pesan selalu sama supaya email terdaftar tidak bisa ditebak.
        $_SESSION['flash_success'] = 'Kalau email terdaftar, tautan reset sudah dibuat. Cek kotak masuk kamu.';
        redirect('/forgot-password');
    }

    public function showResetPassword(): void
    {
        $token = trim((string) ($_GET['token'] ?? ''));
        $valid = (new \App\Models\User())->findByResetToken($token) !== null;

        view('auth.reset_password', [
            'title' => 'Atur Ulang Sandi',
            'token' => $token,
            'valid' => $valid,
        ]);
    }

    public function resetPassword(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/forgot-password');
        }

        $token    = trim((string) ($_POST['token'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $confirm  = (string) ($_POST['password_confirm'] ?? '');

        if (!verify_csrf()) {
            $_SESSION['flash_error'] = 'Sesi kedaluwarsa. Coba lagi.';
            redirect('/reset-password?token=' . urlencode($token));
        }

        if (strlen($password) < 8) {
            $_SESSION['flash_error'] = 'Password baru minimal 8 karakter.';
            redirect('/reset-password?token=' . urlencode($token));
        }

        if ($password !== $confirm) {
            $_SESSION['flash_error'] = 'Konfirmasi password tidak cocok.';
            redirect('/reset-password?token=' . urlencode($token));
        }

        if (!(new \App\Models\User())->updatePasswordByResetToken($token, $password)) {
            $_SESSION['flash_error'] = 'Tautan reset tidak valid atau sudah kedaluwarsa.';
            redirect('/forgot-password');
        }

        $_SESSION['flash_success'] = 'Password berhasil diperbarui. Silakan masuk dengan password baru.';
        redirect('/login');
    }

    public function logout(): void
    {
        $this->auth->logout();
        redirect('/login');
    }

    public function google(): void
    {
        $cfg = $this->googleConfig();

        if ($cfg['client_id'] === '' || $cfg['client_secret'] === '') {
            $_SESSION['flash_error'] = 'Login Google belum dikonfigurasi (GOOGLE_CLIENT_ID / GOOGLE_CLIENT_SECRET).';
            redirect('/login');
        }

        $nonce = bin2hex(random_bytes(16));
        $ts    = (string) time();
        $sig   = hash_hmac('sha256', $nonce . '.' . $ts, $cfg['client_secret']);
        $state = $nonce . '.' . $ts . '.' . $sig;
        $_SESSION['oauth_state'] = $state;
        session_write_close();

        $query = http_build_query([
            'client_id'     => $cfg['client_id'],
            'redirect_uri'  => $cfg['redirect_uri'],
            'response_type' => 'code',
            'scope'         => 'openid email profile',
            'state'         => $state,
            'prompt'        => 'select_account',
        ]);

        header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . $query);
        exit;
    }

    public function googleCallback(): void
    {
        $cfg = $this->googleConfig();

        if (isset($_GET['error'])) {
            $this->googleError('Login Google dibatalkan.');
        }

        $code  = (string) ($_GET['code'] ?? '');
        $state = (string) ($_GET['state'] ?? '');
        $harap = (string) ($_SESSION['oauth_state'] ?? '');
        unset($_SESSION['oauth_state']);

        $stateValid = ($harap !== '' && hash_equals($harap, $state));
        if (!$stateValid && substr_count($state, '.') === 2) {
            [$nonce, $ts, $sig] = explode('.', $state, 3);
            if ($nonce !== '' && ctype_digit($ts) && abs(time() - (int) $ts) <= 600) {
                $expectedSig = hash_hmac('sha256', $nonce . '.' . $ts, $cfg['client_secret']);
                $stateValid  = hash_equals($expectedSig, $sig);
            }
        }

        if ($code === '' || !$stateValid) {
            $this->googleError('Sesi login Google tidak valid. Coba lagi.');
        }

        $token = $this->panggilJson('https://oauth2.googleapis.com/token', [
            CURLOPT_POST       => true,
            CURLOPT_POSTFIELDS => http_build_query([
                'code'          => $code,
                'client_id'     => $cfg['client_id'],
                'client_secret' => $cfg['client_secret'],
                'redirect_uri'  => $cfg['redirect_uri'],
                'grant_type'    => 'authorization_code',
            ]),
        ]);

        if ($token === null || empty($token['access_token'])) {
            $this->googleError('Gagal menukar kode login Google.');
        }

        $profil = $this->panggilJson('https://www.googleapis.com/oauth2/v3/userinfo', [
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $token['access_token']],
        ]);

        if ($profil === null || empty($profil['email'])) {
            $this->googleError('Gagal mengambil profil Google.');
        }

        if (isset($profil['email_verified']) && $profil['email_verified'] === false) {
            $this->googleError('Email Google belum terverifikasi.');
        }

        $email = strtolower(trim((string) $profil['email']));
        $nama  = trim((string) ($profil['name'] ?? '')) ?: strstr($email, '@', true);
        $nama  = mb_substr((string) $nama, 0, 100);

        $user = (new \App\Models\User())->findByEmail($email);

        if (!$user) {
            // Kolom password NOT NULL; user ini login lewat Google.
            (new \App\Models\User())->create(
                $nama,
                $email,
                bin2hex(random_bytes(16)),
                'buyer'
            );
            $user = (new \App\Models\User())->findByEmail($email);
        }

        if (!$user) {
            $this->googleError('Gagal membuat akun dari Google.');
        }

        if ($user['status'] !== 'aktif') {
            $this->googleError('Akun ini sedang nonaktif.');
        }

        session_regenerate_id(true);

        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['nama']    = $user['nama'];
        $_SESSION['email']   = $user['email'];
        $_SESSION['role']    = $user['role'];
        $_SESSION['user']    = [
            'id'    => (int) $user['id'],
            'nama'  => $user['nama'],
            'email' => $user['email'],
            'role'  => $user['role'],
        ];

        redirect('/');
    }

    private function googleError(string $pesan): void
    {
        $_SESSION['flash_error'] = $pesan;
        redirect('/login');
    }

    private function googleConfig(): array
    {
        $appUrl = trim((string) (getenv('APP_URL') ?: ($_ENV['APP_URL'] ?? '')));
        if ($appUrl !== '') {
            $defaultRedirect = rtrim($appUrl, '/') . '/auth/google/callback';
        } else {
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $base   = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/');
            $defaultRedirect = $scheme . '://' . $host . $base . '/auth/google/callback';
        }

        $redirectUri = trim((string) (getenv('GOOGLE_REDIRECT_URI') ?: ($_ENV['GOOGLE_REDIRECT_URI'] ?? '')));

        return [
            'client_id'     => trim((string) (getenv('GOOGLE_CLIENT_ID') ?: ($_ENV['GOOGLE_CLIENT_ID'] ?? ''))),
            'client_secret' => trim((string) (getenv('GOOGLE_CLIENT_SECRET') ?: ($_ENV['GOOGLE_CLIENT_SECRET'] ?? ''))),
            'redirect_uri'  => $redirectUri !== '' ? $redirectUri : $defaultRedirect,
        ];
    }

    private function panggilJson(string $url, array $opsi = []): ?array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, $opsi + [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
        ]);
        $body = curl_exec($ch);
        $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($body === false || $http !== 200) {
            return null;
        }

        $data = json_decode((string) $body, true);
        return is_array($data) ? $data : null;
    }
}
