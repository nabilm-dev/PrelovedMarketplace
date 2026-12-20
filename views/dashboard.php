<?php

$sudahLogin    = isset($_SESSION['user_id']);
$role          = $_SESSION['role'] ?? 'buyer';
$adalahPenjual = $sudahLogin && $role === 'seller';
$adalahAdmin   = $sudahLogin && $role === 'admin';
$labelRole     = $adalahAdmin ? 'Admin Web' : ($adalahPenjual ? 'Penjual' : 'Pembeli');
$nama          = e($_SESSION['nama'] ?? '');

if ($adalahAdmin) {
    $aksi = [url('admin'), 'Panel Admin', 'Buka Panel Admin'];
} elseif ($adalahPenjual) {
    $aksi = [url('produk/posting'), 'Jual Barang', '+ Posting Barang'];
} elseif ($sudahLogin) {
    $aksi = [url('profil/pembeli'), 'Profil Saya', 'Lihat Profil'];
} else {
    $aksi = [url('login'), null, 'Masuk / Daftar'];
}

$notifikasi = $sudahLogin ? ambil_notifikasi_terbaru((int) $_SESSION['user_id']) : [];

$error  = $_SESSION['flash_error'] ?? '';
$sukses = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_error'], $_SESSION['flash_success']);

$pageTitle = 'Dashboard - Narahika Preloved Store';
require __DIR__ . '/partials/header.php';
?>

  <main>
    <div class="page-head">
      <div>
        <h1><?= $sudahLogin ? 'Halo, ' . $nama : 'Dashboard Narahika' ?></h1>
        <p>
          <?php if ($sudahLogin): ?>
            Masuk sebagai <span class="badge badge-brand"><?= e($labelRole) ?></span> &middot; Kelola aktivitas belanja &amp; tokomu di sini.
          <?php else: ?>
            Selamat datang di Narahika Preloved Store.
          <?php endif; ?>
        </p>
      </div>
      <div class="row-actions">
        <a class="btn btn-primary" href="<?= e($aksi[0]) ?>"><?= e($aksi[2]) ?></a>
        <?php if ($adalahPenjual): ?>
          <a class="btn btn-outline" href="<?= e(url('seller/saldo')) ?>">Saldo &amp; Penarikan</a>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($error !== ''): ?><p class="pesan pesan-error"><?= e($error) ?></p><?php endif; ?>
    <?php if ($sukses !== ''): ?><p class="pesan pesan-sukses"><?= e($sukses) ?></p><?php endif; ?>

    <div class="grid-3">
      <a class="panel" href="<?= e(url('/')) ?>" style="text-decoration:none;">
        <h3>Jelajahi Katalog</h3>
        <p class="mb-0">Temukan barang preloved terkurasi dari berbagai kategori.</p>
      </a>

      <a class="panel" href="<?= e(url('keranjang')) ?>" style="text-decoration:none;">
        <h3>Keranjang Belanja</h3>
        <p class="mb-0">Cek item yang siap kamu checkout dan pilih kurir pengiriman.</p>
      </a>

      <?php if ($sudahLogin): ?>
        <a class="panel" href="<?= e(url('profil/riwayat')) ?>" style="text-decoration:none;">
          <h3>Riwayat Pesanan</h3>
          <p class="mb-0">Pantau status pengiriman dan konfirmasi penerimaan barang.</p>
        </a>
      <?php else: ?>
        <a class="panel" href="<?= e(url('login')) ?>" style="text-decoration:none;">
          <h3>Masuk ke Akun</h3>
          <p class="mb-0">Login untuk menyimpan wishlist, chat penjual, dan melacak pesanan.</p>
        </a>
      <?php endif; ?>
    </div>

    <?php if ($sudahLogin): ?>
      <section class="panel mt-20">
        <div class="page-head" style="margin-bottom:14px;">
          <div>
            <h3>Notifikasi Terbaru</h3>
            <p><small>Pembaruan pesanan, verifikasi produk, dan aktivitas akun.</small></p>
          </div>
          <a class="btn btn-outline btn-sm" href="<?= e(url('chat')) ?>">Buka Chat</a>
        </div>

        <?php if (!$notifikasi): ?>
          <div class="kosong" style="padding:28px;">
            <p class="mb-0">Belum ada notifikasi baru.</p>
          </div>
        <?php else: ?>
          <div class="notif-list">
            <?php foreach ($notifikasi as $n): ?>
              <div class="notif-item">
                <div>
                  <strong><?= e($n['judul']) ?></strong>
                  <p class="mb-0" style="font-size:13.5px;"><?= e($n['pesan']) ?></p>
                  <small><?= e(date('d M Y H:i', strtotime($n['created_at']))) ?></small>
                </div>
                <?php if (!empty($n['link'])): ?>
                  <a class="btn btn-outline btn-sm" href="<?= e(url($n['link'])) ?>">Lihat</a>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>
    <?php endif; ?>
  </main>

<?php require __DIR__ . '/partials/footer.php'; ?>
