<?php
$notifikasi = $notifikasiTerbaru ?? (!empty($sudahLogin)
    ? ambil_notifikasi_terbaru((int) ($_SESSION['user_id'] ?? 0))
    : []);
?>
<section class="panel">
  <div class="page-head" style="margin-bottom:14px;">
    <div>
      <h3>Notifikasi Terbaru</h3>
      <p><small>Pembaruan pesanan, verifikasi produk, dan aktivitas akun.</small></p>
    </div>
    <a class="btn btn-outline btn-sm" href="<?= e(url('chat')) ?>">Buka Chat</a>
  </div>

  <?php if (!$notifikasi): ?>
    <div class="kosong" style="padding:28px;">
      <p class="mb-0">Belum ada notifikasi baru.</p>
    </div>
  <?php else: ?>
    <div class="notif-list">
      <?php foreach ($notifikasi as $n): ?>
        <div class="notif-item" data-notif-row>
          <div>
            <strong><?= e($n['judul']) ?></strong>
            <p class="mb-0" style="font-size:13.5px;"><?= e($n['pesan']) ?></p>
            <small><?= e(date('d M Y H:i', strtotime($n['created_at']))) ?></small>
          </div>
          <div class="row-actions" style="gap:6px;">
            <?php if (!empty($n['link'])): ?>
              <a class="btn btn-outline btn-sm" href="<?= e(url($n['link'])) ?>">Lihat</a>
            <?php endif; ?>
            <button type="button" class="notif-hapus-btn" onclick="hapusNotif(event, <?= (int) $n['id_notifikasi'] ?>, this)" aria-label="Hapus notifikasi" title="Hapus notifikasi">&times;</button>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
