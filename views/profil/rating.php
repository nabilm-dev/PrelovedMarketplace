<?php
$sudahLogin     = isset($_SESSION['user_id']);
$role           = $_SESSION['role'] ?? 'buyer';
$adalahPenjual  = $sudahLogin && $role === 'seller';
$userId         = (int) ($_SESSION['user_id'] ?? 0);
$pesananSelesai = $pesananSelesai ?? [];
$ratingTerkirim = $ratingTerkirim ?? [];

$kodeTerpilih = $_GET['kode'] ?? '';
if (!array_key_exists($kodeTerpilih, $pesananSelesai)) {
    $kodeTerpilih = '';
}

$error  = $_SESSION['flash_error'] ?? '';
$sukses = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_error'], $_SESSION['flash_success']);

$pageTitle = 'Beri Rating - Narahika Preloved Store';
require dirname(__DIR__) . '/partials/header.php';
?>

  <main>
    <div class="page-head">
      <div>
        <h1>Beri Rating &amp; Ulasan</h1>
        <p>Penilaianmu membantu pembeli lain dan membuat penjual terpercaya makin dikenal.</p>
      </div>
      <div class="row-actions">
        <a class="btn btn-outline btn-sm" href="<?= e(url('profil/riwayat', ['peran' => 'pembeli'])) ?>">Riwayat Pembelian</a>
        <a class="btn btn-outline btn-sm" href="<?= e(url('profil/' . ($adalahPenjual ? 'penjual' : 'pembeli'))) ?>">Kembali ke Profil</a>
      </div>
    </div>

    <?php if ($error !== ''): ?><p class="pesan pesan-error"><?= e($error) ?></p><?php endif; ?>
    <?php if ($sukses !== ''): ?><p class="pesan pesan-sukses"><?= e($sukses) ?></p><?php endif; ?>

    <?php if (!$sudahLogin): ?>
      <section class="kosong">
        <h3>Masuk Dulu, Yuk</h3>
        <p>Kamu harus masuk untuk memberi rating pada pesanan.</p>
        <a class="btn btn-primary" href="<?= e(url('login')) ?>">Masuk / Daftar</a>
      </section>
    <?php else: ?>
      <?php if (count($pesananSelesai) === 0): ?>
        <section class="panel-soft">
          <p class="mb-0"><em>Tidak ada pesanan selesai yang menunggu ulasan saat ini.</em></p>
        </section>
      <?php else: ?>
        <form action="<?= e(url('profil/rating')) ?>" method="POST" enctype="multipart/form-data" class="panel stack">
          <?= csrf_field() ?>

          <div class="form-group mb-0">
            <label for="kode_pesanan">Pilih Pesanan Selesai</label>
            <select id="kode_pesanan" name="kode_pesanan" required>
              <option value="">-- Pilih Pesanan Selesai --</option>
              <?php foreach ($pesananSelesai as $kode => $keterangan): ?>
                <option value="<?= e($kode) ?>" <?= $kodeTerpilih === $kode ? 'selected' : '' ?>>
                  <?= e($kode) ?> &ndash; <?= e($keterangan) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group mb-0">
            <label>Rating Keseluruhan</label>
            <div class="stack" style="gap:8px;">
              <?php for ($bintang = 5; $bintang >= 1; $bintang--): ?>
                <label class="method-card" for="bintang_<?= $bintang ?>" style="margin:0;">
                  <input type="radio" id="bintang_<?= $bintang ?>" name="bintang" value="<?= $bintang ?>" <?= $bintang === 5 ? 'required' : '' ?> />
                  <span class="kartu-rating"><?= str_repeat('&#9733;', $bintang) ?><?= str_repeat('&#9734;', 5 - $bintang) ?></span>
                  <small>(<?= $bintang ?>/5)</small>
                </label>
              <?php endfor; ?>
            </div>
          </div>

          <div class="form-group mb-0">
            <label for="ulasan">Ulasan Tertulis</label>
            <textarea id="ulasan" name="ulasan" rows="4" minlength="10" maxlength="1000" placeholder="Contoh: Barang sesuai deskripsi, wangi, dan dikirim cepat." required></textarea>
            <small>Minimal 10 karakter, maksimal 1000 karakter.</small>
          </div>

          <div class="form-group mb-0">
            <label for="foto_ulasan">Tambah Foto (opsional)</label>
            <input type="file" id="foto_ulasan" name="foto_ulasan[]" accept="image/jpeg, image/png, image/webp" />
          </div>

          <div class="row-actions">
            <button type="submit" class="btn-lg">Kirim Rating</button>
            <a class="btn btn-outline btn-lg" href="<?= e(url('profil/riwayat', ['peran' => 'pembeli'])) ?>">Batal</a>
          </div>
        </form>
      <?php endif; ?>

      <section class="panel mt-20">
        <h3>Rating yang Sudah Saya Kirim</h3>
        <?php if (count($ratingTerkirim) === 0): ?>
          <p class="mb-0 text-muted"><em>Belum ada rating yang kamu kirim.</em></p>
        <?php else: ?>
          <div class="table-wrap">
            <table>
              <thead>
                <tr><th>Tanggal</th><th>Produk</th><th>Toko</th><th>Rating</th><th>Ulasan</th></tr>
              </thead>
              <tbody>
                <?php foreach ($ratingTerkirim as $rating): ?>
                  <tr>
                    <td><?= e(date('d M Y', strtotime($rating['created_at']))) ?></td>
                    <td><strong><?= e($rating['produk']) ?></strong></td>
                    <td><?= e($rating['toko']) ?></td>
                    <td><span class="kartu-rating"><?= str_repeat('&#9733;', (int) $rating['rating']) ?><?= str_repeat('&#9734;', 5 - (int) $rating['rating']) ?></span></td>
                    <td><?= e($rating['komentar'] ?? '') ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </section>
    <?php endif; ?>
  </main>

<?php require dirname(__DIR__) . '/partials/footer.php'; ?>
