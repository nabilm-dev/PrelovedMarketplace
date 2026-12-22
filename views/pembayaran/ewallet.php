<?php
$sudahLogin    = isset($_SESSION['user_id']);
$role          = $_SESSION['role'] ?? 'buyer';
$adalahPenjual = $sudahLogin && $role === 'seller';

$checkout        = $_SESSION['checkout'] ?? null;
$jumlahKeranjang = (int) ($jumlahKeranjang ?? 0);
$jumlahWishlist  = (int) ($jumlahWishlist ?? 0);
$error           = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_error']);

$daftarEwallet = [
    'gopay'     => ['nama' => 'GoPay', 'info' => 'Saldo GoPay / Gojek'],
    'ovo'       => ['nama' => 'OVO', 'info' => 'Saldo OVO Cash'],
    'dana'      => ['nama' => 'DANA', 'info' => 'Saldo DANA'],
    'shopeepay' => ['nama' => 'ShopeePay', 'info' => 'Saldo ShopeePay'],
];

$pageTitle = 'Bayar dengan E-Wallet - Narahika Preloved Store';
require dirname(__DIR__) . '/partials/header.php';
?>

  <main>
    <div class="page-head">
      <div>
        <h1>Bayar dengan E-Wallet</h1>
        <?php if ($checkout !== null): ?>
          <p>Pesanan <strong><?= e($checkout['nomor']) ?></strong> &middot; <a href="<?= e(url('pembayaran')) ?>">Ganti metode</a></p>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($error !== ''): ?><p class="pesan pesan-error"><?= e($error) ?></p><?php endif; ?>

    <?php if ($checkout === null): ?>
      <section class="kosong">
        <h3>Tidak Ada Tagihan</h3>
        <p>Selesaikan checkout dulu sebelum membayar.</p>
        <a class="btn btn-primary" href="<?= e(url('keranjang')) ?>">Buka Keranjang</a>
      </section>
    <?php else: ?>
      <div class="sidebar-layout">
        <form action="<?= e(url('aksi/bayar')) ?>" method="POST" class="panel stack">
          <?= csrf_field() ?>
          <input type="hidden" name="aksi" value="bayar" />
          <input type="hidden" name="metode" value="ewallet" />

          <h3>Pilih E-Wallet</h3>
          <div class="grid-2" style="gap:10px;">
            <?php foreach ($daftarEwallet as $kode => $ewallet): ?>
              <label class="method-card" for="ewallet_<?= e($kode) ?>" style="margin:0;">
                <input type="radio" id="ewallet_<?= e($kode) ?>" name="ewallet" value="<?= e($kode) ?>" <?= $kode === 'gopay' ? 'checked' : '' ?> />
                <span>
                  <strong><?= e($ewallet['nama']) ?></strong><br />
                  <small><?= e($ewallet['info']) ?></small>
                </span>
              </label>
            <?php endforeach; ?>
          </div>

          <div class="form-group mb-0">
            <label for="no_hp">Nomor HP Akun E-Wallet</label>
            <input type="tel" id="no_hp" name="no_hp" placeholder="081234567890" pattern="[0-9+ ]{9,15}" maxlength="15" required />
            <small style="display:block;margin-top:6px;">Masukkan nomor HP yang terhubung dengan akun GoPay / OVO / DANA / ShopeePay kamu.</small>
          </div>

          <div class="row-actions">
            <button type="submit" class="btn-lg">Cek Status Pembayaran</button>
            <a class="btn btn-outline btn-lg" href="<?= e(url('pembayaran')) ?>">Ganti Metode</a>
          </div>
        </form>

        <aside class="panel sticky-box">
          <h3>Total Pembayaran</h3>
          <div class="detail-harga" style="margin:4px 0 8px;"><?= rupiah((int) $checkout['total']) ?></div>
          <p class="mb-0"><small>Batas bayar: <strong id="ewallet-countdown" data-deadline="<?= e((string) (strtotime($checkout['waktu'] ?? 'now') + 900)) ?>">15:00</strong></small></p>
        </aside>
      </div>

      <script>
        (function () {
          var el = document.getElementById('ewallet-countdown');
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
    <?php endif; ?>
  </main>

<?php require dirname(__DIR__) . '/partials/footer.php'; ?>
