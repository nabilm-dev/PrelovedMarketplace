<?php
$sudahLogin    = isset($_SESSION['user_id']);
$role          = $_SESSION['role'] ?? 'buyer';
$adalahPenjual = $sudahLogin && $role === 'seller';

$checkout          = $_SESSION['checkout'] ?? null;
$jumlahKeranjang   = (int) ($jumlahKeranjang ?? 0);
$jumlahWishlist    = (int) ($jumlahWishlist ?? 0);

$pageTitle = 'Ringkasan Pesanan - Narahika Preloved Store';
require dirname(__DIR__) . '/partials/header.php';
?>

  <main>
    <?php if ($checkout === null): ?>
      <div class="page-head">
        <h1>Ringkasan Pesanan</h1>
      </div>
      <section class="kosong">
        <h3>Belum Ada Pesanan</h3>
        <p>Kamu belum membuat pesanan. Isi keranjang dan lakukan checkout terlebih dahulu.</p>
        <div class="row-actions" style="justify-content:center;">
          <a class="btn btn-primary" href="<?= e(url('/')) ?>">Lihat Katalog</a>
          <a class="btn btn-outline" href="<?= e(url('keranjang')) ?>">Buka Keranjang</a>
        </div>
      </section>
    <?php else: ?>
      <div class="page-head">
        <div>
          <h1>Pesanan Berhasil Dibuat</h1>
          <p>
            Nomor pesanan <strong><?= e($checkout['nomor']) ?></strong> &middot;
            <?= e(date('d M Y H:i', strtotime($checkout['waktu']))) ?>
          </p>
        </div>
        <span class="badge badge-warn" style="padding:7px 14px;font-size:13.5px;">Menunggu Pembayaran</span>
      </div>

      <div class="sidebar-layout">
        <div class="stack">
          <section class="panel">
            <h3>Daftar Barang</h3>
            <div class="table-wrap">
              <table>
                <thead>
                  <tr>
                    <th>Produk</th>
                    <th>Qty</th>
                    <th>Subtotal</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($checkout['items'] as $baris): ?>
                    <tr>
                      <td>
                        <strong><?= e($baris['produk']['judul']) ?></strong><br />
                        <small><?= e($baris['produk']['toko']) ?></small>
                      </td>
                      <td><?= (int) $baris['qty'] ?></td>
                      <td><strong><?= rupiah((int) $baris['subtotal']) ?></strong></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </section>

          <section class="panel">
            <h3>Alamat &amp; Pengiriman</h3>
            <p>
              <strong><?= e($checkout['alamat']['nama']) ?></strong> &middot; <?= e($checkout['alamat']['no_hp']) ?><br />
              <?= e($checkout['alamat']['alamat']) ?><br />
              <?= e($checkout['alamat']['kecamatan'] . ', ' . $checkout['alamat']['kota'] . ', ' . $checkout['alamat']['provinsi']) ?>
              <?= $checkout['alamat']['kode_pos'] !== '' ? e($checkout['alamat']['kode_pos']) : '' ?>
            </p>
            <?php if ($checkout['alamat']['catatan'] !== ''): ?>
              <p><small>Catatan: <?= e($checkout['alamat']['catatan']) ?></small></p>
            <?php endif; ?>
            <p class="mb-0">
              <span class="badge">Kurir: <?= e(daftarKurir()[$checkout['kurir']]['nama'] ?? $checkout['kurir']) ?></span>
              <span class="badge">Estimasi: <?= estimasiKirim($checkout['asal'], $checkout['alamat']['provinsi'], $checkout['kurir']) ?></span>
              <span class="badge">Dari: <?= e($checkout['asal']) ?></span>
            </p>
          </section>
        </div>

        <aside class="panel sticky-box">
          <h3>Rincian Pembayaran</h3>
          <div class="summary-row">
            <span>Subtotal (<?= (int) $checkout['jumlah_item'] ?> barang)</span>
            <span><?= rupiah((int) $checkout['subtotal']) ?></span>
          </div>
          <div class="summary-row">
            <span>Ongkos Kirim</span>
            <span><?= rupiah((int) $checkout['ongkir']) ?></span>
          </div>
          <div class="summary-row">
            <span>Biaya Layanan</span>
            <span><?= rupiah((int) $checkout['biaya_layanan']) ?></span>
          </div>
          <div class="summary-row total">
            <span>Total Bayar</span>
            <span><?= rupiah((int) $checkout['total']) ?></span>
          </div>

          <div class="stack mt-12" style="gap:10px;">
            <a class="btn btn-primary btn-lg btn-block" href="<?= e(url('pembayaran')) ?>">Pilih Metode &amp; Bayar</a>
            <a class="btn btn-outline btn-block" href="<?= e(url('profil/riwayat')) ?>">Lihat Riwayat Pesanan</a>
            <a class="btn btn-soft btn-block" href="<?= e(url('/')) ?>">Belanja Lagi</a>
          </div>
        </aside>
      </div>
    <?php endif; ?>
  </main>

<?php require dirname(__DIR__) . '/partials/footer.php'; ?>
