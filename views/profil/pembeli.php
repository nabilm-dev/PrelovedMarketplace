<?php
$sudahLogin      = isset($_SESSION['user_id']);
$role            = $_SESSION['role'] ?? 'buyer';
$adalahPenjual   = $sudahLogin && $role === 'seller';
$profil          = $profil ?? null;
$stats           = $stats ?? ['total_beli' => 0, 'pesanan_aktif' => 0, 'total_ulasan' => 0, 'rating_diberi' => 0.0];
$ulasanDiberikan = $ulasanDiberikan ?? [];
$pesananTerbaru  = $pesananTerbaru ?? [];

$pageTitle = 'Profil Pembeli - Narahika Preloved Store';
require dirname(__DIR__) . '/partials/header.php';
?>

  <main>
    <?php if (!$sudahLogin || !$profil): ?>
      <div class="page-head"><h1>Profil Pembeli</h1></div>
      <section class="kosong">
        <h3>Masuk Dulu, Yuk</h3>
        <p>Silakan masuk untuk melihat profil, riwayat, dan ulasan kamu.</p>
        <a class="btn btn-primary" href="<?= e(url('login')) ?>">Masuk / Daftar</a>
      </section>
    <?php else: ?>
      <?php if (!empty($_SESSION['flash_error'])): ?>
        <p class="pesan pesan-error"><?= e($_SESSION['flash_error']) ?></p>
        <?php unset($_SESSION['flash_error']); ?>
      <?php endif; ?>
      <?php if (!empty($_SESSION['flash_success'])): ?>
        <p class="pesan pesan-sukses"><?= e($_SESSION['flash_success']) ?></p>
        <?php unset($_SESSION['flash_success']); ?>
      <?php endif; ?>
      <section class="panel">
        <div class="page-head" style="margin-bottom:0;">
          <div class="row-actions" style="gap:16px;">
            <?php
            $avatarAction  = url('aksi/profil/foto');
            $avatarField   = 'foto_profil';
            $avatarSrc     = !empty($profil['foto']) ? url($profil['foto']) : '';
            $avatarInitial = mb_strtoupper(mb_substr((string) ($profil['nama'] ?? 'U'), 0, 1));
            $avatarTitle   = 'Ganti Foto Profil';
            require dirname(__DIR__) . '/partials/avatar_uploader.php';
            ?>
            <div class="toko-banner-info">
              <div class="toko-banner-title-row">
                <h1 style="margin:0;"><?= e($profil['nama']) ?></h1>
                <button type="button" id="btn-edit-nama-buyer" class="btn-icon-edit" title="Edit nama &amp; bio" aria-label="Edit nama dan bio" onclick="var m=document.getElementById('buyer-edit-modal');if(m.parentNode!==document.body){document.body.appendChild(m);}m.style.display='flex';">
                  <svg width="14" height="14" style="display:block;width:14px;height:14px;flex-shrink:0;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 1 1 3 3L7 19l-4 1 1-4Z"/></svg>
                </button>
                <span class="badge badge-brand">Pembeli</span>
              </div>
              <p style="margin:4px 0 0;">
                <?php if (!empty($profil['kota']) || !empty($profil['provinsi'])): ?>
                  <?= e(trim(($profil['kota'] ?? '') . ', ' . ($profil['provinsi'] ?? ''), ', ')) ?> &middot;
                <?php endif; ?>
                <small>Bergabung sejak <?= e(date('d M Y', strtotime($profil['created_at']))) ?></small>
              </p>
            </div>
          </div>

          <div class="row-actions">
            <?php if (!$adalahPenjual && $role !== 'admin'): ?>
              <a class="btn btn-primary btn-sm" href="<?= e(url('seller/daftar')) ?>">Daftar Jadi Penjual</a>
            <?php endif; ?>
            <a class="btn btn-outline btn-sm" href="<?= e(url('profil/edit')) ?>">Edit Akun</a>
            <a class="btn btn-outline btn-sm" href="<?= e(url('logout')) ?>" style="color:var(--danger);border-color:var(--danger-line);">Keluar</a>
          </div>
        </div>

        <?php if (!empty($profil['bio'])): ?>
          <p class="mt-12 mb-0"><?= e($profil['bio']) ?></p>
        <?php endif; ?>
      </section>

      <div class="stat-grid">
        <div class="stat-card"><small>Saldo Narahika</small><div class="stat-val" style="color:var(--brand);"><?= rupiah((int) ($profil['saldo'] ?? 0)) ?></div></div>
        <div class="stat-card"><small>Total Pembelian</small><div class="stat-val"><?= $stats['total_beli'] ?></div></div>
        <div class="stat-card"><small>Pesanan Aktif</small><div class="stat-val"><?= $stats['pesanan_aktif'] ?></div></div>
        <div class="stat-card"><small>Ulasan Diberikan</small><div class="stat-val"><?= $stats['total_ulasan'] ?></div></div>
        <div class="stat-card"><small>Rata-rata Rating Diberi</small><div class="stat-val"><?= e(number_format($stats['rating_diberi'], 1)) ?> / 5</div></div>
      </div>

      <section class="panel">
        <div class="page-head" style="margin-bottom:8px;">
          <h3>Alamat Pengiriman Utama</h3>
          <a class="btn btn-outline btn-sm" href="<?= e(url('profil/alamat')) ?>">Edit Alamat</a>
        </div>
        <?php if (!empty($profil['alamat'])): ?>
          <p class="mb-0">
            <strong><?= e($profil['nama']) ?></strong>
            <?= !empty($profil['no_hp']) ? ' &middot; ' . e($profil['no_hp']) : '' ?><br />
            <?= e($profil['alamat']) ?>
            <?php
            $wilayah = trim(implode(', ', array_filter([
                !empty($profil['kecamatan']) ? 'Kec. ' . $profil['kecamatan'] : '',
                $profil['kota'] ?? '',
                $profil['provinsi'] ?? '',
            ])));
            ?>
            <?php if ($wilayah !== ''): ?>
              <br /><small class="text-muted"><?= e($wilayah) ?><?= !empty($profil['kode_pos']) ? ' ' . e($profil['kode_pos']) : '' ?></small>
            <?php endif; ?>
          </p>
        <?php else: ?>
          <p class="mb-0"><em class="text-muted">Belum diatur. Lengkapi alamat agar proses checkout lebih cepat.</em></p>
        <?php endif; ?>
      </section>

      <section class="panel">
        <div class="page-head" style="margin-bottom:14px;">
          <div>
            <h3 style="margin-bottom:2px;">Pesanan Terbaru &amp; Aktif</h3>
            <small class="text-muted">Pantau pembayaran, resi pengiriman, dan konfirmasi penerimaan barang.</small>
          </div>
          <a class="btn btn-outline btn-sm" href="<?= e(url('profil/riwayat', ['peran' => 'pembeli'])) ?>">Semua Riwayat</a>
        </div>

        <?php if (count($pesananTerbaru) === 0): ?>
          <p class="mb-0 text-muted"><em>Belum ada transaksi pembelian. <a href="<?= e(url('/')) ?>">Jelajahi katalog</a></em></p>
        <?php else: ?>
          <div class="table-wrap">
            <table>
              <thead>
                <tr><th>No. Pesanan</th><th>Barang</th><th>Penjual</th><th>Total</th><th>Status</th><th>Aksi</th></tr>
              </thead>
              <tbody>
                <?php foreach ($pesananTerbaru as $ps): ?>
                  <tr>
                    <td>
                      <a href="<?= e(url('pembayaran/status', ['nomor' => $ps['nomor']])) ?>" style="font-weight:700;"><?= e($ps['nomor']) ?></a><br />
                      <small class="text-muted"><?= e(date('d M Y', strtotime($ps['created_at']))) ?></small>
                    </td>
                    <td><?= e($ps['barang']) ?></td>
                    <td><?= e($ps['lawan']) ?></td>
                    <td><strong><?= rupiah((int) $ps['total']) ?></strong></td>
                    <td>
                      <span class="badge <?= $ps['status'] === 'selesai' ? 'badge-ok' : ($ps['status'] === 'retur' || $ps['status'] === 'dibatalkan' ? 'badge-warn' : 'badge-brand') ?>">
                        <?= e(statusPesananLabel($ps['status'])) ?>
                      </span>
                    </td>
                    <td>
                      <div class="row-actions" style="gap:6px;">
                        <a class="btn btn-outline btn-sm" href="<?= e(url('pembayaran/status', ['nomor' => $ps['nomor']])) ?>">Detail</a>
                        <?php if ($ps['status'] === 'selesai' && empty($ps['sudah_ulas'])): ?>
                          <a class="btn btn-primary btn-sm" href="<?= e(url('profil/rating', ['kode' => $ps['nomor']])) ?>">Beri Rating</a>
                        <?php endif; ?>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </section>

      <?php require dirname(__DIR__) . '/partials/notifikasi.php'; ?>

      <section class="panel">
        <div class="page-head" style="margin-bottom:14px;">
          <h3>Ulasan yang Saya Berikan</h3>
          <a class="btn btn-outline btn-sm" href="<?= e(url('profil/rating')) ?>">Beri Rating Baru</a>
        </div>

        <?php if (count($ulasanDiberikan) === 0): ?>
          <p class="mb-0 text-muted"><em>Kamu belum pernah memberi ulasan.</em></p>
        <?php else: ?>
          <div class="table-wrap">
            <table>
              <thead>
                <tr><th>Tanggal</th><th>Toko</th><th>Produk</th><th>Rating</th><th>Ulasan</th></tr>
              </thead>
              <tbody>
                <?php foreach ($ulasanDiberikan as $ulasan): ?>
                  <tr>
                    <td><?= e(date('d M Y', strtotime($ulasan['created_at']))) ?></td>
                    <td><strong><?= e($ulasan['toko'] ?? '-') ?></strong></td>
                    <td><?= e($ulasan['produk'] ?? '-') ?></td>
                    <td>
                      <span class="kartu-rating"><?= str_repeat('&#9733;', (int) $ulasan['rating']) ?><?= str_repeat('&#9734;', 5 - (int) $ulasan['rating']) ?></span>
                      <small>(<?= (int) $ulasan['rating'] ?>/5)</small>
                    </td>
                    <td><?= e($ulasan['komentar'] ?? '') ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </section>
    <?php endif; ?>
  </main>

  <?php if ($sudahLogin && $profil !== null): ?>
    <div id="buyer-edit-modal" style="display:none;position:fixed;inset:0;z-index:9998;background:rgba(0,0,0,0.68);align-items:center;justify-content:center;padding:20px;" onclick="if(event.target===this)this.style.display='none';">
      <div class="panel" style="max-width:440px;width:100%;position:relative;margin:0;">
        <div class="page-head" style="margin-bottom:14px;">
          <h3 style="margin:0;">Edit Nama &amp; Bio</h3>
          <button type="button" aria-label="Tutup" onclick="document.getElementById('buyer-edit-modal').style.display='none';" style="background:none;border:none;color:var(--muted);font-size:22px;cursor:pointer;line-height:1;">&times;</button>
        </div>
        <form action="<?= e(url('aksi/profil/nama')) ?>" method="POST" class="stack">
          <?= csrf_field() ?>
          <div class="form-group">
            <label for="modal_nama_buyer">Nama Lengkap</label>
            <input type="text" id="modal_nama_buyer" name="nama" value="<?= e($profil['nama']) ?>" minlength="2" maxlength="100" required />
          </div>
          <div class="form-group mb-0">
            <label for="modal_bio_buyer">Bio Singkat</label>
            <textarea id="modal_bio_buyer" name="bio" rows="3" maxlength="300" placeholder="Ceritakan singkat tentang kamu..."><?= e((string) ($profil['bio'] ?? '')) ?></textarea>
          </div>
          <div class="row-actions" style="justify-content:flex-end;margin-top:6px;">
            <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('buyer-edit-modal').style.display='none';">Batal</button>
            <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
          </div>
        </form>
      </div>
    </div>
  <?php endif; ?>

<?php require dirname(__DIR__) . '/partials/footer.php'; ?>
