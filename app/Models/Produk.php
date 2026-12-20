<?php

namespace App\Models;

use App\Core\Database;

/**
 * [PBO/OOP] Model Produk: membungkus query tabel `produk`, `kategori`, `toko`, dan `produk_foto`.
 * Menggunakan class constant (private const) dan encapsulation helper (private method).
 */
class Produk
{
    private const LABEL_KONDISI = [
        'like_new'   => 'Like New',
        'bekas_baik' => 'Good Condition',
        'ada_minus'  => 'Minus',
    ];

    private const LABEL_METODE = [
        'kirim'    => 'Kirim',
        'cod'      => 'COD',
        'keduanya' => 'Kirim & COD',
    ];

    private function db(): Database
    {
        return Database::getInstance();
    }

    /**
     * Produk yang sudah lolos validasi admin (status = aktif).
     */
    public function all(): array
    {
        $rows = $this->db()->fetchAll(
            "SELECT p.*,
                    k.nama          AS kategori,
                    t.nama_toko     AS toko,
                    t.rating        AS rating_toko,
                    t.jumlah_ulasan AS ulasan_toko
             FROM produk p
             INNER JOIN kategori k ON k.id_kategori = p.kategori_id
             INNER JOIN toko t     ON t.id_toko = p.toko_id
             WHERE p.status = 'aktif'
             ORDER BY p.created_at DESC"
        );

        return $this->attachPhotos($rows);
    }

    /**
     * Semua produk milik satu user (untuk profil penjual).
     */
    public function milikUser(int $userId): array
    {
        $rows = $this->db()->fetchAll(
            "SELECT p.*,
                    k.nama          AS kategori,
                    t.nama_toko     AS toko,
                    t.rating        AS rating_toko,
                    t.jumlah_ulasan AS ulasan_toko
             FROM produk p
             INNER JOIN kategori k ON k.id_kategori = p.kategori_id
             INNER JOIN toko t     ON t.id_toko = p.toko_id
             WHERE p.user_id = ? AND p.status <> 'dihapus'
             ORDER BY p.created_at DESC",
            [$userId]
        );

        return $this->attachPhotos($rows);
    }

    public function find(int $id): ?array
    {
        $row = $this->db()->fetch(
            "SELECT p.*,
                    k.nama          AS kategori,
                    t.nama_toko     AS toko,
                    t.rating        AS rating_toko,
                    t.jumlah_ulasan AS ulasan_toko
             FROM produk p
             INNER JOIN kategori k ON k.id_kategori = p.kategori_id
             INNER JOIN toko t     ON t.id_toko = p.toko_id
             WHERE p.id_produk = ? AND p.status = 'aktif'
             LIMIT 1",
            [$id]
        );

        if (!$row) {
            return null;
        }

        return $this->attachPhotos([$row])[0] ?? null;
    }

    public function kategoriMap(): array
    {
        $rows = $this->db()->fetchAll(
            'SELECT id_kategori AS id, nama FROM kategori WHERE aktif = 1 ORDER BY urutan, nama'
        );

        $map = [];
        foreach ($rows as $row) {
            $map[$row['nama']] = (int) $row['id'];
        }
        return $map;
    }

    public function kategori(): array
    {
        $rows = $this->db()->fetchAll(
            'SELECT nama FROM kategori WHERE aktif = 1 ORDER BY urutan, nama'
        );

        return array_column($rows, 'nama');
    }

    public function kondisi(): array
    {
        return array_values(self::LABEL_KONDISI);
    }

