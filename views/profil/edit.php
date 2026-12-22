<?php
$sudahLogin    = isset($_SESSION['user_id']);
$role          = $_SESSION['role'] ?? 'buyer';
$adalahPenjual = $sudahLogin && $role === 'seller';

$row    = $profil ?? null;
$profil = [
    'nama'      => $_SESSION['nama'] ?? '',
    'email'     => $_SESSION['email'] ?? '',
    'no_hp'     => '',
    'foto'      => '',
    'alamat'    => '',
    'kecamatan' => '',
    'kota'      => '',
    'provinsi'  => '',
    'kode_pos'  => '',
    'bio'       => '',
];
if (is_array($row)) {
    $profil = array_merge($profil, array_map(fn($v) => (string) ($v ?? ''), $row));
}

$daftarProvinsi = daftarProvinsi();
$error  = $_SESSION['flash_error'] ?? '';
$sukses = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_error'], $_SESSION['flash_success']);

$pageTitle = 'Edit Profil - Narahika Preloved Store';
require dirname(__DIR__) . '/partials/header.php';
?>

  <main>
    <div class="page-head">
      <div>
        <h1>Edit Profil</h1>
        <p>Perbarui data diri dan alamat utama untuk mempermudah checkout.</p>
      </div>
      <a class="btn btn-outline" href="<?= e(url('profil/' . ($adalahPenjual ? 'penjual' : 'pembeli'))) ?>">Kembali ke Profil</a>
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
      <section class="panel" style="display:flex;align-items:center;gap:16px;flex-wrap:wrap;margin-bottom:18px;">
        <?php
        $avatarAction  = url('aksi/profil/foto');
        $avatarField   = 'foto_profil';
        $avatarSrc     = $profil['foto'] !== '' ? url($profil['foto']) : '';
        $avatarInitial = mb_strtoupper(mb_substr((string) ($profil['nama'] ?? 'U'), 0, 1));
        $avatarTitle   = 'Ganti Foto Profil';
        require dirname(__DIR__) . '/partials/avatar_uploader.php';
        ?>
        <div>
          <h3 style="margin-bottom:4px;"><?= e($profil['nama']) ?></h3>
          <p class="mb-0"><small class="text-muted">Klik ikon pensil pada foto profil untuk mengganti gambar (JPG/PNG/WEBP, maks. 2 MB).</small></p>
        </div>
      </section>

      <form action="<?= e(url('profil/edit')) ?>" method="POST" enctype="multipart/form-data" class="stack">
        <?= csrf_field() ?>

        <section class="panel">
          <h3>Data Diri</h3>
          <div class="grid-2">
            <div class="form-group">
              <label for="nama">Nama Lengkap</label>
              <input type="text" id="nama" name="nama" value="<?= e($profil['nama']) ?>" maxlength="100" required />
            </div>
            <div class="form-group">
              <label for="email">Email</label>
              <input type="email" id="email" name="email" value="<?= e($profil['email']) ?>" maxlength="150" required />
            </div>
            <div class="form-group">
              <label for="no_hp">Nomor HP / WhatsApp</label>
              <input type="tel" id="no_hp" name="no_hp" value="<?= e($profil['no_hp']) ?>" placeholder="081234567890" pattern="[0-9+ ]{9,15}" />
            </div>
            <div class="form-group">
              <label for="bio">Tentang Saya</label>
              <textarea id="bio" name="bio" rows="3" maxlength="300" placeholder="Ceritakan singkat tentang kamu..."><?= e($profil['bio']) ?></textarea>
            </div>
          </div>
        </section>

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
              <select id="kelurahan" name="kelurahan">
                <option value="">-- Pilih Kelurahan / Desa --</option>
              </select>
            </div>
          </div>
          <div class="grid-2">
            <div class="form-group">
              <label for="kode_pos">Kode Pos</label>
              <input type="text" id="kode_pos" name="kode_pos" value="<?= e($profil['kode_pos']) ?>" placeholder="40123" pattern="[0-9]{5}" maxlength="5" />
            </div>
          </div>
          <div class="form-group mb-0">
            <label for="alamat">Detail Alamat (Jalan, Nomor Rumah, RT/RW, Patokan)</label>
            <textarea id="alamat" name="alamat" rows="3" maxlength="255" placeholder="Contoh: Jl. Merdeka No. 12, RT 02/RW 05"><?= e($profil['alamat']) ?></textarea>
          </div>
        </section>

        <div class="row-actions">
          <button type="submit" class="btn-lg">Simpan Perubahan Akun</button>
          <a class="btn btn-outline btn-lg" href="<?= e(url('profil/' . ($adalahPenjual ? 'penjual' : 'pembeli'))) ?>">Batal</a>
        </div>
      </form>

      <?php if (!empty($toko) && ($toko['status_verifikasi'] ?? '') === 'terverifikasi'): ?>
        <form action="<?= e(url('aksi/toko/update')) ?>" method="POST" enctype="multipart/form-data" class="stack mt-20">
          <?= csrf_field() ?>
          <section class="panel">
            <h3>Pengaturan Toko</h3>
            <p><small>Ubah nama toko, lokasi pickup se-Indonesia, deskripsi, atau logo toko tanpa perlu verifikasi ulang.</small></p>
            <div class="grid-2">
              <div class="form-group">
                <label for="edit_nama_toko">Nama Toko</label>
                <input type="text" id="edit_nama_toko" name="nama_toko" value="<?= e((string) ($toko['nama_toko'] ?? '')) ?>" minlength="3" maxlength="100" required />
              </div>
              <div class="form-group">
                <label for="edit_no_hp">No. HP / WhatsApp Toko</label>
                <input type="text" id="edit_no_hp" name="no_hp" value="<?= e((string) ($toko['no_hp'] ?? '')) ?>" maxlength="25" />
              </div>
            </div>
            <div class="grid-2">
              <div class="form-group">
                <label for="edit_provinsi">Provinsi</label>
                <select id="edit_provinsi" name="provinsi">
                  <option value="">-- Pilih Provinsi --</option>
                  <?php foreach ($daftarProvinsi as $prov): ?>
                    <option value="<?= e($prov) ?>" <?= ((string) ($toko['provinsi'] ?? '')) === $prov ? 'selected' : '' ?>><?= e($prov) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-group">
                <label for="edit_kota">Kota / Kabupaten</label>
                <select id="edit_kota" name="kota" data-current="<?= e((string) ($toko['kota'] ?? '')) ?>">
                  <option value=""><?= !empty($toko['kota']) ? e($toko['kota']) : '-- Pilih Kota / Kabupaten --' ?></option>
                  <?php if (!empty($toko['kota'])): ?>
                    <option value="<?= e($toko['kota']) ?>" selected><?= e($toko['kota']) ?></option>
                  <?php endif; ?>
                </select>
              </div>
              <div class="form-group">
                <label for="edit_kecamatan">Kecamatan</label>
                <select id="edit_kecamatan" name="kecamatan">
                  <option value="">-- Pilih Kecamatan --</option>
                </select>
              </div>
              <div class="form-group">
                <label for="edit_kelurahan">Kelurahan / Desa</label>
                <select id="edit_kelurahan" name="kelurahan">
                  <option value="">-- Pilih Kelurahan / Desa --</option>
                </select>
              </div>
            </div>
            <div class="form-group">
              <label for="edit_alamat_pickup">Detail Alamat Toko / Pickup</label>
              <input type="text" id="edit_alamat_pickup" name="alamat_pickup" value="<?= e((string) ($toko['alamat_pickup'] ?? '')) ?>" maxlength="255" />
            </div>
            <div class="form-group mb-0">
              <label for="edit_deskripsi">Deskripsi Toko</label>
              <textarea id="edit_deskripsi" name="deskripsi" rows="2" maxlength="500"><?= e((string) ($toko['deskripsi'] ?? '')) ?></textarea>
            </div>
          </section>
          <div class="row-actions">
            <button type="submit" class="btn-lg">Simpan Perubahan Toko</button>
          </div>
        </form>
      <?php endif; ?>
    <?php endif; ?>
  </main>

  <script src="<?= e(url('assets/js/wilayah.js')) ?>?v=2"></script>
  <script>
    initWilayahDropdowns({ provId: 'provinsi', kotaId: 'kota', kecId: 'kecamatan', kelId: 'kelurahan' });
    initWilayahDropdowns({ provId: 'edit_provinsi', kotaId: 'edit_kota', kecId: 'edit_kecamatan', kelId: 'edit_kelurahan' });
  </script>

<?php require dirname(__DIR__) . '/partials/footer.php'; ?>
