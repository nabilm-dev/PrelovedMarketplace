<?php
$sudahLogin    = isset($_SESSION['user_id']);
$role          = $_SESSION['role'] ?? 'buyer';
$adalahPenjual = $sudahLogin && $role === 'seller';

$row    = $profil ?? null;
$profil = [
    'alamat'    => '',
    'kecamatan' => '',
    'kota'      => '',
    'provinsi'  => '',
    'kode_pos'  => '',
];
if (is_array($row)) {
    $profil = array_merge($profil, array_map(fn($v) => (string) ($v ?? ''), $row));
}

$daftarProvinsi = daftarProvinsi();
$kelurahanSaved = '';
if (preg_match('/^Kel\.\/Desa\s+([^,]+)(?:,\s*)?/i', $profil['alamat'], $mKel)) {
    $kelurahanSaved = trim($mKel[1]);
}
$error  = $_SESSION['flash_error'] ?? '';
$sukses = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_error'], $_SESSION['flash_success']);

$pageTitle = 'Edit Alamat - Narahika Preloved Store';
require dirname(__DIR__) . '/partials/header.php';
?>

  <main>
    <div class="page-head">
      <div>
        <h1>Edit Alamat</h1>
        <p>Atur alamat pengiriman utama (dan alamat pickup toko jika kamu penjual).</p>
      </div>
      <div class="row-actions" style="gap:8px;">
        <a class="btn btn-outline" href="<?= e(url('profil/edit')) ?>">Edit Akun</a>
        <a class="btn btn-outline" href="<?= e(url('profil/' . ($adalahPenjual ? 'penjual' : 'pembeli'))) ?>">Kembali ke Profil</a>
      </div>
    </div>

    <?php if ($error !== ''): ?><p class="pesan pesan-error"><?= e($error) ?></p><?php endif; ?>
    <?php if ($sukses !== ''): ?><p class="pesan pesan-sukses"><?= e($sukses) ?></p><?php endif; ?>

    <?php if (!$sudahLogin): ?>
      <section class="kosong">
        <h3>Masuk Dulu, Yuk</h3>
        <p>Halaman ini hanya bisa dibuka setelah kamu masuk ke akun.</p>
        <a class="btn btn-primary" href="<?= e(url('login')) ?>">Masuk / Daftar</a>
      </section>
    <?php else: ?>
      <form action="<?= e(url('profil/alamat')) ?>" method="POST" class="stack">
        <?= csrf_field() ?>

        <section class="panel">
          <h3>Alamat Utama</h3>
          <p><small>Alamat ini otomatis dipakai saat checkout (pilih wilayah se-Indonesia sampai kelurahan/desa).</small></p>
          <div class="grid-2">
            <div class="form-group">
              <label for="provinsi">Provinsi</label>
              <select id="provinsi" name="provinsi">
                <option value="">-- Pilih Provinsi --</option>
                <?php foreach ($daftarProvinsi as $provinsi): ?>
                  <option value="<?= e($provinsi) ?>" <?= $profil['provinsi'] === $provinsi ? 'selected' : '' ?>><?= e($provinsi) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label for="kota">Kota / Kabupaten</label>
              <select id="kota" name="kota" data-current="<?= e($profil['kota']) ?>">
                <option value=""><?= $profil['kota'] !== '' ? e($profil['kota']) : '-- Pilih Kota / Kabupaten --' ?></option>
                <?php if ($profil['kota'] !== ''): ?>
                  <option value="<?= e($profil['kota']) ?>" selected><?= e($profil['kota']) ?></option>
                <?php endif; ?>
              </select>
            </div>
            <div class="form-group">
              <label for="kecamatan">Kecamatan</label>
              <select id="kecamatan" name="kecamatan" data-current="<?= e($profil['kecamatan']) ?>">
                <option value=""><?= $profil['kecamatan'] !== '' ? e($profil['kecamatan']) : '-- Pilih Kecamatan --' ?></option>
                <?php if ($profil['kecamatan'] !== ''): ?>
                  <option value="<?= e($profil['kecamatan']) ?>" selected><?= e($profil['kecamatan']) ?></option>
                <?php endif; ?>
              </select>
            </div>
            <div class="form-group">
              <label for="kelurahan">Kelurahan / Desa</label>
              <select id="kelurahan" name="kelurahan" data-current="<?= e($kelurahanSaved) ?>">
                <option value=""><?= $kelurahanSaved !== '' ? e($kelurahanSaved) : '-- Pilih Kelurahan / Desa --' ?></option>
                <?php if ($kelurahanSaved !== ''): ?>
                  <option value="<?= e($kelurahanSaved) ?>" selected><?= e($kelurahanSaved) ?></option>
                <?php endif; ?>
              </select>
            </div>
          </div>
          <div class="grid-2">
            <div class="form-group">
              <label for="kode_pos">Kode Pos</label>
              <input type="text" id="kode_pos" name="kode_pos" value="<?= e($profil['kode_pos']) ?>" placeholder="40123" pattern="[0-9]{5}" maxlength="5" />
            </div>
          </div>
          <div class="form-group <?= (!empty($toko) && ($toko['status_verifikasi'] ?? '') === 'terverifikasi') ? '' : 'mb-0' ?>">
            <label for="alamat">Detail Alamat (Jalan, Nomor Rumah, RT/RW, Patokan)</label>
            <textarea id="alamat" name="alamat" rows="3" maxlength="255" placeholder="Contoh: Jl. Merdeka No. 12, RT 02/RW 05"><?= e($profil['alamat']) ?></textarea>
          </div>

          <?php if (!empty($toko) && ($toko['status_verifikasi'] ?? '') === 'terverifikasi'): ?>
            <label class="mb-0" style="display:flex;align-items:center;gap:8px;cursor:pointer;font-weight:500;">
              <input type="checkbox" name="sync_toko" value="1" checked style="width:auto;margin:0;" />
              <span>Gunakan juga sebagai alamat pickup toko (<?= e((string) ($toko['nama_toko'] ?? 'Toko')) ?>)</span>
            </label>
          <?php endif; ?>
        </section>

        <div class="row-actions">
          <button type="submit" class="btn-lg">Simpan Alamat</button>
          <a class="btn btn-outline btn-lg" href="<?= e(url('profil/' . ($adalahPenjual ? 'penjual' : 'pembeli'))) ?>">Batal</a>
        </div>
      </form>
    <?php endif; ?>
  </main>

  <script src="<?= e(url('assets/js/wilayah.js')) ?>?v=2"></script>
  <script>
    initWilayahDropdowns({ provId: 'provinsi', kotaId: 'kota', kecId: 'kecamatan', kelId: 'kelurahan' });
  </script>

<?php require dirname(__DIR__) . '/partials/footer.php'; ?>
