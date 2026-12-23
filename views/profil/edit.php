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

$pageTitle = 'Edit Akun - Narahika Preloved Store';
require dirname(__DIR__) . '/partials/header.php';
?>

  <main>
    <div class="page-head">
      <div>
        <h1>Edit Akun</h1>
        <p>Perbarui data akun pribadi kamu.</p>
      </div>
      <div class="row-actions" style="gap:8px;">
        <?php if (!is_role('admin')): ?>
          <a class="btn btn-outline" href="<?= e(url('profil/alamat')) ?>">Edit Alamat</a>
        <?php endif; ?>
        <a class="btn btn-outline" href="<?= e(is_role('admin') ? url('admin') : url('profil/' . ($adalahPenjual ? 'penjual' : 'pembeli'))) ?>"><?= is_role('admin') ? 'Kembali ke Panel Admin' : 'Kembali ke Profil' ?></a>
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
      <section class="panel" style="display:flex;align-items:center;gap:16px;flex-wrap:wrap;margin-bottom:18px;">
        <?php
        $avatarAction  = url('aksi/profil/foto');
        $avatarField   = 'foto_profil';
        $fotoTampil    = $profil['foto'] !== '' ? $profil['foto'] : (string) ($toko['logo'] ?? '');
        $avatarSrc     = $fotoTampil !== '' ? url($fotoTampil) : '';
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

        <div class="row-actions">
          <button type="submit" class="btn-lg">Simpan Perubahan</button>
          <a class="btn btn-outline btn-lg" href="<?= e(url('profil/' . ($adalahPenjual ? 'penjual' : 'pembeli'))) ?>">Batal</a>
        </div>
      </form>
    <?php endif; ?>
  </main>

<?php require dirname(__DIR__) . '/partials/footer.php'; ?>
