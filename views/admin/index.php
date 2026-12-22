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
      <a class="btn btn-outline" href="<?= e(url('/')) ?>">Beranda</a>
    </div>

    <?php if ($error !== ''): ?><p class="pesan pesan-error"><?= e($error) ?></p><?php endif; ?>
    <?php if ($sukses !== ''): ?><p class="pesan pesan-sukses"><?= e($sukses) ?></p><?php endif; ?>

    <div class="stat-grid">
      <div class="stat-card"><small>Toko Menunggu Verifikasi</small><div class="stat-val"><?= count($pendingToko) ?></div></div>
      <div class="stat-card"><small>Produk Menunggu Validasi</small><div class="stat-val"><?= count($pendingProduk) ?></div></div>
      <div class="stat-card"><small>Pengajuan Retur</small><div class="stat-val"><?= count($pendingRetur) ?></div></div>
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
                <tr><th>Foto &amp; KTP</th><th>Toko</th><th>Pemohon</th><th>Lokasi &amp; Rekening</th><th>Aksi</th></tr>
              </thead>
              <tbody>
                <?php foreach ($pendingToko as $t): ?>
                  <tr>
                    <td style="min-width:120px;">
                      <div style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;">
                        <?php if (!empty($t['logo'])): ?>
                          <a href="<?= e(url($t['logo'])) ?>" data-lightbox title="Logo Toko (klik untuk perbesar)">
                            <img src="<?= e(url($t['logo'])) ?>" alt="Logo <?= e($t['nama_toko']) ?>" style="width:52px;height:52px;object-fit:cover;border-radius:6px;border:1px solid var(--line);" />
                          </a>
                        <?php endif; ?>
                        <?php if (!empty($t['foto_ktp'])): ?>
                          <a href="<?= e(url($t['foto_ktp'])) ?>" data-lightbox title="Foto KTP (klik untuk perbesar)">
                            <img src="<?= e(url($t['foto_ktp'])) ?>" alt="KTP <?= e($t['nama_toko']) ?>" style="width:72px;height:52px;object-fit:cover;border-radius:6px;border:1px solid var(--line);" />
                          </a>
                        <?php endif; ?>
                        <?php if (empty($t['logo']) && empty($t['foto_ktp'])): ?>
                          <small class="text-muted">Tidak ada foto</small>
                        <?php endif; ?>
                      </div>
                    </td>
                    <td><strong><?= e($t['nama_toko']) ?></strong><br /><small><?= e($t['deskripsi'] ?? '') ?></small></td>
                    <td><?= e($t['nama_user']) ?><br /><small><?= e($t['email']) ?></small></td>
                    <td>
                      <?= e(trim(($t['kota'] ?? '') . ', ' . ($t['provinsi'] ?? ''), ', ')) ?><br />
                      <small><?= e($t['bank'] ?? '') ?> <?= e($t['no_rekening'] ?? '') ?> a.n. <?= e($t['nama_rekening'] ?? '') ?></small>
                    </td>
                    <td>
                      <div class="stack" style="gap:6px;">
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
                          <input type="text" name="alasan_tolak" placeholder="Alasan tolak" maxlength="200" style="width:140px;padding:5px 8px;font-size:12.5px;" />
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

      <section class="panel">
        <h3>2. Validasi Barang Penjualan (<?= count($pendingProduk) ?>)</h3>
        <?php if (!$pendingProduk): ?>
          <p class="mb-0 text-muted"><em>Tidak ada produk yang menunggu validasi.</em></p>
        <?php else: ?>
          <div class="table-wrap">
            <table>
              <thead>
                <tr><th>Foto</th><th>Produk</th><th>Toko</th><th>Harga &amp; Detail</th><th>Aksi</th></tr>
              </thead>
              <tbody>
                <?php foreach ($pendingProduk as $p): ?>
                  <?php $fotos = $fotoProdukMap[(int) $p['id_produk']] ?? []; ?>
                  <tr>
                    <td style="min-width:120px;">
                      <?php if ($fotos): ?>
                        <div style="display:flex;flex-wrap:wrap;gap:6px;">
                          <?php foreach ($fotos as $fPath): ?>
                            <a href="<?= e(url($fPath)) ?>" data-lightbox title="Klik untuk perbesar">
                              <img src="<?= e(url($fPath)) ?>" alt="<?= e($p['judul']) ?>" style="width:56px;height:56px;object-fit:cover;border-radius:6px;border:1px solid var(--line);" />
                            </a>
                          <?php endforeach; ?>
                        </div>
                      <?php else: ?>
                        <small class="text-muted">Tidak ada foto</small>
                      <?php endif; ?>
                    </td>
                    <td>
                      <strong><?= e($p['judul']) ?></strong><br />
                      <small><?= e($p['kategori']) ?> &middot; Uk. <?= e($p['ukuran']) ?> &middot; <?= e($p['kondisi']) ?> &middot; <?= (int) $p['berat_gram'] ?>g</small>
                      <?php if (!empty($p['deskripsi'])): ?>
                        <br /><small class="text-muted"><?= e(mb_strimwidth($p['deskripsi'], 0, 100, '...')) ?></small>
                      <?php endif; ?>
                    </td>
                    <td><?= e($p['nama_toko']) ?><br /><small><?= e($p['penjual']) ?></small></td>
                    <td><strong><?= rupiah((int) $p['harga']) ?></strong><br /><small><?= e($p['lokasi']) ?></small></td>
                    <td>
                      <div class="stack" style="gap:6px;">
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
                          <input type="text" name="alasan_tolak" placeholder="Alasan tolak" maxlength="200" style="width:140px;padding:5px 8px;font-size:12.5px;" />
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

      <section class="panel">
        <h3>3. Persetujuan Pengajuan Retur (<?= count($pendingRetur) ?>)</h3>
        <?php if (!$pendingRetur): ?>
          <p class="mb-0 text-muted"><em>Tidak ada pengajuan retur yang menunggu.</em></p>
        <?php else: ?>
          <div class="table-wrap">
            <table>
              <thead>
                <tr><th>Barang &amp; Bukti</th><th>Pesanan</th><th>Pembeli</th><th>Alasan &amp; Bentuk Dana</th><th>Aksi</th></tr>
              </thead>
              <tbody>
                <?php foreach ($pendingRetur as $r): ?>
                  <tr>
                    <td style="min-width:130px;">
                      <div style="display:flex;flex-wrap:wrap;gap:6px;">
                        <?php if (!empty($r['foto_barang'])): ?>
                          <a href="<?= e(url($r['foto_barang'])) ?>" data-lightbox title="Foto Barang Pesanan">
                            <img src="<?= e(url($r['foto_barang'])) ?>" alt="Foto Barang" style="width:56px;height:56px;object-fit:cover;border-radius:6px;border:1px solid var(--line);" />
                          </a>
                        <?php endif; ?>
                        <?php if (!empty($r['bukti_path'])): ?>
                          <?php if (is_video_path($r['bukti_path'])): ?>
                            <a href="<?= e(url($r['bukti_path'])) ?>" target="_blank" rel="noopener" class="badge badge-warn" style="align-self:center;">Video Bukti &#9654;</a>
                          <?php else: ?>
                            <a href="<?= e(url($r['bukti_path'])) ?>" data-lightbox title="Foto Bukti Retur Pembeli">
                              <img src="<?= e(url($r['bukti_path'])) ?>" alt="Bukti Retur" style="width:56px;height:56px;object-fit:cover;border-radius:6px;border:2px solid var(--danger);" />
                            </a>
                          <?php endif; ?>
                        <?php endif; ?>
                        <?php if (empty($r['foto_barang']) && empty($r['bukti_path'])): ?>
                          <small class="text-muted">Tidak ada foto</small>
                        <?php endif; ?>
                      </div>
                    </td>
                    <td>
                      <a href="<?= e(url('pembayaran/status', ['nomor' => $r['nomor']])) ?>" style="font-weight:600;"><?= e($r['nomor']) ?></a><br />
                      <small><?= e($r['barang']) ?></small><br />
                      <small><strong><?= rupiah((int) $r['total']) ?></strong></small>
                    </td>
                    <td><?= e($r['pembeli']) ?></td>
                    <td>
                      <strong><?= e($r['alasan']) ?></strong><br />
                      <small><?= e($r['deskripsi'] ?? '') ?></small><br />
                      <small class="text-muted">
                        <?= $r['metode_bayar'] === 'cod'
                            ? 'Dana: COD (refund langsung antar pembeli &amp; penjual)'
                            : 'Dana: Escrow Narahika (refund ke metode asal pembeli)' ?>
                      </small>
                    </td>
                    <td>
                      <div class="stack" style="gap:6px;">
                        <a class="btn btn-outline btn-sm" href="<?= e(url('pembayaran/status', ['nomor' => $r['nomor']])) ?>">Review Barang</a>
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
                            <input type="text" name="catatan_admin" placeholder="Catatan penolakan" maxlength="200" style="width:140px;padding:5px 8px;font-size:12.5px;" />
                            <button type="submit" class="btn-danger btn-sm">Tolak</button>
                          </form>
                        <?php else: ?>
                          <small class="text-muted">
                            <?= !empty($r['resi_retur'])
                                ? 'Resi balik: ' . e($r['kurir_retur'] ?? '-') . ' (' . e($r['resi_retur']) . ')'
                                : 'Menunggu pembeli kirim balik' ?>
                          </small>
                          <form action="<?= e(url('aksi/admin/retur')) ?>" method="POST">
                            <?= csrf_field() ?>
                            <input type="hidden" name="retur_id" value="<?= (int) $r['id_retur'] ?>" />
                            <input type="hidden" name="aksi" value="selesai_retur" />
                            <button type="submit" class="btn-sm">Barang Diterima &amp; Refund</button>
                          </form>
                        <?php endif; ?>
                      </div>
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
    </div>
  </main>

<?php require dirname(__DIR__) . '/partials/footer.php'; ?>
