<?php
$sudahLogin    = isset($_SESSION['user_id']);
$role          = $_SESSION['role'] ?? 'buyer';
$adalahPenjual = $sudahLogin && $role === 'seller';
$adalahAdmin   = $sudahLogin && $role === 'admin';
$userId        = (int) ($_SESSION['user_id'] ?? 0);

$nomor   = $nomor ?? trim((string) ($_GET['nomor'] ?? ''));
$pesanan = $pesanan ?? null;

$jumlahKeranjang = (int) ($jumlahKeranjang ?? 0);
$jumlahWishlist  = (int) ($jumlahWishlist ?? 0);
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
            <section class="panel nrk-gps-panel">
              <div class="nrk-gps-head">
                <div>
                  <h3 style="margin-bottom:2px;">Ringkasan Pengiriman</h3>
                  <p class="mb-0" style="font-size:13px;color:var(--muted);"><?= e($tracking['status_teks']) ?></p>
                </div>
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
                  <small>Penerima &amp; Alamat</small>
                  <?php
                  $alamatRingkas = trim(implode(', ', array_filter([
                      (string) ($pesanan['alamat'] ?? ''),
                      (string) ($pesanan['kecamatan'] ?? ''),
                      (string) ($pesanan['kota'] ?? ''),
                      (string) ($pesanan['provinsi'] ?? ''),
                  ])));
                  $labelPenerima = trim((string) ($pesanan['nama_penerima'] ?? ''));
                  $tampilTujuan  = $labelPenerima !== '' && $alamatRingkas !== ''
                      ? ($labelPenerima . ' - ' . $alamatRingkas)
                      : ($alamatRingkas !== '' ? $alamatRingkas : ($labelPenerima !== '' ? $labelPenerima : '-'));
                  ?>
                  <strong><?= e($tampilTujuan) ?></strong>
                </div>
              </div>

              <div class="nrk-gps-progress-wrap" aria-label="Progres pengiriman">
                <div class="nrk-gps-progress-bar" style="width: <?= (int) $tracking['progress'] ?>%;"></div>
              </div>
            </section>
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
              <?php if ($isBuyer || $adalahAdmin): ?>
                <div class="summary-row"><span>Ongkos Kirim</span><span><?= rupiah((int) $pesanan['ongkir']) ?></span></div>
                <div class="summary-row"><span>Biaya Layanan</span><span><?= rupiah((int) $pesanan['biaya_layanan']) ?></span></div>
                <div class="summary-row total"><span>Total Dibayar</span><span><?= rupiah((int) $pesanan['total']) ?></span></div>
              <?php endif; ?>
              <?php if ($isSeller || $adalahAdmin): ?>
                <div class="summary-row"><span>Komisi Narahika (5%)</span><span>&minus;<?= rupiah((int) $pesanan['komisi']) ?></span></div>
                <div class="summary-row <?= !$adalahAdmin ? 'total' : '' ?>"><span>Dana Penjual</span><strong><?= rupiah(pesananDanaPenjual($pesanan)) ?></strong></div>
              <?php endif; ?>
              <?php if (!empty($pesanan['retur_id']) && ($pesanan['retur_status'] ?? '') !== 'ditolak'): ?>
                <?php
                  $returRefundOngkir = !empty($pesanan['retur_refund_ongkir']);
                  $nominalRetur      = (int) $pesanan['subtotal'] + ($returRefundOngkir ? (int) $pesanan['ongkir'] : 0);
                ?>
                <?php if ($isBuyer || $adalahAdmin): ?>
                  <?php if ($returRefundOngkir): ?>
                    <div class="summary-row" style="border-top:1px solid var(--line);padding-top:8px;margin-top:4px;">
                      <span>Biaya Layanan (tidak kembali)</span>
                      <span>&minus;<?= rupiah((int) $pesanan['biaya_layanan']) ?></span>
                    </div>
                    <div class="summary-row">
                      <span>Dana Diretur ke Pembeli</span>
                      <strong style="color:var(--brand);"><?= rupiah($nominalRetur) ?></strong>
                    </div>
                    <small class="text-muted" style="display:block;margin-top:6px;">Retur kesalahan penjual: harga barang + ongkir dikembalikan (biaya layanan tidak dikembalikan).</small>
                  <?php else: ?>
                    <?php $potonganNonRefund = (int) $pesanan['ongkir'] + (int) $pesanan['biaya_layanan']; ?>
                    <div class="summary-row" style="border-top:1px solid var(--line);padding-top:8px;margin-top:4px;">
                      <span>Ongkir &amp; Layanan (tidak kembali)</span>
                      <span>&minus;<?= rupiah($potonganNonRefund) ?></span>
                    </div>
                    <div class="summary-row">
                      <span>Dana Diretur ke Pembeli</span>
                      <strong style="color:var(--brand);"><?= rupiah($nominalRetur) ?></strong>
                    </div>
                    <small class="text-muted" style="display:block;margin-top:6px;">Retur mengembalikan 100% harga barang (ongkir ekspedisi &amp; biaya layanan tidak dikembalikan).</small>
                  <?php endif; ?>
                <?php else: ?>
                  <div class="summary-row" style="border-top:1px solid var(--line);padding-top:8px;margin-top:4px;">
                    <span>Status Dana Retur</span>
                    <strong style="color:var(--brand);">Dikembalikan ke Pembeli</strong>
                  </div>
                  <?php if ($returRefundOngkir): ?>
                    <small class="text-muted" style="display:block;margin-top:6px;">Retur kesalahan penjual: dana barang dikembalikan ke pembeli dan ongkir (<?= rupiah((int) $pesanan['ongkir']) ?>) dibebankan ke penjual.</small>
                  <?php else: ?>
                    <small class="text-muted" style="display:block;margin-top:6px;">Pesanan dalam proses retur: dana barang (<?= rupiah((int) $pesanan['subtotal']) ?>) dikembalikan ke pembeli dan tidak diteruskan ke penjual.</small>
                  <?php endif; ?>
                <?php endif; ?>
              <?php endif; ?>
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

              <form action="<?= e(url('aksi/status-pesanan')) ?>" method="POST" onsubmit="return confirm('Yakin ingin membatalkan pesanan ini?');">
                <?= csrf_field() ?>
                <input type="hidden" name="aksi" value="batal" />
                <input type="hidden" name="nomor" value="<?= e($pesanan['nomor']) ?>" />
                <button type="submit" class="btn-danger btn-block">Batalkan Pesanan</button>
              </form>
            <?php elseif ($pesanan['status'] === 'dikirim'): ?>
              <?php if ($isBuyer || $adalahAdmin): ?>
                <form action="<?= e(url('aksi/status-pesanan')) ?>" method="POST" onsubmit="return confirm('Konfirmasi barang sudah diterima dan sesuai? Dana akan diteruskan ke penjual.');">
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
              <?php
              $labelRetur = [
                  'diajukan'            => 'Menunggu Persetujuan',
                  'disetujui'           => 'Disetujui (Siap Kirim Balik)',
                  'dikirim_balik'       => 'Barang Dikirim Balik',
                  'diterima'            => 'Diterima',
                  'selesai_dikembalikan' => 'Selesai (Dana Dikembalikan)',
                  'ditolak'             => 'Ditolak',
              ][(string) ($pesanan['retur_status'] ?? '')] ?? ucwords(str_replace('_', ' ', (string) ($pesanan['retur_status'] ?? '')));
              ?>
              <div class="panel-soft">
                <strong>Status Retur:</strong> <?= e($labelRetur) ?><br />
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
                    <?php if ($isSeller || $adalahAdmin): ?>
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
                    <?php
                      $returRefundOngkir = !empty($pesanan['retur_refund_ongkir']);
                      $nominalRetur      = (int) $pesanan['subtotal'] + ($returRefundOngkir ? (int) $pesanan['ongkir'] : 0);
                      $ketRetur          = $returRefundOngkir
                          ? 'harga barang + ongkir (kesalahan penjual), biaya layanan tidak termasuk'
                          : 'harga barang (ongkir & biaya layanan tidak termasuk)';
                    ?>
                    <?php if ($pesanan['retur_status'] === 'diterima'): ?>
                      Dana sebesar <strong><?= rupiah($nominalRetur) ?></strong> (<?= e($ketRetur) ?>) telah dikembalikan ke <strong>Saldo Narahika</strong> pembeli, dan barang dikembalikan ke penjual.
                    <?php elseif ($pesanan['retur_status'] === 'ditolak'): ?>
                      Pengajuan retur ditolak, dana tetap diproses sesuai status pesanan normal.
                    <?php else: ?>
                      Dana ditahan di Rekening Bersama (Escrow) Narahika. Jika retur selesai, dana sebesar <strong><?= rupiah($nominalRetur) ?></strong> (<?= e($ketRetur) ?>) dikembalikan ke <strong>Saldo Narahika</strong> pembeli.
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
