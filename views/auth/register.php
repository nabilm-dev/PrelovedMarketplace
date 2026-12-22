<?php
$error = $_SESSION["flash_error"] ?? "";
$nama  = $_SESSION["flash_nama"] ?? "";
$email = $_SESSION["flash_email"] ?? "";

unset($_SESSION["flash_error"], $_SESSION["flash_nama"], $_SESSION["flash_email"]);
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet" />
  <script>
    if (localStorage.getItem('nrhk-theme') === 'dark' || (!('nrhk-theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
      document.documentElement.classList.add('dark');
    }
  </script>
  <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>?v=<?= @filemtime(BASE_PATH . '/public/assets/css/style.css') ?: 1 ?>" />
  <title>Daftar - Narahika</title>
</head>
<body class="auth-page">
  <div class="auth-topbar">
    <a class="merek" href="<?= e(url('/')) ?>">
      <svg class="merek-svg" style="width:36px;height:36px;" viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <path d="M42 24C42 15 58 15 58 24C58 30 50 32 50 37" stroke="currentColor" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>
        <path d="M50 37L23 51C17 54 15 61 17 72C19 82 29 85 41 82C52 79 64 68 64 58C64 50 55 48 50 55C45 48 36 50 36 58C36 65 41 71 46 75" stroke="currentColor" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>
        <path d="M50 37L77 51C83 54 85 61 83 72C81 82 71 85 59 82C56 81 54 80 52 79" stroke="currentColor" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>
      </svg>
      <span class="merek-text">
        <span class="merek-title" style="font-size:17px;">NARAHIKA</span>
        <span class="merek-sub">PRELOVED MARKETPLACE</span>
      </span>
    </a>
    <a class="btn btn-outline btn-sm" href="<?= e(url('/')) ?>">Kembali ke Beranda</a>
  </div>

  <main>
    <div class="kotak-auth">
      <h2>Buat Akun Baru</h2>
      <p class="auth-sub">Gabung di Narahika untuk berburu barang preloved berkualitas.</p>

      <?php if ($error !== ""): ?>
        <p class="pesan pesan-error"><?= htmlspecialchars($error) ?></p>
      <?php endif; ?>

      <form action="<?= e(url('register/submit')) ?>" method="POST">
        <?= csrf_field() ?>
        <div class="kolom">
          <label for="nama">Nama lengkap</label>
          <input type="text" id="nama" name="nama" value="<?= htmlspecialchars($nama) ?>" maxlength="100" autocomplete="name" placeholder="Contoh: Raka Pratama" required />
        </div>

        <div class="kolom">
          <label for="email">Email</label>
          <input type="email" id="email" name="email" value="<?= htmlspecialchars($email) ?>" maxlength="150" autocomplete="email" placeholder="nama@email.com" required />
        </div>

        <div class="kolom">
          <label for="password">Password</label>
          <input type="password" id="password" name="password" minlength="8" autocomplete="new-password" placeholder="Minimal 8 karakter" required />
          <small>Minimal 8 karakter.</small>
        </div>

        <button type="submit">Daftar Sekarang</button>
      </form>

      <p class="pemisah">atau</p>

      <a class="tautan-google google" href="<?= e(url('auth/google')) ?>" style="display:flex;align-items:center;justify-content:center;text-decoration:none;">Daftar dengan Google</a>

      <p class="kaki">
        <a href="<?= e(url('login')) ?>">Sudah punya akun? Masuk</a>
      </p>
    </div>
  </main>
  <?php require dirname(__DIR__) . '/partials/password_toggle.php'; ?>
</body>
</html>
