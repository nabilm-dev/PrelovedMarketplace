<?php
$sudahLogin    = isset($_SESSION['user_id']);
$role          = $_SESSION['role'] ?? 'buyer';
$adalahPenjual = $sudahLogin && $role === 'seller';
$toko          = $toko ?? null;

$error  = $_SESSION['flash_error'] ?? '';
$sukses = $_SESSION['flash_success'] ?? '';
$old    = $_SESSION['flash_old'] ?? [];
unset($_SESSION['flash_error'], $_SESSION['flash_success'], $_SESSION['flash_old']);

$status     = $toko['status_verifikasi'] ?? '';
$daftarBank = ['BCA', 'BRI', 'BNI', 'Mandiri', 'CIMB Niaga', 'Permata', 'Lainnya'];

$namaToko      = e($old['nama_toko'] ?? $toko['nama_toko'] ?? '');
$deskripsiToko = e($old['deskripsi_toko'] ?? $toko['deskripsi'] ?? '');
$lokasiToko    = e($old['lokasi_toko'] ?? trim(($toko['kota'] ?? '') . (($toko['provinsi'] ?? '') !== '' ? ', ' . $toko['provinsi'] : '')));
$noHp          = e($old['no_hp'] ?? $toko['no_hp'] ?? '');
$bankTerpilih  = $old['bank'] ?? $toko['bank'] ?? '';
$noRekening    = e($old['no_rekening'] ?? $toko['no_rekening'] ?? '');
$namaRekening  = e($old['nama_rekening'] ?? $toko['nama_rekening'] ?? '');

