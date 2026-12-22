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
    <?php else:
      $tokoUnik   = array_unique(array_map(fn(array $b): int => (int) ($b['produk']['toko_id'] ?? 0), $isi));
      $jumlahToko = count($tokoUnik);
    ?>
      <div class="pesan pesan-info" style="margin-bottom:16px;align-items:flex-start;">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;margin-top:2px;" aria-hidden="true">
          <circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/>
        </svg>
        <span style="font-weight:500;">
          <?php if ($jumlahToko > 1): ?>
            <strong>Aturan Checkout (<?= $jumlahToko ?> Toko di Keranjang):</strong> 1 transaksi hanya memproses barang dari <strong>1 toko</strong> karena asal pengiriman dan ongkos kirim berbeda. Barang dari toko lain tetap aman di keranjang untuk checkout berikutnya.
          <?php else: ?>
            <strong>Aturan Checkout:</strong> 1 transaksi hanya memproses barang dari <strong>1 toko</strong> agar berat dan ongkos kirim dari lokasi penjual terhitung akurat.
          <?php endif; ?>
        </span>
      </div>

      <div class="sidebar-layout">
        <div class="stack">
          <div class="cart-select-bar">
            <label class="cart-check-label" for="cart-select-all">
              <input type="checkbox" id="cart-select-all" checked />
              <span>Pilih Semua (<strong id="cart-selected-count"><?= $jumlahItem ?></strong>/<?= $jumlahItem ?>)</span>
            </label>
            <small id="cart-store-note" class="text-muted"></small>
          </div>

          <?php
          $tokoPertama = (int) ($isi[0]['produk']['toko_id'] ?? 0);
          foreach ($isi as $baris):
            $produk    = $baris['produk'];
            $idProduk  = (int) $produk['id'];
            $tokoId    = (int) ($produk['toko_id'] ?? 0);
            $terpilih  = $tokoId === $tokoPertama;
            $urlDetail = url('produk/detail', ['id' => $idProduk]);
          ?>
            <article class="cart-item-card" data-id="<?= $idProduk ?>">
              <label class="cart-item-check-wrap" aria-label="Pilih <?= e($produk['judul']) ?>">
                <input type="checkbox"
                  class="cart-item-check"
                  value="<?= $idProduk ?>"
                  data-toko-id="<?= $tokoId ?>"
                  data-toko-nama="<?= e($produk['toko']) ?>"
                  data-harga="<?= (int) $baris['subtotal'] ?>"
                  data-berat="<?= (int) $baris['berat'] ?>"
                  <?= $terpilih ? 'checked' : '' ?> />
              </label>

              <a href="<?= e($urlDetail) ?>" class="cart-item-thumb">
                <?php if (!empty($produk['foto_utama'])): ?>
                  <img src="<?= e(url($produk['foto_utama'])) ?>" alt="<?= e($produk['judul']) ?>" />
                <?php else: ?>
                  <span>No Foto</span>
                <?php endif; ?>
              </a>

              <div class="cart-item-body">
                <div class="cart-item-top">
                  <div style="min-width:0;">
                    <span class="badge" style="margin-bottom:6px;"><?= e($produk['kondisi']) ?></span>
                    <h3 style="margin:0 0 4px;font-size:15.5px;">
                      <a href="<?= e($urlDetail) ?>" style="color:var(--navy);"><?= e($produk['judul']) ?></a>
                    </h3>
                    <small>
                      <?= e($produk['toko']) ?> &middot; Uk. <?= e($produk['ukuran']) ?> &middot; <?= (int) $baris['berat'] ?>g &middot; Stok 1
                    </small>
                  </div>
                  <div class="cart-item-price">
                    <strong><?= rupiah((int) $baris['subtotal']) ?></strong>
                  </div>
                </div>

                <div class="cart-item-actions">
                  <a class="btn btn-outline btn-sm" href="<?= e($urlDetail) ?>">Lihat Detail</a>
                  <form action="<?= e(url('aksi/keranjang')) ?>" method="POST" onsubmit="return confirm('Kosongkan semua barang dari keranjang?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="aksi" value="hapus" />
                    <input type="hidden" name="id" value="<?= $idProduk ?>" />
                    <button type="submit" class="btn-danger btn-sm">Hapus</button>
                  </form>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>

        <aside class="panel sticky-box">
          <h3>Ringkasan Belanja</h3>
          <div class="summary-row">
            <span>Total Item</span>
            <strong id="summary-item-count"><?= $jumlahItem ?> barang</strong>
          </div>
          <div class="summary-row">
            <span>Total Berat</span>
            <strong id="summary-berat"><?= $berat ?> g (<?= (int) ceil($berat / 1000) ?> kg)</strong>
          </div>
          <div class="summary-row">
            <span>Ongkos Kirim</span>
            <small>Dihitung saat checkout</small>
          </div>
          <div class="summary-row total">
            <span>Subtotal</span>
            <span id="summary-subtotal"><?= rupiah($subtotal) ?></span>
          </div>

          <div class="stack mt-12" style="gap:10px;">
            <a class="btn btn-primary btn-lg btn-block" id="btn-checkout-selected" href="<?= e(url('keranjang/checkout')) ?>">Lanjut ke Checkout (<?= $jumlahItem ?>)</a>
            <small id="checkout-empty-hint" class="text-muted" style="display:none;text-align:center;">Centang minimal 1 barang untuk checkout.</small>
            <form action="<?= e(url('aksi/keranjang')) ?>" method="POST" onsubmit="return confirm('Kosongkan semua barang dari keranjang?');">
              <?= csrf_field() ?>
              <input type="hidden" name="aksi" value="kosongkan" />
              <button type="submit" class="btn-soft btn-sm btn-block">Kosongkan Keranjang</button>
            </form>
          </div>
        </aside>
      </div>

      <script>
        (function () {
          var selectAll = document.getElementById('cart-select-all');
          var checks = Array.prototype.slice.call(document.querySelectorAll('.cart-item-check'));
          var countEl = document.getElementById('cart-selected-count');
          var storeNote = document.getElementById('cart-store-note');
          var sumItem = document.getElementById('summary-item-count');
          var sumBerat = document.getElementById('summary-berat');
          var sumSubtotal = document.getElementById('summary-subtotal');
          var btnCheckout = document.getElementById('btn-checkout-selected');
          var hintEl = document.getElementById('checkout-empty-hint');
          var baseCheckoutUrl = <?= json_encode(url('keranjang/checkout')) ?>;
          if (!checks.length || !btnCheckout) return;

          function formatRupiah(angka) {
            return 'Rp' + angka.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
          }

          function syncSelection(activeTokoId) {
            var ids = [];
            var totalHarga = 0;
            var totalBerat = 0;
            var tokoAktifNama = '';

            if (activeTokoId) {
              checks.forEach(function (chk) {
                if (chk.getAttribute('data-toko-id') !== activeTokoId) {
                  chk.checked = false;
                }
              });
            }

            var checkedChecks = checks.filter(function (c) { return c.checked; });
            var currentTokoId = checkedChecks.length ? checkedChecks[0].getAttribute('data-toko-id') : '';
            var tokoSet = new Set(checks.map(function (c) { return c.getAttribute('data-toko-id'); }));

            checks.forEach(function (chk) {
              var card = chk.closest('.cart-item-card');
              if (card) card.classList.toggle('is-selected', chk.checked);
              if (chk.checked) {
                ids.push(chk.value);
                totalHarga += parseInt(chk.getAttribute('data-harga') || '0', 10);
                totalBerat += parseInt(chk.getAttribute('data-berat') || '0', 10);
                tokoAktifNama = chk.getAttribute('data-toko-nama') || '';
              }
            });

            var sameStoreChecks = currentTokoId
              ? checks.filter(function (c) { return c.getAttribute('data-toko-id') === currentTokoId; })
              : checks;

            if (selectAll) {
              selectAll.checked = ids.length > 0 && ids.length === sameStoreChecks.length;
              selectAll.indeterminate = ids.length > 0 && ids.length < sameStoreChecks.length;
            }
            if (storeNote) {
              storeNote.textContent = tokoAktifNama
                ? '1 transaksi per toko (' + tokoAktifNama + ')'
                : '1 transaksi maksimal 1 toko';
            }
            if (countEl) countEl.textContent = String(ids.length);
            if (sumItem) sumItem.textContent = ids.length + ' barang';
            if (sumBerat) sumBerat.textContent = totalBerat + ' g (' + Math.ceil(totalBerat / 1000) + ' kg)';
            if (sumSubtotal) sumSubtotal.textContent = formatRupiah(totalHarga);

            if (ids.length === 0) {
              btnCheckout.textContent = 'Lanjut ke Checkout';
              btnCheckout.classList.add('is-disabled');
              btnCheckout.setAttribute('aria-disabled', 'true');
              if (hintEl) hintEl.style.display = 'block';
            } else {
              btnCheckout.textContent = 'Lanjut ke Checkout (' + ids.length + ')';
              btnCheckout.classList.remove('is-disabled');
              btnCheckout.removeAttribute('aria-disabled');
              btnCheckout.href = baseCheckoutUrl + '?pilih=' + encodeURIComponent(ids.join(','));
              if (hintEl) hintEl.style.display = 'none';
            }
          }

          if (selectAll) {
            selectAll.addEventListener('change', function () {
              var firstChecked = checks.find(function (c) { return c.checked; });
              var targetToko = firstChecked
                ? firstChecked.getAttribute('data-toko-id')
                : checks[0].getAttribute('data-toko-id');
              checks.forEach(function (chk) {
                chk.checked = selectAll.checked && chk.getAttribute('data-toko-id') === targetToko;
              });
              syncSelection(selectAll.checked ? targetToko : null);
            });
          }

          checks.forEach(function (chk) {
            chk.addEventListener('change', function () {
              syncSelection(chk.checked ? chk.getAttribute('data-toko-id') : null);
            });
          });

          btnCheckout.addEventListener('click', function (e) {
            if (btnCheckout.classList.contains('is-disabled')) {
              e.preventDefault();
            }
          });

          syncSelection();
        })();
      </script>
    <?php endif; ?>
  </main>

<?php require dirname(__DIR__) . '/partials/footer.php'; ?>
