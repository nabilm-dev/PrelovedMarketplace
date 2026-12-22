<?php
$sudahLogin    = isset($_SESSION['user_id']);
$role          = $_SESSION['role'] ?? 'buyer';
$adalahPenjual = $sudahLogin && $role === 'seller';
$adalahAdmin   = $sudahLogin && $role === 'admin';
$userId        = (int) ($_SESSION['user_id'] ?? 0);

$nomor   = $nomor ?? trim((string) ($_GET['nomor'] ?? ''));
$pesanan = $pesanan ?? null;

$jumlahKeranjang = keranjangJumlahQty();
$jumlahWishlist  = count($_SESSION['wishlist'] ?? []);
$error           = $_SESSION['flash_error'] ?? '';
$sukses          = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_error'], $_SESSION['flash_success']);

$langkah = $pesanan !== null && $pesanan['metode_bayar'] === 'cod'
    ? ['diproses', 'dikirim', 'selesai']
    : statusPesananLangkah();
$posisiLangkah = $pesanan !== null ? array_search($pesanan['status'], $langkah, true) : false;

$isBuyer  = $pesanan !== null && (int) $pesanan['pembeli_id'] === $userId;
$isSeller = $pesanan !== null && (int) $pesanan['penjual_id'] === $userId;

$pageTitle = 'Status Pesanan - Narahika Preloved Store';
require dirname(__DIR__) . '/partials/header.php';
?>

  <main>
    <?php if ($error !== ''): ?><p class="pesan pesan-error"><?= e($error) ?></p><?php endif; ?>
    <?php if ($sukses !== ''): ?><p class="pesan pesan-sukses"><?= e($sukses) ?></p><?php endif; ?>

    <?php if ($pesanan === null): ?>
      <section class="kosong">
        <h2>Pesanan Tidak Ditemukan</h2>
        <p>Nomor pesanan tidak ditemukan atau bukan milik akunmu.</p>
        <div class="row-actions" style="justify-content:center;">
          <a class="btn btn-primary" href="<?= e(url('profil/riwayat')) ?>">Lihat Riwayat</a>
          <a class="btn btn-outline" href="<?= e(url('/')) ?>">Lihat Katalog</a>
        </div>
      </section>
    <?php else: ?>
      <div class="page-head">
        <div>
          <h1>Status Pesanan</h1>
          <p>Nomor <strong><?= e($pesanan['nomor']) ?></strong> &middot; dibuat <?= e(date('d M Y H:i', strtotime($pesanan['created_at']))) ?></p>
        </div>
        <span class="badge badge-brand" style="padding:7px 14px;font-size:13.5px;"><?= e(statusPesananLabel($pesanan['status'])) ?></span>
      </div>

      <section class="panel">
        <?php if ($posisiLangkah !== false): ?>
          <div class="row-actions" style="margin-bottom:12px;">
            <?php foreach ($langkah as $i => $tahap): ?>
              <?php if ($i > 0): ?><span class="text-muted">&rarr;</span><?php endif; ?>
              <span class="badge <?= $i <= $posisiLangkah ? 'badge-ok' : '' ?>">
                <?= e(statusPesananLabel($tahap)) ?>
              </span>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <p class="mb-0" style="font-size:14px;">
          Metode: <strong><?= e(labelMetodeBayar($pesanan['metode_bayar'])) ?></strong>
          <?php if (!empty($pesanan['metode_detail'])): ?> &middot; <?= e($pesanan['metode_detail']) ?><?php endif; ?>
          &middot; Kurir: <?= e(daftarKurir()[$pesanan['kurir'] ?? 'JNE']['nama'] ?? ($pesanan['kurir'] ?? 'JNE')) ?>
          <?php if (!empty($pesanan['no_resi'])): ?> &middot; Resi: <strong><?= e($pesanan['no_resi']) ?></strong><?php endif; ?>
        </p>
      </section>

      <div class="sidebar-layout">
        <div class="stack">
          <?php if ($pesanan['status'] !== 'dibatalkan'): ?>
            <?php $tracking = simulasiTrackingPengiriman($pesanan); ?>
            <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="" />
            <section class="panel nrk-gps-panel">
              <div class="nrk-gps-head">
                <div>
                  <h3 style="margin-bottom:2px;">Lacak Pengiriman (Simulasi GPS)</h3>
                  <p id="nrk-gps-status-teks" class="mb-0" style="font-size:13px;color:var(--muted);"><?= e($tracking['status_teks']) ?></p>
                </div>
                <button type="button" id="nrk-gps-play" class="btn btn-outline btn-sm">Simulasikan Perjalanan</button>
              </div>

              <div class="nrk-gps-meta">
                <div>
                  <small>Asal Pengiriman</small>
                  <strong><?= e($tracking['asal']['label']) ?></strong>
                </div>
                <div>
                  <small>Tujuan</small>
                  <strong><?= e($tracking['tujuan']['label']) ?></strong>
                </div>
                <div>
                  <small>Estimasi Tiba</small>
                  <strong><?= e($tracking['estimasi']) ?></strong>
                </div>
                <div>
                  <small>Koordinat GPS</small>
                  <strong id="nrk-gps-coords"><?= number_format($tracking['posisi']['lat'], 4) ?>, <?= number_format($tracking['posisi']['lng'], 4) ?></strong>
                </div>
              </div>

              <div class="nrk-gps-progress-wrap" aria-label="Progres pengiriman">
                <div id="nrk-gps-progress-bar" class="nrk-gps-progress-bar" style="width: <?= (int) $tracking['progress'] ?>%;"></div>
              </div>

              <div id="nrk-tracking-map" class="nrk-tracking-map"></div>
            </section>

            <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
            <script>
              (function () {
                var data = <?= json_encode($tracking, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
                var mapEl = document.getElementById('nrk-tracking-map');
                if (!mapEl) return;

                if (typeof L === 'undefined') {
                  mapEl.innerHTML = '<div style="padding:24px;text-align:center;color:var(--muted);">Peta tidak dapat dimuat (periksa koneksi internet untuk memuat OpenStreetMap).</div>';
                  return;
                }

                var waypoints = data.waypoints || [];
                var latLngs = waypoints.map(function (w) { return [w.lat, w.lng]; });

                var map = L.map(mapEl, { scrollWheelZoom: false });
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                  maxZoom: 18,
                  attribution: '&copy; OpenStreetMap'
                }).addTo(map);

                if (latLngs.length >= 2) {
                  map.fitBounds(latLngs, { padding: [36, 36] });
                } else if (latLngs.length === 1) {
                  map.setView(latLngs[0], 11);
                }

                // Garis rute penuh (putus-putus)
                L.polyline(latLngs, {
                  color: '#94a3b8',
                  weight: 3,
                  dashArray: '6, 8',
                  opacity: 0.85
                }).addTo(map);

                // Garis progres ditempuh
                var progressLine = L.polyline([], {
                  color: '#0d9488',
                  weight: 4,
                  opacity: 0.95
                }).addTo(map);

                // Pin Asal, Hub, Tujuan
                var makePin = function (cls, title) {
                  return L.divIcon({
                    className: 'nrk-map-pin-wrap',
                    html: '<span class="nrk-map-pin ' + cls + '" title="' + title + '"></span>',
                    iconSize: [14, 14],
                    iconAnchor: [7, 7]
                  });
                };

                waypoints.forEach(function (w, idx) {
                  var cls = idx === 0 ? 'is-origin' : (idx === waypoints.length - 1 ? 'is-dest' : 'is-hub');
                  var prefix = idx === 0 ? 'Asal: ' : (idx === waypoints.length - 1 ? 'Tujuan: ' : 'Transit: ');
                  L.marker([w.lat, w.lng], { icon: makePin(cls, w.label) })
                    .bindPopup('<strong>' + prefix + w.label + '</strong>')
                    .addTo(map);
                });

                // Pin Kurir GPS (berdenyut)
                var courierIcon = L.divIcon({
                  className: 'nrk-courier-icon-wrap',
                  html: '<div class="nrk-courier-pin"><span class="nrk-courier-pulse"></span><span class="nrk-courier-dot"></span></div>',
                  iconSize: [24, 24],
                  iconAnchor: [12, 12]
                });
                var courierMarker = L.marker([data.posisi.lat, data.posisi.lng], {
                  icon: courierIcon,
                  zIndexOffset: 500
                }).addTo(map);

                var coordsEl = document.getElementById('nrk-gps-coords');
                var barEl = document.getElementById('nrk-gps-progress-bar');
                var statusEl = document.getElementById('nrk-gps-status-teks');
                var playBtn = document.getElementById('nrk-gps-play');

                function interpolateAt(pct) {
                  if (waypoints.length === 0) return { lat: data.posisi.lat, lng: data.posisi.lng, path: [] };
                  if (waypoints.length === 1 || pct <= 0) {
                    return { lat: waypoints[0].lat, lng: waypoints[0].lng, path: [[waypoints[0].lat, waypoints[0].lng]] };
                  }
                  if (pct >= 100) {
                    var last = waypoints[waypoints.length - 1];
                    return { lat: last.lat, lng: last.lng, path: latLngs.slice() };
                  }
                  var segs = waypoints.length - 1;
                  var scaled = (pct / 100) * segs;
                  var idx = Math.min(segs - 1, Math.floor(scaled));
                  var t = scaled - idx;
                  var p1 = waypoints[idx];
                  var p2 = waypoints[idx + 1];
                  var lat = p1.lat + (p2.lat - p1.lat) * t;
                  var lng = p1.lng + (p2.lng - p1.lng) * t;
                  var path = latLngs.slice(0, idx + 1);
                  path.push([lat, lng]);
                  return { lat: lat, lng: lng, path: path };
                }

                function renderProgress(pct, customText) {
                  var pos = interpolateAt(pct);
                  courierMarker.setLatLng([pos.lat, pos.lng]);
                  progressLine.setLatLngs(pos.path);
                  if (coordsEl) coordsEl.textContent = pos.lat.toFixed(4) + ', ' + pos.lng.toFixed(4);
                  if (barEl) barEl.style.width = Math.round(pct) + '%';
                  if (statusEl && customText) statusEl.textContent = customText;
                }

                renderProgress(data.progress, data.status_teks);

                var animTimer = null;
                if (playBtn) {
                  playBtn.addEventListener('click', function () {
                    if (animTimer) {
                      cancelAnimationFrame(animTimer);
                      animTimer = null;
                      playBtn.textContent = 'Simulasikan Perjalanan';
                      renderProgress(data.progress, data.status_teks);
                      return;
                    }
                    playBtn.textContent = 'Reset Posisi';
                    var start = performance.now();
                    var duration = 6000;
                    function step(now) {
                      var p = Math.min(100, ((now - start) / duration) * 100);
                      var msg = p < 30
                        ? 'Simulasi: Paket berangkat dari ' + data.asal.label
                        : (p < 80
                          ? 'Simulasi: Paket melintasi jalur transit menuju ' + data.tujuan.label
                          : (p < 100 ? 'Simulasi: Kurir ' + data.kurir_nama + ' mendekati tujuan' : 'Simulasi: Paket tiba di ' + data.tujuan.label));
                      renderProgress(p, msg);
                      if (p < 100) {
                        animTimer = requestAnimationFrame(step);
                      } else {
                        animTimer = null;
                      }
                    }
                    animTimer = requestAnimationFrame(step);
                  });
                }
              })();
            </script>
          <?php endif; ?>

          <section class="panel">
            <h3>Riwayat Status</h3>
            <div class="table-wrap">
              <table>
                <thead>
                  <tr><th>Waktu</th><th>Status</th><th>Catatan</th></tr>
                </thead>
                <tbody>
                  <?php foreach ($pesanan['timeline'] as $baris): ?>
                    <tr>
                      <td><?= e(date('d M Y H:i', strtotime($baris['created_at']))) ?></td>
                      <td><strong><?= e(statusPesananLabel($baris['status'])) ?></strong></td>
                      <td><?= e($baris['catatan']) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </section>

          <section class="panel">
            <h3>Barang</h3>
            <div class="table-wrap">
              <table>
                <thead>
                  <tr><th>Produk</th><th>Qty</th><th>Subtotal</th></tr>
                </thead>
                <tbody>
                  <?php foreach ($pesanan['items'] as $baris): ?>
                    <tr>
                      <td><strong><?= e($baris['judul']) ?></strong><br /><small><?= e($baris['toko'] ?? '') ?></small></td>
                      <td><?= (int) $baris['qty'] ?></td>
                      <td><strong><?= rupiah((int) $baris['subtotal']) ?></strong></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </section>

          <section class="panel">
            <h3>Alamat Pengiriman</h3>
            <p class="mb-0">
              <strong><?= e($pesanan['nama_penerima']) ?></strong> &middot; <?= e($pesanan['no_hp_penerima']) ?><br />
              <?= e($pesanan['alamat']) ?><br />
              <?= e($pesanan['kecamatan'] . ', ' . $pesanan['kota'] . ', ' . $pesanan['provinsi']) ?>
              <?= !empty($pesanan['kode_pos']) ? e($pesanan['kode_pos']) : '' ?>
            </p>
          </section>
        </div>

        <aside class="stack sticky-box">
          <section class="panel">
            <?php if ($pesanan['metode_bayar'] === 'cod'): ?>
              <h3>Pembayaran COD</h3>
              <p class="mb-0">Pesanan ini <strong>tanpa escrow</strong>. Bayar langsung ke kurir saat barang datang sebesar <strong><?= rupiah((int) $pesanan['total']) ?></strong>.</p>
            <?php else: ?>
              <h3>Rincian Dana Escrow</h3>
              <div class="summary-row"><span>Subtotal Barang</span><span><?= rupiah((int) $pesanan['subtotal']) ?></span></div>
              <div class="summary-row"><span>Ongkos Kirim</span><span><?= rupiah((int) $pesanan['ongkir']) ?></span></div>
              <div class="summary-row"><span>Biaya Layanan</span><span><?= rupiah((int) $pesanan['biaya_layanan']) ?></span></div>
              <div class="summary-row total"><span>Total Dibayar</span><span><?= rupiah((int) $pesanan['total']) ?></span></div>
              <div class="summary-row"><span>Komisi Narahika (5%)</span><span>&minus;<?= rupiah((int) $pesanan['komisi']) ?></span></div>
              <div class="summary-row"><span>Dana Penjual</span><strong><?= rupiah(pesananDanaPenjual($pesanan)) ?></strong></div>
            <?php endif; ?>
          </section>

          <section class="panel stack">
            <h3>Aksi Pesanan</h3>

            <?php if (in_array($pesanan['status'], ['dibayar', 'diproses'], true)): ?>
              <?php if ($isSeller || $adalahAdmin): ?>
                <form action="<?= e(url('aksi/status-pesanan')) ?>" method="POST" class="stack">
                  <?= csrf_field() ?>
                  <input type="hidden" name="aksi" value="kirim" />
                  <input type="hidden" name="nomor" value="<?= e($pesanan['nomor']) ?>" />
                  <div class="form-group mb-0">
                    <label for="no_resi">Nomor Resi Pengiriman</label>
                    <input type="text" id="no_resi" name="no_resi" placeholder="Contoh: JNE123456789" minlength="4" maxlength="50" required />
                  </div>
                  <button type="submit" class="btn-block">Tandai Sudah Dikirim</button>
                </form>
              <?php endif; ?>

              <form action="<?= e(url('aksi/status-pesanan')) ?>" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="aksi" value="batal" />
                <input type="hidden" name="nomor" value="<?= e($pesanan['nomor']) ?>" />
                <button type="submit" class="btn-danger btn-block">Batalkan Pesanan</button>
              </form>
            <?php elseif ($pesanan['status'] === 'dikirim'): ?>
              <?php if ($isBuyer || $adalahAdmin): ?>
                <form action="<?= e(url('aksi/status-pesanan')) ?>" method="POST">
                  <?= csrf_field() ?>
                  <input type="hidden" name="aksi" value="terima" />
                  <input type="hidden" name="nomor" value="<?= e($pesanan['nomor']) ?>" />
                  <button type="submit" class="btn-lg btn-block">Barang Diterima (Selesaikan)</button>
                </form>
              <?php else: ?>
                <p class="mb-0 text-muted">Menunggu konfirmasi penerimaan dari pembeli.</p>
              <?php endif; ?>
            <?php elseif ($pesanan['status'] === 'selesai'): ?>
              <p class="mb-0"><strong>Terima kasih!</strong> Pesanan selesai dan dana sudah diteruskan ke penjual.</p>
              <?php if ($isBuyer): ?>
                <a class="btn btn-primary btn-block" href="<?= e(url('profil/rating', ['kode' => $pesanan['nomor']])) ?>">Beri Rating &amp; Ulasan</a>
              <?php endif; ?>
            <?php endif; ?>

            <?php if (!empty($pesanan['retur_id'])): ?>
              <div class="panel-soft">
                <strong>Status Retur:</strong> <?= e(ucfirst($pesanan['retur_status'])) ?><br />
                <small><strong>Alasan:</strong> <?= e($pesanan['retur_alasan']) ?></small>
                <?php if (!empty($pesanan['retur_deskripsi'])): ?>
                  <br /><small><?= e($pesanan['retur_deskripsi']) ?></small>
                <?php endif; ?>
                <?php if (!empty($pesanan['retur_bukti_path'])): ?>
                  <div style="margin-top:8px;">
                    <?php if (is_video_path($pesanan['retur_bukti_path'])): ?>
                      <small>Video Bukti Retur:</small><br />
                      <video controls preload="metadata" style="width:100%;max-height:220px;border-radius:8px;border:1px solid var(--line);margin-top:4px;background:#000;">
                        <source src="<?= e(url($pesanan['retur_bukti_path'])) ?>" />
                      </video>
                    <?php else: ?>
                      <small>Foto Bukti Retur (klik untuk perbesar):</small><br />
                      <a href="<?= e(url($pesanan['retur_bukti_path'])) ?>" data-lightbox>
                        <img src="<?= e(url($pesanan['retur_bukti_path'])) ?>" alt="Bukti Retur" style="width:84px;height:84px;object-fit:cover;border-radius:6px;border:1px solid var(--line);margin-top:4px;" />
                      </a>
                    <?php endif; ?>
                  </div>
                <?php endif; ?>
                <?php if (!empty($pesanan['retur_catatan_admin'])): ?>
                  <br /><small><strong>Catatan Admin:</strong> <?= e($pesanan['retur_catatan_admin']) ?></small>
                <?php endif; ?>

                <?php if ($pesanan['retur_status'] === 'diproses'): ?>
                  <hr style="margin:10px 0;" />
                  <div style="font-size:13px;">
                    <strong>Alamat Pengembalian Penjual:</strong><br />
                    <small>
                      <?= e($pesanan['nama_toko'] ?? 'Penjual') ?>
                      <?= !empty($pesanan['toko_hp']) ? ' (' . e($pesanan['toko_hp']) . ')' : '' ?><br />
                      <?= e(trim(($pesanan['toko_alamat'] ?? '') . ' ' . ($pesanan['asal_kota'] ?? '') . ' ' . ($pesanan['toko_provinsi'] ?? ''))) ?>
                    </small>
                  </div>

                  <?php if (!empty($pesanan['retur_resi'])): ?>
                    <div style="margin-top:8px;font-size:13px;">
                      <strong>Pengiriman Balik:</strong> <?= e($pesanan['retur_kurir'] ?? '-') ?> &middot; Resi: <code><?= e($pesanan['retur_resi']) ?></code>
                      <?php if (!empty($pesanan['retur_dikirim_at'])): ?>
                        <br /><small class="text-muted">Dikirim pada <?= e(date('d M Y H:i', strtotime($pesanan['retur_dikirim_at']))) ?></small>
                      <?php endif; ?>
                    </div>
                    <?php if ($isSeller || $isAdmin): ?>
                      <form action="<?= e(url('aksi/retur/terima')) ?>" method="POST" style="margin-top:10px;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="nomor" value="<?= e($pesanan['nomor']) ?>" />
                        <button type="submit" class="btn-primary btn-block">Barang Retur Sudah Diterima (Cairkan Refund)</button>
                      </form>
                    <?php else: ?>
                      <p class="mb-0 text-muted" style="margin-top:6px;"><small>Menunggu penjual mengonfirmasi barang retur sudah diterima.</small></p>
                    <?php endif; ?>
                  <?php elseif ($isBuyer): ?>
                    <form action="<?= e(url('aksi/retur/kirim')) ?>" method="POST" class="stack mt-12">
                      <?= csrf_field() ?>
                      <input type="hidden" name="nomor" value="<?= e($pesanan['nomor']) ?>" />
                      <div class="form-group mb-0">
                        <label for="kurir_retur">Kurir Pengiriman Balik</label>
                        <input type="text" id="kurir_retur" name="kurir_retur" maxlength="50" required placeholder="Contoh: JNE / J&T / SiCepat" />
                      </div>
                      <div class="form-group mb-0">
                        <label for="resi_retur">Nomor Resi Retur</label>
                        <input type="text" id="resi_retur" name="resi_retur" maxlength="100" required placeholder="Masukkan nomor resi pengiriman balik" />
                      </div>
                      <button type="submit" class="btn-primary btn-block">Kirim Resi Pengembalian</button>
                    </form>
                  <?php else: ?>
                    <p class="mb-0 text-muted" style="margin-top:6px;"><small>Menunggu pembeli mengirim barang kembali dan menginput nomor resi.</small></p>
                  <?php endif; ?>
                <?php endif; ?>
                <hr style="margin:8px 0;" />
                <small style="color:var(--muted);">
                  <?php if ($pesanan['metode_bayar'] === 'cod'): ?>
                    <strong>Info Dana (COD):</strong> Transaksi COD tidak melalui Escrow Narahika. Jika retur disetujui, pengembalian dana tunai/transfer ke pembeli diselesaikan langsung antara penjual dan pembeli setelah barang retur diterima kembali.
                  <?php else: ?>
                    <strong>Info Dana (Escrow):</strong>
                    <?php if ($pesanan['retur_status'] === 'diterima'): ?>
                      Dana telah dikembalikan ke <strong>Saldo Narahika (Dompet Narahika)</strong> pembeli (tidak dicairkan ke saldo toko / dipotong dari saldo toko), dan barang dikembalikan ke penjual.
                    <?php elseif ($pesanan['retur_status'] === 'ditolak'): ?>
                      Pengajuan retur ditolak, dana tetap diproses sesuai status pesanan normal.
                    <?php else: ?>
                      Dana ditahan di Rekening Bersama (Escrow) Narahika. Jika retur disetujui admin, dana dikembalikan ke <strong>Saldo Narahika (Dompet Narahika)</strong> pembeli (tidak masuk ke saldo toko) dan barang dikembalikan ke penjual.
                    <?php endif; ?>
                  <?php endif; ?>
                </small>
              </div>
            <?php elseif ($isBuyer && in_array($pesanan['status'], ['dikirim', 'selesai'], true)): ?>
              <details>
                <summary style="cursor:pointer;font-weight:600;color:var(--danger);">Ajukan Retur Barang</summary>
                <form action="<?= e(url('aksi/retur')) ?>" method="POST" enctype="multipart/form-data" class="stack mt-12">
                  <?= csrf_field() ?>
                  <input type="hidden" name="nomor" value="<?= e($pesanan['nomor']) ?>" />
                  <div class="form-group mb-0">
                    <label for="alasan">Alasan Retur</label>
                    <input type="text" id="alasan" name="alasan" maxlength="150" required placeholder="Contoh: Barang cacat / tidak sesuai" />
                  </div>
                  <div class="form-group mb-0">
                    <label for="deskripsi_retur">Detail Tambahan</label>
                    <textarea id="deskripsi_retur" name="deskripsi" rows="3" maxlength="1000"></textarea>
                  </div>
                  <div class="form-group mb-0">
                    <label for="bukti_retur">Foto / Video Bukti (opsional, maks. 5 MB foto / 25 MB video)</label>
                    <input type="file" id="bukti_retur" name="bukti_retur" accept="image/jpeg, image/png, image/webp, video/mp4, video/webm, video/quicktime" />
                  </div>
                  <button type="submit" class="btn-danger btn-block">Kirim Pengajuan Retur</button>
                </form>
              </details>
            <?php endif; ?>
          </section>
        </aside>
      </div>
    <?php endif; ?>
  </main>

<?php require dirname(__DIR__) . '/partials/footer.php'; ?>
