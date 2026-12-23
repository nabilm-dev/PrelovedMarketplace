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
$daftarBank = daftarBankPencairan();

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

      <div class="seller-steps-grid">
        <div class="seller-step-card">
          <span class="seller-step-num">1</span>
          <div>
            <strong>Pakai Akun Pembeli</strong>
            <small>Tidak perlu daftar akun baru.</small>
          </div>
        </div>
        <div class="seller-step-card">
          <span class="seller-step-num">2</span>
          <div>
            <strong>Profil &amp; Rekening</strong>
            <small>Lengkapi data toko dan rekening pencairan.</small>
          </div>
        </div>
        <div class="seller-step-card">
          <span class="seller-step-num">3</span>
          <div>
            <strong>Verifikasi KTP</strong>
            <small>Wajib unggah foto KTP demi keamanan.</small>
          </div>
        </div>
        <div class="seller-step-card">
          <span class="seller-step-num">4</span>
          <div>
            <strong>Mulai Jualan</strong>
            <small>Posting barang setelah disetujui admin.</small>
          </div>
        </div>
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
              <label for="seller_provinsi">Provinsi</label>
              <select id="seller_provinsi" name="provinsi" required>
                <option value="">-- Pilih Provinsi --</option>
                <?php foreach (daftarProvinsi() as $prov): ?>
                  <option value="<?= e($prov) ?>" <?= (($old['provinsi'] ?? ($toko['provinsi'] ?? '')) === $prov) ? 'selected' : '' ?>><?= e($prov) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label for="seller_kota">Kota / Kabupaten</label>
              <?php $kotaCur = (string) ($old['kota'] ?? ($toko['kota'] ?? '')); ?>
              <select id="seller_kota" name="kota" data-current="<?= e($kotaCur) ?>" required>
                <option value=""><?= $kotaCur !== '' ? e($kotaCur) : '-- Pilih Kota / Kabupaten --' ?></option>
                <?php if ($kotaCur !== ''): ?>
                  <option value="<?= e($kotaCur) ?>" selected><?= e($kotaCur) ?></option>
                <?php endif; ?>
              </select>
            </div>
            <div class="form-group">
              <label for="seller_kecamatan">Kecamatan</label>
              <?php $kecCur = (string) ($old['kecamatan'] ?? ''); ?>
              <select id="seller_kecamatan" name="kecamatan" data-current="<?= e($kecCur) ?>">
                <option value=""><?= $kecCur !== '' ? e($kecCur) : '-- Pilih Kecamatan --' ?></option>
                <?php if ($kecCur !== ''): ?>
                  <option value="<?= e($kecCur) ?>" selected><?= e($kecCur) ?></option>
                <?php endif; ?>
              </select>
            </div>
            <div class="form-group">
              <label for="seller_kelurahan">Kelurahan / Desa</label>
              <?php
              $kelCur = (string) ($old['kelurahan'] ?? '');
              if ($kelCur === '' && preg_match('/^Kel\.\/Desa\s+([^,]+)(?:,\s*)?/i', (string) ($toko['alamat_pickup'] ?? ''), $mKelSel)) {
                  $kelCur = trim($mKelSel[1]);
              }
              ?>
              <select id="seller_kelurahan" name="kelurahan" data-current="<?= e($kelCur) ?>">
                <option value=""><?= $kelCur !== '' ? e($kelCur) : '-- Pilih Kelurahan / Desa --' ?></option>
                <?php if ($kelCur !== ''): ?>
                  <option value="<?= e($kelCur) ?>" selected><?= e($kelCur) ?></option>
                <?php endif; ?>
              </select>
            </div>
            <div class="form-group">
              <label for="alamat_pickup">Detail Alamat Toko / Pickup</label>
              <input type="text" id="alamat_pickup" name="alamat_pickup" value="<?= e((string) ($old['alamat_pickup'] ?? ($toko['alamat_pickup'] ?? ''))) ?>" placeholder="Jalan, nomor rumah, RT/RW" maxlength="200" required />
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
              <label for="foto_ktp">Foto KTP (Wajib)</label>
              <input type="file" id="foto_ktp" name="foto_ktp" accept="image/jpeg, image/png, image/webp" <?= empty($toko['foto_ktp']) ? 'required' : '' ?> />
            </div>
          </div>
          <div class="panel-soft" style="padding:12px 14px;margin-bottom:12px;display:flex;gap:10px;align-items:flex-start;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--ok)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;margin-top:2px;" aria-hidden="true">
              <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
            </svg>
            <div style="font-size:12.5px;color:var(--text-soft);line-height:1.5;">
              <strong style="color:var(--navy);display:block;margin-bottom:2px;">Jaminan Privasi &amp; Keamanan KTP</strong>
              Foto KTP hanya digunakan satu kali oleh admin untuk verifikasi identitas penjual dan mencegah akun palsu. File KTP akan <strong>otomatis dihapus permanen dari server</strong> segera setelah proses review selesai (disetujui maupun ditolak) dan tidak dibagikan ke pihak mana pun.
            </div>
          </div>
          <label style="display:inline-flex;align-items:center;gap:8px;font-weight:500;margin:0;">
            <input type="checkbox" id="izin_ktp" name="izin_ktp" value="1" <?= empty($toko['foto_ktp']) ? 'required' : '' ?> />
            Saya setuju mengunggah KTP untuk verifikasi satu kali (file otomatis dihapus setelah ditinjau admin).
          </label>
        </section>

        <section class="panel">
          <h3>3. Rekening &amp; E-Wallet Pencairan</h3>
          <div class="grid-3">
            <div class="form-group mb-0">
              <label for="bank">Bank / E-Wallet</label>
              <select id="bank" name="bank" required>
                <option value="">-- Pilih Bank / E-Wallet --</option>
                <?php foreach ($daftarBank as $bank): ?>
                  <option value="<?= e($bank) ?>" <?= $bankTerpilih === $bank ? 'selected' : '' ?>><?= e($bank) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group mb-0">
              <label for="no_rekening" id="label-no-rekening">Nomor Rekening</label>
              <input type="text" id="no_rekening" name="no_rekening" value="<?= $noRekening ?>" pattern="[0-9]{6,20}" placeholder="Contoh: 1234567890" required />
            </div>
            <div class="form-group mb-0">
              <label for="nama_rekening" id="label-nama-rekening">Nama Pemilik Rekening</label>
              <input type="text" id="nama_rekening" name="nama_rekening" value="<?= $namaRekening ?>" maxlength="100" placeholder="Sesuai buku tabungan / akun" required />
            </div>
          </div>
        </section>

        <script>
          (function () {
            var bankSel = document.getElementById('bank');
            var lblNo = document.getElementById('label-no-rekening');
            var inpNo = document.getElementById('no_rekening');
            var lblNama = document.getElementById('label-nama-rekening');
            if (!bankSel || !lblNo || !inpNo || !lblNama) return;

            var ewallets = ['DANA', 'GoPay', 'OVO', 'ShopeePay'];
            function syncPayoutLabels() {
              var isEwallet = ewallets.indexOf(bankSel.value) !== -1;
              lblNo.textContent = isEwallet ? 'Nomor HP / Akun E-Wallet' : 'Nomor Rekening';
              inpNo.placeholder = isEwallet ? 'Contoh: 081234567890' : 'Contoh: 1234567890';
              lblNama.textContent = isEwallet ? 'Nama Pemilik Akun' : 'Nama Pemilik Rekening';
            }
            bankSel.addEventListener('change', syncPayoutLabels);
            syncPayoutLabels();
          })();
        </script>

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

  <script src="<?= e(url('assets/js/wilayah.js')) ?>?v=2"></script>
  <script>
    initWilayahDropdowns({ provId: 'seller_provinsi', kotaId: 'seller_kota', kecId: 'seller_kecamatan', kelId: 'seller_kelurahan' });
  </script>

<?php require dirname(__DIR__) . '/partials/footer.php'; ?>
