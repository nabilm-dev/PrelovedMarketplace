<?php
$sudahLogin       = isset($_SESSION['user_id']);
$role             = $_SESSION['role'] ?? 'buyer';
$adalahPenjual    = $sudahLogin && $role === 'seller';
$userId           = (int) ($_SESSION['user_id'] ?? 0);
$toko             = $toko ?? null;
$produkToko       = $produkToko ?? [];
$ulasanPembeli    = $ulasanPembeli ?? [];
$pesananPenjual   = $pesananPenjual ?? [];
$transaksiSelesai = (int) ($transaksiSelesai ?? 0);

$adalahPemilikToko = $toko !== null && $sudahLogin && (int) $toko['user_id'] === $userId;

$error  = $_SESSION['flash_error'] ?? '';
$sukses = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_error'], $_SESSION['flash_success']);

$pageTitle = ($toko !== null ? $toko['nama_toko'] . ' - ' : '') . ($adalahPemilikToko ? 'Seller Centre' : 'Profil Penjual') . ' - Narahika Preloved Store';
require dirname(__DIR__) . '/partials/header.php';
?>

  <main>
    <?php if ($error !== ''): ?><p class="pesan pesan-error"><?= e($error) ?></p><?php endif; ?>
    <?php if ($sukses !== ''): ?><p class="pesan pesan-sukses"><?= e($sukses) ?></p><?php endif; ?>

    <?php if ($toko === null): ?>
      <section class="kosong">
        <h2>Profil Toko Tidak Ditemukan</h2>
        <p>Toko belum terdaftar atau parameter toko tidak valid.</p>
        <a class="btn btn-primary" href="<?= e(url('/')) ?>">Kembali ke Katalog</a>
      </section>
    <?php else:
      $idToko    = (int) $toko['id_toko'];
      $namaToko  = (string) $toko['nama_toko'];
      $inisial   = strtoupper(substr($namaToko, 0, 1));
      $lokasi    = trim(($toko['kota'] ?? '') . ', ' . ($toko['provinsi'] ?? ''), ', ');
      $rating    = number_format((float) ($toko['rating'] ?? 0), 1);
      $jmlUlasan = (int) ($toko['jumlah_ulasan'] ?? 0);
    ?>

      <?php if ($adalahPemilikToko):
        $hitungPesanan = ['menunggu' => 0, 'dibayar' => 0, 'dikirim' => 0, 'selesai' => 0, 'retur' => 0];
        foreach ($pesananPenjual as $ps) {
            $st = (string) ($ps['status'] ?? '');
            if ($st === 'sengketa') {
                $st = 'retur';
            }
            if (array_key_exists($st, $hitungPesanan)) {
                $hitungPesanan[$st]++;
            }
        }

        $produkAktif    = 0;
        $produkMenunggu = 0;
        $produkTerjual  = 0;
        foreach ($produkToko as $pr) {
            if ($pr['status'] === 'aktif') {
                $produkAktif++;
            } elseif ($pr['status'] === 'menunggu') {
                $produkMenunggu++;
            } elseif ($pr['status'] === 'terjual') {
                $produkTerjual++;
            }
        }
        $pesananTerbaru = array_slice($pesananPenjual, 0, 5);
      ?>
        <!-- Header Seller Centre -->
        <section class="seller-hero">
          <div class="seller-hero-left">
            <?php
            $avatarAction  = url('aksi/toko/foto');
            $avatarField   = 'foto_toko';
            $avatarSrc     = !empty($toko['logo']) ? url($toko['logo']) : '';
            $avatarInitial = $inisial;
            $avatarTitle   = 'Ganti Foto Profil Toko';
            require dirname(__DIR__) . '/partials/avatar_uploader.php';
            ?>
            <div>
              <div class="toko-banner-title-row">
                <h1><?= e($namaToko) ?></h1>
                <?php if ($toko['status_verifikasi'] === 'terverifikasi'): ?>
                  <span class="toko-verified-pill">Terverifikasi</span>
                <?php else: ?>
                  <span class="badge badge-warn"><?= e(ucfirst($toko['status_verifikasi'])) ?></span>
                <?php endif; ?>
              </div>
              <p class="toko-banner-loc" style="margin-bottom:0;">
                <?= e($lokasi !== '' ? $lokasi : 'Indonesia') ?> &middot;
                <span class="kartu-rating">&#9733; <?= e($rating) ?></span> (<?= $jmlUlasan ?> ulasan) &middot;
                Bergabung <?= e(date('d M Y', strtotime($toko['created_at']))) ?>
              </p>
            </div>
          </div>

          <div class="row-actions">
            <a class="btn btn-primary btn-sm" href="<?= e(url('toko/detail', ['id' => $idToko])) ?>">Lihat Etalase Toko</a>
            <a class="btn btn-outline btn-sm" href="<?= e(url('profil/edit')) ?>">Pengaturan</a>
            <a class="btn btn-outline btn-sm" href="<?= e(url('logout')) ?>" style="color:var(--danger);border-color:var(--danger-line);">Keluar</a>
          </div>
        </section>

        <!-- Ringkasan Tugas Penjual -->
        <section class="panel" style="margin-bottom:18px;">
          <div class="seller-sec-head">
            <div>
              <h3 style="margin-bottom:2px;">Yang Perlu Dilakukan</h3>
              <small>Pantau pesanan yang membutuhkan tindakanmu segera.</small>
            </div>
            <a class="btn btn-outline btn-sm" href="<?= e(url('profil/riwayat', ['peran' => 'penjual'])) ?>">Semua Pesanan</a>
          </div>
          <div class="seller-todo-grid">
            <a class="seller-todo-card <?= $hitungPesanan['dibayar'] > 0 ? 'highlight' : '' ?>" href="<?= e(url('profil/riwayat', ['peran' => 'penjual', 'status' => 'dibayar'])) ?>">
              <strong class="seller-todo-num"><?= $hitungPesanan['dibayar'] ?></strong>
              <span class="seller-todo-label">Perlu Dikirim</span>
            </a>
            <a class="seller-todo-card" href="<?= e(url('profil/riwayat', ['peran' => 'penjual', 'status' => 'dikirim'])) ?>">
              <strong class="seller-todo-num"><?= $hitungPesanan['dikirim'] ?></strong>
              <span class="seller-todo-label">Sedang Dikirim</span>
            </a>
            <a class="seller-todo-card" href="<?= e(url('profil/riwayat', ['peran' => 'penjual', 'status' => 'menunggu'])) ?>">
              <strong class="seller-todo-num"><?= $hitungPesanan['menunggu'] ?></strong>
              <span class="seller-todo-label">Menunggu Bayar</span>
            </a>
            <a class="seller-todo-card <?= $hitungPesanan['retur'] > 0 ? 'warn' : '' ?>" href="<?= e(url('profil/riwayat', ['peran' => 'penjual', 'status' => 'retur'])) ?>">
              <strong class="seller-todo-num"><?= $hitungPesanan['retur'] ?></strong>
              <span class="seller-todo-label">Pengajuan Retur</span>
            </a>
          </div>
        </section>

        <!-- Performa & Saldo Toko -->
        <section class="seller-kpi-grid" style="margin-bottom:18px;">
          <div class="seller-kpi-card">
            <span class="seller-kpi-label">Saldo Toko Tersedia</span>
            <strong class="seller-kpi-val" style="color:var(--brand);"><?= rupiah((int) ($toko['saldo'] ?? 0)) ?></strong>
            <a class="seller-kpi-link" href="<?= e(url('seller/saldo')) ?>">Tarik Saldo</a>
          </div>
          <div class="seller-kpi-card">
            <span class="seller-kpi-label">Produk Aktif</span>
            <strong class="seller-kpi-val"><?= $produkAktif ?></strong>
            <small class="text-muted"><?= $produkMenunggu ?> menunggu &middot; <?= $produkTerjual ?> terjual</small>
          </div>
          <div class="seller-kpi-card">
            <span class="seller-kpi-label">Transaksi Selesai</span>
            <strong class="seller-kpi-val"><?= $transaksiSelesai ?></strong>
            <small class="text-muted">Total <?= count($pesananPenjual) ?> pesanan masuk</small>
          </div>
          <div class="seller-kpi-card">
            <span class="seller-kpi-label">Rating Performa</span>
            <strong class="seller-kpi-val">&#9733; <?= e($rating) ?></strong>
            <small class="text-muted">Dari <?= $jmlUlasan ?> ulasan pembeli</small>
          </div>
        </section>

        <!-- Pesanan Terbaru & Info Toko -->
        <div class="grid-2" style="align-items:start;margin-bottom:18px;">
          <section class="panel mb-0">
            <div class="seller-sec-head">
              <h3 style="margin:0;">Pesanan Terbaru Masuk</h3>
              <a href="<?= e(url('profil/riwayat', ['peran' => 'penjual'])) ?>"><small>Lihat Semua</small></a>
            </div>
            <?php if (!$pesananTerbaru): ?>
              <p class="mb-0 text-muted"><em>Belum ada pesanan masuk ke tokomu.</em></p>
            <?php else: ?>
              <div class="stack" style="gap:10px;">
                <?php foreach ($pesananTerbaru as $ps): ?>
                  <div class="panel-soft" style="padding:12px 14px;display:flex;justify-content:space-between;align-items:center;gap:10px;">
                    <div style="min-width:0;">
                      <a href="<?= e(url('pembayaran/status', ['nomor' => $ps['nomor']])) ?>" style="font-weight:700;display:block;"><?= e($ps['nomor']) ?></a>
                      <small style="display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= e($ps['barang']) ?> &middot; <?= e($ps['lawan']) ?></small>
                    </div>
                    <div style="text-align:right;flex-shrink:0;">
                      <strong style="display:block;font-size:13.5px;"><?= rupiah((int) $ps['total']) ?></strong>
                      <span class="badge <?= $ps['status'] === 'dibayar' ? 'badge-brand' : ($ps['status'] === 'selesai' ? 'badge-ok' : '') ?>"><?= e(ucfirst($ps['status'])) ?></span>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </section>

          <section class="panel mb-0">
            <div class="seller-sec-head">
              <h3 style="margin:0;">Informasi Toko &amp; Rekening</h3>
              <a class="btn btn-outline btn-sm" href="<?= e(url('seller/saldo')) ?>">Kelola Saldo</a>
            </div>
            <p style="font-size:13.5px;margin-bottom:12px;"><?= !empty($toko['deskripsi']) ? e($toko['deskripsi']) : '<em class="text-muted">Belum ada deskripsi toko.</em>' ?></p>
            <div class="panel-soft" style="padding:12px 14px;margin-bottom:10px;">
              <small style="display:block;margin-bottom:4px;">Alamat Pickup &amp; Kontak</small>
              <strong><?= e(!empty($toko['alamat_pickup']) ? $toko['alamat_pickup'] : ($lokasi !== '' ? $lokasi : '-')) ?></strong>
              <?php if (!empty($toko['no_hp'])): ?>
                <small style="display:block;">HP/WA: <?= e($toko['no_hp']) ?></small>
              <?php endif; ?>
            </div>
            <div class="panel-soft" style="padding:12px 14px;">
              <small style="display:block;margin-bottom:4px;">Rekening Pencairan</small>
              <strong><?= e($toko['bank'] ?? '-') ?> &middot; <?= e($toko['no_rekening'] ?? '-') ?></strong>
              <small style="display:block;">a.n. <?= e($toko['nama_rekening'] ?? '-') ?></small>
            </div>
          </section>
        </div>

      <?php else: ?>
        <!-- Tampilan Profil Publik Penjual (untuk Pembeli / Pengunjung) -->
        <section class="panel">
          <div class="page-head" style="margin-bottom:0;">
            <div class="row-actions" style="gap:16px;">
              <?php if (!empty($toko['logo'])): ?>
                <img src="<?= e(url($toko['logo'])) ?>" alt="Logo Toko" style="width:76px;height:76px;border-radius:50%;object-fit:cover;border:2px solid var(--line);" />
              <?php else: ?>
                <div class="toko-banner-inisial"><?= e($inisial) ?></div>
              <?php endif; ?>
              <div>
                <h1 style="font-size:1.65rem;margin-bottom:4px;"><?= e($namaToko) ?></h1>
                <p style="margin-bottom:4px;">
                  <?php if ($toko['status_verifikasi'] === 'terverifikasi'): ?>
                    <span class="badge badge-ok">Terverifikasi</span>
                  <?php endif; ?>
                  <?= e($lokasi) ?>
                </p>
                <small>
                  <span class="kartu-rating">&#9733; <?= e($rating) ?></span>
                  (<?= $jmlUlasan ?> ulasan) &middot; <?= $transaksiSelesai ?> transaksi selesai &middot; Bergabung <?= e(date('d M Y', strtotime($toko['created_at']))) ?>
                </small>
              </div>
            </div>

            <div class="row-actions">
              <?php if ($toko['status_verifikasi'] === 'terverifikasi'): ?>
                <a class="btn btn-primary btn-sm" href="<?= e(url('toko/detail', ['id' => $idToko])) ?>">Kunjungi Etalase Toko</a>
              <?php endif; ?>
              <a class="btn btn-outline btn-sm" href="<?= e(url('chat', ['kepada' => (int) $toko['user_id']])) ?>">Chat Penjual</a>
            </div>
          </div>
        </section>

        <section class="panel">
          <h3>Tentang Toko</h3>
          <p class="mb-0"><?= !empty($toko['deskripsi']) ? e($toko['deskripsi']) : '<em class="text-muted">Belum ada deskripsi toko.</em>' ?></p>
        </section>
      <?php endif; ?>

      <section class="panel">
        <div class="seller-sec-head">
          <h3 style="margin:0;">Produk Toko (<?= count($produkToko) ?>)</h3>
          <?php if ($adalahPemilikToko): ?>
            <a class="btn btn-primary btn-sm" href="<?= e(url('produk/posting')) ?>">+ Posting Barang</a>
          <?php endif; ?>
        </div>
        <?php if (!$produkToko): ?>
          <p class="mb-0 text-muted"><em>Belum ada produk di toko ini.</em></p>
        <?php else: ?>
          <div class="table-wrap">
            <table>
              <thead>
                <tr><th>Barang</th><th>Kategori</th><th>Ukuran</th><th>Harga</th><th>Status</th><?php if ($adalahPemilikToko): ?><th>Aksi</th><?php endif; ?></tr>
              </thead>
              <tbody>
                <?php foreach ($produkToko as $produk): ?>
                  <tr>
                    <td>
                      <div style="display:flex;align-items:center;gap:10px;">
                        <?php if (!empty($produk['foto_utama'])): ?>
                          <img src="<?= e(url($produk['foto_utama'])) ?>" alt="<?= e($produk['judul']) ?>" style="width:48px;height:48px;object-fit:cover;border-radius:8px;border:1px solid var(--line);flex-shrink:0;" />
                        <?php else: ?>
                          <div style="width:48px;height:48px;border-radius:8px;border:1px solid var(--line);background:var(--surface-2);display:flex;align-items:center;justify-content:center;font-size:11px;color:var(--muted);flex-shrink:0;">No Foto</div>
                        <?php endif; ?>
                        <div>
                          <?php if ($produk['status'] === 'aktif'): ?>
                            <a href="<?= e(url('produk/detail', ['id' => (int) $produk['id_produk']])) ?>" style="font-weight:600;display:block;"><?= e($produk['judul']) ?></a>
                          <?php else: ?>
                            <strong style="display:block;"><?= e($produk['judul']) ?></strong>
                          <?php endif; ?>
                          <small class="text-muted"><?= e(labelKondisi((string) ($produk['kondisi'] ?? ''))) ?></small>
                        </div>
                      </div>
                    </td>
                    <td><?= e($produk['kategori']) ?></td>
                    <td><?= e($produk['ukuran']) ?></td>
                    <td><strong><?= rupiah((int) $produk['harga']) ?></strong></td>
                    <td>
                      <span class="badge <?= $produk['status'] === 'aktif' ? 'badge-ok' : ($produk['status'] === 'menunggu' ? 'badge-warn' : '') ?>">
                        <?= e(ucfirst($produk['status'])) ?>
                      </span>
                    </td>
                    <?php if ($adalahPemilikToko): ?>
                      <td>
                        <?php if ($produk['status'] !== 'terjual'): ?>
                          <div class="row-actions" style="gap:6px;">
                            <a class="btn btn-outline btn-sm" href="<?= e(url('produk/edit', ['id' => (int) $produk['id_produk']])) ?>">Edit</a>
                            <form action="<?= e(url('aksi/produk/hapus')) ?>" method="POST" onsubmit="return confirm('Hapus barang ini dari toko?');">
                              <?= csrf_field() ?>
                              <input type="hidden" name="id_produk" value="<?= (int) $produk['id_produk'] ?>" />
                              <button type="submit" class="btn-danger btn-sm">Hapus</button>
                            </form>
                          </div>
                        <?php else: ?>
                          <small class="text-muted">-</small>
                        <?php endif; ?>
                      </td>
                    <?php endif; ?>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </section>

      <section class="panel">
        <h3>Ulasan Pembeli</h3>
        <?php if (count($ulasanPembeli) === 0): ?>
          <p class="mb-0 text-muted"><em>Toko ini belum punya ulasan.</em></p>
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

      <?php if ($adalahPemilikToko): ?>
        <?php require dirname(__DIR__) . '/partials/notifikasi.php'; ?>
      <?php endif; ?>
    <?php endif; ?>
  </main>

<?php require dirname(__DIR__) . '/partials/footer.php'; ?>
