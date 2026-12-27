<?php

namespace App\Models;

use App\Core\BaseModel;

// OOP/PBO - Inheritance: mewarisi koneksi database ($this->db) dari BaseModel
class User extends BaseModel
{

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id_user AS id, nama, email, password, role, status FROM users WHERE email = ? LIMIT 1'
        );
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT *, id_user AS id FROM users WHERE id_user = ? LIMIT 1');
        $stmt->execute([$id]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    public function emailExists(string $email): bool
    {
        $stmt = $this->db->prepare('SELECT id_user FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        return (bool) $stmt->fetch();
    }

    public function create(string $nama, string $email, string $password, string $role = 'buyer'): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO users (nama, email, password, role) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$nama, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
        return (int) $this->db->lastInsertId();
    }

    public function verifyPassword(array $user, string $password): bool
    {
        return password_verify($password, $user['password']);
    }

    public function emailExistsExcept(string $email, int $excludeUserId): bool
    {
        $stmt = $this->db->prepare('SELECT id_user FROM users WHERE email = ? AND id_user <> ? LIMIT 1');
        $stmt->execute([$email, $excludeUserId]);
        return (bool) $stmt->fetch();
    }

    public function getProfile(int $userId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT nama, email, no_hp, foto, alamat, provinsi, kota, kecamatan, kode_pos, bio, saldo, created_at
             FROM users WHERE id_user = ? LIMIT 1'
        );
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function getAddress(int $userId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT nama, no_hp, alamat, provinsi, kota, kecamatan, kode_pos
             FROM users WHERE id_user = ? LIMIT 1'
        );
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function saveAddress(int $userId, array $data): void
    {
        $this->db->prepare(
            'UPDATE users SET no_hp = ?, alamat = ?, provinsi = ?, kota = ?, kecamatan = ?, kode_pos = ? WHERE id_user = ?'
        )->execute([
            $data['no_hp'],
            $data['alamat'],
            $data['provinsi'],
            $data['kota'],
            $data['kecamatan'],
            $data['kode_pos'],
            $userId,
        ]);
    }

    public function getSaldo(int $userId): int
    {
        $stmt = $this->db->prepare('SELECT saldo FROM users WHERE id_user = ? LIMIT 1');
        $stmt->execute([$userId]);
        return (int) ($stmt->fetchColumn() ?: 0);
    }

    public function getRole(int $userId): ?string
    {
        $stmt = $this->db->prepare('SELECT role FROM users WHERE id_user = ? LIMIT 1');
        $stmt->execute([$userId]);
        $role = $stmt->fetchColumn();
        return $role !== false ? (string) $role : null;
    }

    public function updateProfile(int $userId, array $data): void
    {
        $stmt = $this->db->prepare(
            "UPDATE users SET
                nama = ?, email = ?, no_hp = ?,
                alamat = ?, provinsi = ?, kota = ?, kecamatan = ?, kode_pos = ?,
                bio = ?, foto = COALESCE(?, foto)
             WHERE id_user = ?"
        );
        $stmt->execute([
            $data['nama'],
            $data['email'],
            $data['no_hp'],
            $data['alamat'],
            $data['provinsi'],
            $data['kota'],
            $data['kecamatan'],
            $data['kode_pos'],
            $data['bio'],
            $data['foto'],
            $userId,
        ]);
    }

    public function updateAccount(int $userId, array $data): void
    {
        $stmt = $this->db->prepare(
            "UPDATE users SET
                nama = ?, email = ?, no_hp = ?, bio = ?, foto = COALESCE(?, foto)
             WHERE id_user = ?"
        );
        $stmt->execute([
            $data['nama'],
            $data['email'],
            $data['no_hp'],
            $data['bio'],
            $data['foto'],
            $userId,
        ]);
    }

    public function updateAddress(int $userId, array $data): void
    {
        $stmt = $this->db->prepare(
            "UPDATE users SET
                alamat = ?, provinsi = ?, kota = ?, kecamatan = ?, kode_pos = ?
             WHERE id_user = ?"
        );
        $stmt->execute([
            $data['alamat'],
            $data['provinsi'],
            $data['kota'],
            $data['kecamatan'],
            $data['kode_pos'],
            $userId,
        ]);
    }

    public function updateFoto(int $userId, string $foto): void
    {
        $this->db->prepare('UPDATE users SET foto = ? WHERE id_user = ?')
            ->execute([$foto, $userId]);
    }

    public function updateName(int $userId, string $nama): void
    {
        $this->db->prepare('UPDATE users SET nama = ? WHERE id_user = ?')
            ->execute([$nama, $userId]);
    }

    public function updateNameAndBio(int $userId, string $nama, ?string $bio): void
    {
        $this->db->prepare('UPDATE users SET nama = ?, bio = ? WHERE id_user = ?')
            ->execute([$nama, $bio, $userId]);
    }

    public function findActiveId(int $userId): bool
    {
        $stmt = $this->db->prepare("SELECT id_user FROM users WHERE id_user = ? AND status = 'aktif' LIMIT 1");
        $stmt->execute([$userId]);
        return (bool) $stmt->fetch();
    }

    public function getActiveAdminIds(): array
    {
        $rows = $this->db->query("SELECT id_user FROM users WHERE role = 'admin' AND status = 'aktif'")->fetchAll();
        return array_map(fn($r) => (int) $r['id_user'], $rows);
    }

    public function createPasswordResetToken(string $email): ?string
    {
        $stmt = $this->db->prepare("SELECT id_user FROM users WHERE email = ? AND status = 'aktif' LIMIT 1");
        $stmt->execute([$email]);
        $userId = $stmt->fetchColumn();
        if (!$userId) {
            return null;
        }

        $rawToken  = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);

        $upd = $this->db->prepare(
            'UPDATE users SET reset_token = ?, reset_expires_at = DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE id_user = ?'
        );
        $upd->execute([$tokenHash, (int) $userId]);

        return $rawToken;
    }

    public function findByResetToken(string $rawToken): ?array
    {
        if ($rawToken === '' || !ctype_xdigit($rawToken)) {
            return null;
        }
        $tokenHash = hash('sha256', $rawToken);
        $stmt      = $this->db->prepare(
            "SELECT id_user, nama, email FROM users
             WHERE reset_token = ? AND reset_expires_at IS NOT NULL AND reset_expires_at > NOW() AND status = 'aktif'
             LIMIT 1"
        );
        $stmt->execute([$tokenHash]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function updatePasswordByResetToken(string $rawToken, string $newPassword): bool
    {
        $user = $this->findByResetToken($rawToken);
        if (!$user) {
            return false;
        }

        $stmt = $this->db->prepare(
            'UPDATE users SET password = ?, reset_token = NULL, reset_expires_at = NULL WHERE id_user = ?'
        );
        $stmt->execute([password_hash($newPassword, PASSWORD_DEFAULT), (int) $user['id_user']]);
        return $stmt->rowCount() > 0;
    }
}
