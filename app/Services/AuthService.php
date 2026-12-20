<?php

namespace App\Services;

use App\Models\User;

/**
 * [PBO/OOP] Service Layer & Composition:
 * AuthService mengomposisikan objek Model User ($this->users) untuk memisahkan logika autentikasi dari controller.
 */
class AuthService
{
    private User $users;

    public function __construct()
    {
        $this->users = new User();
    }

    public function login(string $email, string $password): array
    {
        $user = $this->users->findByEmail($email);

        if (!$user || !$this->users->verifyPassword($user, $password)) {
            return ['success' => false, 'message' => 'Email atau password salah.'];
        }

        if ($user['status'] !== 'aktif') {
            return ['success' => false, 'message' => 'Akun ini sedang nonaktif.'];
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

        return ['success' => true, 'user' => $user];
    }

    public function register(string $nama, string $email, string $password): array
    {
        if ($this->users->emailExists($email)) {
            return ['success' => false, 'message' => 'Email sudah terdaftar.'];
        }

        $id = $this->users->create($nama, $email, $password, 'buyer');

        return ['success' => true, 'id' => $id];
    }

    public function logout(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();
    }

    public function isLoggedIn(): bool
    {
        return isset($_SESSION['user_id']);
    }

    public function currentUser(): ?array
    {
        return $_SESSION['user'] ?? null;
    }
}