$pageTitle = 'Jadi Penjual - Narahika Preloved Store';
require dirname(__DIR__) . '/partials/header.php';
?>

  <main>
    <div class="page-head">
      <div>
        <h1>Buka Toko di Narahika</h1>
        <p>Mulai jual barang preloved kamu ke ribuan pembeli dengan sistem pembayaran aman.</p>
      </div>
      <a class="btn btn-outline" href="<?= e(url('profil/' . ($adalahPenjual ? 'penjual' : 'pembeli'))) ?>">Kembali ke Profil</a>
    </div>

    <?php if ($error !== ''): ?><p class="pesan pesan-error"><?= e($error) ?></p><?php endif; ?>
    <?php if ($sukses !== ''): ?><p class="pesan pesan-sukses"><?= e($sukses) ?></p><?php endif; ?>

    <?php if (!$sudahLogin): ?>
      <section class="kosong">
        <h3>Masuk Dulu, Yuk</h3>
        <p>Kamu harus masuk ke akun yang sudah terdaftar sebelum membuka toko.</p>
        <a class="btn btn-primary" href="<?= e(url('login')) ?>">Masuk / Daftar</a>
      </section>
    <?php elseif ($adalahPenjual || $status === 'terverifikasi'): ?>
      <section class="kosong">
        <h3>Toko Kamu Sudah Aktif</h3>
        <p>Akun ini sudah terdaftar sebagai penjual. Kamu bisa langsung memposting barang preloved.</p>
        <a class="btn btn-primary" href="<?= e(url('produk/posting')) ?>">+ Posting Barang</a>
      </section>
    <?php elseif ($status === 'menunggu'): ?>
      <section class="panel">
        <span class="badge badge-warn">Menunggu Verifikasi</span>
        <h3 class="mt-12">Pengajuan Sedang Ditinjau</h3>
        <p>Toko <strong><?= e($toko['nama_toko']) ?></strong> sudah diajukan dan sedang menunggu verifikasi admin.</p>
        <p class="mb-0"><small>Diajukan pada <?= e(date('d M Y', strtotime($toko['created_at']))) ?></small></p>
      </section>
    <?php else: ?>
      <?php if ($status === 'ditolak'): ?>
        <div class="pesan pesan-error" style="display:block;">
          <strong>Pengajuan Ditolak:</strong> <?= e($toko['alasan_tolak'] ?: 'Alasan belum diisi admin.') ?><br />
          <small>Perbaiki data di bawah lalu kirim ulang.</small>
        </div>
      <?php endif; ?>

      <div class="panel-soft" style="margin-bottom:20px;">
        <ol class="mb-0" style="color:var(--text-soft);font-size:14px;">
          <li>Akun pembeli kamu tetap dipakai &ndash; tidak perlu daftar ulang.</li>
          <li>Lengkapi profil toko dan rekening pencairan dana.</li>
          <li>Verifikasi identitas (opsional) menambah kepercayaan pembeli.</li>
          <li>Setelah disetujui admin, kamu langsung bisa memposting barang.</li>
        </ol>
      </div>

      <form action="<?= e(url('aksi/jadi-penjual')) ?>" method="POST" enctype="multipart/form-data" class="stack">
        <?= csrf_field() ?>

        <section class="panel">
          <h3>1. Profil Toko</h3>
          <div class="grid-2">
            <div class="form-group">
              <label for="nama_toko">Nama Toko</label>
              <input type="text" id="nama_toko" name="nama_toko" value="<?= $namaToko ?>" maxlength="100" required />
            </div>
            <div class="form-group">
              <label for="lokasi_toko">Lokasi Toko</label>
              <input type="text" id="lokasi_toko" name="lokasi_toko" value="<?= $lokasiToko ?>" placeholder="Contoh: Bandung, Jawa Barat" maxlength="150" required />
            </div>
          </div>
          <div class="form-group">
            <label for="foto_toko">Foto Profil Toko (opsional)</label>
            <input type="file" id="foto_toko" name="foto_toko" accept="image/jpeg, image/png, image/webp" />
            <small>JPG, PNG, atau WEBP, maksimal 2 MB.</small>
          </div>
          <div class="form-group mb-0">
            <label for="deskripsi_toko">Deskripsi Toko</label>
            <textarea id="deskripsi_toko" name="deskripsi_toko" rows="3" maxlength="500"><?= $deskripsiToko ?></textarea>
          </div>
        </section>

        <section class="panel">
          <h3>2. Kontak &amp; Verifikasi</h3>
          <div class="grid-2">
            <div class="form-group">
              <label for="no_hp">Nomor HP / WhatsApp</label>
              <input type="tel" id="no_hp" name="no_hp" value="<?= $noHp ?>" pattern="[0-9+ ]{9,15}" required />
            </div>
            <div class="form-group">
              <label for="foto_ktp">Foto KTP (opsional)</label>
              <input type="file" id="foto_ktp" name="foto_ktp" accept="image/jpeg, image/png, image/webp" />
            </div>
          </div>
          <label style="display:inline-flex;align-items:center;gap:8px;font-weight:500;margin:0;">
            <input type="checkbox" id="izin_ktp" name="izin_ktp" value="1" />
            Saya setuju data KTP disimpan hanya untuk verifikasi.
          </label>
        </section>

        <section class="panel">
          <h3>3. Rekening Pencairan</h3>
          <div class="grid-3">
            <div class="form-group mb-0">
              <label for="bank">Bank</label>
              <select id="bank" name="bank" required>
                <option value="">-- Pilih Bank --</option>
                <?php foreach ($daftarBank as $bank): ?>
                  <option value="<?= e($bank) ?>" <?= $bankTerpilih === $bank ? 'selected' : '' ?>><?= e($bank) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group mb-0">
              <label for="no_rekening">Nomor Rekening</label>
              <input type="text" id="no_rekening" name="no_rekening" value="<?= $noRekening ?>" pattern="[0-9]{6,20}" required />
            </div>
            <div class="form-group mb-0">
              <label for="nama_rekening">Nama Pemilik Rekening</label>
              <input type="text" id="nama_rekening" name="nama_rekening" value="<?= $namaRekening ?>" maxlength="100" required />
            </div>
          </div>
        </section>

        <div class="panel">
          <label style="display:inline-flex;align-items:center;gap:8px;font-weight:500;margin-bottom:14px;">
            <input type="checkbox" id="setuju_penjual" name="setuju_penjual" value="1" required />
            Saya setuju dengan syarat penjual, kebijakan retur, dan biaya layanan platform.
          </label>
          <div class="row-actions">
            <button type="submit" class="btn-lg">Ajukan Jadi Penjual</button>
            <a class="btn btn-outline btn-lg" href="<?= e(url('profil/' . ($adalahPenjual ? 'penjual' : 'pembeli'))) ?>">Batal</a>
          </div>
        </div>
      </form>
    <?php endif; ?>
  </main>

<?php require dirname(__DIR__) . '/partials/footer.php'; ?>
