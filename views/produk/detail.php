<?php
$sudahLogin    = isset($_SESSION['user_id']);
$role          = $_SESSION['role'] ?? 'buyer';
$adalahPenjual = $sudahLogin && $role === 'seller';

$id              = (int) ($_GET['id'] ?? 0);
if (!array_key_exists('produk', get_defined_vars())) {
    $semuaProduk = $semuaProduk ?? daftarProduk();
    $produk      = produkById($semuaProduk, $id);
}
$jumlahWishlist  = (int) ($jumlahWishlist ?? 0);
$jumlahKeranjang = (int) ($jumlahKeranjang ?? 0);

$fotoList   = $produk['foto_list'] ?? [];
$jumlahFoto = count($fotoList);
$fotoAktif  = (int) ($_GET['foto'] ?? 1);
if ($fotoAktif < 1 || $fotoAktif > max(1, $jumlahFoto)) {
    $fotoAktif = 1;
}

if (!isset($produkTokoLain)) {
    $produkTokoLain = [];
    if ($produk !== null && !empty($semuaProduk)) {
        foreach ($semuaProduk as $item) {
            if ($item['toko_id'] === $produk['toko_id'] && $item['id'] !== $produk['id']) {
                $produkTokoLain[] = $item;
            }
        }
        $produkTokoLain = array_slice($produkTokoLain, 0, 3);
    }
}

