<?php
$sudahLogin    = isset($_SESSION['user_id']);
$role          = $_SESSION['role'] ?? 'buyer';
$adalahPenjual = $sudahLogin && $role === 'seller';
$userId        = (int) ($_SESSION['user_id'] ?? 0);
$peran         = $peran ?? ($adalahPenjual ? 'penjual' : 'pembeli');
$daftarStatus  = $daftarStatus ?? [
    'semua'               => 'Semua Status',
    'menunggu_pembayaran' => 'Menunggu Pembayaran',
    'dibayar'             => 'Dibayar',
    'diproses'            => 'Diproses',
    'dikirim'             => 'Dikirim',
    'selesai'             => 'Selesai',
    'retur'               => 'Diretur',
    'dibatalkan'          => 'Dibatalkan',
];
$filterStatus  = $filterStatus ?? 'semua';
$dataTampil    = $dataTampil ?? [];

$error = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_error']);

$pageTitle = 'Riwayat Transaksi - Narahika Preloved Store';
require dirname(__DIR__) . '/partials/header.php';
?>

  <main>
    <div class="page-head">
      <div>
        <h1>Riwayat Transaksi</h1>
        <p>Menampilkan <?= $peran === 'penjual' ? 'pesanan masuk sebagai penjual' : 'pesanan kamu sebagai pembeli' ?>.</p>
      </div>
      <?php if ($sudahLogin): ?>
        <div class="row-actions">
          <a class="btn <?= $peran === 'pembeli' ? 'btn-primary' : 'btn-outline' ?> btn-sm" href="<?= e(url('profil/riwayat', ['peran' => 'pembeli'])) ?>">Pembelian Saya</a>
          <?php if ($adalahPenjual): ?>
            <a class="btn <?= $peran === 'penjual' ? 'btn-primary' : 'btn-outline' ?> btn-sm" href="<?= e(url('profil/riwayat', ['peran' => 'penjual'])) ?>">Penjualan Saya</a>
          <?php endif; ?>
          <a class="btn btn-outline btn-sm" href="<?= e(url('profil/' . ($adalahPenjual ? 'penjual' : 'pembeli'))) ?>">Kembali ke Profil</a>
        </div>
      <?php endif; ?>
    </div>

    <?php if ($error !== ''): ?><p class="pesan pesan-error"><?= e($error) ?></p><?php endif; ?>

    <?php if (!$sudahLogin): ?>
      <section class="kosong">
        <h3>Masuk Dulu, Yuk</h3>
        <p>Riwayat transaksi hanya bisa dilihat setelah kamu masuk ke akun.</p>
        <a class="btn btn-primary" href="<?= e(url('login')) ?>">Masuk / Daftar</a>
      </section>
    <?php else: ?>
      <section class="panel" style="padding:14px 18px;">
        <form action="<?= e(url('profil/riwayat')) ?>" method="GET" class="row-actions">
          <input type="hidden" name="peran" value="<?= e($peran) ?>" />
          <label for="status" style="margin:0;">Filter Status:</label>
          <select id="status" name="status" style="width:auto;min-width:200px;">
            <?php foreach ($daftarStatus as $nilai => $label): ?>
              <option value="<?= e($nilai) ?>" <?= $filterStatus === $nilai ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
          <button type="submit" class="btn-sm">Terapkan</button>
          <a class="btn btn-soft btn-sm" href="<?= e(url('profil/riwayat', ['peran' => $peran])) ?>">Reset</a>
        </form>
      </section>

      <?php if (count($dataTampil) === 0): ?>
        <section class="kosong">
          <h3>Belum Ada Transaksi</h3>
          <p>Belum ada pesanan yang sesuai dengan filter ini.</p>
          <?php if (($filterStatus ?? 'semua') !== 'semua'): ?>
            <a class="btn btn-primary" href="<?= e(url('profil/riwayat', ['peran' => $peran])) ?>">Tampilkan Semua Transaksi</a>
          <?php else: ?>
            <a class="btn btn-primary" href="<?= e(url('/')) ?>">Jelajahi Katalog</a>
          <?php endif; ?>
        </section>
      <?php else: ?>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Kode Pesanan</th>
                <th>Tanggal</th>
                <th>Barang</th>
                <th><?= $peran === 'penjual' ? 'Pembeli' : 'Penjual' ?></th>
                <th>Total</th>
                <th>Status</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($dataTampil as $pesanan): ?>
                <tr>
                  <td><strong><?= e($pesanan['nomor']) ?></strong></td>
                  <td><?= e(date('d M Y', strtotime($pesanan['created_at']))) ?></td>
                  <td><?= e($pesanan['barang']) ?></td>
                  <td><?= e($pesanan['lawan']) ?></td>
                  <td><strong><?= rupiah((int) $pesanan['total']) ?></strong></td>
                  <td><span class="badge"><?= e(statusPesananLabel($pesanan['status'])) ?></span></td>
                  <td>
                    <div class="row-actions" style="gap:6px;">
                      <a class="btn btn-outline btn-sm" href="<?= e(url('pembayaran/status', ['nomor' => $pesanan['nomor']])) ?>">Detail</a>
                      <?php if ($peran === 'pembeli' && $pesanan['status'] === 'selesai' && (int) $pesanan['sudah_ulas'] === 0): ?>
                        <a class="btn btn-primary btn-sm" href="<?= e(url('profil/rating', ['kode' => $pesanan['nomor']])) ?>">Beri Rating</a>
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    <?php endif; ?>
  </main>

<?php require dirname(__DIR__) . '/partials/footer.php'; ?>
