<?php
$sudahLogin    = isset($_SESSION['user_id']);
$role          = $_SESSION['role'] ?? 'buyer';
$adalahPenjual = $sudahLogin && $role === 'seller';
$jumlahKeranjang = (int) ($jumlahNav ?? keranjangJumlahQty());
$jumlahWishlist  = (int) ($jumlahWishlist ?? 0);

$pageTitle = 'Checkout - Narahika Preloved Store';
require dirname(__DIR__) . '/partials/header.php';
?>

  <main>
    <nav class="breadcrumb" aria-label="Breadcrumb">
      <a href="<?= e(url('keranjang')) ?>">Keranjang</a>
      <span>/</span>
      <span><?= $tahap === 'kirim' ? 'Pilih Pengiriman &amp; Pembayaran' : 'Alamat Pengiriman' ?></span>
    </nav>

    <div class="page-head">
      <div>
        <h1>Checkout</h1>
        <p><?= $tahap === 'kirim' ? 'Pilih kurir pengiriman dan metode pembayaran.' : 'Lengkapi alamat pengiriman untuk menghitung ongkos kirim.' ?></p>
      </div>
    </div>

    <?php if ($jumlahItem === 0): ?>
      <section class="kosong">
        <h3>Keranjang Kosong</h3>
        <p>Isi keranjang dulu sebelum melakukan checkout.</p>
        <a class="btn btn-primary" href="<?= e(url('/')) ?>">Lihat Katalog</a>
      </section>
    <?php else: ?>
      <?php if (count($errors) > 0): ?>
        <div class="pesan pesan-error" style="display:block;">
          <strong>Periksa lagi isianmu:</strong>
          <ul class="mb-0" style="margin-top:6px;">
            <?php foreach ($errors as $pesan): ?>
              <li><?= e($pesan) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form action="<?= e(url('keranjang/checkout')) ?>" method="POST" class="sidebar-layout">
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="<?= $tahap === 'alamat' ? 'hitung' : 'buat' ?>" />

        <div class="stack">
          <section class="panel">
            <h3>Alamat Pengiriman</h3>
            <div class="grid-2">
              <div class="form-group">
                <label for="nama">Nama Penerima</label>
                <input type="text" id="nama" name="nama" value="<?= e($data['nama']) ?>" maxlength="100" required />
              </div>
              <div class="form-group">
                <label for="no_hp">Nomor HP</label>
                <input type="tel" id="no_hp" name="no_hp" value="<?= e($data['no_hp']) ?>" placeholder="081234567890" pattern="[0-9+ ]{9,15}" required />
              </div>
            </div>

            <div class="form-group">
              <label for="alamat">Alamat Lengkap</label>
              <textarea id="alamat" name="alamat" rows="3" maxlength="255" placeholder="Jalan, nomor rumah, RT/RW" required><?= e($data['alamat']) ?></textarea>
            </div>

            <div class="grid-2">
              <div class="form-group">
                <label for="provinsi">Provinsi</label>
                <select id="provinsi" name="provinsi" required>
                  <option value="">-- Pilih Provinsi --</option>
                  <?php foreach ($daftarProvinsi as $provinsi): ?>
                    <option value="<?= e($provinsi) ?>" <?= $data['provinsi'] === $provinsi ? 'selected' : '' ?>><?= e($provinsi) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-group">
                <label for="kota">Kota / Kabupaten</label>
                <input type="text" id="kota" name="kota" value="<?= e($data['kota']) ?>" maxlength="100" required />
              </div>
              <div class="form-group">
                <label for="kecamatan">Kecamatan</label>
                <input type="text" id="kecamatan" name="kecamatan" value="<?= e($data['kecamatan']) ?>" maxlength="100" required />
              </div>
              <div class="form-group">
                <label for="kode_pos">Kode Pos</label>
                <input type="text" id="kode_pos" name="kode_pos" value="<?= e($data['kode_pos']) ?>" pattern="[0-9]{5}" maxlength="5" />
              </div>
            </div>

            <div class="form-group mb-0">
              <label for="catatan">Catatan untuk Penjual (opsional)</label>
              <textarea id="catatan" name="catatan" rows="2" maxlength="200" placeholder="Contoh: tolong packing bubble wrap"><?= e($data['catatan']) ?></textarea>
              <small class="mt-12" style="display:block;">Asal pengiriman: <strong><?= e($asalProvinsi !== '' ? $asalProvinsi : 'belum diketahui') ?></strong> &middot; Total berat <?= $berat ?> g</small>
            </div>
          </section>

          <?php if ($tahap === 'kirim'): ?>
            <section class="panel">
              <div class="page-head" style="margin-bottom:12px;">
                <div>
                  <h3>Pilih Pengiriman</h3>
                  <p><small>Tujuan: <?= e($data['kota'] . ', ' . $data['provinsi']) ?> &middot; <?= e(zonaOngkir($asalProvinsi, $data['provinsi'])['label']) ?></small></p>
                </div>
                <a class="btn btn-outline btn-sm" href="<?= e(url('keranjang/ongkir', ['asal' => $asalProvinsi, 'tujuan' => $data['provinsi'], 'berat' => $berat])) ?>">Bandingkan Kurir</a>
              </div>

              <div class="stack" style="gap:10px;">
                <?php foreach ($opsiKurir as $kode => $opsi): ?>
                  <label class="method-card" for="kurir_<?= e($kode) ?>" style="margin:0;justify-content:space-between;">
                    <span class="row-actions">
                      <input type="radio" id="kurir_<?= e($kode) ?>" name="kurir" value="<?= e($kode) ?>" <?= $data['kurir'] === $kode ? 'checked' : '' ?> />
                      <span>
                        <strong><?= e($opsi['nama']) ?></strong><br />
                        <small>Estimasi <?= $opsi['estimasi'] ?></small>
                      </span>
                    </span>
                    <strong><?= rupiah((int) $opsi['biaya']) ?></strong>
                  </label>
                <?php endforeach; ?>
              </div>
            </section>
          <?php else: ?>
            <input type="hidden" name="kurir" value="<?= e($data['kurir']) ?>" />
          <?php endif; ?>
        </div>

        <aside class="panel sticky-box">
          <h3>Ringkasan Pesanan</h3>
          <div class="stack" style="gap:8px;margin-bottom:12px;">
            <?php foreach ($isi as $baris): ?>
              <div class="summary-row" style="padding:4px 0;">
                <span><?= e($baris['produk']['judul']) ?> <small>&times;<?= (int) $baris['qty'] ?></small></span>
                <strong><?= rupiah((int) $baris['subtotal']) ?></strong>
              </div>
            <?php endforeach; ?>
          </div>

          <div class="summary-row" style="border-top:1px solid var(--line);padding-top:10px;">
            <span>Subtotal (<?= $jumlahItem ?> barang)</span>
            <span><?= rupiah($subtotal) ?></span>
          </div>
          <div class="summary-row">
            <span>Ongkos Kirim</span>
            <span><?= $tahap === 'kirim' ? rupiah($ongkirTerpilih) : '<small>Pilih kurir dulu</small>' ?></span>
          </div>
          <div class="summary-row">
            <span>Biaya Layanan</span>
            <span><?= rupiah(2000) ?></span>
          </div>
          <div class="summary-row total">
            <span>Total</span>
            <span><?= rupiah($subtotal + $ongkirTerpilih + 2000) ?></span>
          </div>

          <div class="stack mt-12" style="gap:10px;">
            <?php if ($tahap === 'alamat'): ?>
              <button type="submit" class="btn-lg btn-block">Hitung Ongkir &amp; Lanjut</button>
            <?php else: ?>
              <button type="submit" class="btn-lg btn-block">Buat Pesanan</button>
            <?php endif; ?>
            <a class="btn btn-outline btn-block" href="<?= e(url('keranjang')) ?>">Kembali ke Keranjang</a>
          </div>
        </aside>
      </form>
    <?php endif; ?>
  </main>

<?php require dirname(__DIR__) . '/partials/footer.php'; ?>
