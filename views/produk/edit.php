<?php
$produk         = $produk ?? [];
$daftarKategori = $daftarKategori ?? [];
$daftarUkuran   = $daftarUkuran ?? [];

$error = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_error']);

$pageTitle = 'Edit Barang - Narahika Preloved Store';
require dirname(__DIR__) . '/partials/header.php';
?>

  <main>
    <div class="page-head">
      <div>
        <h1>Edit Barang Preloved</h1>
        <p>Perbarui informasi barang kamu. Perubahan akan langsung tersimpan.</p>
      </div>
      <a class="btn btn-outline" href="<?= e(url('profil/penjual')) ?>">Kembali ke Toko</a>
    </div>

    <?php if ($error !== ''): ?><p class="pesan pesan-error"><?= e($error) ?></p><?php endif; ?>

    <form action="<?= e(url('produk/edit', ['id' => (int) $produk['id_produk']])) ?>" method="POST" class="stack">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= (int) $produk['id_produk'] ?>" />

      <section class="panel">
        <h3>Informasi Barang</h3>
        <div class="grid-2">
          <div class="form-group" style="grid-column:1 / -1;">
            <label for="judul">Judul Barang</label>
            <input type="text" id="judul" name="judul" value="<?= e($produk['judul'] ?? '') ?>" maxlength="150" required />
          </div>

          <div class="form-group">
            <label for="kategori">Kategori</label>
            <select id="kategori" name="kategori" required>
              <option value="">-- Pilih Kategori --</option>
              <?php foreach ($daftarKategori as $kat): ?>
                <option value="<?= e($kat) ?>" <?= ($produk['kategori_nama'] ?? '') === $kat ? 'selected' : '' ?>><?= e($kat) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <?php
            $curKategori    = (string) ($produk['kategori_nama'] ?? '');
            $curUkuran      = (string) ($produk['ukuran'] ?? '');
            $ukuranMapJson  = $ukuranMap ?? [];
            $opsiAwalUkuran = ($curKategori !== '' && isset($ukuranMapJson[$curKategori])) ? $ukuranMapJson[$curKategori] : $daftarUkuran;
            $isCustomUkuran = $curUkuran !== '' && !in_array($curUkuran, $opsiAwalUkuran, true);
          ?>
          <div class="form-group">
            <label for="ukuran">Ukuran / Varian</label>
            <select id="ukuran" name="ukuran" required>
              <option value="">-- Pilih Ukuran / Varian --</option>
              <?php foreach ($opsiAwalUkuran as $uk): ?>
                <option value="<?= e($uk) ?>" <?= $curUkuran === $uk ? 'selected' : '' ?>><?= e($uk) ?></option>
              <?php endforeach; ?>
              <option value="__custom__" <?= $isCustomUkuran ? 'selected' : '' ?>>Lainnya (Tulis Manual)</option>
            </select>
            <div id="ukuran-custom-wrap" style="margin-top:8px;display:<?= $isCustomUkuran ? 'block' : 'none' ?>;">
              <input type="text" id="ukuran_custom" name="ukuran_custom" maxlength="20" value="<?= e($isCustomUkuran ? $curUkuran : '') ?>" placeholder="Contoh: 42, 256GB, 30x20 cm, atau -" <?= $isCustomUkuran ? 'required' : '' ?> />
              <small>Maksimal 20 karakter (untuk sepatu, celana, HP, tas, aksesoris, dll.).</small>
            </div>
          </div>
          <script>
            document.addEventListener('DOMContentLoaded', function () {
              if (window.initUkuranByKategori) {
                window.initUkuranByKategori(<?= json_encode($ukuranMapJson, JSON_UNESCAPED_UNICODE) ?>, <?= json_encode(array_values($daftarUkuran), JSON_UNESCAPED_UNICODE) ?>);
              }
            });
          </script>

          <div class="form-group">
            <label for="berat">Berat (gram)</label>
            <input type="number" id="berat" name="berat" value="<?= e($produk['berat_gram'] ?? '') ?>" min="1" max="50000" required />
          </div>

          <div class="form-group">
            <label>Kondisi Barang</label>
            <div class="row-actions" style="flex-wrap:wrap;gap:14px;padding-top:6px;">
              <?php $kondisi = $produk['kondisi'] ?? ''; ?>
              <label class="mb-0" style="display:flex;align-items:center;gap:6px;font-weight:500;">
                <input type="radio" name="kondisi" value="like_new" <?= $kondisi === 'like_new' ? 'checked' : '' ?> required /> Like New
              </label>
              <label class="mb-0" style="display:flex;align-items:center;gap:6px;font-weight:500;">
                <input type="radio" name="kondisi" value="bekas_baik" <?= $kondisi === 'bekas_baik' ? 'checked' : '' ?> /> Good Condition
              </label>
              <label class="mb-0" style="display:flex;align-items:center;gap:6px;font-weight:500;">
                <input type="radio" name="kondisi" value="ada_minus" <?= $kondisi === 'ada_minus' ? 'checked' : '' ?> /> Minus
              </label>
            </div>
          </div>

          <div class="form-group" style="grid-column:1 / -1;">
            <label for="deskripsi">Deskripsi Barang</label>
            <textarea id="deskripsi" name="deskripsi" rows="4" maxlength="2000" required><?= e($produk['deskripsi'] ?? '') ?></textarea>
          </div>
        </div>
      </section>

      <section class="panel">
        <h3>Harga &amp; Pengiriman</h3>
        <div class="grid-2">
          <div class="form-group">
            <label for="harga">Harga (Rp)</label>
            <input type="number" id="harga" name="harga" value="<?= e($produk['harga'] ?? '') ?>" min="1000" step="1000" required />
            <label style="display:flex;align-items:center;gap:8px;margin-top:8px;font-weight:500;">
              <input type="checkbox" name="bisa_nego" value="1" <?= !empty($produk['bisa_nego']) ? 'checked' : '' ?> /> Bisa Nego
            </label>
          </div>

          <div class="form-group">
            <?php
            $provProd = (string) ($produk['provinsi'] ?? '');
            $kotaProd = (string) ($produk['kota'] ?? '');
            ?>
            <label for="produk_provinsi">Provinsi Barang</label>
            <select id="produk_provinsi" name="provinsi" required>
              <option value="">-- Pilih Provinsi --</option>
              <?php foreach (daftarProvinsi() as $prov): ?>
                <option value="<?= e($prov) ?>" <?= $provProd === $prov ? 'selected' : '' ?>><?= e($prov) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label for="produk_kota">Kota / Kabupaten Barang</label>
            <select id="produk_kota" name="kota" data-current="<?= e($kotaProd) ?>" required>
              <option value=""><?= $kotaProd !== '' ? e($kotaProd) : '-- Pilih Kota / Kabupaten --' ?></option>
              <?php if ($kotaProd !== ''): ?>
                <option value="<?= e($kotaProd) ?>" selected><?= e($kotaProd) ?></option>
              <?php endif; ?>
            </select>
          </div>

          <div class="form-group" style="grid-column:1 / -1;">
            <label>Metode Penyerahan</label>
            <div class="row-actions" style="flex-wrap:wrap;gap:14px;padding-top:4px;">
              <?php $metode = $produk['metode'] ?? ''; ?>
              <label class="mb-0" style="display:flex;align-items:center;gap:6px;font-weight:500;">
                <input type="radio" name="metode" value="kirim" <?= $metode === 'kirim' ? 'checked' : '' ?> required /> Kirim Paket
              </label>
              <label class="mb-0" style="display:flex;align-items:center;gap:6px;font-weight:500;">
                <input type="radio" name="metode" value="cod" <?= $metode === 'cod' ? 'checked' : '' ?> /> COD
              </label>
              <label class="mb-0" style="display:flex;align-items:center;gap:6px;font-weight:500;">
                <input type="radio" name="metode" value="keduanya" <?= $metode === 'keduanya' ? 'checked' : '' ?> /> Kirim &amp; COD
              </label>
            </div>
          </div>
        </div>
      </section>

      <div class="row-actions">
        <button type="submit" class="btn-lg">Simpan Perubahan</button>
        <a class="btn btn-outline btn-lg" href="<?= e(url('profil/penjual')) ?>">Batal</a>
      </div>
    </form>
  </main>

  <script src="<?= e(url('assets/js/wilayah.js')) ?>?v=3"></script>
  <script>
    initWilayahDropdowns({ provId: 'produk_provinsi', kotaId: 'produk_kota', kecId: false, kelId: false });
  </script>

<?php require dirname(__DIR__) . '/partials/footer.php'; ?>
