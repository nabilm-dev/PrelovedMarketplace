<?php

namespace App\Models;

use App\Core\BaseModel;

// OOP/PBO - Inheritance: mewarisi koneksi database & helper db() dari BaseModel
class Produk extends BaseModel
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
     * Ambil katalog produk aktif dengan filter, pengurutan, dan pagination langsung di SQL.
     */
    public function paginateCatalog(array $filter, string $urutan, int $halaman, int $perHalaman = 10): array
    {
        $where  = ["p.status = 'aktif'"];
        $params = [];

        $q = trim((string) ($filter['q'] ?? ''));
        if ($q !== '') {
            $like     = '%' . $q . '%';
            $where[]  = '(p.judul LIKE ? OR p.deskripsi LIKE ? OR t.nama_toko LIKE ? OR p.lokasi LIKE ?)';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $kategori = (string) ($filter['kategori'] ?? '');
        if ($kategori !== '') {
            $where[]  = 'k.nama = ?';
            $params[] = $kategori;
        }

        $kondisi = trim((string) ($filter['kondisi'] ?? ''));
        if ($kondisi !== '') {
            $kodeKondisi = array_key_exists($kondisi, self::LABEL_KONDISI)
                ? $kondisi
                : (array_search($kondisi, self::LABEL_KONDISI, true) ?: '');
            if ($kodeKondisi !== '') {
                $where[]  = 'p.kondisi = ?';
                $params[] = $kodeKondisi;
            }
        }

        $hargaMin = (int) ($filter['harga_min'] ?? 0);
        if ($hargaMin > 0) {
            $where[]  = 'p.harga >= ?';
            $params[] = $hargaMin;
        }

        $hargaMax = (int) ($filter['harga_max'] ?? 0);
        if ($hargaMax > 0) {
            $where[]  = 'p.harga <= ?';
            $params[] = $hargaMax;
        }

        $whereSql = implode(' AND ', $where);
        $baseFrom = "FROM produk p
                     INNER JOIN kategori k ON k.id_kategori = p.kategori_id
                     INNER JOIN toko t     ON t.id_toko = p.toko_id
                     WHERE {$whereSql}";

        $totalRow     = $this->db()->fetch("SELECT COUNT(*) AS total {$baseFrom}", $params);
        $total        = (int) ($totalRow['total'] ?? 0);
        $totalHalaman = max(1, (int) ceil($total / $perHalaman));
        $halaman      = min(max(1, $halaman), $totalHalaman);
        $offset       = ($halaman - 1) * $perHalaman;

        $orderBy = match ($urutan) {
            'termurah' => 'p.harga ASC, p.created_at DESC',
            'termahal' => 'p.harga DESC, p.created_at DESC',
            'rating'   => 't.rating DESC, p.created_at DESC',
            'nama'     => 'p.judul ASC, p.created_at DESC',
            default    => 'p.created_at DESC',
        };

        $pdo  = $this->db()->getConnection();
        $stmt = $pdo->prepare(
            "SELECT p.*,
                    k.nama          AS kategori,
                    t.nama_toko     AS toko,
                    t.rating        AS rating_toko,
                    t.jumlah_ulasan AS ulasan_toko
             {$baseFrom}
             ORDER BY {$orderBy}
             LIMIT ? OFFSET ?"
        );
        foreach ($params as $idx => $val) {
            $stmt->bindValue($idx + 1, $val);
        }
        $stmt->bindValue(count($params) + 1, $perHalaman, \PDO::PARAM_INT);
        $stmt->bindValue(count($params) + 2, $offset, \PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items'        => $this->attachPhotos($stmt->fetchAll()),
            'total'        => $total,
            'totalHalaman' => $totalHalaman,
            'halaman'      => $halaman,
        ];
    }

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

    public function findForDetail(int $id, int $viewerId = 0, bool $isAdmin = false): ?array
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
             WHERE p.id_produk = ? AND p.status <> 'dihapus'
             LIMIT 1",
            [$id]
        );

        if (!$row) {
            return null;
        }

        $status = (string) ($row['status'] ?? '');
        $isOwner = $viewerId > 0 && (int) $row['user_id'] === $viewerId;
        if (!in_array($status, ['aktif', 'terjual'], true) && !$isOwner && !$isAdmin) {
            return null;
        }

        return $this->attachPhotos([$row])[0] ?? null;
    }

    /**
     * Kembalikan hanya ID produk yang masih berstatus 'aktif' dari daftar ID yang diberikan.
     */
    public function filterActiveIds(array $ids): array
    {
        $cleanIds = array_values(array_unique(array_filter(
            array_map('intval', $ids),
            fn(int $id): bool => $id > 0
        )));
        if (!$cleanIds) {
            return [];
        }

        $ph   = implode(',', array_fill(0, count($cleanIds), '?'));
        $rows = $this->db()->fetchAll(
            "SELECT id_produk FROM produk WHERE id_produk IN ({$ph}) AND status = 'aktif'",
            $cleanIds
        );
        return array_map(fn($r) => (int) $r['id_produk'], $rows);
    }

    public function findByIds(array $ids): array
    {
        $cleanIds = array_values(array_unique(array_filter(
            array_map('intval', $ids),
            fn(int $id): bool => $id > 0
        )));
        if (!$cleanIds) {
            return [];
        }

        $ph   = implode(',', array_fill(0, count($cleanIds), '?'));
        $rows = $this->db()->fetchAll(
            "SELECT p.*,
                    k.nama          AS kategori,
                    t.nama_toko     AS toko,
                    t.rating        AS rating_toko,
                    t.jumlah_ulasan AS ulasan_toko
             FROM produk p
             INNER JOIN kategori k ON k.id_kategori = p.kategori_id
             INNER JOIN toko t     ON t.id_toko = p.toko_id
             WHERE p.id_produk IN ({$ph}) AND p.status = 'aktif'",
            $cleanIds
        );
        return $this->attachPhotos($rows);
    }

    public function getActiveByTokoId(int $tokoId): array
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
             WHERE p.toko_id = ? AND p.status = 'aktif'
             ORDER BY p.created_at DESC",
            [$tokoId]
        );
        return $this->attachPhotos($rows);
    }

    public function getRelatedByToko(int $tokoId, int $excludeProdukId, int $limit = 3): array
    {
        $pdo  = $this->db()->getConnection();
        $stmt = $pdo->prepare(
            "SELECT p.*,
                    k.nama          AS kategori,
                    t.nama_toko     AS toko,
                    t.rating        AS rating_toko,
                    t.jumlah_ulasan AS ulasan_toko
             FROM produk p
             INNER JOIN kategori k ON k.id_kategori = p.kategori_id
             INNER JOIN toko t     ON t.id_toko = p.toko_id
             WHERE p.toko_id = ? AND p.id_produk <> ? AND p.status = 'aktif'
             ORDER BY p.created_at DESC
             LIMIT ?"
        );
        $stmt->bindValue(1, $tokoId, \PDO::PARAM_INT);
        $stmt->bindValue(2, $excludeProdukId, \PDO::PARAM_INT);
        $stmt->bindValue(3, $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $this->attachPhotos($stmt->fetchAll());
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
        return ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'All Size', 'Tidak Ada (-)'];
    }

    public function ukuranMap(): array
    {
        $baju = ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'All Size'];
        return [
            'Atasan'    => $baju,
            'Dress'     => $baju,
            'Outerwear' => $baju,
            'Bawahan'   => ['27', '28', '29', '30', '31', '32', '33', '34', '36', 'XS', 'S', 'M', 'L', 'XL', 'XXL', 'All Size'],
            'Sepatu'    => ['36', '37', '38', '39', '40', '41', '42', '43', '44', '45'],
            'Tas'       => ['Mini', 'Small', 'Medium', 'Large', 'All Size'],
            'Aksesoris' => ['All Size', 'Tidak Ada (-)'],
            'Lainnya'   => ['All Size', 'Tidak Ada (-)', 'XS', 'S', 'M', 'L', 'XL', 'XXL'],
        ];
    }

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

        $pivot = $items[intdiv($n, 2)];
        $left  = [];
        $equal = [];
        $right = [];

        foreach ($items as $item) {
            $cmp = $this->compareProduk($item, $pivot, $urutan);
            if ($cmp < 0) {
                $left[] = $item;
            } elseif ($cmp > 0) {
                $right[] = $item;
            } else {
                $equal[] = $item;
            }
        }

        return array_merge(
            $this->quickSort($left, $urutan),
            $equal,
            $this->quickSort($right, $urutan)
        );
    }

    private function compareProduk(array $a, array $b, string $urutan): int
    {
        $waktuA = (string) ($a['created_at'] ?? $a['tanggal'] ?? '');
        $waktuB = (string) ($b['created_at'] ?? $b['tanggal'] ?? '');

        $cmp = match ($urutan) {
            'termurah' => $a['harga'] <=> $b['harga'],
            'termahal' => $b['harga'] <=> $a['harga'],
            'rating'   => $b['rating_toko'] <=> $a['rating_toko'],
            'nama'     => strcasecmp((string) $a['judul'], (string) $b['judul']),
            default    => strcmp($waktuB, $waktuA),
        };

        if ($cmp !== 0) {
            return $cmp;
        }

        // Pemecah seri deterministik agar urutan konsisten untuk kunci yang sama
        $cmpWaktu = strcmp($waktuB, $waktuA);
        if ($cmpWaktu !== 0) {
            return $cmpWaktu;
        }

        return ((int) ($b['id'] ?? 0)) <=> ((int) ($a['id'] ?? 0));
    }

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
            'created_at'  => (string) $row['created_at'],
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

    public function hasRecentDuplicate(int $tokoId, string $judul, int $harga): bool
    {
        $row = $this->db()->fetch(
            "SELECT id_produk FROM produk
             WHERE toko_id = ? AND judul = ? AND harga = ? AND status = 'menunggu'
               AND created_at >= (NOW() - INTERVAL 30 SECOND)
             LIMIT 1",
            [$tokoId, $judul, $harga]
        );
        return $row !== null;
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
            "SELECT p.id_produk, p.judul, p.ukuran, p.kondisi, p.harga, p.status, p.alasan_tolak, k.nama AS kategori,
                    (SELECT pf.path FROM produk_foto pf WHERE pf.produk_id = p.id_produk ORDER BY pf.urutan ASC, pf.id_produk_foto ASC LIMIT 1) AS foto_utama
             FROM produk p
             INNER JOIN kategori k ON k.id_kategori = p.kategori_id
             WHERE p.toko_id = ? AND p.status IN ('aktif', 'terjual', 'menunggu', 'ditolak')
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
                lokasi = ?, provinsi = ?, kota = ?, bisa_nego = ?, metode = ?, deskripsi = ?,
                alasan_tolak = CASE WHEN status = 'ditolak' THEN NULL ELSE alasan_tolak END,
                status = CASE WHEN status = 'ditolak' THEN 'menunggu' ELSE status END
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
