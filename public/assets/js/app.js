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

    (function () {
      var countdownEls = document.querySelectorAll('[data-deadline]');
      if (countdownEls.length) {
        countdownEls.forEach(function (el) {
          var deadline = parseInt(el.getAttribute('data-deadline'), 10) * 1000;
          if (!deadline) return;
          var showHours = (el.textContent || '').split(':').length >= 3;
          function tick() {
            var diff = Math.max(0, Math.floor((deadline - Date.now()) / 1000));
            if (diff <= 0) {
              el.textContent = 'Kedaluwarsa';
              return;
            }
            var h = Math.floor(diff / 3600);
            var m = String(Math.floor((diff % 3600) / 60)).padStart(2, '0');
            var s = String(diff % 60).padStart(2, '0');
            el.textContent = (showHours || h > 0) ? (String(h).padStart(2, '0') + ':' + m + ':' + s) : (m + ':' + s);
          }
          tick();
          setInterval(tick, 1000);
        });
      }

      window.initUkuranByKategori = function (ukuranMap, fallbackList) {
        var katSel = document.getElementById('kategori');
        var sel = document.getElementById('ukuran');
        var wrap = document.getElementById('ukuran-custom-wrap');
        var inp = document.getElementById('ukuran_custom');
        if (!sel || !wrap || !inp) return;

        function syncUkuran() {
          var custom = sel.value === '__custom__';
          wrap.style.display = custom ? 'block' : 'none';
          inp.required = custom;
        }

        function rebuildUkuran() {
          var kat = katSel ? katSel.value : '';
          var list = (kat && ukuranMap && ukuranMap[kat]) ? ukuranMap[kat] : (fallbackList || []);
          var prev = sel.value;
          sel.innerHTML = '<option value="">-- Pilih Ukuran / Varian --</option>';
          list.forEach(function (u) {
            var opt = document.createElement('option');
            opt.value = u;
            opt.textContent = u;
            if (u === prev) opt.selected = true;
            sel.appendChild(opt);
          });
          var customOpt = document.createElement('option');
          customOpt.value = '__custom__';
          customOpt.textContent = 'Lainnya (Tulis Manual)';
          if (prev === '__custom__') customOpt.selected = true;
          sel.appendChild(customOpt);
          syncUkuran();
        }

        if (katSel) katSel.addEventListener('change', rebuildUkuran);
        sel.addEventListener('change', syncUkuran);
        syncUkuran();
      };
    })();
