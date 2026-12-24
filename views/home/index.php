<?php
$adaFilter = $adaCari;
$pageTitle = 'Beranda - Narahika Preloved Store';
require dirname(__DIR__) . '/partials/header.php';
?>

  <main>
    <?php if (!$adaFilter): ?>
    <section class="hero">
      <div class="hero-isi">
        <span class="hero-eyebrow">KURASI BARANG PRELOVED TERVERIFIKASI</span>
        <h1>Beli Barang Seken Rasa Baru — 100% Aman Pakai Rekber Narahika</h1>
        <p>
          Temukan gadget, sneakers, pakaian, hingga perlengkapan hobi bekas berkualitas dengan foto asli,
          grade kondisi transparan, dan garansi retur jika tidak sesuai.
        </p>
        <div class="hero-actions">
          <a class="tombol-utama" href="#katalog">Jelajahi Katalog Sekarang</a>
          <?php if ($adalahPenjual): ?>
            <a class="tombol-sekunder" href="<?= e(url('produk/posting')) ?>">Jual Barang Bekasmu</a>
          <?php endif; ?>
        </div>
      </div>

      <div class="hero-highlights">
        <div class="hero-card">
          <div class="hero-card-top">
            <span>PROTEKSI BUYER</span>
            <span>AKTIF</span>
          </div>
          <strong>Cek Fisik 2x24 Jam</strong>
          <span>Ajukan retur otomatis jika barang cacat tersembunyi atau tidak sesuai deskripsi.</span>
        </div>
        <div class="hero-card">
          <div class="hero-card-top">
            <span>VALIDASI ADMIN</span>
            <span>TERKURASI</span>
          </div>
          <strong>Penjual Terverifikasi</strong>
          <span>Setiap toko dan produk dicek admin sebelum tampil di katalog utama.</span>
        </div>
      </div>
    </section>
    <?php endif; ?>

    <div id="katalog-live">
    <nav class="kategori-rail" aria-label="Kategori">
      <a class="kategori-item <?= $kategori === '' ? 'aktif' : '' ?>"
        href="<?= e(query_url(['kategori' => '', 'hal' => ''])) ?>">
        Semua
      </a>
      <?php foreach ($daftarKategori as $nama): ?>
        <a class="kategori-item <?= $kategori === $nama ? 'aktif' : '' ?>"
          href="<?= e(query_url(['kategori' => $nama, 'hal' => ''])) ?>">
          <?= e($nama) ?>
        </a>
      <?php endforeach; ?>
    </nav>

    <div class="kepala-hasil" id="katalog">
      <div>
        <h2><?= $kategori !== '' ? e($kategori) : 'Produk Preloved' ?></h2>
        <p>
          <strong><?= (int) $totalHasil ?></strong> produk ditemukan
          <?php if ($q !== ''): ?>untuk &ldquo;<?= e($q) ?>&rdquo;<?php endif; ?>
          <?php if (!empty($kondisi)): ?>&middot; kondisi <strong><?= e($kondisi) ?></strong><?php endif; ?>
          &middot; halaman <?= (int) $halaman ?> dari <?= (int) $totalHalaman ?>
        </p>
      </div>
      <?php if (!empty($daftarKondisi) || !empty($daftarUrutan)): ?>
        <div class="row-actions" style="gap:8px;flex-wrap:wrap;align-items:center;" aria-label="Filter dan Urutkan">
          <?php if (!empty($daftarKondisi)): ?>
            <div class="row-actions" style="gap:6px;flex-wrap:wrap;" aria-label="Filter Kondisi">
              <a class="kategori-item <?= empty($kondisi) ? 'aktif' : '' ?>" style="padding:5px 12px;font-size:12.5px;"
                href="<?= e(query_url(['kondisi' => '', 'hal' => ''])) ?>">Semua Kondisi</a>
              <?php foreach ($daftarKondisi as $kNama): ?>
                <a class="kategori-item <?= ($kondisi ?? '') === $kNama ? 'aktif' : '' ?>" style="padding:5px 12px;font-size:12.5px;"
                  href="<?= e(query_url(['kondisi' => $kNama, 'hal' => ''])) ?>"><?= e($kNama) ?></a>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
          <?php if (!empty($daftarUrutan)): ?>
            <form method="GET" action="<?= e(url('/')) ?>" style="margin:0;">
              <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>" /><?php endif; ?>
              <?php if ($kategori !== ''): ?><input type="hidden" name="kategori" value="<?= e($kategori) ?>" /><?php endif; ?>
              <?php if (!empty($kondisi)): ?><input type="hidden" name="kondisi" value="<?= e($kondisi) ?>" /><?php endif; ?>
              <select name="urutan" aria-label="Urutkan produk" onchange="this.form.submit()" style="padding:5px 10px;font-size:12.5px;border-radius:999px;border:1px solid var(--line);background:var(--surface);color:var(--ink);cursor:pointer;">
                <?php foreach ($daftarUrutan as $uKey => $uLabel): ?>
                  <option value="<?= e($uKey) ?>" <?= ($urutan ?? 'terbaru') === $uKey ? 'selected' : '' ?>><?= e($uLabel) ?></option>
                <?php endforeach; ?>
              </select>
            </form>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </div>

    <?php if (!empty($_SESSION['flash_error'])): ?>
      <p class="pesan pesan-error"><?= e($_SESSION['flash_error']) ?></p>
      <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>
    <?php if (!empty($_SESSION['flash_success'])): ?>
      <p class="pesan pesan-sukses"><?= e($_SESSION['flash_success']) ?></p>
      <?php unset($_SESSION['flash_success']); ?>
    <?php endif; ?>

    <?php if ($totalHasil === 0): ?>
      <section class="kosong">
        <?php if ($adaCari): ?>
          <h3>Produk Tidak Ditemukan</h3>
          <p>Coba kata kunci atau kategori lain untuk menemukan barang yang kamu cari.</p>
          <a class="btn btn-primary" href="<?= e(url('/')) ?>">Lihat Semua Produk</a>
        <?php else: ?>
          <h3>Belum Ada Barang</h3>
          <p>Belum ada barang yang diposting. Produk akan muncul di sini setelah penjual mengunggahnya.</p>
          <?php if ($adalahPenjual): ?>
            <a class="btn btn-primary" href="<?= e(url('produk/posting')) ?>">+ Posting Barang Pertama</a>
          <?php elseif (is_role('admin')): ?>
            <a class="btn btn-primary" href="<?= e(url('admin')) ?>">Buka Panel Admin</a>
          <?php elseif (!$sudahLogin): ?>
            <a class="btn btn-primary" href="<?= e(url('login')) ?>">Masuk / Daftar</a>
          <?php endif; ?>
        <?php endif; ?>
      </section>
    <?php else: ?>
      <div class="grid-produk">
        <?php foreach ($produkTampil as $produk):
          $id        = (int) $produk['id'];
          $urlDetail = url('produk/detail', ['id' => $id]);
          $disimpan  = adaDiWishlist($id);
        ?>
          <article class="kartu">
            <div class="kartu-foto">
              <a href="<?= e($urlDetail) ?>" style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;">
                <?php if (!empty($produk['foto_utama'])): ?>
                  <img src="<?= e(url($produk['foto_utama'])) ?>" alt="<?= e($produk['judul']) ?>" loading="lazy" decoding="async" />
                <?php else: ?>
                  <span>Belum ada foto</span>
                <?php endif; ?>
              </a>
              <span class="kartu-kondisi"><?= e($produk['kondisi']) ?></span>

              <?php if (!is_role('admin')): ?>
                <form class="kartu-wishlist" action="<?= e(url('aksi/wishlist')) ?>" method="POST">
                  <?= csrf_field() ?>
                  <input type="hidden" name="aksi" value="wishlist" />
                  <input type="hidden" name="id" value="<?= $id ?>" />
                  <button type="submit"
                    class="<?= $disimpan ? 'disimpan' : '' ?>"
                    aria-label="<?= $disimpan ? 'Hapus dari wishlist' : 'Simpan ke wishlist' ?>"
                    title="<?= $disimpan ? 'Hapus dari wishlist' : 'Simpan ke wishlist' ?>">
                    <?= $disimpan ? '&#9829;' : '&#9825;' ?>
                  </button>
                </form>
              <?php endif; ?>
            </div>

            <div class="kartu-isi">
              <h3><a href="<?= e($urlDetail) ?>"><?= e($produk['judul']) ?></a></h3>

              <p class="kartu-harga">
                <?= rupiah((int) $produk['harga']) ?>
                <?php if ($produk['bisa_nego']): ?><small>Nego</small><?php endif; ?>
              </p>

              <p class="kartu-meta">
                <span>Uk. <?= e($produk['ukuran']) ?></span>
                <span>&middot;</span>
                <span><?= e($produk['lokasi']) ?></span>
              </p>

              <p class="kartu-meta">
                <span><?= e($produk['toko']) ?></span>
                <span>&middot;</span>
                <span class="kartu-rating">&#9733; <?= e(number_format((float) $produk['rating_toko'], 1)) ?></span>
                <span>(<?= (int) $produk['ulasan_toko'] ?>)</span>
              </p>

              <div class="kartu-aksi">
                <a class="btn btn-outline btn-sm" href="<?= e($urlDetail) ?>">Detail</a>

                <?php if (!is_role('admin')): ?>
                  <form action="<?= e(url('aksi/wishlist')) ?>" method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="aksi" value="cart" />
                    <input type="hidden" name="id" value="<?= $id ?>" />
                    <input type="hidden" name="qty" value="1" />
                    <button type="submit" class="btn-sm" aria-label="Tambah ke keranjang" title="Tambah ke keranjang">
                      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/>
                        <path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>
                      </svg>
                    </button>
                  </form>
                <?php endif; ?>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if ($totalHalaman > 1): ?>
      <nav class="paginasi" aria-label="Halaman">
        <?php if ($halaman > 1): ?>
          <a href="<?= e(query_url(['hal' => $halaman - 1])) ?>">&laquo; Sebelumnya</a>
        <?php endif; ?>

        <?php foreach (range(1, $totalHalaman) as $i): ?>
          <?php if ($i === $halaman): ?>
            <span class="aktif"><?= $i ?></span>
          <?php else: ?>
            <a href="<?= e(query_url(['hal' => $i])) ?>"><?= $i ?></a>
          <?php endif; ?>
        <?php endforeach; ?>

        <?php if ($halaman < $totalHalaman): ?>
          <a href="<?= e(query_url(['hal' => $halaman + 1])) ?>">Berikutnya &raquo;</a>
        <?php endif; ?>
      </nav>
    <?php endif; ?>
    </div>

    <script>
      (function () {
        var live = document.getElementById('katalog-live');
        if (!live || !window.fetch || !window.DOMParser) return;

        function loadKatalog(href, push) {
          live.style.opacity = '0.6';
          fetch(href, { credentials: 'same-origin' })
            .then(function (r) { return r.ok ? r.text() : Promise.reject(); })
            .then(function (html) {
              var doc = new DOMParser().parseFromString(html, 'text/html');
              var nextLive = doc.getElementById('katalog-live');
              if (!nextLive) {
                window.location.href = href;
                return;
              }
              live.innerHTML = nextLive.innerHTML;
              if (push) history.pushState({ url: href }, '', href);
              var katHidden = document.getElementById('cari-kategori-hidden');
              var nextKatHidden = doc.getElementById('cari-kategori-hidden');
              if (katHidden && nextKatHidden) katHidden.value = nextKatHidden.value;
            })
            .catch(function () {
              window.location.href = href;
            })
            .finally(function () {
              live.style.opacity = '';
            });
        }

        live.addEventListener('click', function (e) {
          var link = e.target.closest('.kategori-rail .kategori-item, .paginasi a');
          if (!link) return;
          var href = link.getAttribute('href');
          if (!href) return;
          e.preventDefault();
          loadKatalog(href, true);
        });

        window.addEventListener('popstate', function () {
          loadKatalog(window.location.href, false);
        });
      })();
    </script>

    <div class="strip-info">
      <div class="strip-kartu">
        <span class="ikon" aria-hidden="true">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
          </svg>
        </span>
        <div>
          <h3>Dana Ditahan Aman</h3>
          <p>Uang baru diteruskan ke penjual setelah barang kamu konfirmasi diterima.</p>
        </div>
      </div>
      <div class="strip-kartu">
        <span class="ikon" aria-hidden="true">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>
          </svg>
        </span>
        <div>
          <h3>Barang Dicek</h3>
          <p>Setiap produk divalidasi admin sebelum tampil di katalog utama.</p>
        </div>
      </div>
      <div class="strip-kartu hijau">
        <span class="ikon" aria-hidden="true">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="m2 7 4.41-4.41A2 2 0 0 1 7.83 2h8.34a2 2 0 0 1 1.42.59L22 7"/>
            <path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/><path d="M15 22v-4a2 2 0 0 0-2-2h-2a2 2 0 0 0-2 2v4"/>
          </svg>
        </span>
        <div>
          <h3>Mulai Jualan</h3>
          <p>Buka toko gratis dan jangkau ribuan pembeli barang preloved.</p>
        </div>
      </div>
    </div>
  </main>

<?php require dirname(__DIR__) . '/partials/footer.php'; ?>
