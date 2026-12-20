<?php
$sudahLogin    = isset($_SESSION['user_id']);
$role          = $_SESSION['role'] ?? 'buyer';
$adalahPenjual = $sudahLogin && $role === 'seller';

$checkout        = $_SESSION['checkout'] ?? null;
$jumlahKeranjang = keranjangJumlahQty();
$jumlahWishlist  = count($_SESSION['wishlist'] ?? []);

$pageTitle = 'Bayar dengan QRIS - Narahika Preloved Store';
require dirname(__DIR__) . '/partials/header.php';
?>

  <main>
    <div class="page-head">
      <div>
        <h1>Bayar dengan QRIS</h1>
        <?php if ($checkout !== null): ?>
          <p>Pesanan <strong><?= e($checkout['nomor']) ?></strong> &middot; <a href="<?= e(url('pembayaran')) ?>">Ganti metode</a></p>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($checkout === null): ?>
      <section class="kosong">
        <h3>Tidak Ada Tagihan</h3>
        <p>Selesaikan checkout dulu sebelum membayar.</p>
        <a class="btn btn-primary" href="<?= e(url('keranjang')) ?>">Buka Keranjang</a>
      </section>
    <?php else: ?>
      <div class="grid-2" style="align-items:start;">
        <section class="panel" style="text-align:center;">
          <h3>Scan Kode QRIS</h3>
          <div class="detail-harga" style="margin:4px 0 6px;"><?= rupiah((int) $checkout['total']) ?></div>
          <p><small>Batas bayar: <strong id="qris-countdown" data-deadline="<?= e((string) (strtotime($checkout['waktu'] ?? 'now') + 900)) ?>">15:00</strong></small></p>

          <div class="panel-soft" style="display:inline-block;padding:16px;margin:10px 0;background:#fff;border-radius:12px;">
            <?= qr_svg($checkout['nomor'] . '|' . (int) $checkout['total']) ?>
          </div>
          <p class="mb-0"><small>NMID: <strong>ID102030405060</strong> &middot; Narahika Escrow</small></p>
        </section>

        <script>
          (function () {
            var el = document.getElementById('qris-countdown');
            if (!el) return;
            var deadline = parseInt(el.getAttribute('data-deadline'), 10) * 1000;
            function tick() {
              var diff = Math.max(0, Math.floor((deadline - Date.now()) / 1000));
              var m = String(Math.floor(diff / 60)).padStart(2, '0');
              var s = String(diff % 60).padStart(2, '0');
              el.textContent = diff > 0 ? m + ':' + s : 'Kedaluwarsa';
            }
            tick();
            setInterval(tick, 1000);
          })();
        </script>

        <section class="panel stack">
          <h3>Cara Bayar</h3>
          <ol style="margin:0;padding-left:20px;color:var(--text-soft);">
            <li>Buka aplikasi bank atau e-wallet yang mendukung QRIS.</li>
            <li>Pilih menu <em>Scan QR</em>, arahkan ke kode di samping.</li>
            <li>Pastikan nominal sesuai, lalu selesaikan pembayaran.</li>
            <li>Dana akan <strong>ditahan Narahika</strong> sampai kamu konfirmasi barang diterima.</li>
          </ol>

          <div class="row-actions">
            <form action="<?= e(url('aksi/bayar')) ?>" method="POST">
              <?= csrf_field() ?>
              <input type="hidden" name="aksi" value="bayar" />
              <input type="hidden" name="metode" value="qris" />
              <button type="submit" class="btn-lg">Saya Sudah Bayar (Simulasi)</button>
            </form>
            <a class="btn btn-outline btn-lg" href="<?= e(url('pembayaran')) ?>">Ganti Metode</a>
          </div>
        </section>
      </div>
    <?php endif; ?>
  </main>

<?php require dirname(__DIR__) . '/partials/footer.php'; ?>
