<?php
$sudahLogin      = isset($_SESSION['user_id']);
$role            = $_SESSION['role'] ?? 'buyer';
$adalahPenjual   = $sudahLogin && $role === 'seller';
$profil          = $profil ?? null;
$stats           = $stats ?? ['total_beli' => 0, 'pesanan_aktif' => 0, 'total_ulasan' => 0, 'rating_diberi' => 0.0];
$ulasanDiberikan = $ulasanDiberikan ?? [];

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
      <section class="panel">
        <div class="page-head" style="margin-bottom:0;">
          <div class="row-actions" style="gap:16px;">
            <?php if (!empty($profil['foto'])): ?>
              <img src="<?= e(url($profil['foto'])) ?>" alt="Foto Profil" style="width:76px;height:76px;border-radius:50%;object-fit:cover;border:2px solid var(--line);" />
            <?php endif; ?>
            <div>
              <h1 style="font-size:1.65rem;margin-bottom:4px;"><?= e($profil['nama']) ?></h1>
              <p style="margin-bottom:4px;">
                <span class="badge badge-brand">Pembeli</span>
                <?php if (!empty($profil['kota']) || !empty($profil['provinsi'])): ?>
                  &middot; <?= e(trim(($profil['kota'] ?? '') . ', ' . ($profil['provinsi'] ?? ''), ', ')) ?>
                <?php endif; ?>
              </p>
              <small>Bergabung sejak <?= e(date('d M Y', strtotime($profil['created_at']))) ?></small>
            </div>
          </div>

          <div class="row-actions">
            <a class="btn btn-primary btn-sm" href="<?= e(url('profil/edit')) ?>">Edit Profil</a>
            <a class="btn btn-outline btn-sm" href="<?= e(url('profil/riwayat', ['peran' => 'pembeli'])) ?>">Riwayat Pembelian</a>
            <?php if (!$adalahPenjual && $role !== 'admin'): ?>
              <a class="btn btn-outline btn-sm" href="<?= e(url('seller/daftar')) ?>">Daftar Jadi Penjual</a>
            <?php elseif ($role === 'admin'): ?>
              <a class="btn btn-outline btn-sm" href="<?= e(url('admin')) ?>">Panel Admin</a>
            <?php endif; ?>
            <a class="btn btn-outline btn-sm" href="<?= e(url('logout')) ?>" style="color:var(--danger);border-color:var(--danger);">Keluar</a>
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
          <a class="btn btn-outline btn-sm" href="<?= e(url('profil/edit')) ?>">Ubah Alamat</a>
        </div>
        <p class="mb-0"><?= !empty($profil['alamat']) ? e($profil['alamat']) : '<em class="text-muted">Belum diatur.</em>' ?></p>
      </section>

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

      <?php require dirname(__DIR__) . '/partials/notifikasi.php'; ?>
    <?php endif; ?>
  </main>

<?php require dirname(__DIR__) . '/partials/footer.php'; ?>
