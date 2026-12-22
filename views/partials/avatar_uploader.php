<?php
$avatarAction = $avatarAction ?? url('aksi/profil/foto');
$avatarField  = $avatarField ?? 'foto_profil';
$avatarSrc    = $avatarSrc ?? '';
$avatarInitial = $avatarInitial ?? 'U';
$avatarTitle  = $avatarTitle ?? 'Ganti Foto Profil';
?>
<button type="button" class="avatar-upload-btn"
  data-action="<?= e($avatarAction) ?>"
  data-field="<?= e($avatarField) ?>"
  data-title="<?= e($avatarTitle) ?>"
  onclick="bukaAvatarModal(this.getAttribute('data-action'), this.getAttribute('data-field'), this.getAttribute('data-title'))"
  title="Klik untuk ganti foto" style="border:none;background:transparent;padding:0;">
  <?php if ($avatarSrc !== ''): ?>
    <img src="<?= e($avatarSrc) ?>" alt="<?= e($avatarTitle) ?>" class="toko-banner-avatar" style="width:76px;height:76px;" />
  <?php else: ?>
    <div class="toko-banner-inisial" style="width:76px;height:76px;font-size:26px;"><?= e($avatarInitial) ?></div>
  <?php endif; ?>
  <span class="avatar-cam-badge" aria-hidden="true">
    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/><path d="m15 5 4 4"/></svg>
  </span>
</button>

<?php if (empty($GLOBALS['_avatarModalRendered'])): $GLOBALS['_avatarModalRendered'] = true; ?>
  <div id="avatar-upload-modal" style="display:none;position:fixed;inset:0;z-index:9998;background:rgba(2,6,23,0.72);align-items:center;justify-content:center;padding:16px;" onclick="if(event.target===this)tutupAvatarModal();">
    <div style="background:var(--surface);border:1px solid var(--line);border-radius:16px;max-width:420px;width:100%;padding:20px;box-shadow:var(--shadow-lg);">
      <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:14px;">
        <strong id="avatar-modal-title" style="font-size:16px;">Ganti Foto Profil</strong>
        <button type="button" class="btn btn-outline btn-sm" onclick="tutupAvatarModal()">&times;</button>
      </div>

      <form id="avatar-modal-form" method="POST" enctype="multipart/form-data" class="stack" style="gap:12px;">
        <?= csrf_field() ?>
        <div id="avatar-dropzone" style="border:2px dashed var(--line-strong);border-radius:14px;padding:26px 16px;text-align:center;cursor:pointer;background:var(--surface-2);transition:border-color 0.15s ease, background 0.15s ease;">
          <img id="avatar-preview-img" src="" alt="Preview" style="display:none;width:96px;height:96px;border-radius:50%;object-fit:cover;margin:0 auto 10px;border:2px solid var(--brand);" />
          <div id="avatar-drop-hint">
            <div style="display:inline-flex;width:42px;height:42px;border-radius:10px;background:var(--surface);border:1px solid var(--line);align-items:center;justify-content:center;color:var(--brand);margin-bottom:8px;">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
            </div>
            <div style="font-weight:700;font-size:14px;margin-bottom:4px;">Tarik &amp; lepas gambar di sini</div>
            <small class="text-muted">atau klik untuk pilih file / tempel gambar (Ctrl+V)</small>
          </div>
          <input type="file" id="avatar-file-input" accept="image/jpeg, image/png, image/webp" data-native-file hidden />
        </div>

        <div class="row-actions" style="justify-content:flex-end;gap:8px;">
          <button type="button" class="btn btn-outline btn-sm" onclick="tutupAvatarModal()">Batal</button>
          <button type="submit" id="avatar-submit-btn" class="btn btn-primary btn-sm" disabled>Simpan Foto</button>
        </div>
      </form>
    </div>
  </div>

  <script>
    (function () {
      var modal = document.getElementById('avatar-upload-modal');
      if (modal && modal.parentNode !== document.body) {
        document.body.appendChild(modal);
      }
      var form = document.getElementById('avatar-modal-form');
      var titleEl = document.getElementById('avatar-modal-title');
      var dropzone = document.getElementById('avatar-dropzone');
      var fileInput = document.getElementById('avatar-file-input');
      var preview = document.getElementById('avatar-preview-img');
      var hint = document.getElementById('avatar-drop-hint');
      var submitBtn = document.getElementById('avatar-submit-btn');

      function setPreviewFile(file) {
        if (!file || !file.type.startsWith('image/')) return;
        var dt = new DataTransfer();
        dt.items.add(file);
        fileInput.files = dt.files;

        var reader = new FileReader();
        reader.onload = function (ev) {
          preview.src = ev.target.result;
          preview.style.display = 'block';
          submitBtn.disabled = false;
        };
        reader.readAsDataURL(file);
      }

      window.bukaAvatarModal = function (actionUrl, fieldName, title) {
        form.action = actionUrl;
        fileInput.name = fieldName;
        fileInput.value = '';
        preview.style.display = 'none';
        preview.src = '';
        submitBtn.disabled = true;
        titleEl.textContent = title || 'Ganti Foto Profil';
        modal.style.display = 'flex';
      };

      window.tutupAvatarModal = function () {
        modal.style.display = 'none';
      };

      dropzone.addEventListener('click', function () {
        fileInput.click();
      });
      fileInput.addEventListener('change', function () {
        if (fileInput.files && fileInput.files[0]) setPreviewFile(fileInput.files[0]);
      });

      dropzone.addEventListener('dragover', function (e) {
        e.preventDefault();
        dropzone.style.borderColor = 'var(--brand)';
      });
      dropzone.addEventListener('dragleave', function () {
        dropzone.style.borderColor = 'var(--line-strong)';
      });
      dropzone.addEventListener('drop', function (e) {
        e.preventDefault();
        dropzone.style.borderColor = 'var(--line-strong)';
        if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]) {
          setPreviewFile(e.dataTransfer.files[0]);
        }
      });

      document.addEventListener('paste', function (e) {
        if (modal.style.display !== 'flex') return;
        var items = (e.clipboardData || {}).items || [];
        for (var i = 0; i < items.length; i++) {
          if (items[i].type.indexOf('image/') === 0) {
            setPreviewFile(items[i].getAsFile());
            break;
          }
        }
      });

      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && modal.style.display === 'flex') tutupAvatarModal();
      });
    })();
  </script>
<?php endif; ?>
