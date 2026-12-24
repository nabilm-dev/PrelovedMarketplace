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
        $hitungPesanan = ['menunggu_pembayaran' => 0, 'perlu_kirim' => 0, 'dikirim' => 0, 'selesai' => 0, 'retur' => 0];
        foreach ($pesananPenjual as $ps) {
            $st = (string) ($ps['status'] ?? '');
            if ($st === 'dibayar' || $st === 'diproses') {
                $hitungPesanan['perlu_kirim']++;
            } elseif ($st === 'sengketa' || $st === 'retur') {
                $hitungPesanan['retur']++;
            } elseif (array_key_exists($st, $hitungPesanan)) {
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
                  <button type="button" id="btn-edit-nama-toko" class="btn-icon-edit" title="Ubah nama &amp; deskripsi toko" aria-label="Ubah nama dan deskripsi toko">
                    <svg width="14" height="14" style="display:block;width:14px;height:14px;flex-shrink:0;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 1 1 3 3L7 19l-4 1 1-4Z"/></svg>
                  </button>
                  <span class="toko-verified-pill">Terverifikasi</span>
                <?php else: ?>
                  <span class="badge badge-warn"><?= e(ucfirst($toko['status_verifikasi'])) ?></span>
                <?php endif; ?>
              </div>
              <?php if ($toko['status_verifikasi'] === 'terverifikasi'): ?>
                <div id="toko-edit-modal" style="display:none;position:fixed;inset:0;z-index:9998;background:rgba(0,0,0,0.68);align-items:center;justify-content:center;padding:20px;">
                  <div class="panel" style="max-width:440px;width:100%;position:relative;margin:0;">
                    <div class="page-head" style="margin-bottom:14px;">
                      <h3 style="margin:0;">Edit Info Toko</h3>
                      <button type="button" id="toko-edit-close" aria-label="Tutup" style="background:none;border:none;color:var(--muted);font-size:22px;cursor:pointer;line-height:1;">&times;</button>
                    </div>
                    <form action="<?= e(url('aksi/toko/update')) ?>" method="POST" class="stack">
                      <?= csrf_field() ?>
                      <input type="hidden" name="redirect_to" value="/profil/penjual" />
                      <div class="form-group">
                        <label for="modal_nama_toko">Nama Toko</label>
                        <input type="text" id="modal_nama_toko" name="nama_toko" value="<?= e($namaToko) ?>" minlength="3" maxlength="100" required />
                      </div>
                      <div class="form-group">
                        <label for="modal_nama_pemilik">Nama Akun (Pemilik)</label>
                        <input type="text" id="modal_nama_pemilik" name="nama_pemilik" value="<?= e((string) ($_SESSION['nama'] ?? '')) ?>" minlength="2" maxlength="100" required />
                      </div>
                      <div class="form-group mb-0">
                        <label for="modal_deskripsi_toko">Deskripsi Toko</label>
                        <textarea id="modal_deskripsi_toko" name="deskripsi" rows="3" maxlength="500"><?= e((string) ($toko['deskripsi'] ?? '')) ?></textarea>
                      </div>
                      <div class="row-actions" style="justify-content:flex-end;margin-top:6px;">
                        <button type="button" id="toko-edit-cancel" class="btn btn-outline btn-sm">Batal</button>
                        <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
                      </div>
                    </form>
                  </div>
                </div>
                <script>
                  (function () {
                    var btn = document.getElementById('btn-edit-nama-toko');
                    var modal = document.getElementById('toko-edit-modal');
                    var closeBtn = document.getElementById('toko-edit-close');
                    var cancelBtn = document.getElementById('toko-edit-cancel');
                    var input = document.getElementById('modal_nama_toko');
                    if (!btn || !modal) return;
                    if (modal.parentNode !== document.body) {
                      document.body.appendChild(modal);
                    }
                    function tutup() { modal.style.display = 'none'; }
                    btn.addEventListener('click', function () {
                      modal.style.display = 'flex';
                      if (input) setTimeout(function () { input.focus(); }, 40);
                    });
                    if (closeBtn) closeBtn.addEventListener('click', tutup);
                    if (cancelBtn) cancelBtn.addEventListener('click', tutup);
                    modal.addEventListener('click', function (e) { if (e.target === modal) tutup(); });
                    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && modal.style.display === 'flex') tutup(); });
                  })();
                </script>
              <?php endif; ?>
              <p class="toko-banner-loc" style="margin-bottom:0;">
                <?= e($lokasi !== '' ? $lokasi : 'Indonesia') ?> &middot;
                <span class="kartu-rating">&#9733; <?= e($rating) ?></span> (<?= $jmlUlasan ?> ulasan) &middot;
                Bergabung <?= e(date('d M Y', strtotime($toko['created_at']))) ?>
              </p>
            </div>
          </div>

          <div class="row-actions">
            <a class="btn btn-primary btn-sm" href="<?= e(url('toko/detail', ['id' => $idToko])) ?>">Lihat Etalase Toko</a>
            <a class="btn btn-outline btn-sm" href="<?= e(url('profil/edit')) ?>">Edit Akun</a>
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
            <a class="seller-todo-card <?= $hitungPesanan['perlu_kirim'] > 0 ? 'highlight' : '' ?>" href="<?= e(url('profil/riwayat', ['peran' => 'penjual', 'status' => 'diproses'])) ?>">
              <strong class="seller-todo-num"><?= $hitungPesanan['perlu_kirim'] ?></strong>
              <span class="seller-todo-label">Perlu Dikirim</span>
            </a>
            <a class="seller-todo-card" href="<?= e(url('profil/riwayat', ['peran' => 'penjual', 'status' => 'dikirim'])) ?>">
              <strong class="seller-todo-num"><?= $hitungPesanan['dikirim'] ?></strong>
              <span class="seller-todo-label">Sedang Dikirim</span>
            </a>
            <a class="seller-todo-card" href="<?= e(url('profil/riwayat', ['peran' => 'penjual', 'status' => 'menunggu_pembayaran'])) ?>">
              <strong class="seller-todo-num"><?= $hitungPesanan['menunggu_pembayaran'] ?></strong>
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
        <div class="grid-2" style="align-items:stretch;margin-bottom:18px;">
          <section class="panel mb-0" style="height:100%;display:flex;flex-direction:column;">
            <div class="seller-sec-head">
              <h3 style="margin:0;">Pesanan Terbaru Masuk</h3>
              <a href="<?= e(url('profil/riwayat', ['peran' => 'penjual'])) ?>"><small>Lihat Semua</small></a>
            </div>
            <?php if (!$pesananTerbaru): ?>
              <div style="flex:1;display:flex;align-items:center;justify-content:center;padding:24px 0;">
                <p class="mb-0 text-muted"><em>Belum ada pesanan masuk ke tokomu.</em></p>
              </div>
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
                      <span class="badge <?= ($ps['status'] === 'dibayar' || $ps['status'] === 'diproses') ? 'badge-brand' : ($ps['status'] === 'selesai' ? 'badge-ok' : '') ?>"><?= e(statusPesananLabel((string) $ps['status'])) ?></span>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </section>

          <section class="panel mb-0" style="height:100%;">
            <div class="seller-sec-head">
              <h3 style="margin:0;">Informasi Toko &amp; Rekening</h3>
            </div>
            <p style="font-size:13.5px;margin-bottom:12px;"><?= !empty($toko['deskripsi']) ? e($toko['deskripsi']) : '<em class="text-muted">Belum ada deskripsi toko.</em>' ?></p>
            <div class="panel-soft" style="padding:12px 14px;margin-bottom:10px;display:flex;justify-content:space-between;align-items:flex-start;gap:10px;">
              <div>
                <small style="display:block;margin-bottom:4px;">Alamat Pickup &amp; Kontak</small>
                <strong><?= e(!empty($toko['alamat_pickup']) ? $toko['alamat_pickup'] : ($lokasi !== '' ? $lokasi : '-')) ?></strong>
                <?php if (!empty($toko['no_hp'])): ?>
                  <small style="display:block;">HP/WA: <?= e($toko['no_hp']) ?></small>
                <?php endif; ?>
              </div>
              <a class="btn btn-outline btn-sm" style="flex-shrink:0;" href="<?= e(url('profil/alamat')) ?>">Edit Alamat</a>
            </div>
            <div class="panel-soft" style="padding:12px 14px;display:flex;justify-content:space-between;align-items:flex-start;gap:10px;">
              <div>
                <small style="display:block;margin-bottom:4px;">Rekening Pencairan</small>
                <strong><?= e($toko['bank'] ?? '-') ?> &middot; <?= e($toko['no_rekening'] ?? '-') ?></strong>
                <small style="display:block;">a.n. <?= e($toko['nama_rekening'] ?? '-') ?></small>
              </div>
              <a class="btn btn-outline btn-sm" style="flex-shrink:0;" href="<?= e(url('seller/saldo')) ?>">Kelola Saldo</a>
            </div>
          </section>
        </div>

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
                          <a href="<?= e(url('produk/detail', ['id' => (int) $produk['id_produk']])) ?>" style="font-weight:600;display:block;"><?= e($produk['judul']) ?></a>
                          <small class="text-muted"><?= e(labelKondisi((string) ($produk['kondisi'] ?? ''))) ?></small>
                        </div>
                      </div>
                    </td>
                    <td><?= e($produk['kategori']) ?></td>
                    <td><?= e($produk['ukuran']) ?></td>
                    <td><strong><?= rupiah((int) $produk['harga']) ?></strong></td>
                    <td>
                      <span class="badge <?= $produk['status'] === 'aktif' ? 'badge-ok' : ($produk['status'] === 'menunggu' ? 'badge-warn' : ($produk['status'] === 'ditolak' ? 'badge-danger' : '')) ?>">
                        <?= e(ucfirst($produk['status'])) ?>
                      </span>
                      <?php if ($produk['status'] === 'ditolak' && !empty($produk['alasan_tolak'])): ?>
                        <small style="display:block;color:var(--danger);margin-top:4px;"><?= e($produk['alasan_tolak']) ?></small>
                      <?php endif; ?>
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

      <?php if ($adalahPemilikToko): ?>
        <?php require dirname(__DIR__) . '/partials/notifikasi.php'; ?>
      <?php endif; ?>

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
    <?php endif; ?>
  </main>

<?php require dirname(__DIR__) . '/partials/footer.php'; ?>
