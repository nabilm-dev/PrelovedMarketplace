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
      function initNrkSelects() {
        var selects = document.querySelectorAll('select:not([data-native-select])');
        if (!selects.length) return;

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

        function rebuildMenu() {
          menu.innerHTML = '';
          var selOpt = sel.options[sel.selectedIndex];
          labelSpan.textContent = selOpt ? selOpt.textContent : '';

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
              var parentOnSelect = wrap.closest('.panel, section');
              if (parentOnSelect) parentOnSelect.classList.remove('nrk-panel-top');
              sel.dispatchEvent(new Event('change', { bubbles: true }));
            });

            menu.appendChild(item);
          });
        }

        rebuildMenu();
        if (typeof MutationObserver !== 'undefined') {
          new MutationObserver(rebuildMenu).observe(sel, { childList: true });
        }

        btn.addEventListener('click', function (e) {
          e.stopPropagation();
          var wasOpen = wrap.classList.contains('open');
          closeAll(wrap);
          var parentPanel = wrap.closest('.panel, section');
          if (wasOpen) {
            wrap.classList.remove('open');
            btn.setAttribute('aria-expanded', 'false');
            if (parentPanel) parentPanel.classList.remove('nrk-panel-top');
          } else {
            wrap.classList.add('open');
            btn.setAttribute('aria-expanded', 'true');
            if (parentPanel) parentPanel.classList.add('nrk-panel-top');
          }
        });

          wrap.appendChild(btn);
          wrap.appendChild(menu);
        });
      }

      function closeAll(except) {
        document.querySelectorAll('.nrk-select-wrap.open').forEach(function (w) {
          if (w !== except) {
            w.classList.remove('open');
            var b = w.querySelector('.nrk-select-btn');
            if (b) b.setAttribute('aria-expanded', 'false');
            var p = w.closest('.panel, section');
            if (p) p.classList.remove('nrk-panel-top');
          }
        });
      }

      window.initNrkSelects = initNrkSelects;
      initNrkSelects();

      document.addEventListener('click', function (e) {
        if (!e.target.closest('.nrk-select-wrap')) closeAll(null);
      });

      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeAll(null);
      });
    })();

    (function () {
      window.addEventListener('pageshow', function () {
        document.body.classList.remove('nrk-page-leaving');
      });

      document.addEventListener('click', function (e) {
        if (e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        var link = e.target.closest('a[href]');
        if (!link) return;
        if (link.hasAttribute('download') || link.hasAttribute('data-lightbox')) return;
        if (link.target && link.target !== '_self') return;
        var href = link.getAttribute('href') || '';
        if (href === '' || href.charAt(0) === '#' || href.indexOf('javascript:') === 0) return;
        if (link.origin && link.origin !== window.location.origin) return;
        if (link.closest('#katalog-live') || link.closest('#toko-etalase-live')) return;

        e.preventDefault();
        document.body.classList.add('nrk-page-leaving');
        setTimeout(function () {
          window.location.href = link.href;
        }, 140);
      });
    })();

    (function () {
      var inputs = document.querySelectorAll('input[type="file"]:not(#foto):not([data-native-file])');
      if (!inputs.length) return;

      var uploadIcon = '<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" x2="12" y1="3" y2="15"/></svg>';

      inputs.forEach(function (inp) {
        if (inp.dataset.nrkDrop === '1') return;
        inp.dataset.nrkDrop = '1';

        var zone = document.createElement('div');
        zone.className = 'nrk-dropzone';
        zone.tabIndex = 0;
        zone.setAttribute('role', 'button');
        zone.setAttribute('aria-label', 'Area unggah gambar: tarik file, klik pilih, atau tempel gambar');

        inp.parentNode.insertBefore(zone, inp);
        zone.appendChild(inp);
        inp.classList.add('nrk-dropzone-native');

        var emptyBox = document.createElement('div');
        emptyBox.className = 'nrk-dropzone-empty';
        emptyBox.innerHTML =
          '<span class="nrk-dropzone-icon">' + uploadIcon + '</span>' +
          '<div class="nrk-dropzone-title" style="margin-top:6px;">Tarik &amp; lepas gambar di sini</div>' +
          '<div class="nrk-dropzone-sub">atau klik untuk pilih file / tempel gambar (Ctrl+V)</div>';

        var previewBox = document.createElement('div');
        previewBox.className = 'nrk-dropzone-preview';
        previewBox.innerHTML =
          '<img class="nrk-dropzone-thumb" src="" alt="Preview" />' +
          '<div class="nrk-dropzone-meta">' +
            '<span class="nrk-dropzone-name"></span>' +
            '<span class="nrk-dropzone-size"></span>' +
          '</div>' +
          '<button type="button" class="btn btn-outline btn-sm nrk-dropzone-clear">Hapus</button>';

        zone.appendChild(emptyBox);
        zone.appendChild(previewBox);

        var thumb = previewBox.querySelector('.nrk-dropzone-thumb');
        var nameEl = previewBox.querySelector('.nrk-dropzone-name');
        var sizeEl = previewBox.querySelector('.nrk-dropzone-size');
        var clearBtn = previewBox.querySelector('.nrk-dropzone-clear');

        function renderFile(file) {
          if (!file) {
            zone.classList.remove('has-file');
            thumb.src = '';
            nameEl.textContent = '';
            sizeEl.textContent = '';
            return;
          }
          zone.classList.add('has-file');
          nameEl.textContent = file.name || 'gambar.png';
          sizeEl.textContent = file.size ? Math.max(1, Math.round(file.size / 1024)) + ' KB' : '';
          if (file.type && file.type.indexOf('image/') === 0) {
            var reader = new FileReader();
            reader.onload = function (ev) { thumb.src = ev.target.result; };
            reader.readAsDataURL(file);
          }
        }

        function assignFiles(fileList) {
          if (!fileList || !fileList.length || typeof DataTransfer === 'undefined') return;
          var dt = new DataTransfer();
          if (inp.multiple) {
            Array.prototype.forEach.call(fileList, function (f) { dt.items.add(f); });
          } else {
            dt.items.add(fileList[0]);
          }
          inp.files = dt.files;
          renderFile(inp.files[0]);
        }

        zone.addEventListener('click', function (e) {
          if (e.target.closest('.nrk-dropzone-clear')) return;
          inp.click();
        });

        zone.addEventListener('keydown', function (e) {
          if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            inp.click();
          }
        });

        clearBtn.addEventListener('click', function (e) {
          e.stopPropagation();
          inp.value = '';
          renderFile(null);
        });

        inp.addEventListener('change', function () {
          renderFile(inp.files && inp.files[0] ? inp.files[0] : null);
        });

        ['dragenter', 'dragover'].forEach(function (evt) {
          zone.addEventListener(evt, function (e) {
            e.preventDefault();
            e.stopPropagation();
            zone.classList.add('dragover');
          });
        });

        ['dragleave', 'drop'].forEach(function (evt) {
          zone.addEventListener(evt, function (e) {
            e.preventDefault();
            e.stopPropagation();
            zone.classList.remove('dragover');
          });
        });

        zone.addEventListener('drop', function (e) {
          if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length) {
            assignFiles(e.dataTransfer.files);
          }
        });

        zone.addEventListener('paste', function (e) {
          var items = e.clipboardData && e.clipboardData.items;
          if (!items) return;
          for (var i = 0; i < items.length; i++) {
            if (items[i].type && items[i].type.indexOf('image/') === 0) {
              var blob = items[i].getAsFile();
              if (blob) {
                assignFiles([blob]);
                break;
              }
            }
          }
        });
      });
    })();

    (function () {
      function updateBadge(linkId, count) {
        var link = document.getElementById(linkId);
        if (!link) return;
        var badge = link.querySelector('.lencana');
        if (count > 0) {
          if (!badge) {
            badge = document.createElement('span');
            badge.className = 'lencana';
            link.appendChild(badge);
          }
          badge.textContent = String(count);
          badge.classList.remove('nrk-pop');
          void badge.offsetWidth;
          badge.classList.add('nrk-pop');
        } else if (badge) {
          badge.remove();
        }
      }

      document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form || !form.getAttribute) return;
        var action = form.getAttribute('action') || '';
        if (action.indexOf('aksi/wishlist') === -1) return;

        var aksiInput = form.querySelector('input[name="aksi"]');
        var aksi = aksiInput ? aksiInput.value : '';
        if (aksi !== 'wishlist' && aksi !== 'cart') return;

        e.preventDefault();
        var btn = form.querySelector('button[type="submit"]');
        if (btn) btn.disabled = true;

        fetch(action, {
          method: 'POST',
          body: new FormData(form),
          headers: { 'X-Requested-With': 'fetch' },
          credentials: 'same-origin'
        })
          .then(function (r) { return r.json(); })
          .then(function (data) {
            if (!data) return;
            if (data.redirect) {
              window.location.href = data.redirect;
              return;
            }
            if (!data.ok) {
              if (data.error) alert(data.error);
              return;
            }

            updateBadge('nav-wishlist-link', data.jumlahWishlist || 0);
            updateBadge('nav-keranjang-link', data.jumlahKeranjang || 0);

            if (aksi === 'wishlist' && btn) {
              btn.classList.toggle('disimpan', !!data.disimpan);
              btn.innerHTML = data.disimpan ? '&#9829;' : '&#9825;';
              var label = data.disimpan ? 'Hapus dari wishlist' : 'Simpan ke wishlist';
              btn.setAttribute('aria-label', label);
              btn.setAttribute('title', label);
              btn.classList.remove('nrk-pop');
              void btn.offsetWidth;
              btn.classList.add('nrk-pop');

              if (!data.disimpan && window.location.pathname.indexOf('/wishlist') !== -1) {
                var card = form.closest('.kartu');
                if (card) {
                  card.classList.add('nrk-card-removing');
                  setTimeout(function () {
                    card.remove();
                    if (!document.querySelector('.grid-produk .kartu')) {
                      window.location.reload();
                    }
                  }, 220);
                }
              }
            } else if (aksi === 'cart' && btn) {
              btn.classList.remove('nrk-pop');
              void btn.offsetWidth;
              btn.classList.add('nrk-pop');
            }
          })
          .catch(function () {
            form.submit();
          })
          .finally(function () {
            if (btn) btn.disabled = false;
          });
      });
    })();
  </script>
  <?php require __DIR__ . '/password_toggle.php'; ?>
</body>

</html>
