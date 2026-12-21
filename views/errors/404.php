<?php
$pageTitle = '404 - Halaman Tidak Ditemukan | Narahika Preloved Store';
require dirname(__DIR__) . '/partials/header.php';
?>

  <main>
    <section class="kosong" style="margin-top:24px;">
      <span class="badge badge-brand" style="margin-bottom:10px;">404</span>
      <h1>Halaman Tidak Ditemukan</h1>
      <p>Alamat halaman yang kamu buka tidak tersedia atau sudah dipindahkan.</p>
      <div class="row-actions" style="justify-content:center;margin-top:16px;">
        <a class="btn btn-primary" href="<?= e(url('/')) ?>">Kembali ke Beranda</a>
        <a class="btn btn-outline" href="<?= e(url('toko')) ?>">Cari Toko</a>
      </div>
    </section>
  </main>

<?php require dirname(__DIR__) . '/partials/footer.php'; ?>
