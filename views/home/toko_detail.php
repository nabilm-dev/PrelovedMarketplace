<?php
$namaToko  = (string) ($toko['nama_toko'] ?? 'Toko');
$inisial   = strtoupper(substr($namaToko, 0, 1));
$lokasi    = trim(($toko['kota'] ?? '') . (!empty($toko['provinsi']) ? ', ' . $toko['provinsi'] : ''));
$rating    = number_format((float) ($toko['rating'] ?? 0), 1);
$ulasan    = (int) ($toko['jumlah_ulasan'] ?? 0);
$idToko    = (int) ($toko['id_toko'] ?? 0);
$ownerId   = (int) ($toko['user_id'] ?? 0);
$gabung    = !empty($toko['created_at']) ? date('M Y', strtotime((string) $toko['created_at'])) : '-';

$pageTitle = $namaToko . ' - Toko Resmi | Narahika Preloved Store';
require dirname(__DIR__) . '/partials/header.php';
?>

  <main>
    <nav class="breadcrumb" aria-label="Breadcrumb">
      <a href="<?= e(url('/')) ?>">Beranda</a>
      <span>/</span>
      <a href="<?= e(url('toko')) ?>">Direktori Toko</a>
      <span>/</span>
      <span><?= e($namaToko) ?></span>
    </nav>

    <section class="toko-banner">
      <div class="toko-banner-left">
        <div class="toko-banner-profil">
          <?php if (!empty($toko['logo'])): ?>
            <img class="toko-banner-avatar" src="<?= e(url($toko['logo'])) ?>" alt="<?= e($namaToko) ?>" />
          <?php else: ?>
            <div class="toko-banner-inisial"><?= e($inisial) ?></div>
          <?php endif; ?>
          <div class="toko-banner-info">
            <div class="toko-banner-title-row">
              <h1><?= e($namaToko) ?></h1>
              <span class="toko-verified-pill">Terverifikasi</span>
            </div>
            <p class="toko-banner-loc"><?= e($lokasi !== '' ? $lokasi : 'Indonesia') ?></p>
            <div class="toko-banner-actions">
              <?php if (!$sudahLogin || (int) ($_SESSION['user_id'] ?? 0) !== $ownerId): ?>
                <a class="btn btn-primary btn-sm" href="<?= e(url('chat', ['user' => $ownerId])) ?>">Chat Penjual</a>
              <?php else: ?>
                <a class="btn btn-primary btn-sm" href="<?= e(url('profil/penjual')) ?>">Kembali ke Seller Centre</a>
                <a class="btn btn-outline btn-sm" href="<?= e(url('produk/posting')) ?>">+ Posting Barang</a>
              <?php endif; ?>
            </div>
          </div>
        </div>
        <?php if (!empty($toko['deskripsi'])): ?>
          <p class="toko-banner-desc"><?= e($toko['deskripsi']) ?></p>
        <?php endif; ?>
      </div>

      <div class="toko-stats-grid">
        <div class="toko-stat-item">
          <span class="toko-stat-label">Produk Aktif</span>
          <strong class="toko-stat-val"><?= count($produkTokoSemua) ?></strong>
        </div>
        <div class="toko-stat-item">
          <span class="toko-stat-label">Penilaian</span>
          <strong class="toko-stat-val">&#9733; <?= e($rating) ?> <small>(<?= $ulasan ?>)</small></strong>
        </div>
        <div class="toko-stat-item">
          <span class="toko-stat-label">Kota Asal</span>
          <strong class="toko-stat-val"><?= e((string) ($toko['kota'] ?: 'Indonesia')) ?></strong>
        </div>
        <div class="toko-stat-item">
          <span class="toko-stat-label">Terjual &amp; Bergabung</span>
          <strong class="toko-stat-val"><?= (int) ($transaksiSelesai ?? 0) ?> <small>&middot; <?= e($gabung) ?></small></strong>
        </div>
      </div>
    </section>

    <div id="toko-etalase-live">
    <section class="toko-toolbar">
      <div class="toko-tabs" role="tablist" aria-label="Kategori toko">
        <a class="toko-tab <?= $kategori === '' ? 'aktif' : '' ?>"
           href="<?= e(url('toko/detail', array_filter(['id' => $idToko, 'q' => $q, 'urutan' => $urutan !== 'terbaru' ? $urutan : '']))) ?>">
          Semua Produk (<?= count($produkTokoSemua) ?>)
        </a>
        <?php foreach ($kategoriToko as $kat): ?>
          <a class="toko-tab <?= $kategori === $kat ? 'aktif' : '' ?>"
             href="<?= e(url('toko/detail', array_filter(['id' => $idToko, 'kategori' => $kat, 'q' => $q, 'urutan' => $urutan !== 'terbaru' ? $urutan : '']))) ?>">
            <?= e($kat) ?>
          </a>
        <?php endforeach; ?>
      </div>

      <form action="<?= e(url('toko/detail')) ?>" method="GET" class="toko-filter-form">
        <input type="hidden" name="id" value="<?= $idToko ?>" />
        <?php if ($kategori !== ''): ?>
          <input type="hidden" name="kategori" value="<?= e($kategori) ?>" />
        <?php endif; ?>
        <?php if ($q !== ''): ?>
          <input type="hidden" name="q" value="<?= e($q) ?>" />
        <?php endif; ?>
        <small class="text-muted" style="white-space:nowrap;">
          <strong><?= count($produkTampil) ?></strong> produk<?php if ($q !== ''): ?> untuk &ldquo;<?= e($q) ?>&rdquo;<?php endif; ?>
        </small>
        <div class="row-actions" style="gap:8px;flex-wrap:nowrap;">
          <label for="toko-urutan" class="mb-0" style="font-size:13px;color:var(--muted);font-weight:600;">Urutkan:</label>
          <select id="toko-urutan" name="urutan" aria-label="Urutkan produk" onchange="this.form.submit()">
            <?php foreach ($daftarUrutan as $kode => $label): ?>
              <option value="<?= e($kode) ?>" <?= $urutan === $kode ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <?php if ($q !== '' || $kategori !== ''): ?>
          <a class="btn btn-outline btn-sm" href="<?= e(url('toko/detail', ['id' => $idToko])) ?>">Reset</a>
        <?php endif; ?>
      </form>
    </section>

    <?php if (empty($produkTampil)): ?>
      <?php $adalahPemilikToko = !empty($sudahLogin) && (int) ($_SESSION['user_id'] ?? 0) === (int) ($toko['user_id'] ?? 0); ?>
      <section class="kosong">
        <?php if ($q !== '' || $kategori !== ''): ?>
          <h3>Belum Ada Produk yang Cocok</h3>
          <p>Tidak ada produk di toko ini yang cocok dengan filter pencarianmu.</p>
          <a class="btn btn-primary" href="<?= e(url('toko/detail', ['id' => $idToko])) ?>">Lihat Semua Produk Toko</a>
        <?php elseif ($adalahPemilikToko): ?>
          <h3>Etalase Toko Masih Kosong</h3>
          <p>Belum ada barang aktif yang tampil untuk pembeli. Barang yang baru kamu posting akan masuk ke sini setelah lolos validasi admin.</p>
          <div class="row-actions" style="justify-content:center;gap:10px;">
            <a class="btn btn-primary" href="<?= e(url('produk/posting')) ?>">+ Posting Barang</a>
            <a class="btn btn-outline" href="<?= e(url('profil/penjual')) ?>">Kembali ke Seller Centre</a>
          </div>
        <?php else: ?>
          <h3>Etalase Masih Kosong</h3>
          <p>Toko ini belum memiliki produk aktif di etalase saat ini.</p>
          <a class="btn btn-outline" href="<?= e(url('toko')) ?>">Cari Toko Lain</a>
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
    </div>

    <section class="panel" style="margin-top:24px;">
      <h3>Ulasan Pembeli (<?= count($ulasanPembeli ?? []) ?>)</h3>
      <?php if (empty($ulasanPembeli)): ?>
        <p class="mb-0 text-muted"><em>Toko ini belum memiliki ulasan pembeli.</em></p>
      <?php else: ?>
        <div class="stack">
          <?php foreach ($ulasanPembeli as $ulasan): ?>
            <article class="panel-soft">
              <div class="row-actions" style="justify-content:space-between;">
                <strong><?= e($ulasan['pembeli']) ?></strong>
                <small><?= e(date('d M Y', strtotime($ulasan['created_at']))) ?></small>
              </div>
              <p style="margin:4px 0;">
                <span class="kartu-rating"><?= str_repeat('&#9733;', (int) $ulasan['rating']) ?><?= str_repeat('&#9734;', 5 - (int) $ulasan['rating']) ?></span>
                <small>(<?= (int) $ulasan['rating'] ?>/5)</small>
              </p>
              <?php if (!empty($ulasan['produk'])): ?>
                <p style="margin:0 0 4px;"><small>Produk: <?= e($ulasan['produk']) ?></small></p>
              <?php endif; ?>
              <p class="mb-0"><?= e($ulasan['komentar'] ?? '') ?></p>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

    <script>
      (function () {
        var live = document.getElementById('toko-etalase-live');
        if (!live || !window.fetch || !window.DOMParser) return;

        function loadEtalase(href, push) {
          live.style.opacity = '0.6';
          fetch(href, { credentials: 'same-origin' })
            .then(function (r) { return r.ok ? r.text() : Promise.reject(); })
            .then(function (html) {
              var doc = new DOMParser().parseFromString(html, 'text/html');
              var nextLive = doc.getElementById('toko-etalase-live');
              if (!nextLive) {
                window.location.href = href;
                return;
              }
              live.innerHTML = nextLive.innerHTML;
              if (push) history.pushState({ url: href }, '', href);
              if (window.initNrkSelects) window.initNrkSelects();
            })
            .catch(function () {
              window.location.href = href;
            })
            .finally(function () {
              live.style.opacity = '';
            });
        }

        live.addEventListener('click', function (e) {
          var link = e.target.closest('.toko-tabs .toko-tab, .toko-filter-form a');
          if (!link) return;
          var href = link.getAttribute('href');
          if (!href) return;
          e.preventDefault();
          loadEtalase(href, true);
        });

        window.addEventListener('popstate', function () {
          loadEtalase(window.location.href, false);
        });
      })();
    </script>
  </main>

<?php require dirname(__DIR__) . '/partials/footer.php'; ?>