    public function ukuran(): array
    {
        return ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'All Size'];
    }

    /**
     * [DAA] Linear Search / Filtering O(n): menelusuri setiap item produk untuk mencocokkan kata kunci (string matching) dan filter.
     */
    public function filter(array $produk, array $filter): array
    {
        $q        = strtolower(trim((string) ($filter['q'] ?? '')));
        $kategori = $filter['kategori'] ?? '';
        $kondisi  = $filter['kondisi'] ?? '';
        $ukuran   = $filter['ukuran'] ?? '';
        $hargaMin = (int) ($filter['harga_min'] ?? 0);
        $hargaMax = (int) ($filter['harga_max'] ?? 0);

        $hasil = [];
        foreach ($produk as $item) {
            if ($q !== '') {
                $teks = strtolower(
                    $item['judul'] . ' ' . $item['deskripsi'] . ' ' . $item['toko'] . ' ' . $item['lokasi']
                );
                if (strpos($teks, $q) === false) {
                    continue;
                }
            }
            if ($kategori !== '' && $item['kategori'] !== $kategori) {
                continue;
            }
            if ($kondisi !== '' && $item['kondisi'] !== $kondisi) {
                continue;
            }
            if ($ukuran !== '' && $item['ukuran'] !== $ukuran) {
                continue;
            }
            if ($hargaMin > 0 && $item['harga'] < $hargaMin) {
                continue;
            }
            if ($hargaMax > 0 && $item['harga'] > $hargaMax) {
                continue;
            }
            $hasil[] = $item;
        }

        return $hasil;
    }

    /**
     * [DAA] Quick Sort (Divide & Conquer) - Average O(n log n), Worst O(n^2).
     * Mendukung pengurutan ASC (termurah, nama) dan DESC (termahal, rating, terbaru).
     */
    public function sort(array $produk, string $urutan): array
    {
        return $this->quickSort(array_values($produk), $urutan);
    }

    public function sortDirection(string $urutan): string
    {
        return in_array($urutan, ['termurah', 'nama'], true) ? 'ASC' : 'DESC';
    }

    private function quickSort(array $items, string $urutan): array
    {
        $n = count($items);
        if ($n <= 1) {
            return $items;
        }

        $pivotIndex = intdiv($n, 2);
        $pivot      = $items[$pivotIndex];
        $left       = [];
        $right      = [];

        foreach ($items as $idx => $item) {
            if ($idx === $pivotIndex) {
                continue;
            }
            if ($this->compareProduk($item, $pivot, $urutan) < 0) {
                $left[] = $item;
            } else {
                $right[] = $item;
            }
        }

        return array_merge(
            $this->quickSort($left, $urutan),
            [$pivot],
            $this->quickSort($right, $urutan)
        );
    }

    private function compareProduk(array $a, array $b, string $urutan): int
    {
        return match ($urutan) {
            'termurah' => $a['harga'] <=> $b['harga'],
            'termahal' => $b['harga'] <=> $a['harga'],
            'rating'   => $b['rating_toko'] <=> $a['rating_toko'],
            'nama'     => strcasecmp($a['judul'], $b['judul']),
            default    => strcmp($b['tanggal'], $a['tanggal']),
        };
    }

    /**
     * [DAA] Hashing / Lookup Map O(n + m): mengelompokkan foto ke associative array ($fotoMap) agar pemetaan foto O(1) per produk dan bebas N+1 query.
     */
    private function attachPhotos(array $rows): array
    {
        if (empty($rows)) {
            return [];
        }

        $ids = array_map(fn($r) => (int) $r['id_produk'], $rows);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $fotos = $this->db()->fetchAll(
            "SELECT produk_id, path FROM produk_foto WHERE produk_id IN ({$placeholders}) ORDER BY urutan ASC, id_produk_foto ASC",
            $ids
        );

        $fotoMap = [];
        foreach ($fotos as $f) {
            $fotoMap[(int) $f['produk_id']][] = $f['path'];
        }

        return array_map(function ($row) use ($fotoMap) {
            $row['foto_list'] = $fotoMap[(int) $row['id_produk']] ?? [];
            return $this->bentuk($row);
        }, $rows);
    }

    /**
     * Ubah baris DB jadi bentuk yang dipakai view.
     */
    private function bentuk(array $row): array
    {
        $fotoList = $row['foto_list'] ?? [];
        return [
            'id'          => (int) $row['id_produk'],
            'toko_id'     => (int) $row['toko_id'],
            'user_id'     => (int) $row['user_id'],
            'judul'       => $row['judul'],
            'kategori'    => $row['kategori'],
            'ukuran'      => $row['ukuran'],
            'kondisi'     => self::LABEL_KONDISI[$row['kondisi']] ?? $row['kondisi'],
            'harga'       => (int) $row['harga'],
            'lokasi'      => $row['lokasi'],
            'provinsi'    => $row['provinsi'] ?? '',
            'kota'        => $row['kota'] ?? '',
            'toko'        => $row['toko'],
            'rating_toko' => (float) $row['rating_toko'],
            'ulasan_toko' => (int) $row['ulasan_toko'],
            'berat'       => (int) $row['berat_gram'],
            'bisa_nego'   => (bool) $row['bisa_nego'],
            'metode'      => self::LABEL_METODE[$row['metode']] ?? $row['metode'],
            'status'      => $row['status'] ?? 'aktif',
            'tanggal'     => substr((string) $row['created_at'], 0, 10),
            'foto'        => count($fotoList),
            'foto_list'   => $fotoList,
            'foto_utama'  => $fotoList[0] ?? null,
            'deskripsi'   => $row['deskripsi'],
        ];
    }

    public function getPendingValidation(): array
    {
        $rows = $this->db()->fetchAll(
            "SELECT p.*, k.nama AS kategori, t.nama_toko, u.nama AS penjual
             FROM produk p
             INNER JOIN kategori k ON k.id_kategori = p.kategori_id
             INNER JOIN toko t     ON t.id_toko = p.toko_id
             INNER JOIN users u    ON u.id_user = p.user_id
             WHERE p.status = 'menunggu'
             ORDER BY p.created_at ASC"
        );

        $fotoMap = [];
        if ($rows) {
            $ids  = array_map(fn($r) => (int) $r['id_produk'], $rows);
            $ph   = implode(',', array_fill(0, count($ids), '?'));
            $fts  = $this->db()->fetchAll(
                "SELECT produk_id, path FROM produk_foto WHERE produk_id IN ({$ph}) ORDER BY urutan ASC, id_produk_foto ASC",
                $ids
            );
            foreach ($fts as $ft) {
                $fotoMap[(int) $ft['produk_id']][] = $ft['path'];
            }
        }

        return ['produk' => $rows, 'fotoMap' => $fotoMap];
    }

    public function findBasic(int $idProduk): ?array
    {
        return $this->db()->fetch(
            'SELECT id_produk, user_id, judul, harga, bisa_nego, status FROM produk WHERE id_produk = ? LIMIT 1',
            [$idProduk]
        );
    }

    public function findForChat(int $idProduk): ?array
    {
        return $this->db()->fetch(
            "SELECT p.id_produk, p.user_id, p.judul, p.harga, p.bisa_nego, p.status,
                    (SELECT pf.path FROM produk_foto pf WHERE pf.produk_id = p.id_produk ORDER BY pf.urutan ASC, pf.id_produk_foto ASC LIMIT 1) AS foto
             FROM produk p
             WHERE p.id_produk = ? LIMIT 1",
            [$idProduk]
        );
    }

    public function approve(int $idProduk, int $adminId): void
    {
        $pdo = $this->db()->getConnection();
        $pdo->prepare(
            "UPDATE produk SET status = 'aktif', alasan_tolak = NULL, divalidasi_oleh = ?, divalidasi_at = NOW() WHERE id_produk = ?"
        )->execute([$adminId, $idProduk]);
    }

    public function reject(int $idProduk, string $alasan, int $adminId): void
    {
        $pdo = $this->db()->getConnection();
        $pdo->prepare(
            "UPDATE produk SET status = 'ditolak', alasan_tolak = ?, divalidasi_oleh = ?, divalidasi_at = NOW() WHERE id_produk = ?"
        )->execute([$alasan, $adminId, $idProduk]);
    }

    public function createListing(array $data, array $fotoPaths): int
    {
        $pdo = $this->db()->getConnection();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO produk
                    (toko_id, user_id, kategori_id, judul, ukuran, kondisi, harga, berat_gram,
                     lokasi, provinsi, kota, bisa_nego, metode, deskripsi, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'menunggu')"
            );
            $stmt->execute([
                $data['toko_id'],
                $data['user_id'],
                $data['kategori_id'],
                $data['judul'],
                $data['ukuran'],
                $data['kondisi'],
                $data['harga'],
                $data['berat_gram'],
                $data['lokasi'],
                $data['provinsi'],
                $data['kota'],
                $data['bisa_nego'],
                $data['metode'],
                $data['deskripsi'],
            ]);

            $produkId = (int) $pdo->lastInsertId();
            $insFoto  = $pdo->prepare('INSERT INTO produk_foto (produk_id, path, urutan) VALUES (?, ?, ?)');
            foreach ($fotoPaths as $idx => $path) {
                $insFoto->execute([$produkId, $path, $idx + 1]);
            }

            $pdo->commit();
            return $produkId;
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public function getByTokoId(int $tokoId): array
    {
        return $this->db()->fetchAll(
            "SELECT p.id_produk, p.judul, p.ukuran, p.kondisi, p.harga, p.status, k.nama AS kategori
             FROM produk p
             INNER JOIN kategori k ON k.id_kategori = p.kategori_id
             WHERE p.toko_id = ? AND p.status IN ('aktif', 'terjual', 'menunggu')
             ORDER BY p.created_at DESC",
            [$tokoId]
        );
    }

    public function getActiveByUser(int $userId, int $limit = 12): array
    {
        $pdo  = $this->db()->getConnection();
        $stmt = $pdo->prepare(
            "SELECT p.id_produk, p.judul, p.harga, p.bisa_nego, p.status,
                    (SELECT pf.path FROM produk_foto pf WHERE pf.produk_id = p.id_produk ORDER BY pf.urutan ASC, pf.id_produk_foto ASC LIMIT 1) AS foto
             FROM produk p
             WHERE p.user_id = ? AND p.status = 'aktif'
             ORDER BY p.created_at DESC
             LIMIT ?"
        );
        $stmt->bindValue(1, $userId, \PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findOwnedByUser(int $idProduk, int $userId): ?array
    {
        return $this->db()->fetch(
            "SELECT p.*, k.nama AS kategori_nama
             FROM produk p
             INNER JOIN kategori k ON k.id_kategori = p.kategori_id
             WHERE p.id_produk = ? AND p.user_id = ? AND p.status <> 'dihapus'
             LIMIT 1",
            [$idProduk, $userId]
        );
    }

    public function updateListing(int $idProduk, int $userId, array $data): bool
    {
        $affected = $this->db()->update(
            "UPDATE produk SET
                kategori_id = ?, judul = ?, ukuran = ?, kondisi = ?, harga = ?, berat_gram = ?,
                lokasi = ?, provinsi = ?, kota = ?, bisa_nego = ?, metode = ?, deskripsi = ?
             WHERE id_produk = ? AND user_id = ? AND status NOT IN ('terjual', 'dihapus')",
            [
                $data['kategori_id'],
                $data['judul'],
                $data['ukuran'],
                $data['kondisi'],
                $data['harga'],
                $data['berat_gram'],
                $data['lokasi'],
                $data['provinsi'],
                $data['kota'],
                $data['bisa_nego'],
                $data['metode'],
                $data['deskripsi'],
                $idProduk,
                $userId,
            ]
        );
        return $affected > 0;
    }

    public function softDeleteOwned(int $idProduk, int $userId): bool
    {
        $affected = $this->db()->update(
            "UPDATE produk SET status = 'dihapus'
             WHERE id_produk = ? AND user_id = ? AND status NOT IN ('terjual', 'dihapus')",
            [$idProduk, $userId]
        );
        return $affected > 0;
    }
}