$pageTitle = ($produk !== null ? $produk['judul'] . ' - ' : '') . 'Detail Produk - Narahika Preloved Store';
require dirname(__DIR__) . '/partials/header.php';
?>

  <main>
    <?php if (!empty($_SESSION['flash_error'])): ?>
      <p class="pesan pesan-error"><?= e($_SESSION['flash_error']) ?></p>
      <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>
    <?php if (!empty($_SESSION['flash_success'])): ?>
      <p class="pesan pesan-sukses"><?= e($_SESSION['flash_success']) ?></p>
      <?php unset($_SESSION['flash_success']); ?>
    <?php endif; ?>

    <?php if ($produk === null): ?>
      <section class="kosong">
        <h2>Produk Tidak Ditemukan</h2>
        <p>Barang yang kamu cari mungkin sudah terjual atau tautannya sudah tidak berlaku.</p>
        <a class="btn btn-primary" href="<?= e(url('/')) ?>">Kembali ke Katalog</a>
      </section>
    <?php else: ?>
      <nav class="breadcrumb" aria-label="Breadcrumb">
        <a href="<?= e(url('/')) ?>">Beranda</a>
        <span>/</span>
        <a href="<?= e(url('/', ['kategori' => $produk['kategori']])) ?>"><?= e($produk['kategori']) ?></a>
        <span>/</span>
        <span><?= e($produk['judul']) ?></span>
      </nav>

      <div class="detail-grid">
        <div class="stack" style="gap:12px;">
          <div class="galeri-utama galeri-slider-wrap" id="galeri-slider-wrap">
            <?php if ($sudahLogin && !is_role('admin') && (int) $_SESSION['user_id'] !== (int) $produk['user_id']): ?>
              <button type="button" title="Laporkan produk ini" aria-label="Laporkan produk ini" onclick="event.stopPropagation();var m=document.getElementById('modal-laporan');if(m.parentNode!==document.body){document.body.appendChild(m);}m.style.display='flex';" style="position:absolute;top:12px;left:12px;z-index:4;width:32px;height:32px;padding:0;border-radius:50%;border:1px solid rgba(255,255,255,0.28);background:rgba(15,23,42,0.72);color:#fff;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;backdrop-filter:blur(6px);">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
              </button>
            <?php endif; ?>
            <?php if ($jumlahFoto > 0): ?>
              <div class="galeri-slider" id="galeri-slider">
                <?php foreach ($fotoList as $idx => $fotoPath): ?>
                  <div class="galeri-slide">
                    <?php if (is_video_path($fotoPath)): ?>
                      <video controls preload="metadata" playsinline style="width:100%;height:100%;object-fit:contain;background:#000;position:relative;z-index:1;">
                        <source src="<?= e(url($fotoPath)) ?>" />
                      </video>
                    <?php else: ?>
                      <div class="galeri-slide-bg" style="background-image: url('<?= e(url($fotoPath)) ?>');" aria-hidden="true"></div>
                      <img src="<?= e(url($fotoPath)) ?>" alt="<?= e($produk['judul']) ?> - Foto <?= $idx + 1 ?>" data-lightbox style="cursor:zoom-in;" title="Geser atau klik untuk perbesar" draggable="false" <?= $idx > 0 ? 'loading="lazy" ' : '' ?>decoding="async" />
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              </div>

              <?php if ($jumlahFoto > 1): ?>
                <button type="button" class="galeri-nav-btn galeri-prev" id="galeri-prev" aria-label="Foto sebelumnya">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                </button>
                <button type="button" class="galeri-nav-btn galeri-next" id="galeri-next" aria-label="Foto berikutnya">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                </button>
                <div class="galeri-dots" id="galeri-dots">
                  <?php for ($i = 0; $i < $jumlahFoto; $i++): ?>
                    <button type="button" class="galeri-dot <?= $i === ($fotoAktif - 1) ? 'aktif' : '' ?>" data-slide-idx="<?= $i ?>" aria-label="Ke foto <?= $i + 1 ?>"></button>
                  <?php endfor; ?>
                </div>
                <span class="galeri-counter" id="galeri-counter"><?= $fotoAktif ?> / <?= $jumlahFoto ?></span>
              <?php endif; ?>
            <?php else: ?>
              <span class="text-muted">Belum ada foto produk</span>
            <?php endif; ?>
          </div>
        </div>

        <div class="panel" style="display:flex;flex-direction:column;justify-content:space-between;">
          <div>
            <div class="row-actions" style="margin-bottom:8px;">
              <span class="badge badge-brand"><?= e($produk['kategori']) ?></span>
              <span class="badge"><?= e($produk['kondisi']) ?></span>
              <span class="badge">Stok: <?= ($produk['status'] ?? 'aktif') === 'terjual' ? '0 (Terjual)' : '1' ?></span>
              <?php if (($produk['status'] ?? 'aktif') === 'menunggu'): ?>
                <span class="badge badge-warn">Menunggu Validasi</span>
              <?php elseif (($produk['status'] ?? 'aktif') === 'ditolak'): ?>
                <span class="badge badge-danger">Ditolak</span>
              <?php elseif ($produk['bisa_nego']): ?>
                <span class="badge badge-warn">Bisa Nego</span>
              <?php endif; ?>
            </div>

            <h1 style="font-size:2.1rem;font-weight:800;letter-spacing:-0.02em;line-height:1.15;margin-bottom:6px;"><?= e($produk['judul']) ?></h1>
            <div class="detail-harga"><?= rupiah((int) $produk['harga']) ?></div>

            <div class="spec-list">
              <div class="spec-item"><small>Ukuran</small><strong><?= e($produk['ukuran']) ?></strong></div>
              <div class="spec-item"><small>Berat</small><strong><?= (int) $produk['berat'] ?> gram</strong></div>
              <div class="spec-item"><small>Lokasi</small><strong><?= e($produk['lokasi']) ?></strong></div>
              <div class="spec-item"><small>Penyerahan</small><strong><?= e($produk['metode']) ?></strong></div>
              <div class="spec-item"><small>Diposting</small><strong><?= e(date('d M Y', strtotime($produk['tanggal']))) ?></strong></div>
              <div class="spec-item"><small>Harga</small><strong><?= $produk['bisa_nego'] ? 'Bisa dinegosiasi' : 'Harga pas' ?></strong></div>
            </div>
          </div>

          <div style="margin-top:20px;">
            <?php
              $adalahPemilik = $sudahLogin && (int) ($_SESSION['user_id'] ?? 0) === (int) $produk['user_id'];
              $statusProduk  = (string) ($produk['status'] ?? 'aktif');
              $sudahDiKeranjang = isset($_SESSION['keranjang'][(int) $produk['id']]);
            ?>
            <?php if ($adalahPemilik): ?>
              <div class="row-actions" style="gap:10px;">
                <?php if ($statusProduk !== 'terjual'): ?>
                  <a class="btn btn-primary btn-lg" style="flex:1;" href="<?= e(url('produk/edit', ['id' => (int) $produk['id']])) ?>">Edit Barang</a>
                <?php endif; ?>
                <a class="btn btn-outline btn-lg" style="flex:1;" href="<?= e(url('profil/penjual')) ?>">Kelola di Seller Centre</a>
              </div>
            <?php elseif ($statusProduk !== 'aktif'): ?>
              <button type="button" class="btn-outline btn-lg btn-block" disabled>
                <?= $statusProduk === 'terjual' ? 'Barang Sudah Terjual' : 'Barang Belum Tersedia' ?>
              </button>
            <?php elseif (is_role('admin')): ?>
              <p class="pesan mb-0" style="text-align:center;">Mode Admin — Hanya untuk peninjauan produk.</p>
            <?php else: ?>
              <div class="row-actions" style="gap:10px;">
                <form action="<?= e(url('aksi/wishlist')) ?>" method="POST" style="flex:1;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="aksi" value="cart" />
                  <input type="hidden" name="id" value="<?= (int) $produk['id'] ?>" />
                  <input type="hidden" name="qty" value="1" />
                  <button type="submit" class="btn-outline btn-lg btn-block" <?= $sudahDiKeranjang ? 'disabled' : '' ?>>
                    <?= $sudahDiKeranjang ? 'Di Keranjang' : '+ Keranjang' ?>
                  </button>
                </form>

                <form action="<?= e(url('aksi/wishlist')) ?>" method="POST" style="flex:1;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="aksi" value="buy_now" />
                  <input type="hidden" name="id" value="<?= (int) $produk['id'] ?>" />
                  <input type="hidden" name="qty" value="1" />
                  <button type="submit" class="btn-primary btn-lg btn-block">
                    Beli Sekarang
                  </button>
                </form>
              </div>

              <?php if ($produk['bisa_nego']): ?>
                <a class="btn btn-outline btn-block mt-12" style="border-color:var(--warn);color:var(--warn);" href="<?= e(url('chat', ['user' => (int) $produk['user_id'], 'produk' => (int) $produk['id'], 'nego' => 1])) ?>">
                  Nego Harga ke Penjual
                </a>
              <?php endif; ?>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <section class="panel mt-20" style="padding:16px 20px;">
        <div class="page-head" style="margin-bottom:0;">
          <div>
            <strong style="font-size:15.5px;"><?= e($produk['toko']) ?></strong>
            <div style="font-size:13px;color:var(--muted);margin-top:2px;">
              <span class="kartu-rating">&#9733; <?= e(number_format((float) $produk['rating_toko'], 1)) ?></span>
              (<?= (int) $produk['ulasan_toko'] ?> ulasan) &middot; <?= e($produk['lokasi']) ?>
            </div>
          </div>
          <div class="row-actions" style="gap:8px;">
            <a class="btn btn-outline btn-sm" href="<?= e(url('toko/detail', ['id' => (int) $produk['toko_id']])) ?>">Kunjungi Toko</a>
            <?php if (!$sudahLogin || (int) $_SESSION['user_id'] !== (int) $produk['user_id']): ?>
              <a class="btn btn-primary btn-sm" href="<?= e(url('chat', ['user' => (int) $produk['user_id'], 'produk' => (int) $produk['id']])) ?>">Chat Penjual</a>
            <?php endif; ?>
          </div>
        </div>
      </section>

      <section class="panel mt-20">
        <h3>Deskripsi Barang</h3>
        <p class="mb-0" style="font-size:14.5px;line-height:1.65;"><?= nl2br(e($produk['deskripsi'])) ?></p>
      </section>

      <section class="panel-soft mt-20">
        <h3>Jaminan Transaksi Aman</h3>
        <ul class="mb-0" style="color:var(--text-soft);font-size:14px;">
          <li>Bayar lewat Narahika supaya dana ditahan sampai barang kamu terima.</li>
          <li>Jangan transfer langsung ke rekening pribadi penjual.</li>
          <li>Cek foto dan deskripsi sebelum membeli; tanya lewat chat kalau kurang jelas.</li>
          <li>Kalau barang tidak sesuai, ajukan retur/sengketa maksimal 2 hari setelah diterima.</li>
        </ul>
      </section>

      <?php if (count($produkTokoLain) > 0): ?>
        <section class="mt-20">
          <h3>Produk Lain dari <?= e($produk['toko']) ?></h3>
          <div class="grid-3">
            <?php foreach ($produkTokoLain as $lain): ?>
              <?php $urlLain = url('produk/detail', ['id' => (int) $lain['id']]); ?>
              <article class="kartu">
                <div class="kartu-foto">
                  <a href="<?= e($urlLain) ?>" style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;">
                    <?php if (!empty($lain['foto_utama'])): ?>
                      <img src="<?= e(url($lain['foto_utama'])) ?>" alt="<?= e($lain['judul']) ?>" loading="lazy" decoding="async" />
                    <?php else: ?>
                      <span>Belum ada foto</span>
                    <?php endif; ?>
                  </a>
                  <span class="kartu-kondisi"><?= e($lain['kondisi']) ?></span>
                </div>
                <div class="kartu-isi">
                  <h3><a href="<?= e($urlLain) ?>"><?= e($lain['judul']) ?></a></h3>
                  <p class="kartu-harga"><?= rupiah((int) $lain['harga']) ?></p>
                  <p class="kartu-meta"><?= e($lain['kategori']) ?> &middot; Uk. <?= e($lain['ukuran']) ?></p>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        </section>
      <?php endif; ?>
    <?php endif; ?>
  </main>

  <?php if ($produk !== null && $sudahLogin && !is_role('admin') && (int) $_SESSION['user_id'] !== (int) $produk['user_id']): ?>
    <div id="modal-laporan" style="display:none;position:fixed;inset:0;z-index:9990;background:rgba(2,6,23,0.72);align-items:center;justify-content:center;padding:16px;" onclick="if(event.target===this)this.style.display='none';">
      <div style="background:var(--surface);border:1px solid var(--line);border-radius:14px;max-width:460px;width:100%;padding:20px;box-shadow:var(--shadow-lg);">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
          <h3 style="margin:0;">Laporkan Produk</h3>
          <button type="button" class="btn-outline btn-sm" onclick="document.getElementById('modal-laporan').style.display='none';">&times;</button>
        </div>
        <form action="<?= e(url('aksi/laporan')) ?>" method="POST" class="stack" style="gap:10px;">
          <?= csrf_field() ?>
          <input type="hidden" name="tipe" value="produk" />
          <input type="hidden" name="target_id" value="<?= (int) $produk['id'] ?>" />
          <div>
            <label for="alasan_laporan">Alasan Laporan</label>
            <select id="alasan_laporan" name="alasan" required>
              <option value="">Pilih alasan...</option>
              <option value="Barang palsu / tidak sesuai deskripsi">Barang palsu / tidak sesuai deskripsi</option>
              <option value="Konten atau barang terlarang">Konten atau barang terlarang</option>
              <option value="Indikasi penipuan">Indikasi penipuan</option>
              <option value="Harga atau foto menyesatkan">Harga atau foto menyesatkan</option>
            </select>
          </div>
          <div>
            <label for="deskripsi_laporan">Detail Tambahan (opsional)</label>
            <textarea id="deskripsi_laporan" name="deskripsi" rows="3" maxlength="1000" placeholder="Jelaskan singkat kendala atau pelanggaran..."></textarea>
          </div>
          <div class="row-actions" style="justify-content:flex-end;gap:8px;">
            <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('modal-laporan').style.display='none';">Batal</button>
            <button type="submit" class="btn btn-primary btn-sm">Kirim Laporan</button>
          </div>
        </form>
      </div>
    </div>
  <?php endif; ?>

  <?php if ($jumlahFoto > 1): ?>
    <script>
      (function () {
        var slider = document.getElementById('galeri-slider');
        var prevBtn = document.getElementById('galeri-prev');
        var nextBtn = document.getElementById('galeri-next');
        var dots = document.querySelectorAll('#galeri-dots .galeri-dot');
        var counter = document.getElementById('galeri-counter');
        if (!slider) return;

        var total = <?= (int) $jumlahFoto ?>;
        var current = <?= (int) ($fotoAktif - 1) ?>;

        function goTo(idx, smooth) {
          current = Math.max(0, Math.min(total - 1, idx));
          if (smooth === false) {
            slider.classList.add('is-dragging');
          } else {
            slider.classList.remove('is-dragging');
          }
          slider.style.transform = 'translateX(' + (-current * 100) + '%)';
          if (smooth === false) {
            void slider.offsetWidth;
            slider.classList.remove('is-dragging');
          }
          slider.querySelectorAll('video').forEach(function (v) {
            var slide = v.closest('.galeri-slide');
            var slides = Array.prototype.slice.call(slider.children);
            if (slides.indexOf(slide) !== current && !v.paused) {
              v.pause();
            }
          });
          syncUI();
        }

        function syncUI() {
          dots.forEach(function (d, i) { d.classList.toggle('aktif', i === current); });
          if (counter) counter.textContent = (current + 1) + ' / ' + total;
          if (prevBtn) prevBtn.disabled = current === 0;
          if (nextBtn) nextBtn.disabled = current === total - 1;
        }

        goTo(current, false);

        if (prevBtn) prevBtn.addEventListener('click', function (e) {
          e.preventDefault();
          e.stopPropagation();
          goTo(current - 1);
        });
        if (nextBtn) nextBtn.addEventListener('click', function (e) {
          e.preventDefault();
          e.stopPropagation();
          goTo(current + 1);
        });
        dots.forEach(function (d) {
          d.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            goTo(parseInt(d.getAttribute('data-slide-idx') || '0', 10));
          });
        });

        var isDown = false, startX = 0, deltaX = 0, moved = false;
        function startDrag(clientX) {
          isDown = true;
          moved = false;
          startX = clientX;
          deltaX = 0;
          slider.classList.add('is-dragging');
        }
        function moveDrag(clientX) {
          if (!isDown) return;
          deltaX = clientX - startX;
          if (Math.abs(deltaX) > 6) moved = true;
          var pct = (deltaX / Math.max(1, slider.clientWidth)) * 100;
          slider.style.transform = 'translateX(' + (-current * 100 + pct) + '%)';
        }
        function endDrag() {
          if (!isDown) return;
          isDown = false;
          slider.classList.remove('is-dragging');
          if (Math.abs(deltaX) > Math.min(60, slider.clientWidth * 0.18)) {
            goTo(deltaX < 0 ? current + 1 : current - 1);
          } else {
            goTo(current);
          }
        }

        slider.addEventListener('mousedown', function (e) {
          if (e.target && e.target.closest('video')) return;
          startDrag(e.pageX);
        });
        window.addEventListener('mousemove', function (e) { moveDrag(e.pageX); });
        window.addEventListener('mouseup', endDrag);

        slider.addEventListener('touchstart', function (e) {
          if (e.target && e.target.closest('video')) return;
          if (e.touches.length === 1) startDrag(e.touches[0].clientX);
        }, { passive: true });
        slider.addEventListener('touchmove', function (e) {
          if (e.touches.length === 1) moveDrag(e.touches[0].clientX);
        }, { passive: true });
        slider.addEventListener('touchend', endDrag);

        slider.addEventListener('click', function (e) {
          if (moved) {
            e.preventDefault();
            e.stopPropagation();
            moved = false;
          }
        }, true);
      })();
    </script>
  <?php endif; ?>

<?php require dirname(__DIR__) . '/partials/footer.php'; ?>
