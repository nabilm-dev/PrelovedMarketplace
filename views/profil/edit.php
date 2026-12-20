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
      <form action="<?= e(url('profil/edit')) ?>" method="POST" enctype="multipart/form-data" class="stack">
        <?= csrf_field() ?>

        <section class="panel">
          <h3>Foto Profil</h3>
          <div class="row-actions" style="gap:18px;">
            <?php if ($profil['foto'] !== ''): ?>
              <img src="<?= e(url($profil['foto'])) ?>" alt="Foto Profil" style="width:84px;height:84px;border-radius:50%;object-fit:cover;border:2px solid var(--line);" />
            <?php endif; ?>
            <div class="form-group mb-0" style="flex:1;min-width:240px;">
              <label for="foto_profil">Ganti Foto Profil</label>
              <input type="file" id="foto_profil" name="foto_profil" accept="image/jpeg, image/png, image/webp" />
              <small>Format JPG, PNG, atau WEBP. Maksimal 2 MB.</small>
            </div>
          </div>
        </section>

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
          <p><small>Alamat ini otomatis dipakai saat checkout.</small></p>
          <div class="form-group">
            <label for="alamat">Alamat Lengkap</label>
            <textarea id="alamat" name="alamat" rows="3" maxlength="255" placeholder="Nama jalan, nomor rumah, RT/RW"><?= e($profil['alamat']) ?></textarea>
          </div>
          <div class="grid-2">
            <div class="form-group mb-0">
              <label for="provinsi">Provinsi</label>
              <select id="provinsi" name="provinsi">
                <option value="">-- Pilih Provinsi --</option>
                <?php foreach ($daftarProvinsi as $provinsi): ?>
                  <option value="<?= e($provinsi) ?>" <?= $profil['provinsi'] === $provinsi ? 'selected' : '' ?>><?= e($provinsi) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group mb-0">
              <label for="kota">Kota / Kabupaten</label>
              <input type="text" id="kota" name="kota" value="<?= e($profil['kota']) ?>" placeholder="Contoh: Kota Bandung" maxlength="100" />
            </div>
            <div class="form-group mb-0">
              <label for="kecamatan">Kecamatan</label>
              <input type="text" id="kecamatan" name="kecamatan" value="<?= e($profil['kecamatan']) ?>" placeholder="Contoh: Sukajadi" maxlength="100" />
            </div>
            <div class="form-group mb-0">
              <label for="kode_pos">Kode Pos</label>
              <input type="text" id="kode_pos" name="kode_pos" value="<?= e($profil['kode_pos']) ?>" placeholder="40123" pattern="[0-9]{5}" maxlength="5" />
            </div>
          </div>
        </section>

        <div class="row-actions">
          <button type="submit" class="btn-lg">Simpan Perubahan</button>
          <a class="btn btn-outline btn-lg" href="<?= e(url('profil/' . ($adalahPenjual ? 'penjual' : 'pembeli'))) ?>">Batal</a>
        </div>
      </form>
    <?php endif; ?>
  </main>

<?php require dirname(__DIR__) . '/partials/footer.php'; ?>
