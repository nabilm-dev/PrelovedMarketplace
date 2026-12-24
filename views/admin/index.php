<?php
$pendingToko   = $pendingToko ?? [];
$pendingProduk = $pendingProduk ?? [];
$fotoProdukMap = $fotoProdukMap ?? [];
$pendingRetur  = $pendingRetur ?? [];

$error  = $_SESSION['flash_error'] ?? '';
$sukses = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_error'], $_SESSION['flash_success']);

$pageTitle = 'Panel Admin - Narahika Preloved Store';
require dirname(__DIR__) . '/partials/header.php';
?>

  <main>
    <div class="page-head">
      <div>
        <h1>Panel Admin Web</h1>
        <p>Verifikasi pendaftaran penjual, validasi produk baru, dan kelola pengajuan retur.</p>
      </div>
      <div class="row-actions" style="gap:8px;">
        <a class="btn btn-outline" href="<?= e(url('profil/edit')) ?>">Edit Akun</a>
        <a class="btn btn-outline" href="<?= e(url('/')) ?>">Beranda</a>
        <a class="btn btn-outline" href="<?= e(url('logout')) ?>" style="color:var(--danger);border-color:var(--danger-line);">Keluar</a>
      </div>
    </div>

    <?php if ($error !== ''): ?><p class="pesan pesan-error"><?= e($error) ?></p><?php endif; ?>
    <?php if ($sukses !== ''): ?><p class="pesan pesan-sukses"><?= e($sukses) ?></p><?php endif; ?>

    <div class="stat-grid">
      <div class="stat-card"><small>Toko Menunggu Verifikasi</small><div class="stat-val"><?= count($pendingToko) ?></div></div>
      <div class="stat-card"><small>Produk Menunggu Validasi</small><div class="stat-val"><?= count($pendingProduk) ?></div></div>
      <div class="stat-card"><small>Pengajuan Retur</small><div class="stat-val"><?= count($pendingRetur) ?></div></div>
      <div class="stat-card"><small>Penarikan Saldo</small><div class="stat-val"><?= count($pendingPenarikan ?? []) ?></div></div>
      <div class="stat-card"><small>Platform Aktif</small><div class="stat-val" style="font-size:1rem;"><?= (int) ($ringkasan['total_produk'] ?? 0) ?> Produk &middot; <?= (int) ($ringkasan['total_toko'] ?? 0) ?> Toko</div><small class="text-muted"><?= (int) ($ringkasan['total_user'] ?? 0) ?> User &middot; <?= (int) ($ringkasan['total_selesai'] ?? 0) ?> Selesai</small></div>
    </div>

    <div class="stack">
      <section class="panel">
        <h3>1. Verifikasi Pendaftaran Penjual (<?= count($pendingToko) ?>)</h3>
        <?php if (!$pendingToko): ?>
          <p class="mb-0 text-muted"><em>Tidak ada pengajuan toko yang menunggu.</em></p>
        <?php else: ?>
          <div class="table-wrap">
            <table>
              <thead>
                <tr><th>Toko</th><th>Pemohon</th><th>Lokasi</th><th>Aksi</th></tr>
              </thead>
              <tbody>
                <?php foreach ($pendingToko as $idx => $t): ?>
                  <tr>
                    <td><strong><?= e($t['nama_toko']) ?></strong><br /><small class="text-muted"><?= e($t['bank'] ?? '') ?> <?= e($t['no_rekening'] ?? '') ?></small></td>
                    <td><?= e($t['nama_user']) ?><br /><small class="text-muted"><?= e($t['email']) ?></small></td>
                    <td><?= e(trim(($t['kota'] ?? '') . ', ' . ($t['provinsi'] ?? ''), ', ')) ?></td>
                    <td>
                      <div class="row-actions" style="gap:6px;flex-wrap:wrap;">
                        <button type="button" class="btn btn-outline btn-sm" onclick="bukaDetailAdmin('detail-toko-<?= $idx ?>', 'Detail Pendaftaran Toko')">Detail</button>
                        <form action="<?= e(url('aksi/admin/seller')) ?>" method="POST">
                          <?= csrf_field() ?>
                          <input type="hidden" name="toko_id" value="<?= (int) $t['id_toko'] ?>" />
                          <input type="hidden" name="aksi" value="setujui" />
                          <button type="submit" class="btn-sm">Setujui</button>
                        </form>
                        <form action="<?= e(url('aksi/admin/seller')) ?>" method="POST" class="row-actions" style="gap:6px;">
                          <?= csrf_field() ?>
                          <input type="hidden" name="toko_id" value="<?= (int) $t['id_toko'] ?>" />
                          <input type="hidden" name="aksi" value="tolak" />
                          <input type="text" name="alasan_tolak" placeholder="Alasan tolak" maxlength="200" style="width:120px;padding:5px 8px;font-size:12.5px;" />
                          <button type="submit" class="btn-danger btn-sm">Tolak</button>
                        </form>
                      </div>
                      <template id="detail-toko-<?= $idx ?>">
                        <div class="stack" style="gap:12px;">
                          <div style="display:flex;flex-wrap:wrap;gap:10px;align-items:flex-start;">
                            <?php if (!empty($t['logo'])): ?>
                              <div><small class="text-muted" style="display:block;margin-bottom:4px;">Logo Toko</small><a href="<?= e(url($t['logo'])) ?>" data-lightbox><img src="<?= e(url($t['logo'])) ?>" alt="Logo" style="width:72px;height:72px;object-fit:cover;border-radius:8px;border:1px solid var(--line);" /></a></div>
                            <?php endif; ?>
                            <?php if (!empty($t['foto_ktp'])): ?>
                              <?php $ktpUrl = url('admin/ktp', ['toko_id' => (int) $t['id_toko']]); ?>
                              <div><small class="text-muted" style="display:block;margin-bottom:4px;">Foto KTP (klik untuk perbesar)</small><a href="<?= e($ktpUrl) ?>" data-lightbox><img src="<?= e($ktpUrl) ?>" alt="KTP" style="width:130px;height:72px;object-fit:cover;border-radius:8px;border:1px solid var(--line);" /></a></div>
                            <?php endif; ?>
                          </div>
                          <div><strong><?= e($t['nama_toko']) ?></strong><br /><small><?= e($t['deskripsi'] ?? '-') ?></small></div>
                          <div><small class="text-muted">Pemohon:</small><br /><?= e($t['nama_user']) ?> (<?= e($t['email']) ?>) <?= !empty($t['no_hp']) ? '&middot; ' . e($t['no_hp']) : '' ?></div>
                          <div><small class="text-muted">Alamat Pickup:</small><br /><?= e($t['alamat_pickup'] ?? '-') ?><br /><?= e(trim(($t['kota'] ?? '') . ', ' . ($t['provinsi'] ?? ''), ', ')) ?></div>
                          <div><small class="text-muted">Rekening Pencairan:</small><br /><?= e($t['bank'] ?? '') ?> &middot; <?= e($t['no_rekening'] ?? '') ?> a.n. <?= e($t['nama_rekening'] ?? '') ?></div>
                        </div>
                      </template>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </section>

      <section class="panel">
        <h3>2. Validasi Barang Penjualan (<?= count($pendingProduk) ?>)</h3>
        <?php if (!$pendingProduk): ?>
          <p class="mb-0 text-muted"><em>Tidak ada produk yang menunggu validasi.</em></p>
        <?php else: ?>
          <div class="table-wrap">
            <table>
              <thead>
                <tr><th>Produk</th><th>Toko</th><th>Harga</th><th>Aksi</th></tr>
              </thead>
              <tbody>
                <?php foreach ($pendingProduk as $idx => $p): ?>
                  <?php $fotos = $fotoProdukMap[(int) $p['id_produk']] ?? []; ?>
                  <tr>
                    <td>
                      <div style="display:flex;align-items:center;gap:10px;">
                        <?php if (!empty($fotos[0])): ?>
                          <img src="<?= e(url($fotos[0])) ?>" alt="<?= e($p['judul']) ?>" style="width:44px;height:44px;object-fit:cover;border-radius:6px;border:1px solid var(--line);flex-shrink:0;" />
                        <?php else: ?>
                          <div style="width:44px;height:44px;border-radius:6px;background:var(--surface-2);border:1px solid var(--line);display:flex;align-items:center;justify-content:center;font-size:10px;color:var(--muted);flex-shrink:0;">No Foto</div>
                        <?php endif; ?>
                        <div>
                          <strong><?= e($p['judul']) ?></strong><br />
                          <small class="text-muted"><?= e($p['kategori']) ?> &middot; <?= e(labelKondisi((string) $p['kondisi'])) ?> &middot; <?= count($fotos) ?> foto</small>
                        </div>
                      </div>
                    </td>
                    <td><?= e($p['nama_toko']) ?><br /><small class="text-muted"><?= e($p['penjual']) ?></small></td>
                    <td><strong><?= rupiah((int) $p['harga']) ?></strong><br /><small class="text-muted"><?= e($p['lokasi']) ?></small></td>
                    <td>
                      <div class="row-actions" style="gap:6px;flex-wrap:wrap;">
                        <button type="button" class="btn btn-outline btn-sm" onclick="bukaDetailAdmin('detail-produk-<?= $idx ?>', 'Detail Barang Penjualan')">Detail</button>
                        <form action="<?= e(url('aksi/admin/produk')) ?>" method="POST">
                          <?= csrf_field() ?>
                          <input type="hidden" name="produk_id" value="<?= (int) $p['id_produk'] ?>" />
                          <input type="hidden" name="aksi" value="setujui" />
                          <button type="submit" class="btn-sm">Setujui</button>
                        </form>
                        <form action="<?= e(url('aksi/admin/produk')) ?>" method="POST" class="row-actions" style="gap:6px;">
                          <?= csrf_field() ?>
                          <input type="hidden" name="produk_id" value="<?= (int) $p['id_produk'] ?>" />
                          <input type="hidden" name="aksi" value="tolak" />
                          <input type="text" name="alasan_tolak" placeholder="Alasan tolak" maxlength="200" style="width:120px;padding:5px 8px;font-size:12.5px;" />
                          <button type="submit" class="btn-danger btn-sm">Tolak</button>
                        </form>
                      </div>
                      <template id="detail-produk-<?= $idx ?>">
                        <div class="stack" style="gap:12px;">
                          <?php if ($fotos): ?>
                            <?php $fFirst = $fotos[0]; ?>
                            <div data-admin-viewer>
                              <div data-admin-stage style="width:100%;height:260px;background:#0b1120;border:1px solid var(--line);border-radius:10px;overflow:hidden;display:flex;align-items:center;justify-content:center;">
                                <?php if (is_video_path($fFirst)): ?>
                                  <video controls preload="metadata" playsinline style="width:100%;height:100%;object-fit:contain;background:#000;">
                                    <source src="<?= e(url($fFirst)) ?>" />
                                  </video>
                                <?php else: ?>
                                  <a href="<?= e(url($fFirst)) ?>" data-lightbox style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;">
                                    <img src="<?= e(url($fFirst)) ?>" alt="Foto" style="width:100%;height:100%;object-fit:contain;" />
                                  </a>
                                <?php endif; ?>
                              </div>
                              <?php if (count($fotos) > 1): ?>
                                <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(56px,1fr));gap:6px;margin-top:8px;">
                                  <?php foreach ($fotos as $fIdx => $fPath): $fIsVid = is_video_path($fPath); $fUrl = url($fPath); ?>
                                    <button type="button" onclick="pilihMediaAdmin(this)" data-src="<?= e($fUrl) ?>" data-type="<?= $fIsVid ? 'video' : 'image' ?>" style="position:relative;width:100%;aspect-ratio:1/1;padding:0;border-radius:8px;overflow:hidden;background:#0b1120;border:2px solid <?= $fIdx === 0 ? 'var(--brand)' : 'var(--line)' ?>;cursor:pointer;" aria-label="<?= $fIsVid ? 'Putar video' : 'Lihat foto' ?>">
                                      <?php if ($fIsVid): ?>
                                        <video src="<?= e($fUrl) ?>" muted playsinline preload="metadata" style="width:100%;height:100%;object-fit:cover;pointer-events:none;"></video>
                                        <span style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center;background:rgba(2,6,23,0.38);pointer-events:none;">
                                          <svg width="20" height="20" viewBox="0 0 24 24" fill="#ffffff" aria-hidden="true"><polygon points="6 4 20 12 6 20 6 4"/></svg>
                                        </span>
                                      <?php else: ?>
                                        <img src="<?= e($fUrl) ?>" alt="Foto <?= $fIdx + 1 ?>" style="width:100%;height:100%;object-fit:cover;pointer-events:none;" />
                                      <?php endif; ?>
                                    </button>
                                  <?php endforeach; ?>
                                </div>
                              <?php endif; ?>
                            </div>
                          <?php else: ?>
                            <small class="text-muted">Tidak ada foto</small>
                          <?php endif; ?>
                          <div style="background:var(--surface-2);border:1px solid var(--line);border-radius:10px;padding:12px 14px;" class="stack">
                            <div style="display:flex;align-items:baseline;justify-content:space-between;gap:10px;flex-wrap:wrap;">
                              <strong style="font-size:15.5px;"><?= e($p['judul']) ?></strong>
                              <strong style="color:var(--brand);font-size:15px;"><?= rupiah((int) $p['harga']) ?></strong>
                            </div>
                            <div style="display:flex;flex-wrap:wrap;gap:6px;">
                              <span class="badge badge-brand"><?= e($p['kategori']) ?></span>
                              <span class="badge">Uk. <?= e($p['ukuran']) ?></span>
                              <span class="badge"><?= e(labelKondisi((string) $p['kondisi'])) ?></span>
                              <span class="badge"><?= (int) $p['berat_gram'] ?>g</span>
                            </div>
                            <div style="border-top:1px solid var(--line);padding-top:8px;font-size:13px;">
                              <small class="text-muted" style="display:block;">Toko &amp; Lokasi</small>
                              <strong><?= e($p['nama_toko']) ?></strong> (<?= e($p['penjual']) ?>) &middot; <?= e($p['lokasi']) ?>
                            </div>
                            <div style="border-top:1px solid var(--line);padding-top:8px;font-size:13px;">
                              <small class="text-muted" style="display:block;">Deskripsi</small>
                              <?= nl2br(e($p['deskripsi'] ?? '-')) ?>
                            </div>
                          </div>
                        </div>
                      </template>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </section>

      <section class="panel">
        <h3>3. Persetujuan Pengajuan Retur (<?= count($pendingRetur) ?>)</h3>
        <?php if (!$pendingRetur): ?>
          <p class="mb-0 text-muted"><em>Tidak ada pengajuan retur yang menunggu.</em></p>
        <?php else: ?>
          <div class="table-wrap">
            <table>
              <thead>
                <tr><th>Pesanan</th><th>Pembeli &amp; Penjual</th><th>Alasan &amp; Status</th><th>Aksi</th></tr>
              </thead>
              <tbody>
                <?php foreach ($pendingRetur as $idx => $r): ?>
                  <tr>
                    <td>
                      <a href="<?= e(url('pembayaran/status', ['nomor' => $r['nomor']])) ?>" style="font-weight:600;"><?= e($r['nomor']) ?></a><br />
                      <small><?= e($r['barang']) ?></small><br />
                      <small><strong><?= rupiah((int) $r['total']) ?></strong></small>
                    </td>
                    <td>
                      <strong>Pembeli:</strong> <?= e($r['pembeli']) ?><br />
                      <small class="text-muted"><strong>Penjual:</strong> <?= e($r['nama_toko'] ?? '-') ?><?= !empty($r['penjual']) ? ' (' . e($r['penjual']) . ')' : '' ?></small>
                    </td>
                    <td>
                      <span class="badge <?= ($r['status'] ?? '') === 'diajukan' ? 'badge-warn' : 'badge-brand' ?>" style="margin-bottom:4px;">
                        <?= ($r['status'] ?? '') === 'diajukan' ? 'Menunggu Validasi' : (!empty($r['resi_retur']) ? 'Resi Balik Diinput' : 'Menunggu Kirim Balik') ?>
                      </span><br />
                      <strong><?= e($r['alasan']) ?></strong>
                    </td>
                    <td>
                      <div class="row-actions" style="gap:6px;flex-wrap:wrap;">
                        <button type="button" class="btn btn-outline btn-sm" onclick="bukaDetailAdmin('detail-retur-<?= $idx ?>', 'Detail Pengajuan Retur')">Detail</button>
                        <?php if (($r['status'] ?? '') === 'diajukan'): ?>
                          <form action="<?= e(url('aksi/admin/retur')) ?>" method="POST">
                            <?= csrf_field() ?>
                            <input type="hidden" name="retur_id" value="<?= (int) $r['id_retur'] ?>" />
                            <input type="hidden" name="aksi" value="setujui" />
                            <button type="submit" class="btn-sm">Setujui Pengembalian</button>
                          </form>
                          <form action="<?= e(url('aksi/admin/retur')) ?>" method="POST" class="row-actions" style="gap:6px;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="retur_id" value="<?= (int) $r['id_retur'] ?>" />
                            <input type="hidden" name="aksi" value="tolak" />
                            <input type="text" name="catatan_admin" placeholder="Catatan penolakan" maxlength="200" style="width:120px;padding:5px 8px;font-size:12.5px;" />
                            <button type="submit" class="btn-danger btn-sm">Tolak</button>
                          </form>
                        <?php else: ?>
                          <small class="text-muted" style="font-style:italic;">
                            <?= !empty($r['resi_retur']) ? 'Menunggu konfirmasi penjual' : 'Menunggu resi balik pembeli' ?>
                          </small>
                        <?php endif; ?>
                      </div>
                      <template id="detail-retur-<?= $idx ?>">
                        <div class="stack" style="gap:12px;">
                          <div style="display:flex;flex-wrap:wrap;gap:10px;align-items:flex-start;">
                            <?php if (!empty($r['foto_barang'])): ?>
                              <div><small class="text-muted" style="display:block;margin-bottom:4px;">Foto Barang</small><a href="<?= e(url($r['foto_barang'])) ?>" data-lightbox><img src="<?= e(url($r['foto_barang'])) ?>" alt="Barang" style="width:76px;height:76px;object-fit:cover;border-radius:8px;border:1px solid var(--line);" /></a></div>
                            <?php endif; ?>
                            <?php if (!empty($r['bukti_path'])): ?>
                              <div>
                                <small class="text-muted" style="display:block;margin-bottom:4px;">Bukti Retur Pembeli</small>
                                <?php if (is_video_path($r['bukti_path'])): ?>
                                  <video controls preload="metadata" style="width:260px;max-width:100%;max-height:180px;border-radius:8px;border:1px solid var(--line);background:#000;display:block;">
                                    <source src="<?= e(url($r['bukti_path'])) ?>" />
                                  </video>
                                <?php else: ?>
                                  <a href="<?= e(url($r['bukti_path'])) ?>" data-lightbox><img src="<?= e(url($r['bukti_path'])) ?>" alt="Bukti" style="width:76px;height:76px;object-fit:cover;border-radius:8px;border:2px solid var(--danger);" /></a>
                                <?php endif; ?>
                              </div>
                            <?php endif; ?>
                          </div>
                          <div><strong>Alasan:</strong> <?= e($r['alasan']) ?><?php if (!empty($r['deskripsi'])): ?><br /><?= nl2br(e($r['deskripsi'])) ?><?php endif; ?></div>
                          <div><small class="text-muted">Pesanan &amp; Dana:</small><br /><?= e($r['nomor']) ?> &middot; <?= rupiah((int) $r['total']) ?> (<?= $r['metode_bayar'] === 'cod' ? 'COD' : 'Escrow Narahika' ?>)</div>
                          <?php if (!empty($r['resi_retur'])): ?>
                            <div><small class="text-muted">Pengiriman Balik:</small><br /><?= e($r['kurir_retur'] ?? '-') ?> &middot; Resi: <code><?= e($r['resi_retur']) ?></code></div>
                          <?php endif; ?>
                          <div><a class="btn btn-outline btn-sm" href="<?= e(url('pembayaran/status', ['nomor' => $r['nomor']])) ?>">Buka Halaman Pesanan &rarr;</a></div>
                        </div>
                      </template>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </section>

      <!-- 4. Konfirmasi Penarikan Saldo Seller -->
      <section class="panel">
        <h3>4. Penarikan Saldo Seller (<?= count($pendingPenarikan ?? []) ?>)</h3>
        <?php if (empty($pendingPenarikan)): ?>
          <p class="mb-0 text-muted"><em>Tidak ada pengajuan penarikan saldo.</em></p>
        <?php else: ?>
          <div class="table-wrap">
            <table>
              <thead>
                <tr><th>Toko / Penjual</th><th>Nominal</th><th>Rekening Tujuan</th><th>Aksi</th></tr>
              </thead>
              <tbody>
                <?php foreach ($pendingPenarikan as $ps): ?>
                  <tr>
                    <td>
                      <strong><?= e($ps['nama_toko']) ?></strong><br />
                      <small><?= e($ps['penjual']) ?></small>
                    </td>
                    <td><strong><?= rupiah((int) $ps['jumlah']) ?></strong></td>
                    <td>
                      <?= e($ps['bank']) ?> &middot; <?= e($ps['no_rekening']) ?><br />
                      <small>a.n. <?= e($ps['nama_rekening']) ?></small>
                    </td>
                    <td>
                      <div class="stack" style="gap:6px;">
                        <form action="<?= e(url('aksi/admin/penarikan')) ?>" method="POST">
                          <?= csrf_field() ?>
                          <input type="hidden" name="id_penarikan_saldo" value="<?= (int) $ps['id_penarikan_saldo'] ?>" />
                          <input type="hidden" name="aksi" value="setujui" />
                          <button type="submit" class="btn-sm">Konfirmasi Transfer</button>
                        </form>
                        <form action="<?= e(url('aksi/admin/penarikan')) ?>" method="POST" class="row-actions" style="gap:6px;">
                          <?= csrf_field() ?>
                          <input type="hidden" name="id_penarikan_saldo" value="<?= (int) $ps['id_penarikan_saldo'] ?>" />
                          <input type="hidden" name="aksi" value="tolak" />
                          <input type="text" name="catatan_admin" placeholder="Alasan ditolak" maxlength="200" style="width:140px;padding:5px 8px;font-size:12.5px;" />
                          <button type="submit" class="btn-danger btn-sm">Tolak</button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </section>

      <!-- 5. Kelola Kategori -->
      <section class="panel">
        <h3>5. Kelola Kategori (<?= count($daftarKategori ?? []) ?>)</h3>
        <form action="<?= e(url('aksi/admin/kategori/tambah')) ?>" method="POST" class="row-actions" style="margin-bottom:14px;gap:8px;flex-wrap:wrap;">
          <?= csrf_field() ?>
          <input type="text" name="nama" placeholder="Nama kategori baru..." minlength="2" maxlength="50" required style="max-width:260px;" />
          <button type="submit" class="btn-sm">+ Tambah Kategori</button>
        </form>

        <?php if (!empty($daftarKategori)): ?>
          <div style="display:flex;flex-wrap:wrap;gap:8px;">
            <?php foreach ($daftarKategori as $kat): ?>
              <form action="<?= e(url('aksi/admin/kategori/hapus')) ?>" method="POST" onsubmit="return confirm('Hapus kategori <?= e($kat['nama']) ?>?');" style="display:inline-flex;align-items:center;gap:6px;padding:5px 10px;border:1px solid var(--line);border-radius:8px;background:var(--surface-2);">
                <?= csrf_field() ?>
                <input type="hidden" name="id_kategori" value="<?= (int) $kat['id_kategori'] ?>" />
                <span style="font-size:13px;font-weight:600;"><?= e($kat['nama']) ?></span>
                <button type="submit" class="btn-danger btn-sm" style="padding:2px 6px;font-size:11px;" title="Hapus kategori">&times;</button>
              </form>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>

      <!-- 6. Kelola Laporan -->
      <section class="panel">
        <h3>6. Laporan Pengguna &amp; Produk (<?= count($pendingLaporan ?? []) ?>)</h3>
        <?php if (empty($pendingLaporan)): ?>
          <p class="mb-0 text-muted"><em>Tidak ada laporan yang menunggu peninjauan.</em></p>
        <?php else: ?>
          <div class="table-wrap">
            <table>
              <thead>
                <tr><th>Pelapor</th><th>Target</th><th>Alasan &amp; Status</th><th>Aksi</th></tr>
              </thead>
              <tbody>
                <?php foreach ($pendingLaporan as $lapIdx => $lap):
                  $lapTargetUrl = $lap['tipe'] === 'produk'
                      ? url('produk/detail', ['id' => (int) $lap['target_id']])
                      : ($lap['tipe'] === 'toko' ? url('toko/detail', ['id' => (int) $lap['target_id']]) : '');
                  $lapFoto = (string) ($lap['target_foto'] ?? '');
                  $lapIsVid = $lapFoto !== '' && is_video_path($lapFoto);
                ?>
                  <tr>
                    <td>
                      <strong><?= e($lap['pelapor']) ?></strong><br />
                      <small class="text-muted"><?= e($lap['email_pelapor']) ?></small>
                    </td>
                    <td>
                      <div style="display:flex;align-items:center;gap:10px;">
                        <?php if ($lapFoto !== '' && !$lapIsVid): ?>
                          <img src="<?= e(url($lapFoto)) ?>" alt="<?= e($lap['target_nama']) ?>" style="width:44px;height:44px;object-fit:cover;border-radius:6px;border:1px solid var(--line);flex-shrink:0;" />
                        <?php endif; ?>
                        <div>
                          <span class="badge"><?= e(ucfirst($lap['tipe'])) ?></span><br />
                          <?php if ($lapTargetUrl !== ''): ?>
                            <a href="<?= e($lapTargetUrl) ?>" style="font-weight:600;"><?= e($lap['target_nama']) ?></a>
                          <?php else: ?>
                            <strong><?= e($lap['target_nama']) ?></strong>
                          <?php endif; ?>
                        </div>
                      </div>
                    </td>
                    <td>
                      <strong><?= e($lap['alasan']) ?></strong>
                      <?php if (!empty($lap['deskripsi'])): ?>
                        <br /><small class="text-muted"><?= e($lap['deskripsi']) ?></small>
                      <?php endif; ?>
                      <br /><span class="badge badge-warn"><?= e(ucfirst($lap['status'])) ?></span>
                    </td>
                    <td>
                      <div class="row-actions" style="gap:6px;flex-wrap:wrap;">
                        <button type="button" class="btn btn-outline btn-sm" onclick="bukaDetailAdmin('detail-laporan-<?= $lapIdx ?>', 'Detail Laporan')">Detail</button>
                        <?php if (($lap['status'] ?? '') === 'baru'): ?>
                          <form action="<?= e(url('aksi/admin/laporan')) ?>" method="POST">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id_laporan" value="<?= (int) $lap['id_laporan'] ?>" />
                            <input type="hidden" name="aksi" value="proses" />
                            <button type="submit" class="btn-outline btn-sm">Tinjau</button>
                          </form>
                        <?php endif; ?>
                        <form action="<?= e(url('aksi/admin/laporan')) ?>" method="POST" <?= $lap['tipe'] === 'produk' ? 'onsubmit="return confirm(\'Selesaikan laporan dan turunkan produk ini dari katalog?\');"' : '' ?>>
                          <?= csrf_field() ?>
                          <input type="hidden" name="id_laporan" value="<?= (int) $lap['id_laporan'] ?>" />
                          <input type="hidden" name="aksi" value="selesai" />
                          <button type="submit" class="btn-sm"><?= $lap['tipe'] === 'produk' ? 'Turunkan &amp; Selesaikan' : 'Selesaikan' ?></button>
                        </form>
                        <form action="<?= e(url('aksi/admin/laporan')) ?>" method="POST">
                          <?= csrf_field() ?>
                          <input type="hidden" name="id_laporan" value="<?= (int) $lap['id_laporan'] ?>" />
                          <input type="hidden" name="aksi" value="tolak" />
                          <button type="submit" class="btn-danger btn-sm">Tolak</button>
                        </form>
                      </div>
                      <template id="detail-laporan-<?= $lapIdx ?>">
                        <div class="stack" style="gap:12px;">
                          <?php if ($lapFoto !== ''): ?>
                            <div style="width:100%;height:220px;background:#0b1120;border:1px solid var(--line);border-radius:10px;overflow:hidden;display:flex;align-items:center;justify-content:center;">
                              <?php if ($lapIsVid): ?>
                                <video controls preload="metadata" playsinline style="width:100%;height:100%;object-fit:contain;background:#000;">
                                  <source src="<?= e(url($lapFoto)) ?>" />
                                </video>
                              <?php else: ?>
                                <a href="<?= e(url($lapFoto)) ?>" data-lightbox style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;">
                                  <img src="<?= e(url($lapFoto)) ?>" alt="<?= e($lap['target_nama']) ?>" style="width:100%;height:100%;object-fit:contain;" />
                                </a>
                              <?php endif; ?>
                            </div>
                          <?php endif; ?>
                          <div style="background:var(--surface-2);border:1px solid var(--line);border-radius:10px;padding:12px 14px;" class="stack">
                            <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;">
                              <strong><?= e($lap['target_nama']) ?></strong>
                              <span class="badge"><?= e(ucfirst($lap['tipe'])) ?></span>
                            </div>
                            <?php if ($lap['tipe'] === 'produk' && !empty($lap['target_harga'])): ?>
                              <strong style="color:var(--brand);"><?= rupiah((int) $lap['target_harga']) ?></strong>
                            <?php endif; ?>
                            <div style="border-top:1px solid var(--line);padding-top:8px;font-size:13px;">
                              <small class="text-muted" style="display:block;">Pelapor</small>
                              <strong><?= e($lap['pelapor']) ?></strong> (<?= e($lap['email_pelapor']) ?>)
                            </div>
                            <div style="border-top:1px solid var(--line);padding-top:8px;font-size:13px;">
                              <small class="text-muted" style="display:block;">Alasan Laporan</small>
                              <strong><?= e($lap['alasan']) ?></strong>
                              <?php if (!empty($lap['deskripsi'])): ?>
                                <br /><?= nl2br(e($lap['deskripsi'])) ?>
                              <?php endif; ?>
                            </div>
                            <div style="border-top:1px solid var(--line);padding-top:8px;font-size:12.5px;display:flex;justify-content:space-between;flex-wrap:wrap;gap:6px;">
                              <span class="text-muted">Dilaporkan: <?= e(date('d M Y H:i', strtotime((string) $lap['created_at']))) ?></span>
                              <span class="badge badge-warn"><?= e(ucfirst($lap['status'])) ?></span>
                            </div>
                          </div>
                          <?php if ($lapTargetUrl !== ''): ?>
                            <div><a class="btn btn-outline btn-sm" href="<?= e($lapTargetUrl) ?>">Buka Halaman <?= e(ucfirst($lap['tipe'])) ?> &rarr;</a></div>
                          <?php endif; ?>
                        </div>
                      </template>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </section>

      <?php require dirname(__DIR__) . '/partials/notifikasi.php'; ?>
    </div>
  </main>

  <div id="admin-detail-modal" style="display:none;position:fixed;inset:0;z-index:9990;background:rgba(2,6,23,0.7);align-items:center;justify-content:center;padding:16px;" onclick="if(event.target===this)tutupDetailAdmin();">
    <div style="background:var(--surface);border:1px solid var(--line);border-radius:14px;max-width:560px;width:100%;max-height:85vh;overflow-y:auto;padding:18px 20px;box-shadow:var(--shadow-lg);">
      <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:14px;padding-bottom:10px;border-bottom:1px solid var(--line);">
        <strong id="admin-detail-judul" style="font-size:16px;">Detail</strong>
        <button type="button" class="btn btn-outline btn-sm" onclick="tutupDetailAdmin()">&times; Tutup</button>
      </div>
      <div id="admin-detail-isi"></div>
    </div>
  </div>

  <script>
    function bukaDetailAdmin(tplId, judul) {
      var tpl = document.getElementById(tplId);
      var modal = document.getElementById('admin-detail-modal');
      if (modal && modal.parentNode !== document.body) {
        document.body.appendChild(modal);
      }
      var body = document.getElementById('admin-detail-isi');
      var titleEl = document.getElementById('admin-detail-judul');
      if (!tpl || !modal || !body) return;
      titleEl.textContent = judul || 'Detail';
      body.innerHTML = tpl.innerHTML;
      modal.style.display = 'flex';
    }
    function pilihMediaAdmin(btn) {
      var viewer = btn.closest('[data-admin-viewer]');
      if (!viewer) return;
      var stage = viewer.querySelector('[data-admin-stage]');
      if (!stage) return;
      var src = btn.getAttribute('data-src') || '';
      var type = btn.getAttribute('data-type') || 'image';

      stage.querySelectorAll('video').forEach(function (v) { v.pause(); });
      stage.innerHTML = '';

      if (type === 'video') {
        var v = document.createElement('video');
        v.controls = true;
        v.preload = 'metadata';
        v.playsInline = true;
        v.style.cssText = 'width:100%;height:100%;object-fit:contain;background:#000;';
        var s = document.createElement('source');
        s.src = src;
        v.appendChild(s);
        stage.appendChild(v);
      } else {
        var a = document.createElement('a');
        a.href = src;
        a.setAttribute('data-lightbox', '');
        a.style.cssText = 'width:100%;height:100%;display:flex;align-items:center;justify-content:center;';
        var img = document.createElement('img');
        img.src = src;
        img.alt = 'Foto';
        img.style.cssText = 'width:100%;height:100%;object-fit:contain;';
        a.appendChild(img);
        stage.appendChild(a);
      }

      viewer.querySelectorAll('button[data-src]').forEach(function (b) {
        b.style.borderColor = (b === btn) ? 'var(--brand)' : 'var(--line)';
      });
    }
    function tutupDetailAdmin() {
      var modal = document.getElementById('admin-detail-modal');
      if (modal) {
        modal.querySelectorAll('video').forEach(function (v) { v.pause(); });
        modal.style.display = 'none';
      }
    }
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') tutupDetailAdmin();
    });
  </script>

<?php require dirname(__DIR__) . '/partials/footer.php'; ?>
