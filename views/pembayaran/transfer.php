<?php
$sudahLogin    = isset($_SESSION['user_id']);
$role          = $_SESSION['role'] ?? 'buyer';
$adalahPenjual = $sudahLogin && $role === 'seller';

$checkout        = $_SESSION['checkout'] ?? null;
$jumlahKeranjang = (int) ($jumlahKeranjang ?? 0);
$jumlahWishlist  = (int) ($jumlahWishlist ?? 0);
$error           = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_error']);

$pageTitle = 'Rekening Bersama - Narahika Preloved Store';
require dirname(__DIR__) . '/partials/header.php';
?>

  <main>
    <div class="page-head">
      <div>
        <h1>Rekening Bersama (Escrow)</h1>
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
      <div class="grid-2" style="align-items:start;">
        <section class="panel">
          <h3>Transfer ke Rekening Narahika</h3>
          <div class="detail-harga" style="margin:4px 0 14px;"><?= rupiah((int) $checkout['total']) ?></div>

          <div class="table-wrap">
            <table>
              <tbody>
                <tr><th>Bank</th><td>BCA (Virtual Account)</td></tr>
                <tr>
                  <th>Nomor VA</th>
                  <td>
                    <strong id="va-number"><?= e(nomor_virtual_account($checkout['nomor'])) ?></strong>
                    <button type="button" class="btn btn-outline btn-sm" style="margin-left:8px;" onclick="salinTeks('va-number', this)">Salin</button>
                  </td>
                </tr>
                <tr><th>Atas Nama</th><td>Narahika Escrow</td></tr>
                <tr>
                  <th>Nominal</th>
                  <td>
                    <strong><?= rupiah((int) $checkout['total']) ?></strong>
                    <span id="va-nominal" style="display:none;"><?= (int) $checkout['total'] ?></span>
                    <button type="button" class="btn btn-outline btn-sm" style="margin-left:8px;" onclick="salinTeks('va-nominal', this)">Salin</button>
                  </td>
                </tr>
                <tr>
                  <th>Batas Bayar</th>
                  <td><strong id="transfer-countdown" data-deadline="<?= e((string) (strtotime($checkout['waktu'] ?? 'now') + 86400)) ?>">24:00:00</strong></td>
                </tr>
              </tbody>
            </table>
          </div>
        </section>

        <form action="<?= e(url('aksi/bayar')) ?>" method="POST" enctype="multipart/form-data" class="panel stack">
          <?= csrf_field() ?>
          <input type="hidden" name="aksi" value="bayar" />
          <input type="hidden" name="metode" value="transfer" />

          <h3>Konfirmasi Pembayaran</h3>
          <div class="form-group mb-0">
            <label for="bank_pengirim">Bank Pengirim</label>
            <select id="bank_pengirim" name="bank_pengirim" required>
              <option value="BCA">BCA</option>
              <option value="BRI">BRI</option>
              <option value="BNI">BNI</option>
              <option value="Mandiri">Mandiri</option>
              <option value="CIMB Niaga">CIMB Niaga</option>
              <option value="Lainnya">Lainnya</option>
            </select>
          </div>

          <div class="form-group mb-0">
            <label for="bukti_bayar">Bukti Transfer (opsional, JPG/PNG/WEBP maks. 5 MB)</label>
            <input type="file" id="bukti_bayar" name="bukti_bayar" accept="image/jpeg,image/png,image/webp" />
          </div>

          <div class="row-actions">
            <button type="submit" class="btn-lg">Konfirmasi Sudah Transfer</button>
            <a class="btn btn-outline btn-lg" href="<?= e(url('pembayaran')) ?>">Ganti Metode</a>
          </div>
        </form>
      </div>

      <script>
        function salinTeks(id, btn) {
          var el = document.getElementById(id);
          if (!el || !navigator.clipboard) return;
          navigator.clipboard.writeText(el.textContent.trim()).then(function () {
            var ori = btn.textContent;
            btn.textContent = 'Tersalin!';
            setTimeout(function () { btn.textContent = ori; }, 1500);
          });
        }
        (function () {
          var el = document.getElementById('transfer-countdown');
          if (!el) return;
          var deadline = parseInt(el.getAttribute('data-deadline'), 10) * 1000;
          function tick() {
            var diff = Math.max(0, Math.floor((deadline - Date.now()) / 1000));
            var h = String(Math.floor(diff / 3600)).padStart(2, '0');
            var m = String(Math.floor((diff % 3600) / 60)).padStart(2, '0');
            var s = String(diff % 60).padStart(2, '0');
            el.textContent = diff > 0 ? h + ':' + m + ':' + s : 'Kedaluwarsa';
          }
          tick();
          setInterval(tick, 1000);
        })();
      </script>
    <?php endif; ?>
  </main>

<?php require dirname(__DIR__) . '/partials/footer.php'; ?>
