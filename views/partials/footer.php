  <footer class="situs">
    <div class="container">
      <div class="footer-grid">
        <div class="footer-brand">
          <div class="merek">
            <svg class="merek-svg" style="width:36px;height:36px;" viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
              <path d="M42 24C42 15 58 15 58 24C58 30 50 32 50 37" stroke="currentColor" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>
              <path d="M50 37L23 51C17 54 15 61 17 72C19 82 29 85 41 82C52 79 64 68 64 58C64 50 55 48 50 55C45 48 36 50 36 58C36 65 41 71 46 75" stroke="currentColor" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>
              <path d="M50 37L77 51C83 54 85 61 83 72C81 82 71 85 59 82C56 81 54 80 52 79" stroke="currentColor" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <span class="merek-text">
              <span class="merek-title" style="font-size:17px;">NARAHIKA</span>
              <span class="merek-sub">PRELOVED MARKETPLACE</span>
            </span>
          </div>
          <p>Jual beli barang seken terpercaya dengan sistem Rekber Narahika. Dana ditahan aman hingga barang kamu cek &amp; sesuai deskripsi.</p>
        </div>

        <div class="footer-links">
          <h4>Jelajahi</h4>
          <a href="<?= e(url('/')) ?>">Katalog Produk</a>
          <a href="<?= e(url('wishlist')) ?>">Wishlist</a>
          <a href="<?= e(url('keranjang')) ?>">Keranjang</a>
        </div>

        <div class="footer-links">
          <h4>Akun &amp; Toko</h4>
          <a href="<?= e(url('/')) ?>">Beranda</a>
          <a href="<?= e(url('profil/riwayat')) ?>">Riwayat Pesanan</a>
          <?php if (!empty($adalahPenjual)): ?>
            <a href="<?= e(url('produk/posting')) ?>">Jual Barang</a>
          <?php endif; ?>
        </div>
      </div>

      <div class="footer-bottom">
        <p>&copy; <?= date('Y') ?> NARAHIKA PRELOVED MARKETPLACE. Semua hak dilindungi.</p>
      </div>
    </div>
  </footer>

  <div id="nrk-lightbox" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,0.85);align-items:center;justify-content:center;padding:20px;">
    <button type="button" id="nrk-lightbox-close" aria-label="Tutup" style="position:absolute;top:16px;right:20px;width:40px;height:40px;border-radius:50%;border:1px solid rgba(255,255,255,0.3);background:rgba(0,0,0,0.6);color:#fff;font-size:22px;line-height:1;cursor:pointer;">&times;</button>
    <img id="nrk-lightbox-img" src="" alt="Preview Foto" style="max-width:92vw;max-height:88vh;border-radius:10px;object-fit:contain;box-shadow:0 12px 40px rgba(0,0,0,0.6);" />
  </div>

  <script>
    (function () {
      var box = document.getElementById('nrk-lightbox');
      var img = document.getElementById('nrk-lightbox-img');
      var closeBtn = document.getElementById('nrk-lightbox-close');
      if (!box || !img) return;

      function buka(src, alt) {
        img.src = src;
        img.alt = alt || 'Preview Foto';
        box.style.display = 'flex';
      }
      function tutup() {
        box.style.display = 'none';
        img.src = '';
      }

      document.addEventListener('click', function (e) {
        var link = e.target.closest('a[data-lightbox]');
        if (link) {
          e.preventDefault();
          var childImg = link.querySelector('img');
          buka(link.getAttribute('href'), childImg ? childImg.alt : '');
          return;
        }
        var directImg = e.target.closest('img[data-lightbox]');
        if (directImg) {
          buka(directImg.src, directImg.alt);
        }
      });

      box.addEventListener('click', function (e) {
        if (e.target === box || e.target === closeBtn) {
          tutup();
        }
      });
      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && box.style.display === 'flex') {
          tutup();
        }
      });
    })();
  </script>
</body>

</html>
