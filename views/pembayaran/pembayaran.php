<?php
$sudahLogin    = isset($_SESSION['user_id']);
$role          = $_SESSION['role'] ?? 'buyer';
$adalahPenjual = $sudahLogin && $role === 'seller';

$checkout        = $_SESSION['checkout'] ?? null;
$jumlahKeranjang = (int) ($jumlahKeranjang ?? 0);
$jumlahWishlist  = (int) ($jumlahWishlist ?? 0);
$error           = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_error']);

$saldoNarahika = (int) ($saldoUser ?? 0);

$daftarMetode = [
    'saldo'    => ['nama' => 'Saldo Narahika (' . rupiah($saldoNarahika) . ')', 'info' => 'Bayar instan pakai Dompet Narahika (hasil refund / pembatalan).'],
    'qris'     => ['nama' => 'QRIS', 'info' => 'Scan pakai aplikasi bank / e-wallet apa saja.'],
    'ewallet'  => ['nama' => 'E-Wallet', 'info' => 'GoPay, OVO, DANA, atau ShopeePay.'],
    'transfer' => ['nama' => 'Rekening Bersama (Escrow)', 'info' => 'Transfer ke rekening Narahika, dana ditahan sampai barang diterima.'],
    'cod'      => ['nama' => 'COD (Bayar di Tempat)', 'info' => 'Bayar langsung ke kurir saat barang datang. Tanpa escrow.'],
];

$metodeTerpilih = $checkout['metode_bayar'] ?? 'qris';

$pageTitle = 'Pembayaran - Narahika Preloved Store';
require dirname(__DIR__) . '/partials/header.php';
?>

  <main>
    <div class="page-head">
      <div>
        <h1>Pembayaran</h1>
        <?php if ($checkout !== null): ?>
          <p>Nomor pesanan <strong><?= e($checkout['nomor']) ?></strong> &middot; dibuat <?= e(date('d M Y H:i', strtotime($checkout['waktu']))) ?></p>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($error !== ''): ?><p class="pesan pesan-error"><?= e($error) ?></p><?php endif; ?>

    <?php if ($checkout === null): ?>
      <section class="kosong">
        <h3>Tidak Ada Tagihan</h3>
        <p>Kamu belum punya pesanan yang menunggu pembayaran. Checkout dulu dari keranjang.</p>
        <div class="row-actions" style="justify-content:center;">
          <a class="btn btn-primary" href="<?= e(url('keranjang')) ?>">Buka Keranjang</a>
          <a class="btn btn-outline" href="<?= e(url('/')) ?>">Lihat Katalog</a>
        </div>
      </section>
    <?php else: ?>
      <div class="sidebar-layout">
        <form action="<?= e(url('aksi/pilih-metode')) ?>" method="POST" class="panel stack">
          <?= csrf_field() ?>
          <input type="hidden" name="aksi" value="pilih" />
          <h3>Pilih Metode Pembayaran</h3>

          <div class="stack" style="gap:10px;">
            <?php foreach ($daftarMetode as $kode => $metode): ?>
              <?php $kurangSaldo = $kode === 'saldo' && $saldoNarahika < (int) $checkout['total']; ?>
              <label class="method-card" for="metode_<?= e($kode) ?>" style="margin:0;<?= $kurangSaldo ? 'opacity:0.6;' : '' ?>">
                <input type="radio" id="metode_<?= e($kode) ?>" name="metode" value="<?= e($kode) ?>" <?= $metodeTerpilih === $kode ? 'checked' : '' ?> <?= $kurangSaldo ? 'disabled' : '' ?> />
                <span>
                  <strong><?= e($metode['nama']) ?></strong><br />
                  <small><?= e($metode['info']) ?><?= $kurangSaldo ? ' (Saldo belum mencukupi)' : '' ?></small>
                </span>
              </label>
            <?php endforeach; ?>
          </div>

          <div class="row-actions">
            <button type="submit" class="btn-lg">Lanjutkan Pembayaran</button>
            <a class="btn btn-outline btn-lg" href="<?= e(url('keranjang')) ?>">Kembali ke Keranjang</a>
          </div>
        </form>

        <aside class="panel sticky-box">
          <h3>Total Tagihan</h3>
          <div class="detail-harga" style="margin:4px 0 12px;"><?= rupiah((int) $checkout['total']) ?></div>
          <div class="summary-row">
            <span>Jumlah Barang</span>
            <strong><?= (int) $checkout['jumlah_item'] ?> barang</strong>
          </div>
          <div class="summary-row">
            <span>Ongkos Kirim</span>
            <span><?= rupiah((int) $checkout['ongkir']) ?></span>
          </div>
          <div class="summary-row">
            <span>Biaya Layanan</span>
            <span><?= rupiah((int) $checkout['biaya_layanan']) ?></span>
          </div>
          <p class="mt-12"><small>Batas pembayaran: <strong>24 jam</strong> sejak pesanan dibuat.</small></p>

          <hr />

          <form action="<?= e(url('aksi/pilih-metode')) ?>" method="POST" onsubmit="return confirm('Yakin ingin membatalkan pesanan ini?');">
            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="batal" />
            <button type="submit" class="btn-danger btn-sm btn-block">Batalkan Pesanan</button>
          </form>
          <p class="mb-0 mt-12"><small>Kalau dibatalkan, barang otomatis kembali ke keranjang.</small></p>
        </aside>
      </div>
    <?php endif; ?>
  </main>

<?php require dirname(__DIR__) . '/partials/footer.php'; ?>
