<?php
$userId       = (int) ($_SESSION['user_id'] ?? 0);
$toko         = $toko ?? null;
$riwayatTarik = $penarikan ?? [];

$error  = $_SESSION['flash_error'] ?? '';
$sukses = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_error'], $_SESSION['flash_success']);

$pageTitle = 'Saldo & Penarikan - Narahika Preloved Store';
require dirname(__DIR__) . '/partials/header.php';
?>

  <main>
    <div class="page-head">
      <div>
        <h1>Saldo Toko &amp; Penarikan</h1>
        <p>Pantau pendapatan hasil penjualan dan ajukan pencairan ke rekeningmu.</p>
      </div>
      <a class="btn btn-outline" href="<?= e(url('profil/penjual')) ?>">Kembali ke Profil</a>
    </div>

    <?php if ($error !== ''): ?><p class="pesan pesan-error"><?= e($error) ?></p><?php endif; ?>
    <?php if ($sukses !== ''): ?><p class="pesan pesan-sukses"><?= e($sukses) ?></p><?php endif; ?>

    <?php if (!$toko): ?>
      <section class="kosong">
        <h3>Data Toko Tidak Ditemukan</h3>
        <p>Kamu belum memiliki toko aktif.</p>
        <a class="btn btn-primary" href="<?= e(url('seller/daftar')) ?>">Buka Toko</a>
      </section>
    <?php else: ?>
      <div class="grid-2" style="align-items:start;">
        <section class="panel">
          <small>Saldo Tersedia</small>
          <div class="detail-harga" style="margin:4px 0 8px;"><?= rupiah((int) $toko['saldo']) ?></div>
          <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
            <p class="mb-0"><small>Rekening tujuan: <strong><?= e($toko['bank'] ?? '-') ?> &middot; <?= e($toko['no_rekening'] ?? '-') ?></strong> (a.n. <?= e($toko['nama_rekening'] ?? '-') ?>)</small></p>
            <button type="button" id="btn-ubah-rekening" class="btn btn-outline btn-sm">Ubah Rekening</button>
          </div>
        </section>

        <div id="modal-ubah-rekening" style="display:none;position:fixed;inset:0;z-index:9998;background:rgba(0,0,0,0.68);align-items:center;justify-content:center;padding:20px;">
          <div class="panel" style="max-width:440px;width:100%;position:relative;margin:0;">
            <div class="page-head" style="margin-bottom:14px;">
              <h3 style="margin:0;">Ubah Rekening Pencairan</h3>
              <button type="button" id="rekening-modal-close" aria-label="Tutup" style="background:none;border:none;color:var(--muted);font-size:22px;cursor:pointer;line-height:1;">&times;</button>
            </div>
            <form action="<?= e(url('aksi/toko/rekening')) ?>" method="POST" class="stack">
              <?= csrf_field() ?>
              <?php
              $daftarBank = [
                  'BCA', 'BRI', 'BNI', 'Mandiri', 'BSI', 'CIMB Niaga', 'Permata', 'SeaBank', 'Bank Jago', 'Blu by BCA',
                  'DANA', 'GoPay', 'OVO', 'ShopeePay',
              ];
              ?>
              <div class="form-group">
                <label for="rek_bank">Bank / E-Wallet</label>
                <select id="rek_bank" name="bank" required>
                  <option value="">-- Pilih Bank / E-Wallet --</option>
                  <?php foreach ($daftarBank as $b): ?>
                    <option value="<?= e($b) ?>" <?= ((string) ($toko['bank'] ?? '')) === $b ? 'selected' : '' ?>><?= e($b) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-group">
                <label for="rek_nomor">Nomor Rekening / No. E-Wallet</label>
                <input type="text" id="rek_nomor" name="no_rekening" value="<?= e((string) ($toko['no_rekening'] ?? '')) ?>" pattern="[0-9]{6,20}" maxlength="20" placeholder="6-20 digit angka" required />
              </div>
              <div class="form-group mb-0">
                <label for="rek_nama">Nama Pemilik Rekening</label>
                <input type="text" id="rek_nama" name="nama_rekening" value="<?= e((string) ($toko['nama_rekening'] ?? '')) ?>" minlength="2" maxlength="100" required />
              </div>
              <div class="row-actions" style="justify-content:flex-end;margin-top:6px;">
                <button type="button" id="rekening-modal-cancel" class="btn btn-outline btn-sm">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Simpan Rekening</button>
              </div>
            </form>
          </div>
        </div>
        <script>
          (function () {
            var btn = document.getElementById('btn-ubah-rekening');
            var modal = document.getElementById('modal-ubah-rekening');
            var closeBtn = document.getElementById('rekening-modal-close');
            var cancelBtn = document.getElementById('rekening-modal-cancel');
            if (!btn || !modal) return;
            if (modal.parentNode !== document.body) {
              document.body.appendChild(modal);
            }
            function tutup() { modal.style.display = 'none'; }
            btn.addEventListener('click', function () { modal.style.display = 'flex'; });
            if (closeBtn) closeBtn.addEventListener('click', tutup);
            if (cancelBtn) cancelBtn.addEventListener('click', tutup);
            modal.addEventListener('click', function (e) { if (e.target === modal) tutup(); });
            document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && modal.style.display === 'flex') tutup(); });
          })();
        </script>

        <section class="panel">
          <h3>Ajukan Penarikan Saldo</h3>
          <form action="<?= e(url('aksi/tarik-saldo')) ?>" method="POST" class="stack">
            <?= csrf_field() ?>
            <div class="form-group mb-0">
              <label for="jumlah">Jumlah Penarikan (Rp)</label>
              <input type="number" id="jumlah" name="jumlah" min="10000" max="<?= (int) $toko['saldo'] ?>" step="1000" placeholder="Minimal 10000" required />
              <small>Minimal penarikan Rp10.000.</small>
            </div>
            <button type="submit" <?= (int) $toko['saldo'] < 10000 ? 'disabled' : '' ?>>Tarik Saldo</button>
          </form>
        </section>
      </div>

      <section class="panel mt-20">
        <h3>Riwayat Penarikan</h3>
        <?php if (!$riwayatTarik): ?>
          <p class="mb-0 text-muted"><em>Belum ada pengajuan penarikan saldo.</em></p>
        <?php else: ?>
          <div class="table-wrap">
            <table>
              <thead>
                <tr><th>Tanggal</th><th>Jumlah</th><th>Rekening</th><th>Status</th></tr>
              </thead>
              <tbody>
                <?php foreach ($riwayatTarik as $rt): ?>
                  <tr>
                    <td><?= e(date('d M Y H:i', strtotime($rt['tanggal_tarik']))) ?></td>
                    <td><strong><?= rupiah((int) $rt['jumlah']) ?></strong></td>
                    <td><?= e($rt['bank'] . ' - ' . $rt['no_rekening']) ?></td>
                    <td><span class="badge"><?= e(ucfirst($rt['status'])) ?></span></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </section>
    <?php endif; ?>
  </main>

<?php require dirname(__DIR__) . '/partials/footer.php'; ?>
