<?php
$sudahLogin    = isset($_SESSION['user_id']);
$role          = $_SESSION['role'] ?? 'buyer';
$adalahPenjual = $sudahLogin && $role === 'seller';

$semuaProduk     = $semuaProduk ?? daftarProduk();
$id              = (int) ($_GET['id'] ?? 0);
$produk          = produkById($semuaProduk, $id);
$jumlahWishlist  = (int) ($jumlahWishlist ?? 0);
$jumlahKeranjang = (int) ($jumlahKeranjang ?? 0);

$fotoList   = $produk['foto_list'] ?? [];
$jumlahFoto = count($fotoList);
$fotoAktif  = (int) ($_GET['foto'] ?? 1);
if ($fotoAktif < 1 || $fotoAktif > max(1, $jumlahFoto)) {
    $fotoAktif = 1;
}

$produkTokoLain = [];
if ($produk !== null) {
    foreach ($semuaProduk as $item) {
        if ($item['toko_id'] === $produk['toko_id'] && $item['id'] !== $produk['id']) {
            $produkTokoLain[] = $item;
        }
    }
    $produkTokoLain = array_slice($produkTokoLain, 0, 3);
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
          <div class="galeri-utama">
            <?php if ($jumlahFoto > 0): ?>
              <img src="<?= e(url($fotoList[$fotoAktif - 1])) ?>" alt="<?= e($produk['judul']) ?>" data-lightbox style="cursor:zoom-in;" title="Klik untuk perbesar" />
            <?php else: ?>
              <span class="text-muted">Belum ada foto produk</span>
            <?php endif; ?>
          </div>

          <?php if ($jumlahFoto > 1): ?>
            <div class="galeri-thumbs" style="margin-top:0;">
              <?php for ($i = 1; $i <= $jumlahFoto; $i++): ?>
                <?php if ($i === $fotoAktif): ?>
                  <button type="button" class="btn btn-primary btn-sm" disabled>Foto <?= $i ?></button>
                <?php else: ?>
                  <a class="btn btn-outline btn-sm" href="<?= e(url('produk/detail', ['id' => (int) $produk['id'], 'foto' => $i])) ?>">
                    Foto <?= $i ?>
                  </a>
                <?php endif; ?>
              <?php endfor; ?>
            </div>
          <?php endif; ?>
        </div>

        <div class="stack">
          <div class="panel" style="padding:14px 18px;">
            <div class="page-head" style="margin-bottom:0;">
              <div>
                <strong style="font-size:15px;"><?= e($produk['toko']) ?></strong>
                <div style="font-size:13px;color:var(--muted);">
                  <span class="kartu-rating">&#9733; <?= e(number_format((float) $produk['rating_toko'], 1)) ?></span>
                  (<?= (int) $produk['ulasan_toko'] ?> ulasan) &middot; <?= e($produk['lokasi']) ?>
                </div>
              </div>
              <div class="row-actions" style="gap:8px;">
                <a class="btn btn-outline btn-sm" href="<?= e(url('profil/penjual', ['id' => (int) $produk['toko_id']])) ?>">Lihat Profil Toko</a>
                <?php if (!$sudahLogin || (int) $_SESSION['user_id'] !== (int) $produk['user_id']): ?>
                  <a class="btn btn-primary btn-sm" href="<?= e(url('chat', ['user' => (int) $produk['user_id'], 'produk' => (int) $produk['id']])) ?>">Chat Penjual</a>
                <?php endif; ?>
              </div>
            </div>
          </div>

          <div class="panel">
            <div class="row-actions" style="margin-bottom:8px;">
              <span class="badge badge-brand"><?= e($produk['kategori']) ?></span>
              <span class="badge"><?= e($produk['kondisi']) ?></span>
              <span class="badge">Stok: 1</span>
              <?php if ($produk['bisa_nego']): ?>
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

            <div style="margin:14px 0 18px;">
              <small style="display:block;color:var(--muted);margin-bottom:4px;">Deskripsi Barang</small>
              <p class="mb-0" style="font-size:14.5px;line-height:1.55;"><?= nl2br(e($produk['deskripsi'])) ?></p>
            </div>

            <?php $sudahDiKeranjang = isset($_SESSION['keranjang'][(int) $produk['id']]); ?>
            <div class="row-actions" style="gap:10px;">
              <form action="<?= e(url('aksi/wishlist')) ?>" method="POST" style="flex:1;">
                <?= csrf_field() ?>
                <input type="hidden" name="aksi" value="cart" />
                <input type="hidden" name="id" value="<?= (int) $produk['id'] ?>" />
                <input type="hidden" name="qty" value="1" />
                <button type="submit" class="btn-outline btn-lg btn-block" <?= $sudahDiKeranjang ? 'disabled' : '' ?>>
                  <?= $sudahDiKeranjang ? '&#10003; Di Keranjang' : '+ Keranjang' ?>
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

            <?php if ($produk['bisa_nego'] && (!$sudahLogin || (int) $_SESSION['user_id'] !== (int) $produk['user_id'])): ?>
              <a class="btn btn-outline btn-block mt-12" style="border-color:var(--warn);color:var(--warn);" href="<?= e(url('chat', ['user' => (int) $produk['user_id'], 'produk' => (int) $produk['id'], 'nego' => 1])) ?>">
                Nego Harga ke Penjual
              </a>
            <?php endif; ?>
          </div>
        </div>
      </div>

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
              <article class="kartu">
                <div class="kartu-isi">
                  <h3><a href="<?= e(url('produk/detail', ['id' => (int) $lain['id']])) ?>"><?= e($lain['judul']) ?></a></h3>
                  <p class="kartu-harga"><?= rupiah((int) $lain['harga']) ?></p>
                  <p class="kartu-meta"><?= e($lain['kategori']) ?> &middot; Uk. <?= e($lain['ukuran']) ?> &middot; <?= e($lain['kondisi']) ?></p>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        </section>
      <?php endif; ?>
    <?php endif; ?>
  </main>

<?php require dirname(__DIR__) . '/partials/footer.php'; ?>
