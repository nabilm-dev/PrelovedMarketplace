<?php

namespace App\Models;

class Wishlist
{
    private function sesi(): array
    {
        if (!isset($_SESSION['wishlist']) || !is_array($_SESSION['wishlist'])) {
            $_SESSION['wishlist'] = [];
        }
        return $_SESSION['wishlist'];
    }

    public function has(int $id): bool
    {
        return in_array($id, $this->sesi(), true);
    }

    public function toggle(int $id): void
    {
        $this->sesi();
        $posisi = array_search($id, $_SESSION['wishlist'], true);

        if ($posisi === false) {
            $_SESSION['wishlist'][] = $id;
            return;
        }

        unset($_SESSION['wishlist'][$posisi]);
        $_SESSION['wishlist'] = array_values($_SESSION['wishlist']);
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
