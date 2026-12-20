<?php
$sudahLogin    = isset($_SESSION['user_id']);
$role          = $_SESSION['role'] ?? 'buyer';
$adalahPenjual = $sudahLogin && $role === 'seller';

$isi             = $isi ?? [];
$jumlahItem      = (int) ($jumlahItem ?? 0);
$subtotal        = (int) ($subtotal ?? 0);
$berat           = (int) ($berat ?? 0);
$jumlahKeranjang = (int) ($jumlahKeranjang ?? 0);
$jumlahWishlist  = (int) ($jumlahWishlist ?? 0);

$error = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_error']);

$pageTitle = 'Keranjang - Narahika Preloved Store';
require dirname(__DIR__) . '/partials/header.php';
?>

  <main>
    <div class="page-head">
      <div>
        <h1>Keranjang Belanja (<?= $jumlahItem ?> item)</h1>
        <p>Periksa kembali barang pilihanmu sebelum lanjut ke checkout.</p>
      </div>
      <a class="btn btn-outline" href="<?= e(url('/')) ?>">Lanjut Belanja</a>
    </div>

    <?php if ($error !== ''): ?><p class="pesan pesan-error"><?= e($error) ?></p><?php endif; ?>

    <?php if ($jumlahItem === 0): ?>
      <section class="kosong">
        <h3>Keranjang Masih Kosong</h3>
        <p>Belum ada barang di keranjang. Pilih barang preloved favoritmu dari katalog.</p>
        <a class="btn btn-primary" href="<?= e(url('/')) ?>">Jelajahi Katalog</a>
      </section>
    <?php else: ?>
      <div class="sidebar-layout">
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Produk</th>
                <th>Harga</th>
                <th>Jumlah</th>
                <th>Subtotal</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($isi as $baris): ?>
                <?php $produk = $baris['produk']; ?>
                <tr>
                  <td>
                    <a href="<?= e(url('produk/detail', ['id' => (int) $produk['id']])) ?>" style="font-weight:600;">
                      <?= e($produk['judul']) ?>
                    </a>
                    <br />
                    <small>
                      <?= e($produk['toko']) ?> &middot; Uk. <?= e($produk['ukuran']) ?> &middot; <?= e($produk['kondisi']) ?> &middot; <?= (int) $baris['berat'] ?>g
                    </small>
                  </td>
                  <td><?= rupiah((int) $produk['harga']) ?></td>
                  <td><strong>1</strong> <small>(Stok 1)</small></td>
                  <td><strong><?= rupiah((int) $baris['subtotal']) ?></strong></td>
                  <td>
                    <form action="<?= e(url('aksi/keranjang')) ?>" method="POST">
                      <?= csrf_field() ?>
                      <input type="hidden" name="aksi" value="hapus" />
                      <input type="hidden" name="id" value="<?= (int) $produk['id'] ?>" />
                      <button type="submit" class="btn-danger btn-sm">Hapus</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <aside class="panel sticky-box">
          <h3>Ringkasan Belanja</h3>
          <div class="summary-row">
            <span>Total Item</span>
            <strong><?= $jumlahItem ?> barang</strong>
          </div>
          <div class="summary-row">
            <span>Total Berat</span>
            <strong><?= $berat ?> g (<?= (int) ceil($berat / 1000) ?> kg)</strong>
          </div>
          <div class="summary-row">
            <span>Ongkos Kirim</span>
            <small>Dihitung saat checkout</small>
          </div>
          <div class="summary-row total">
            <span>Subtotal</span>
            <span><?= rupiah($subtotal) ?></span>
          </div>

          <div class="stack mt-12" style="gap:10px;">
            <a class="btn btn-primary btn-lg btn-block" href="<?= e(url('keranjang/checkout')) ?>">Lanjut ke Checkout</a>
            <form action="<?= e(url('aksi/keranjang')) ?>" method="POST">
              <?= csrf_field() ?>
              <input type="hidden" name="aksi" value="kosongkan" />
              <button type="submit" class="btn-soft btn-sm btn-block">Kosongkan Keranjang</button>
            </form>
          </div>
        </aside>
      </div>
    <?php endif; ?>
  </main>

<?php require dirname(__DIR__) . '/partials/footer.php'; ?>
