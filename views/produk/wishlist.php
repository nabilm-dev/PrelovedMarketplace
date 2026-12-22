<?php
$sudahLogin    = isset($_SESSION['user_id']);
$role          = $_SESSION['role'] ?? 'buyer';
$adalahPenjual = $sudahLogin && $role === 'seller';

if (!isset($produkWishlist)) {
    $semuaProduk    = $semuaProduk ?? daftarProduk();
    $idWishlist     = $_SESSION['wishlist'] ?? [];
    $produkWishlist = [];
    foreach ($idWishlist as $id) {
        $item = produkById($semuaProduk, (int) $id);
        if ($item !== null) {
            $produkWishlist[] = $item;
        }
    }
}
$totalHarga = 0;
foreach ($produkWishlist as $item) {
    $totalHarga += (int) $item['harga'];
}

$jumlahWishlist  = count($produkWishlist);
$jumlahKeranjang = (int) ($jumlahKeranjang ?? 0);

$pageTitle = 'Wishlist - Narahika Preloved Store';
require dirname(__DIR__) . '/partials/header.php';
?>

  <main>
    <div class="page-head">
      <div>
        <h1>Wishlist Saya (<?= $jumlahWishlist ?>)</h1>
        <p>Barang yang kamu simpan sebelum diputuskan untuk checkout.</p>
      </div>
      <?php if ($jumlahWishlist > 0): ?>
        <div class="badge badge-brand" style="padding:8px 14px;font-size:13.5px;">
          Estimasi total: <?= rupiah($totalHarga) ?>
        </div>
      <?php endif; ?>
    </div>

    <?php if ($jumlahWishlist === 0): ?>
      <section class="kosong">
        <h3>Wishlist Masih Kosong</h3>
        <p>Tekan ikon hati di katalog atau halaman produk untuk menyimpan barang favoritmu di sini.</p>
        <a class="btn btn-primary" href="<?= e(url('/')) ?>">Jelajahi Katalog</a>
      </section>
    <?php else: ?>
      <div class="grid-produk">
        <?php foreach ($produkWishlist as $produk): ?>
          <article class="kartu">
            <div class="kartu-foto">
              <a href="<?= e(url('produk/detail', ['id' => (int) $produk['id']])) ?>" style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;">
                <?php if (!empty($produk['foto_utama'])): ?>
                  <img src="<?= e(url($produk['foto_utama'])) ?>" alt="<?= e($produk['judul']) ?>" />
                <?php else: ?>
                  <span>Belum ada foto</span>
                <?php endif; ?>
              </a>
              <span class="kartu-kondisi"><?= e($produk['kondisi']) ?></span>
            </div>

            <div class="kartu-isi">
              <h3>
                <a href="<?= e(url('produk/detail', ['id' => (int) $produk['id']])) ?>">
                  <?= e($produk['judul']) ?>
                </a>
              </h3>

              <p class="kartu-harga">
                <?= rupiah((int) $produk['harga']) ?>
                <?php if ($produk['bisa_nego']): ?><small>Nego</small><?php endif; ?>
              </p>

              <p class="kartu-meta">
                <span><?= e($produk['kategori']) ?></span>
                <span>&middot;</span>
                <span>Uk. <?= e($produk['ukuran']) ?></span>
              </p>

              <p class="kartu-meta">
                <span><?= e($produk['toko']) ?></span>
                <span>&middot;</span>
                <span><?= e($produk['lokasi']) ?></span>
              </p>

              <div class="kartu-aksi">
                <form action="<?= e(url('aksi/wishlist')) ?>" method="POST" style="flex:1;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="aksi" value="cart" />
                  <input type="hidden" name="id" value="<?= (int) $produk['id'] ?>" />
                  <button type="submit" class="btn-sm btn-block">+ Keranjang</button>
                </form>

                <form action="<?= e(url('aksi/wishlist')) ?>" method="POST">
                  <?= csrf_field() ?>
                  <input type="hidden" name="aksi" value="wishlist" />
                  <input type="hidden" name="id" value="<?= (int) $produk['id'] ?>" />
                  <button type="submit" class="btn-danger btn-sm" title="Hapus dari wishlist">Hapus</button>
                </form>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>

      <div class="mt-20">
        <a class="btn btn-outline" href="<?= e(url('/')) ?>">Lanjut Lihat Katalog</a>
      </div>
    <?php endif; ?>
  </main>

<?php require dirname(__DIR__) . '/partials/footer.php'; ?>
