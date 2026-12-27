<?php

namespace App\Models;

use App\Core\BaseModel;

// OOP/PBO - Inheritance: mewarisi koneksi database ($this->db) dari BaseModel
class Kategori extends BaseModel
{
    public function all(): array
    {
        return $this->db->query(
            'SELECT id_kategori, nama, slug, urutan, aktif FROM kategori ORDER BY urutan ASC, id_kategori ASC'
        )->fetchAll();
    }

    public function create(string $nama): void
    {
        $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($nama)), '-');
        if ($slug === '') {
            $slug = 'kategori-' . time();
        }

        $maxUrutan = (int) ($this->db->query('SELECT COALESCE(MAX(urutan), 0) FROM kategori')->fetchColumn() ?: 0);

        $stmt = $this->db->prepare(
            'INSERT INTO kategori (nama, slug, urutan, aktif) VALUES (?, ?, ?, 1)'
        );
        $stmt->execute([$nama, $slug, $maxUrutan + 1]);
    }

    public function delete(int $idKategori): bool
    {
        $cek = $this->db->prepare('SELECT COUNT(*) FROM produk WHERE kategori_id = ?');
        $cek->execute([$idKategori]);
        if ((int) $cek->fetchColumn() > 0) {
            return false;
        }

        $del = $this->db->prepare('DELETE FROM kategori WHERE id_kategori = ?');
        $del->execute([$idKategori]);
        return $del->rowCount() > 0;
    }
}
