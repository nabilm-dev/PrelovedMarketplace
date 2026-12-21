<?php if (!$pesanChat): ?>
  <p class="mb-0 text-muted" style="margin:auto;"><small>Belum ada pesan. Mulailah menyapa atau ajukan tawaran!</small></p>
<?php else: ?>
  <?php
  $hariIni  = date('Y-m-d');
  $kemarin  = date('Y-m-d', strtotime('-1 day'));
  $lastDate = '';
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
