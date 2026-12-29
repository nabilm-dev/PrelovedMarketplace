<?php

namespace App\Models;

use App\Core\BaseModel;

// OOP/PBO - Inheritance: mewarisi koneksi database & helper db() dari BaseModel
class Wishlist extends BaseModel
{
    private ?array $cache = null;

    private function userId(): int
    {
        return function_exists('is_logged_in') && is_logged_in()
            ? (int) ($_SESSION['user_id'] ?? 0)
            : 0;
    }

    private function sesi(): array
    {
        if (!isset($_SESSION['wishlist']) || !is_array($_SESSION['wishlist'])) {
            $_SESSION['wishlist'] = [];
        }

        $uid = $this->userId();
        if ($uid <= 0) {
            return $_SESSION['wishlist'];
        }

        if ($this->cache !== null) {
            return $this->cache;
        }

        $db = $this->db();
        if (!empty($_SESSION['wishlist'])) {
            $ins = $db->getConnection()->prepare(
                'INSERT IGNORE INTO wishlist (user_id, produk_id) VALUES (?, ?)'
            );
            foreach ($_SESSION['wishlist'] as $pid) {
                $pidInt = (int) $pid;
                if ($pidInt > 0) {
                    $ins->execute([$uid, $pidInt]);
                }
            }
        }

        $rows = $db->fetchAll(
            'SELECT produk_id FROM wishlist WHERE user_id = ? ORDER BY id_wishlist ASC',
            [$uid]
        );
        $ids = array_map(fn(array $r): int => (int) $r['produk_id'], $rows);

        $_SESSION['wishlist'] = $ids;
        $this->cache          = $ids;
        return $ids;
    }

    public function has(int $id): bool
    {
        return in_array($id, $this->sesi(), true);
    }

    public function toggle(int $id): void
    {
        if ($id <= 0) {
            return;
        }

        $items  = $this->sesi();
        $posisi = array_search($id, $items, true);
        $uid    = $this->userId();

        if ($posisi === false) {
            if ($uid > 0) {
                $this->db->prepare(
                    'INSERT IGNORE INTO wishlist (user_id, produk_id) VALUES (?, ?)'
                )->execute([$uid, $id]);
            }
            $_SESSION['wishlist'][] = $id;
            $this->cache = null;
            return;
        }

        if ($uid > 0) {
            $this->db()->delete(
                'DELETE FROM wishlist WHERE user_id = ? AND produk_id = ?',
                [$uid, $id]
            );
        }
        unset($_SESSION['wishlist'][$posisi]);
        $_SESSION['wishlist'] = array_values($_SESSION['wishlist']);
        $this->cache          = null;
    }

    public function ids(): array
    {
        return array_values(array_filter(
            array_map('intval', $this->sesi()),
            fn(int $id): bool => $id > 0
        ));
    }

    public function count(?array $activeIds = null): int
    {
        $items = $this->sesi();
        if ($activeIds === null) {
            return count($items);
        }
        return count(array_intersect($items, $activeIds));
    }
}
