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

    (function () {
      var selects = document.querySelectorAll('select:not([data-native-select])');
      if (!selects.length) return;

      function closeAll(except) {
        document.querySelectorAll('.nrk-select-wrap.open').forEach(function (w) {
          if (w !== except) {
            w.classList.remove('open');
            var b = w.querySelector('.nrk-select-btn');
            if (b) b.setAttribute('aria-expanded', 'false');
          }
        });
      }

      selects.forEach(function (sel) {
        if (sel.dataset.nrkUpgraded === '1') return;
        sel.dataset.nrkUpgraded = '1';

        var wrap = document.createElement('div');
        wrap.className = 'nrk-select-wrap';
        sel.parentNode.insertBefore(wrap, sel);
        wrap.appendChild(sel);
        sel.classList.add('nrk-select-native');
        sel.tabIndex = -1;

        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'nrk-select-btn';
        btn.setAttribute('aria-haspopup', 'listbox');
        btn.setAttribute('aria-expanded', 'false');

        var labelSpan = document.createElement('span');
        var selectedOpt = sel.options[sel.selectedIndex];
        labelSpan.textContent = selectedOpt ? selectedOpt.textContent : '';
        btn.appendChild(labelSpan);

        btn.insertAdjacentHTML('beforeend', '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;"><path d="m6 9 6 6 6-6"/></svg>');

        var menu = document.createElement('div');
        menu.className = 'nrk-select-menu';
        menu.setAttribute('role', 'listbox');

        Array.prototype.forEach.call(sel.options, function (opt) {
          var item = document.createElement('button');
          item.type = 'button';
          item.className = 'nrk-select-opt' + (opt.selected ? ' aktif' : '');
          item.textContent = opt.textContent;
          item.setAttribute('data-value', opt.value);
          if (opt.disabled) item.disabled = true;

          item.addEventListener('click', function () {
            if (opt.disabled) return;
            sel.value = opt.value;
            labelSpan.textContent = opt.textContent;
            menu.querySelectorAll('.nrk-select-opt').forEach(function (o) {
              o.classList.remove('aktif');
            });
            item.classList.add('aktif');
            wrap.classList.remove('open');
            btn.setAttribute('aria-expanded', 'false');
            sel.dispatchEvent(new Event('change', { bubbles: true }));
          });

          menu.appendChild(item);
        });

        btn.addEventListener('click', function (e) {
          e.stopPropagation();
          var wasOpen = wrap.classList.contains('open');
          closeAll(wrap);
          if (wasOpen) {
            wrap.classList.remove('open');
            btn.setAttribute('aria-expanded', 'false');
          } else {
            wrap.classList.add('open');
            btn.setAttribute('aria-expanded', 'true');
          }
        });

        wrap.appendChild(btn);
        wrap.appendChild(menu);
      });

      document.addEventListener('click', function (e) {
        if (!e.target.closest('.nrk-select-wrap')) closeAll(null);
      });

      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeAll(null);
      });
    })();
  </script>
</body>

</html>
