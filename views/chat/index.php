<?php
$userId       = $userId ?? (int) ($_SESSION['user_id'] ?? 0);
$lawan        = $lawan ?? (int) ($_GET['user'] ?? 0);
$produkId     = $produkId ?? (int) ($_GET['produk'] ?? 0);
$kontak       = $kontak ?? [];
$penerima     = $penerima ?? null;
$pesanChat    = $pesanChat ?? [];
$produkTanya  = $produkTanya ?? null;
$produkLawan  = $produkLawan ?? [];

$error = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_error']);

$totalUnread = 0;
foreach ($kontak as $kItem) {
    $totalUnread += (int) ($kItem['unread'] ?? 0);
}

$pageTitle = 'Chat & Nego - Narahika Preloved Store';
require dirname(__DIR__) . '/partials/header.php';
?>

  <main>
    <div class="page-head" style="margin-bottom:14px;">
      <div>
        <h1>Pesan &amp; Negosiasi</h1>
        <p>Tanya kondisi barang, pantau pesanan, atau ajukan penawaran harga langsung.</p>
      </div>
      <a class="btn btn-outline" href="<?= e(url('/')) ?>">Kembali ke Beranda</a>
    </div>

    <?php if ($error !== ''): ?><p class="pesan pesan-error"><?= e($error) ?></p><?php endif; ?>

    <div class="chat-workspace">
      <!-- Kolom Kiri: Daftar Percakapan -->
      <aside class="chat-col chat-col-left">
        <div class="chat-tabs" role="tablist" aria-label="Filter percakapan">
          <button type="button" class="chat-tab aktif" data-filter-chat="semua">Semua (<?= count($kontak) ?>)</button>
          <button type="button" class="chat-tab" data-filter-chat="unread">Belum Dibaca<?= $totalUnread > 0 ? ' (' . $totalUnread . ')' : '' ?></button>
        </div>

        <div style="padding:12px 14px 8px;">
          <input type="search" id="cari-chat" placeholder="Cari nama atau pesan..." autocomplete="off" style="width:100%;font-size:13px;padding:8px 12px;" />
        </div>

        <div id="daftar-kontak" class="chat-list" style="padding:4px 12px 14px;overflow-y:auto;flex:1;">
          <?php if (!$kontak): ?>
            <p class="mb-0 text-muted" style="padding:12px 4px;"><small>Belum ada riwayat chat. Mulai chat dari halaman produk atau profil penjual.</small></p>
          <?php else: ?>
            <?php foreach ($kontak as $k): ?>
              <?php
              $inisial = mb_strtoupper(mb_substr((string) $k['nama_tampil'], 0, 1));
              $unread  = (int) ($k['unread'] ?? 0);
              $waktu   = !empty($k['waktu_terakhir']) ? date('H:i', strtotime($k['waktu_terakhir'])) : '';
              $snippet = (string) ($k['pesan_terakhir'] ?? '');
              ?>
              <a
                class="chat-thread <?= $lawan === (int) $k['id_user'] ? 'aktif' : '' ?>"
                href="<?= e(url('chat', ['user' => (int) $k['id_user']])) ?>"
                data-nama="<?= e(mb_strtolower((string) $k['nama_tampil'])) ?>"
                data-pesan="<?= e(mb_strtolower($snippet)) ?>"
                data-unread="<?= $unread > 0 ? '1' : '0' ?>"
                style="display:flex;align-items:center;gap:10px;"
              >
                <span style="width:38px;height:38px;border-radius:50%;background:var(--brand);color:#fff;display:inline-flex;align-items:center;justify-content:center;font-weight:700;flex-shrink:0;">
                  <?= e($inisial) ?>
                </span>
                <div style="min-width:0;flex:1;">
                  <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;">
                    <strong style="font-size:13.5px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= e($k['nama_tampil']) ?></strong>
                    <small style="color:var(--muted);flex-shrink:0;font-size:11px;"><?= e($waktu) ?></small>
                  </div>
                  <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;margin-top:2px;">
                    <small style="color:var(--muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= e($snippet) ?></small>
                    <?php if ($unread > 0): ?>
                      <span class="badge badge-brand" style="flex-shrink:0;font-size:11px;padding:1px 6px;"><?= $unread ?></span>
                    <?php endif; ?>
                  </div>
                </div>
              </a>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </aside>

      <!-- Kolom Tengah: Area Percakapan -->
      <section class="chat-col chat-col-center">
        <?php if ($penerima === null): ?>
          <div class="kosong" style="margin:auto;padding:36px;border:none;background:transparent;">
            <h3>Pilih Percakapan</h3>
            <p class="mb-0">Pilih riwayat chat di sebelah kiri untuk membaca atau mengirim pesan.</p>
          </div>
        <?php else: ?>
          <?php $inisialLawan = mb_strtoupper(mb_substr((string) $penerima['nama_tampil'], 0, 1)); ?>
          <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 16px;background:var(--surface);border-bottom:1px solid var(--line);">
            <div style="display:flex;align-items:center;gap:10px;min-width:0;">
              <span style="width:36px;height:36px;border-radius:50%;background:var(--brand);color:#fff;display:inline-flex;align-items:center;justify-content:center;font-weight:700;flex-shrink:0;">
                <?= e($inisialLawan) ?>
              </span>
              <div style="min-width:0;">
                <div style="font-weight:700;font-size:14.5px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= e($penerima['nama_tampil']) ?></div>
                <div style="font-size:12px;color:var(--muted);">
                  <?= $produkTanya !== null ? 'Membahas: ' . e($produkTanya['judul']) : 'Chat Narahika' ?>
                </div>
              </div>
            </div>
            <?php if ($produkTanya !== null): ?>
              <a href="<?= e(url('produk/detail', ['id' => (int) $produkTanya['id_produk']])) ?>" class="btn btn-outline btn-sm" style="flex-shrink:0;">Lihat Barang</a>
            <?php endif; ?>
          </div>

          <?php if ($produkTanya !== null): ?>
            <?php $sedangNego = isset($_GET['nego']) || (bool) $produkTanya['bisa_nego']; ?>
            <a href="<?= e(url('produk/detail', ['id' => (int) $produkTanya['id_produk']])) ?>" style="display:flex;align-items:center;justify-content:space-between;gap:12px;padding:10px 16px;background:var(--surface-2);border-bottom:1px solid var(--line);text-decoration:none;color:inherit;<?= $sedangNego ? 'box-shadow:inset 3px 0 0 var(--brand);' : '' ?>">
              <div style="display:flex;align-items:center;gap:10px;min-width:0;">
                <?php if (!empty($produkTanya['foto'])): ?>
                  <img src="<?= e(url($produkTanya['foto'])) ?>" alt="<?= e($produkTanya['judul']) ?>" style="width:42px;height:42px;object-fit:cover;border-radius:8px;border:1px solid var(--line);flex-shrink:0;" />
                <?php endif; ?>
                <div style="min-width:0;">
                  <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                    <strong style="font-size:13px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= e($produkTanya['judul']) ?></strong>
                    <?php if (isset($_GET['nego']) && (bool) $produkTanya['bisa_nego']): ?>
                      <span class="badge badge-warn">Barang yang Dinego</span>
                    <?php endif; ?>
                  </div>
                  <div style="font-size:12px;color:var(--muted);">
                    <strong style="color:var(--brand);"><?= rupiah((int) $produkTanya['harga']) ?></strong> &middot;
                    <?= (bool) $produkTanya['bisa_nego'] ? 'Bisa Nego' : 'Harga Pas' ?>
                    <?= $produkTanya['status'] !== 'aktif' ? ' (' . e(ucfirst($produkTanya['status'])) . ')' : '' ?>
                  </div>
                </div>
              </div>
              <small style="color:var(--muted);flex-shrink:0;">Detail &rsaquo;</small>
            </a>
          <?php endif; ?>

          <div id="chat-messages-box" class="chat-messages" style="flex:1;max-height:460px;border:none;border-radius:0;">
            <?php if (!$pesanChat): ?>
              <p class="mb-0 text-muted" style="margin:auto;"><small>Belum ada pesan. Mulailah menyapa atau ajukan tawaran!</small></p>
            <?php else: ?>
              <?php
              $hariIni    = date('Y-m-d');
              $kemarin    = date('Y-m-d', strtotime('-1 day'));
              $lastDate   = '';
              ?>
              <?php foreach ($pesanChat as $p): ?>
                <?php
                $tglPesan = date('Y-m-d', strtotime($p['created_at']));
                if ($tglPesan !== $lastDate) {
                    $lastDate = $tglPesan;
                    $labelTgl = $tglPesan === $hariIni ? 'Hari Ini' : ($tglPesan === $kemarin ? 'Kemarin' : date('d M Y', strtotime($p['created_at'])));
                    echo '<div class="chat-date-divider"><span>' . e($labelTgl) . '</span></div>';
                }
                $dariSaya   = (int) $p['pengirim_id'] === $userId;
                $adaTawaran = !empty($p['harga_tawaran']) && $p['status_tawaran'] !== 'tidak_ada';
                ?>
                <div class="bubble <?= $dariSaya ? 'me' : 'other' ?>">
                  <?php if ($adaTawaran): ?>
                    <div style="padding:8px 10px;border-radius:8px;background:rgba(0,0,0,0.16);margin-bottom:6px;border:1px solid rgba(255,255,255,0.14);">
                      <div style="font-size:12px;opacity:0.85;">
                        Tawaran Harga<?= !empty($p['produk_judul']) ? ' &middot; ' . e($p['produk_judul']) : '' ?>
                      </div>
                      <div style="font-size:17px;font-weight:800;margin:2px 0;">
                        <?= rupiah((int) $p['harga_tawaran']) ?>
                      </div>
                      <div>
                        <?php if ($p['status_tawaran'] === 'diajukan'): ?>
                          <span class="badge badge-warn">Menunggu Respon</span>
                        <?php elseif ($p['status_tawaran'] === 'diterima'): ?>
                          <span class="badge" style="background:var(--ok);color:#fff;">Tawaran Diterima</span>
                        <?php else: ?>
                          <span class="badge" style="background:var(--danger);color:#fff;">Tawaran Ditolak</span>
                        <?php endif; ?>
                      </div>

                      <?php if (!$dariSaya && $p['status_tawaran'] === 'diajukan'): ?>
                        <div class="row-actions" style="gap:6px;margin-top:8px;">
                          <form action="<?= e(url('aksi/chat/tawaran')) ?>" method="POST">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id_chat" value="<?= (int) $p['id_chat'] ?>" />
                            <input type="hidden" name="aksi" value="terima" />
                            <button type="submit" class="btn-sm" style="background:var(--ok);border-color:var(--ok);">Terima</button>
                          </form>
                          <form action="<?= e(url('aksi/chat/tawaran')) ?>" method="POST">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id_chat" value="<?= (int) $p['id_chat'] ?>" />
                            <input type="hidden" name="aksi" value="tolak" />
                            <button type="submit" class="btn-danger btn-sm">Tolak</button>
                          </form>
                        </div>
                      <?php elseif ($dariSaya && $p['status_tawaran'] === 'diterima' && !empty($p['produk_id']) && ($p['produk_status'] ?? '') === 'aktif'): ?>
                        <form action="<?= e(url('aksi/wishlist')) ?>" method="POST" style="margin-top:8px;">
                          <?= csrf_field() ?>
                          <input type="hidden" name="aksi" value="buy_now" />
                          <input type="hidden" name="id" value="<?= (int) $p['produk_id'] ?>" />
                          <input type="hidden" name="qty" value="1" />
                          <button type="submit" class="btn-primary btn-sm">Beli Harga Nego (<?= rupiah((int) $p['harga_tawaran']) ?>)</button>
                        </form>
                      <?php endif; ?>
                    </div>
                  <?php endif; ?>

                  <div><?= e($p['pesan']) ?></div>
                  <small><?= $dariSaya ? 'Kamu' : e($penerima['nama_tampil']) ?> &middot; <?= e(date('H:i', strtotime($p['created_at']))) ?></small>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>

          <form action="<?= e(url('aksi/chat')) ?>" method="POST" style="padding:12px 14px;background:var(--surface);border-top:1px solid var(--line);">
            <?= csrf_field() ?>
            <input type="hidden" name="penerima_id" value="<?= (int) $penerima['id_user'] ?>" />
            <?php if ($produkTanya !== null): ?>
              <input type="hidden" name="produk_id" value="<?= (int) $produkTanya['id_produk'] ?>" />
            <?php endif; ?>

            <?php
            $bisaTawar = $produkTanya !== null
                && $produkTanya['status'] === 'aktif'
                && (int) $produkTanya['user_id'] !== $userId
                && (bool) $produkTanya['bisa_nego']
                && (int) $produkTanya['harga'] > 1000;
            ?>
            <?php if ($bisaTawar): ?>
              <?php
              $hargaAsli  = (int) $produkTanya['harga'];
              $maxTawar   = max(1000, $hargaAsli - 1000);
              $stepTawar  = $hargaAsli >= 100000 ? 5000 : ($hargaAsli >= 20000 ? 2000 : 1000);
              $opsiTawar  = [];
              foreach ([0.95, 0.90, 0.85, 0.80] as $rasio) {
                  $kandidat = (int) (round(($hargaAsli * $rasio) / $stepTawar) * $stepTawar);
                  $kandidat = max(1000, min($maxTawar, $kandidat));
                  if ($kandidat < $hargaAsli && !in_array($kandidat, $opsiTawar, true)) {
                      $opsiTawar[] = $kandidat;
                  }
              }
              if (empty($opsiTawar)) {
                  $opsiTawar[] = max(1000, $hargaAsli - 1000);
              }
              $awalTawar = isset($_GET['nego']) ? ($opsiTawar[1] ?? $opsiTawar[0]) : 0;
              ?>
              <div id="nego-bar" class="nego-bar" data-min="1000" data-max="<?= $maxTawar ?>" data-step="<?= $stepTawar ?>" data-default="<?= $opsiTawar[0] ?>">
                <input type="hidden" name="harga_tawaran" id="input-harga-tawaran" value="<?= $awalTawar > 0 ? $awalTawar : '' ?>" />
                <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;">
                  <span style="font-size:12px;font-weight:600;color:var(--muted);">Tawar Harga (maks. <?= rupiah($maxTawar) ?>)</span>
                  <div class="nego-stepper">
                    <button type="button" id="btn-tawar-kurang" class="nego-stepper-btn" aria-label="Kurangi tawaran">&minus;</button>
                    <div class="nego-stepper-field">
                      <span class="nego-stepper-prefix">Rp</span>
                      <input type="text" inputmode="numeric" id="input-harga-tampil" class="nego-stepper-input" value="<?= $awalTawar > 0 ? number_format($awalTawar, 0, ',', '.') : '' ?>" placeholder="0" aria-label="Nominal tawaran dalam Rupiah" />
                    </div>
                    <button type="button" id="btn-tawar-tambah" class="nego-stepper-btn" aria-label="Tambah tawaran">+</button>
                  </div>
                </div>
                <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                  <?php foreach ($opsiTawar as $opsi): ?>
                    <button type="button" class="nego-chip <?= $awalTawar === $opsi ? 'aktif' : '' ?>" data-preset-tawar="<?= $opsi ?>">
                      <?= rupiah($opsi) ?>
                    </button>
                  <?php endforeach; ?>
                </div>
              </div>
            <?php endif; ?>

            <div class="row-actions" style="flex-wrap:wrap;gap:8px;margin-top:0;">
              <input type="text" name="pesan" placeholder="Tulis pesan..." maxlength="1000" autocomplete="off" style="flex:1;min-width:160px;" />
              <button type="submit">Kirim</button>
            </div>
          </form>
        <?php endif; ?>
      </section>

      <!-- Kolom Kanan: Panel Produk Lawan Chat -->
      <aside class="chat-col chat-col-right">
        <div class="chat-tabs">
          <span class="chat-tab aktif" style="cursor:default;">Produk (<?= count($produkLawan) ?>)</span>
        </div>

        <div id="panel-products" style="padding:14px;display:flex;flex-direction:column;gap:10px;overflow-y:auto;flex:1;">
          <?php if ($penerima === null): ?>
            <p class="mb-0 text-muted"><small>Pilih percakapan untuk melihat produk dari lawan chat.</small></p>
          <?php elseif (!$produkLawan): ?>
            <p class="mb-0 text-muted"><small>Tidak ada produk aktif yang dijual oleh <?= e($penerima['nama_tampil']) ?>.</small></p>
          <?php else: ?>
            <?php foreach ($produkLawan as $pr): ?>
              <a href="<?= e(url('chat', ['user' => (int) $penerima['id_user'], 'produk' => (int) $pr['id_produk']])) ?>" class="chat-context-card">
                <div style="display:flex;gap:10px;align-items:center;">
                  <?php if (!empty($pr['foto'])): ?>
                    <img src="<?= e(url($pr['foto'])) ?>" alt="<?= e($pr['judul']) ?>" style="width:44px;height:44px;object-fit:cover;border-radius:6px;border:1px solid var(--line);flex-shrink:0;" />
                  <?php endif; ?>
                  <div style="min-width:0;flex:1;">
                    <div style="font-size:13px;font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                      <?= e($pr['judul']) ?>
                    </div>
                    <div style="font-size:12.5px;color:var(--brand);font-weight:700;">
                      <?= rupiah((int) $pr['harga']) ?>
                    </div>
                    <div style="font-size:11px;color:var(--muted);">
                      <?= (bool) $pr['bisa_nego'] ? 'Bisa Nego' : 'Harga Pas' ?>
                    </div>
                  </div>
                </div>
              </a>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </aside>
    </div>
  </main>

  <script>
    (function () {
      // Scroll pesan ke paling bawah otomatis
      var msgBox = document.getElementById('chat-messages-box');
      if (msgBox) {
        msgBox.scrollTop = msgBox.scrollHeight;
      }

      // Filter tab & pencarian daftar percakapan
      var filterMode = 'semua';
      var cariInput = document.getElementById('cari-chat');
      var filterBtns = document.querySelectorAll('[data-filter-chat]');
      var threads = document.querySelectorAll('#daftar-kontak .chat-thread');

      function applyThreadFilter() {
        var q = cariInput ? cariInput.value.trim().toLowerCase() : '';
        threads.forEach(function (el) {
          var nama = el.getAttribute('data-nama') || '';
          var pesan = el.getAttribute('data-pesan') || '';
          var unread = el.getAttribute('data-unread') === '1';
          var matchTab = filterMode === 'semua' || unread;
          var matchSearch = q === '' || nama.indexOf(q) !== -1 || pesan.indexOf(q) !== -1;
          el.style.display = (matchTab && matchSearch) ? 'flex' : 'none';
        });
      }

      filterBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
          filterMode = btn.getAttribute('data-filter-chat') || 'semua';
          filterBtns.forEach(function (b) { b.classList.toggle('aktif', b === btn); });
          applyThreadFilter();
        });
      });

      if (cariInput) {
        cariInput.addEventListener('input', applyThreadFilter);
      }

      // Kontrol tawaran harga: preset, tombol +/-, dan ketik manual format Rupiah
      var negoBar = document.getElementById('nego-bar');
      if (negoBar) {
        var inputTawar = document.getElementById('input-harga-tawaran');
        var inputTampil = document.getElementById('input-harga-tampil');
        var btnKurang = document.getElementById('btn-tawar-kurang');
        var btnTambah = document.getElementById('btn-tawar-tambah');
        var presetBtns = negoBar.querySelectorAll('[data-preset-tawar]');

        var minTawar = parseInt(negoBar.getAttribute('data-min') || '1000', 10);
        var maxTawar = parseInt(negoBar.getAttribute('data-max') || '1000', 10);
        var stepTawar = parseInt(negoBar.getAttribute('data-step') || '1000', 10);
        var defaultTawar = parseInt(negoBar.getAttribute('data-default') || String(maxTawar), 10);

        function formatRibuan(angka) {
          return angka.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        }

        function syncPresetUI(nilai) {
          presetBtns.forEach(function (b) {
            var aktif = nilai > 0 && parseInt(b.getAttribute('data-preset-tawar') || '0', 10) === nilai;
            b.classList.toggle('aktif', aktif);
          });
        }

        function setTawaran(nilai) {
          if (!nilai || nilai <= 0) {
            inputTawar.value = '';
            if (inputTampil) inputTampil.value = '';
            syncPresetUI(0);
            return;
          }
          var clamped = Math.max(minTawar, Math.min(maxTawar, nilai));
          inputTawar.value = String(clamped);
          if (inputTampil) inputTampil.value = formatRibuan(clamped);
          syncPresetUI(clamped);
        }

        presetBtns.forEach(function (btn) {
          btn.addEventListener('click', function () {
            setTawaran(parseInt(btn.getAttribute('data-preset-tawar') || '0', 10));
          });
        });

        if (inputTampil) {
          inputTampil.addEventListener('input', function () {
            var digits = inputTampil.value.replace(/\D/g, '');
            var val = digits !== '' ? parseInt(digits, 10) : 0;
            if (val > 0) {
              inputTawar.value = String(val);
              inputTampil.value = formatRibuan(val);
              syncPresetUI(val);
            } else {
              inputTawar.value = '';
              inputTampil.value = '';
              syncPresetUI(0);
            }
          });
        }

        if (btnKurang) {
          btnKurang.addEventListener('click', function () {
            var sekarang = parseInt(inputTawar.value || '0', 10);
            setTawaran(sekarang > 0 ? sekarang - stepTawar : defaultTawar);
          });
        }

        if (btnTambah) {
          btnTambah.addEventListener('click', function () {
            var sekarang = parseInt(inputTawar.value || '0', 10);
            setTawaran(sekarang > 0 ? sekarang + stepTawar : defaultTawar);
          });
        }
      }
    })();
  </script>

<?php require dirname(__DIR__) . '/partials/footer.php'; ?>
