<?php
$userId       = (int) ($_SESSION['user_id'] ?? 0);
$toko         = $toko ?? null;
$riwayatTarik = $penarikan ?? [];

$error  = $_SESSION['flash_error'] ?? '';
$sukses = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_error'], $_SESSION['flash_success']);

$pageTitle = 'Saldo & Penarikan - Narahika Preloved Store';
require dirname(__DIR__) . '/partials/header.php';
?>

  <main>
    <div class="page-head">
      <div>
        <h1>Saldo Toko &amp; Penarikan</h1>
        <p>Pantau pendapatan hasil penjualan dan ajukan pencairan ke rekeningmu.</p>
      </div>
      <a class="btn btn-outline" href="<?= e(url('profil/penjual')) ?>">Kembali ke Profil</a>
    </div>

    <?php if ($error !== ''): ?><p class="pesan pesan-error"><?= e($error) ?></p><?php endif; ?>
    <?php if ($sukses !== ''): ?><p class="pesan pesan-sukses"><?= e($sukses) ?></p><?php endif; ?>

    <?php if (!$toko): ?>
      <section class="kosong">
        <h3>Data Toko Tidak Ditemukan</h3>
        <p>Kamu belum memiliki toko aktif.</p>
        <a class="btn btn-primary" href="<?= e(url('seller/daftar')) ?>">Buka Toko</a>
      </section>
    <?php else: ?>
      <div class="grid-2" style="align-items:start;">
        <section class="panel">
          <small>Saldo Tersedia</small>
          <div class="detail-harga" style="margin:4px 0 8px;"><?= rupiah((int) $toko['saldo']) ?></div>
          <p class="mb-0"><small>Rekening tujuan: <strong><?= e($toko['bank'] ?? '-') ?> &middot; <?= e($toko['no_rekening'] ?? '-') ?></strong> (a.n. <?= e($toko['nama_rekening'] ?? '-') ?>)</small></p>
        </section>

        <section class="panel">
          <h3>Ajukan Penarikan Saldo</h3>
          <form action="<?= e(url('aksi/tarik-saldo')) ?>" method="POST" class="stack">
            <?= csrf_field() ?>
            <div class="form-group mb-0">
              <label for="jumlah">Jumlah Penarikan (Rp)</label>
              <input type="number" id="jumlah" name="jumlah" min="10000" max="<?= (int) $toko['saldo'] ?>" step="1000" placeholder="Minimal 10000" required />
              <small>Minimal penarikan Rp10.000.</small>
            </div>
            <button type="submit" <?= (int) $toko['saldo'] < 10000 ? 'disabled' : '' ?>>Tarik Saldo</button>
          </form>
        </section>
      </div>

      <section class="panel mt-20">
        <h3>Riwayat Penarikan</h3>
        <?php if (!$riwayatTarik): ?>
          <p class="mb-0 text-muted"><em>Belum ada pengajuan penarikan saldo.</em></p>
        <?php else: ?>
          <div class="table-wrap">
            <table>
              <thead>
                <tr><th>Tanggal</th><th>Jumlah</th><th>Rekening</th><th>Status</th></tr>
              </thead>
              <tbody>
                <?php foreach ($riwayatTarik as $rt): ?>
                  <tr>
                    <td><?= e(date('d M Y H:i', strtotime($rt['tanggal_tarik']))) ?></td>
                    <td><strong><?= rupiah((int) $rt['jumlah']) ?></strong></td>
                    <td><?= e($rt['bank'] . ' - ' . $rt['no_rekening']) ?></td>
                    <td><span class="badge"><?= e(ucfirst($rt['status'])) ?></span></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </section>
    <?php endif; ?>
  </main>

<?php require dirname(__DIR__) . '/partials/footer.php'; ?>
