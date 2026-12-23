<?php
$sudahLogin    = isset($_SESSION['user_id']);
$role          = $_SESSION['role'] ?? 'buyer';
$adalahPenjual = $sudahLogin && $role === 'seller';
$adalahAdmin   = $sudahLogin && $role === 'admin';
$namaUser      = (string) ($_SESSION['nama'] ?? '');
$namaDepan     = $namaUser !== '' ? explode(' ', trim($namaUser))[0] : 'Akun';

$jumlahWishlist       = (int) ($jumlahWishlist ?? 0);
$jumlahKeranjang      = (int) ($jumlahKeranjang ?? 0);

$qHeader              = (string) ($q ?? ($_GET['q'] ?? ''));
$kategoriHeader       = (string) ($kategori ?? ($_GET['kategori'] ?? ''));
$daftarKategoriHeader = $daftarKategori ?? [];
$currentPath          = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
?>
<!doctype html>
<html lang="id" class="scroll-smooth">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet" />
  <script>
    if (localStorage.getItem('nrhk-theme') === 'dark' || (!('nrhk-theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
      document.documentElement.classList.add('dark');
    } else {
      document.documentElement.classList.remove('dark');
    }
  </script>
  <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>?v=<?= @filemtime(BASE_PATH . '/public/assets/css/style.css') ?: 1 ?>" />
  <title><?= e($pageTitle ?? 'NARAHIKA — Preloved Marketplace Terpercaya') ?></title>
</head>

<body class="<?= e($bodyClass ?? '') ?>">
  <div class="utility-bar">
    <div class="container utility-inner">
      <div class="utility-left">
        <span class="utility-pill">REKBER NARAHIKA 100% AMAN</span>
        <span class="utility-desc">Dana diteruskan ke penjual setelah barang seken kamu cek &amp; sesuai deskripsi.</span>
      </div>
      <div class="utility-links">
        <a href="<?= e(url('toko')) ?>">Cari Toko</a>
        <span>&bull;</span>
        <a href="<?= e(url('/')) ?>">Bantuan &amp; Panduan</a>
        <?php if ($adalahPenjual): ?>
          <span>&bull;</span>
          <a href="<?= e(url('produk/posting')) ?>">Mulai Jualan</a>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <header class="situs">
    <div class="container">
      <div class="nav-baris">
        <a class="merek" href="<?= e(url('/')) ?>">
          <svg class="merek-svg" viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg" aria-label="Logo Narahika">
            <path d="M42 24C42 15 58 15 58 24C58 30 50 32 50 37" stroke="currentColor" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M50 37L23 51C17 54 15 61 17 72C19 82 29 85 41 82C52 79 64 68 64 58C64 50 55 48 50 55C45 48 36 50 36 58C36 65 41 71 46 75" stroke="currentColor" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M50 37L77 51C83 54 85 61 83 72C81 82 71 85 59 82C56 81 54 80 52 79" stroke="currentColor" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
          <span class="merek-text">
            <span class="merek-title">NARAHIKA</span>
            <span class="merek-sub">PRELOVED MARKETPLACE</span>
          </span>
        </a>

        <?php
          $sedangDiDetailToko = (bool) preg_match('#/toko/detail/?$#', $currentPath) && !empty($toko['id_toko']);
          $sedangCariToko     = !$sedangDiDetailToko && (bool) preg_match('#/toko/?$#', $currentPath);
          $searchAction       = $sedangDiDetailToko ? url('toko/detail') : ($sedangCariToko ? url('toko') : url('/'));
          $tipeAktif          = $sedangDiDetailToko ? 'toko_ini' : ($sedangCariToko ? 'toko' : 'barang');
          $labelTipeAktif     = $sedangDiDetailToko ? 'Di Toko Ini' : ($sedangCariToko ? 'Toko' : 'Barang');
          $searchPlaceholder  = $sedangDiDetailToko
              ? 'Cari produk di ' . (string) ($toko['nama_toko'] ?? 'toko ini') . '...'
              : ($sedangCariToko ? 'Cari nama toko, kota, atau provinsi...' : 'Cari iPhone seken, kamera mirrorless, sneakers...');
        ?>
        <form action="<?= e($searchAction) ?>" method="GET" class="cari-nav" role="search" id="form-cari-nav">
          <div class="cari-tipe-wrap" id="cari-tipe-wrap">
            <button type="button" class="cari-tipe-btn" id="cari-tipe-btn" aria-haspopup="listbox" aria-expanded="false">
              <span id="cari-tipe-label"><?= e($labelTipeAktif) ?></span>
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
            </button>
            <div class="cari-tipe-menu" id="cari-tipe-menu" role="listbox">
              <?php if ($sedangDiDetailToko): ?>
                <button type="button" class="cari-tipe-opt <?= $tipeAktif === 'toko_ini' ? 'aktif' : '' ?>" data-value="toko_ini" data-label="Di Toko Ini">Di Toko Ini</button>
              <?php endif; ?>
              <button type="button" class="cari-tipe-opt <?= $tipeAktif === 'barang' ? 'aktif' : '' ?>" data-value="barang" data-label="Barang">Barang</button>
              <button type="button" class="cari-tipe-opt <?= $tipeAktif === 'toko' ? 'aktif' : '' ?>" data-value="toko" data-label="Toko">Toko</button>
            </div>
          </div>
          <?php if ($sedangDiDetailToko): ?>
            <input type="hidden" name="id" id="cari-toko-id" value="<?= (int) $toko['id_toko'] ?>" />
          <?php endif; ?>
          <?php if ($kategoriHeader !== '' && !$sedangCariToko): ?>
            <input type="hidden" name="kategori" id="cari-kategori-hidden" value="<?= e($kategoriHeader) ?>" />
          <?php endif; ?>
          <input type="search" name="q" id="cari-input-nav" value="<?= e($qHeader) ?>"
            placeholder="<?= e($searchPlaceholder) ?>"
            maxlength="100" aria-label="Kata kunci pencarian" />
          <button type="submit" class="cari-submit-btn">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
            </svg>
            <span>Cari</span>
          </button>
        </form>
        <script>
          (function () {
            var wrap = document.getElementById('cari-tipe-wrap');
            var btn = document.getElementById('cari-tipe-btn');
            var menu = document.getElementById('cari-tipe-menu');
            var label = document.getElementById('cari-tipe-label');
            var form = document.getElementById('form-cari-nav');
            var input = document.getElementById('cari-input-nav');
            if (!wrap || !btn || !menu || !label || !form || !input) return;

            function closeMenu() {
              menu.classList.remove('open');
              btn.setAttribute('aria-expanded', 'false');
            }

            btn.addEventListener('click', function (e) {
              e.stopPropagation();
              var open = menu.classList.contains('open');
              menu.classList.toggle('open', !open);
              btn.setAttribute('aria-expanded', open ? 'false' : 'true');
            });

            document.addEventListener('click', function (e) {
              if (!wrap.contains(e.target)) closeMenu();
            });

            menu.querySelectorAll('.cari-tipe-opt').forEach(function (opt) {
              opt.addEventListener('click', function () {
                var val = this.getAttribute('data-value');
                label.textContent = this.getAttribute('data-label');
                menu.querySelectorAll('.cari-tipe-opt').forEach(function (o) { o.classList.remove('aktif'); });
                this.classList.add('aktif');
                closeMenu();

                var kat = document.getElementById('cari-kategori-hidden');
                var tokoId = document.getElementById('cari-toko-id');
                if (val === 'toko_ini') {
                  form.action = <?= json_encode(url('toko/detail')) ?>;
                  input.placeholder = <?= json_encode($sedangDiDetailToko ? ('Cari produk di ' . (string) ($toko['nama_toko'] ?? 'toko ini') . '...') : 'Cari di toko ini...') ?>;
                  if (tokoId) tokoId.disabled = false;
                  if (kat) kat.disabled = false;
                } else if (val === 'toko') {
                  form.action = <?= json_encode(url('toko')) ?>;
                  input.placeholder = 'Cari nama toko, kota, atau provinsi...';
                  if (tokoId) tokoId.disabled = true;
                  if (kat) kat.disabled = true;
                } else {
                  form.action = <?= json_encode(url('/')) ?>;
                  input.placeholder = 'Cari iPhone seken, kamera mirrorless, sneakers...';
                  if (tokoId) tokoId.disabled = true;
                  if (kat) kat.disabled = false;
                }
              });
            });
          })();
        </script>

        <div class="aksi-nav">
          <?php if ($adalahPenjual): ?>
            <a class="btn-jual-cta" href="<?= e(url('produk/posting')) ?>">+ Jual Barang</a>
          <?php endif; ?>

          <?php if (!is_role('admin')): ?>
            <a class="ikon-nav" id="nav-wishlist-link" href="<?= e(url('wishlist')) ?>" aria-label="Wishlist" title="Wishlist">
              <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>
              </svg>
              <?php if ($jumlahWishlist > 0): ?>
                <span class="lencana"><?= $jumlahWishlist ?></span>
              <?php endif; ?>
            </a>

            <a class="ikon-nav" id="nav-keranjang-link" href="<?= e(url('keranjang')) ?>" aria-label="Keranjang" title="Keranjang">
              <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/>
              </svg>
              <?php if ($jumlahKeranjang > 0): ?>
                <span class="lencana"><?= $jumlahKeranjang ?></span>
              <?php endif; ?>
            </a>
          <?php endif; ?>

          <a class="ikon-nav" href="<?= e(url('chat')) ?>" aria-label="Chat" title="Chat / Pesan">
            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>
            </svg>
          </a>

          <?php if ($sudahLogin): ?>
            <?php
            $jumlahNotifUnread = (int) ($jumlahNotifUnread ?? 0);
            $notifHeaderList   = $notifHeaderList ?? [];
            $profilNotifUrl    = is_role('admin') ? url('admin') : url('profil/' . ($adalahPenjual ? 'penjual' : 'pembeli'));
            ?>
            <div class="notif-nav-wrap">
              <button type="button" class="ikon-nav" id="btn-notif-nav" aria-label="Notifikasi" title="Notifikasi" onclick="toggleNotifMenu(event)">
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>
                </svg>
                <?php if ($jumlahNotifUnread > 0): ?>
                  <span class="lencana"><?= $jumlahNotifUnread ?></span>
                <?php endif; ?>
              </button>
              <div id="notif-dropdown" class="notif-dropdown" style="display:none;">
                <div class="notif-dropdown-head">
                  <strong>Notifikasi</strong>
                  <a href="<?= e($profilNotifUrl) ?>">Lihat Semua</a>
                </div>
                <?php if (!$notifHeaderList): ?>
                  <div class="notif-dropdown-empty">Belum ada notifikasi.</div>
                <?php else: ?>
                  <?php foreach ($notifHeaderList as $nh): ?>
                    <div class="notif-dropdown-row <?= empty($nh['dibaca']) ? 'unread' : '' ?>" data-notif-row>
                      <a href="<?= e(!empty($nh['link']) ? url($nh['link']) : $profilNotifUrl) ?>" class="notif-dropdown-item">
                        <strong><?= e($nh['judul']) ?></strong>
                        <span><?= e($nh['pesan']) ?></span>
                      </a>
                      <button type="button" class="notif-hapus-btn" onclick="hapusNotif(event, <?= (int) $nh['id_notifikasi'] ?>, this)" aria-label="Hapus notifikasi" title="Hapus notifikasi">&times;</button>
                    </div>
                  <?php endforeach; ?>
                <?php endif; ?>
              </div>
            </div>
          <?php endif; ?>

          <?php if ($sudahLogin): ?>
            <?php
            $profilUrl = is_role('admin')
                ? url('admin')
                : url('profil/' . ($adalahPenjual ? 'penjual' : 'pembeli'));
            ?>
            <a class="tombol-masuk" href="<?= e($profilUrl) ?>" title="<?= is_role('admin') ? 'Panel Admin' : 'Profil &amp; Menu Akun' ?>">
              <span class="avatar-mini"><?= e(mb_strtoupper(mb_substr($namaDepan, 0, 1))) ?></span>
              <span><?= e($namaDepan) ?></span>
            </a>
          <?php else: ?>
            <a class="tombol-masuk" href="<?= e(url('login')) ?>">Masuk</a>
          <?php endif; ?>

          <button type="button" class="theme-toggle" id="theme-toggle-btn" onclick="toggleTheme()" aria-label="Ganti Light / Dark Mode" title="Ganti Light / Dark Mode">
            <svg class="icon-sun" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
              <circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/>
            </svg>
            <svg class="icon-moon" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
              <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/>
            </svg>
          </button>
        </div>
      </div>
    </div>
  </header>

  <script>
    function toggleTheme() {
      var html = document.documentElement;
      var isDark = html.classList.toggle('dark');
      localStorage.setItem('nrhk-theme', isDark ? 'dark' : 'light');
    }

    function toggleNotifMenu(e) {
      e.stopPropagation();
      var menu = document.getElementById('notif-dropdown');
      if (!menu) return;
      menu.style.display = menu.style.display === 'none' ? 'block' : 'none';
    }

    document.addEventListener('click', function (e) {
      var menu = document.getElementById('notif-dropdown');
      var wrap = document.querySelector('.notif-nav-wrap');
      if (menu && wrap && !wrap.contains(e.target)) {
        menu.style.display = 'none';
      }
    });

    function hapusNotif(e, idNotif, btn) {
      if (e) {
        e.preventDefault();
        e.stopPropagation();
      }
      var body = new URLSearchParams();
      body.append('csrf_token', <?= json_encode(csrf_token()) ?>);
      body.append('id_notifikasi', String(idNotif));

      fetch(<?= json_encode(url('aksi/notifikasi/hapus')) ?>, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
          'X-Requested-With': 'XMLHttpRequest',
          'Accept': 'application/json'
        },
        body: body.toString()
      })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (data) {
        if (!data || !data.ok) return;
        document.querySelectorAll('[data-notif-row]').forEach(function (row) {
          var b = row.querySelector('.notif-hapus-btn');
          if (b && b === btn) {
            var parent = row.parentNode;
            row.remove();
            if (parent && !parent.querySelector('[data-notif-row]')) {
              var empty = document.createElement('div');
              empty.className = 'notif-dropdown-empty';
              empty.textContent = 'Belum ada notifikasi.';
              parent.appendChild(empty);
            }
          }
        });
        var badge = document.querySelector('#btn-notif-nav .lencana');
        if (badge) {
          if (data.unread > 0) {
            badge.textContent = String(data.unread);
          } else {
            badge.remove();
          }
        }
      })
      .catch(function () {});
    }
  </script>
