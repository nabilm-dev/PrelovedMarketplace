<?php
$sudahLogin    = isset($_SESSION['user_id']);
$role          = $_SESSION['role'] ?? 'buyer';
$adalahPenjual = $sudahLogin && $role === 'seller';

$daftarProvinsi = daftarProvinsi();
$daftarKurir    = daftarKurir();

$asal   = $_GET['asal'] ?? 'Jawa Barat';
$tujuan = $_GET['tujuan'] ?? '';
$berat  = (int) ($_GET['berat'] ?? 1000);
$kurir  = $_GET['kurir'] ?? 'semua';

if (!in_array($asal, $daftarProvinsi, true)) {
    $asal = 'Jawa Barat';
}
if ($tujuan !== '' && !in_array($tujuan, $daftarProvinsi, true)) {
    $tujuan = '';
}
if ($berat < 1) {
    $berat = 1000;
}
if ($berat > 50000) {
    $berat = 50000;
}
if ($kurir !== 'semua' && !array_key_exists($kurir, $daftarKurir)) {
    $kurir = 'semua';
}

$hitung      = $tujuan !== '' && isset($_GET['tujuan']);
$hasilOngkir = $hitung ? ongkirSemuaKurir($asal, $tujuan, $berat) : [];
$zona        = $hitung ? zonaOngkir($asal, $tujuan) : null;
$jumlahKeranjang = (int) ($jumlahKeranjang ?? 0);
$jumlahWishlist  = (int) ($jumlahWishlist ?? 0);

$pageTitle = 'Cek Ongkir - Narahika Preloved Store';
require dirname(__DIR__) . '/partials/header.php';
?>

  <main>
    <div class="page-head">
      <div>
        <h1>Cek Ongkos Kirim</h1>
        <p>Perkiraan biaya pengiriman sebelum checkout berdasarkan jarak &amp; berat paket.</p>
      </div>
      <a class="btn btn-outline" href="<?= e(url('keranjang/checkout')) ?>">Kembali ke Checkout</a>
    </div>

    <div class="grid-2" style="align-items:start;">
      <section class="panel">
        <form action="<?= e(url('keranjang/ongkir')) ?>" method="GET" class="stack">
          <div class="form-group mb-0">
            <label for="asal">Dikirim dari (provinsi)</label>
            <select id="asal" name="asal" required>
              <?php foreach ($daftarProvinsi as $provinsi): ?>
                <option value="<?= e($provinsi) ?>" <?= $asal === $provinsi ? 'selected' : '' ?>><?= e($provinsi) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group mb-0">
            <label for="tujuan">Tujuan (provinsi)</label>
            <select id="tujuan" name="tujuan" required>
              <option value="">-- Pilih Provinsi --</option>
              <?php foreach ($daftarProvinsi as $provinsi): ?>
                <option value="<?= e($provinsi) ?>" <?= $tujuan === $provinsi ? 'selected' : '' ?>><?= e($provinsi) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group mb-0">
            <label for="berat">Berat Paket (gram)</label>
            <input type="number" id="berat" name="berat" value="<?= (int) $berat ?>" min="1" max="50000" step="100" required />
            <small>Contoh: 1 jaket &asymp; 900g, 1 pasang sepatu &asymp; 1100g.</small>
          </div>

          <div class="form-group mb-0">
            <label for="kurir">Kurir</label>
            <select id="kurir" name="kurir">
              <option value="semua" <?= $kurir === 'semua' ? 'selected' : '' ?>>Bandingkan semua kurir</option>
              <?php foreach ($daftarKurir as $kode => $info): ?>
                <option value="<?= e($kode) ?>" <?= $kurir === $kode ? 'selected' : '' ?>><?= e($info['nama']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="row-actions">
            <button type="submit">Cek Ongkir</button>
            <a class="btn btn-outline" href="<?= e(url('keranjang/ongkir')) ?>">Reset</a>
          </div>
        </form>
      </section>

      <section class="panel">
        <h3>Hasil Perhitungan</h3>
        <?php if (!$hitung): ?>
          <p class="text-muted mb-0">Pilih provinsi tujuan lalu tekan <strong>Cek Ongkir</strong> untuk melihat tarif.</p>
        <?php else: ?>
          <p>
            <span class="badge badge-brand"><?= e($asal) ?> &rarr; <?= e($tujuan) ?></span>
            <span class="badge"><?= e($zona['label']) ?></span>
            <span class="badge"><?= (int) $berat ?> g (<?= (int) ceil($berat / 1000) ?> kg)</span>
          </p>

          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Kurir</th>
                  <th>Estimasi</th>
                  <th>Biaya</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($hasilOngkir as $kode => $opsi): ?>
                  <?php if ($kurir !== 'semua' && $kurir !== $kode) { continue; } ?>
                  <tr>
                    <td><strong><?= e($opsi['nama']) ?></strong></td>
                    <td><?= $opsi['estimasi'] ?></td>
                    <td><strong><?= rupiah((int) $opsi['biaya']) ?></strong></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </section>
    </div>
  </main>

<?php require dirname(__DIR__) . '/partials/footer.php'; ?>
