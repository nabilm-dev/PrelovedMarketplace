<?php
$pageTitle = 'Cari Toko - Narahika Preloved Store';
require dirname(__DIR__) . '/partials/header.php';
?>

  <main>
    <div class="kepala-hasil" style="margin-top: 20px;">
      <div>
        <h2>Direktori &amp; Pencarian Toko</h2>
        <p>
          <strong><?= count($tokoList) ?></strong> toko terverifikasi ditemukan
          <?php if ($qToko !== ''): ?>untuk &ldquo;<?= e($qToko) ?>&rdquo;<?php endif; ?>
          &middot; <small class="text-muted"><?= e(number_format((float) $durasiMs, 3)) ?> ms</small>
        </p>
      </div>
      <a class="tombol-sekunder" href="<?= e(url('/')) ?>">&larr; Kembali ke Katalog</a>
    </div>

    <form action="<?= e(url('toko')) ?>" method="GET" class="cari-toko-bar">
      <input type="search" name="q" value="<?= e($qToko) ?>"
        placeholder="Cari nama toko, kota, atau provinsi..." maxlength="100" aria-label="Cari toko" />
      <button type="submit" class="tombol-utama">Cari Toko</button>
      <?php if ($qToko !== ''): ?>
        <a class="tombol-sekunder" href="<?= e(url('toko')) ?>">Reset</a>
      <?php endif; ?>
    </form>

    <?php if (empty($tokoList)): ?>
      <section class="kosong">
        <h3>Toko tidak ditemukan</h3>
        <p>Coba kata kunci nama toko atau kota lain, atau lihat seluruh toko terverifikasi.</p>
        <a class="tombol-utama" href="<?= e(url('toko')) ?>">Tampilkan Semua Toko</a>
      </section>
    <?php else: ?>
      <section class="grid-toko">
        <?php foreach ($tokoList as $t): ?>
          <?php
            $inisial = strtoupper(substr((string) ($t['nama_toko'] ?? 'T'), 0, 1));
            $lokasi  = trim(($t['kota'] ?? '') . ($t['provinsi'] ? ', ' . $t['provinsi'] : ''));
            $rating  = number_format((float) ($t['rating'] ?? 0), 1);
          ?>
          <article class="kartu-toko">
            <div class="kartu-toko-atas">
              <?php if (!empty($t['logo'])): ?>
                <img class="toko-avatar-img" src="<?= e(upload_url($t['logo'])) ?>" alt="<?= e($t['nama_toko']) ?>" />
              <?php else: ?>
                <div class="toko-avatar-inisial"><?= e($inisial) ?></div>
              <?php endif; ?>
              <div class="toko-meta">
                <h3><?= e($t['nama_toko']) ?></h3>
                <p class="toko-lokasi"><?= e($lokasi !== '' ? $lokasi : 'Indonesia') ?></p>
                <p class="toko-rating">
                  &#9733; <?= e($rating) ?> (<?= (int) ($t['jumlah_ulasan'] ?? 0) ?> ulasan)
                  &middot; <strong><?= (int) ($t['jumlah_produk'] ?? 0) ?></strong> produk aktif
                </p>
              </div>
            </div>

            <?php if (!empty($t['deskripsi'])): ?>
              <p class="toko-deskripsi"><?= e(mb_strimwidth((string) $t['deskripsi'], 0, 110, '...')) ?></p>
            <?php endif; ?>

            <div class="kartu-toko-aksi">
              <a class="tombol-utama" href="<?= e(url('/?q=' . urlencode((string) $t['nama_toko']))) ?>">
                Lihat Produk Toko &rarr;
              </a>
            </div>
          </article>
        <?php endforeach; ?>
      </section>
    <?php endif; ?>
  </main>

<?php require dirname(__DIR__) . '/partials/footer.php'; ?>
