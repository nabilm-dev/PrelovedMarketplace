(function () {
  var BASES = [
    'https://emsifa.github.io/api-wilayah-indonesia/api',
    'https://www.emsifa.com/api-wilayah-indonesia/api'
  ];
  var PROV_IDS = {
    'ACEH': '11', 'SUMATERA UTARA': '12', 'SUMATERA BARAT': '13', 'RIAU': '14',
    'JAMBI': '15', 'SUMATERA SELATAN': '16', 'BENGKULU': '17', 'LAMPUNG': '18',
    'KEPULAUAN BANGKA BELITUNG': '19', 'BANGKA BELITUNG': '19', 'KEPULAUAN RIAU': '21',
    'DKI JAKARTA': '31', 'JAWA BARAT': '32', 'JAWA TENGAH': '33', 'DI YOGYAKARTA': '34',
    'JAWA TIMUR': '35', 'BANTEN': '36', 'BALI': '51', 'NUSA TENGGARA BARAT': '52',
    'NUSA TENGGARA TIMUR': '53', 'KALIMANTAN BARAT': '61', 'KALIMANTAN TENGAH': '62',
    'KALIMANTAN SELATAN': '63', 'KALIMANTAN TIMUR': '64', 'KALIMANTAN UTARA': '65',
    'SULAWESI UTARA': '71', 'SULAWESI TENGAH': '72', 'SULAWESI SELATAN': '73',
    'SULAWESI TENGGARA': '74', 'GORONTALO': '75', 'SULAWESI BARAT': '76',
    'MALUKU': '81', 'MALUKU UTARA': '82', 'PAPUA BARAT': '91', 'PAPUA': '94'
  };
  var cache = {};

  function titleCase(str) {
    return String(str || '').toLowerCase().replace(/\b([a-z])/g, function (m, c) {
      return c.toUpperCase();
    }).replace(/\bDki\b/g, 'DKI').replace(/\bDi\b/g, 'DI');
  }

  function fillSelect(sel, items, placeholder, selectedVal) {
    sel.innerHTML = '';
    var def = document.createElement('option');
    def.value = '';
    def.textContent = placeholder;
    sel.appendChild(def);
    var matched = null;
    items.forEach(function (item) {
      var label = titleCase(item.name);
      var opt = document.createElement('option');
      opt.value = label;
      opt.textContent = label;
      opt.setAttribute('data-id', item.id);
      if (selectedVal && label.toLowerCase() === selectedVal.toLowerCase()) {
        opt.selected = true;
        matched = item.id;
      }
      sel.appendChild(opt);
    });
    return matched;
  }

  function fallbackToText(sel, placeholder) {
    if (!sel || sel.tagName !== 'SELECT') return sel;
    var inp = document.createElement('input');
    inp.type = 'text';
    inp.id = sel.id;
    inp.name = sel.name;
    inp.value = sel.getAttribute('data-current') || '';
    inp.placeholder = placeholder;
    inp.maxLength = 100;
    if (sel.required) inp.required = true;
    var target = (sel.parentNode && sel.parentNode.classList && sel.parentNode.classList.contains('nrk-select-wrap'))
      ? sel.parentNode
      : sel;
    target.parentNode.replaceChild(inp, target);
    return inp;
  }

  function fetchWithTimeout(url, ms) {
    var ctrl = typeof AbortController !== 'undefined' ? new AbortController() : null;
    var timer = ctrl ? setTimeout(function () { ctrl.abort(); }, ms) : null;
    return fetch(url, ctrl ? { signal: ctrl.signal } : {})
      .then(function (r) {
        if (timer) clearTimeout(timer);
        if (!r.ok) throw new Error('HTTP ' + r.status);
        return r.json();
      })
      .catch(function (err) {
        if (timer) clearTimeout(timer);
        throw err;
      });
  }

  function loadEndpoint(path) {
    if (cache[path]) return Promise.resolve(cache[path]);
    return fetchWithTimeout(BASES[0] + path, 4500)
      .catch(function () { return fetchWithTimeout(BASES[1] + path, 4500); })
      .then(function (data) {
        cache[path] = data;
        return data;
      });
  }

  window.initWilayahDropdowns = function (cfg) {
    var provEl = document.getElementById(cfg.provId || 'provinsi');
    var kotaEl = document.getElementById(cfg.kotaId || 'kota');
    var kecEl  = cfg.kecId !== false ? document.getElementById(cfg.kecId || 'kecamatan') : null;
    var kelEl  = cfg.kelId !== false ? document.getElementById(cfg.kelId || 'kelurahan') : null;
    if (!provEl || !kotaEl) return;

    function onKecChange(initKel) {
      if (!kecEl || !kelEl) return;
      var opt = kecEl.options ? kecEl.options[kecEl.selectedIndex] : null;
      var id  = opt ? opt.getAttribute('data-id') : '';
      kelEl.innerHTML = '<option value="">-- Memuat Kelurahan / Desa... --</option>';
      if (!id) {
        kelEl.innerHTML = '<option value="">-- Pilih Kelurahan / Desa --</option>';
        return;
      }
      loadEndpoint('/villages/' + id + '.json')
        .then(function (list) {
          fillSelect(kelEl, list, '-- Pilih Kelurahan / Desa --', initKel || '');
        })
        .catch(function () {
          kelEl = fallbackToText(kelEl, 'Nama kelurahan / desa');
        });
    }

    function onKotaChange(initKec, initKel) {
      if (!kecEl) return;
      var opt = kotaEl.options ? kotaEl.options[kotaEl.selectedIndex] : null;
      var id  = opt ? opt.getAttribute('data-id') : '';
      kecEl.innerHTML = '<option value="">-- Memuat Kecamatan... --</option>';
      if (kelEl) kelEl.innerHTML = '<option value="">-- Pilih Kelurahan / Desa --</option>';
      if (!id) {
        kecEl.innerHTML = '<option value="">-- Pilih Kecamatan --</option>';
        return;
      }
      loadEndpoint('/districts/' + id + '.json')
        .then(function (list) {
          var matchedId = fillSelect(kecEl, list, '-- Pilih Kecamatan --', initKec || '');
          if (matchedId) onKecChange(initKel);
        })
        .catch(function () {
          kecEl = fallbackToText(kecEl, 'Nama kecamatan');
          if (kelEl) kelEl = fallbackToText(kelEl, 'Nama kelurahan / desa');
        });
    }

    function onProvChange(initKota, initKec, initKel) {
      var provName = String(provEl.value || '').trim().toUpperCase();
      var provId = PROV_IDS[provName] || '';
      kotaEl.innerHTML = '<option value="">-- Memuat Kota / Kabupaten... --</option>';
      if (kecEl) kecEl.innerHTML = '<option value="">-- Pilih Kecamatan --</option>';
      if (kelEl) kelEl.innerHTML = '<option value="">-- Pilih Kelurahan / Desa --</option>';
      if (!provId) {
        kotaEl.innerHTML = '<option value="">-- Pilih Kota / Kabupaten --</option>';
        return;
      }
      loadEndpoint('/regencies/' + provId + '.json')
        .then(function (list) {
          var matchedId = fillSelect(kotaEl, list, '-- Pilih Kota / Kabupaten --', initKota || '');
          if (matchedId) onKotaChange(initKec, initKel);
        })
        .catch(function () {
          kotaEl = fallbackToText(kotaEl, 'Nama kota / kabupaten');
          if (kecEl) kecEl = fallbackToText(kecEl, 'Nama kecamatan');
          if (kelEl) kelEl = fallbackToText(kelEl, 'Nama kelurahan / desa');
        });
    }

    provEl.addEventListener('change', function () {
      kotaEl.setAttribute('data-current', '');
      if (kecEl) kecEl.setAttribute('data-current', '');
      if (kelEl) kelEl.setAttribute('data-current', '');
      onProvChange('', '', '');
    });
    kotaEl.addEventListener('change', function () {
      if (kecEl) kecEl.setAttribute('data-current', '');
      if (kelEl) kelEl.setAttribute('data-current', '');
      onKotaChange('', '');
    });
    if (kecEl) {
      kecEl.addEventListener('change', function () {
        if (kelEl) kelEl.setAttribute('data-current', '');
        onKecChange('');
      });
    }

    if (provEl.value) {
      onProvChange(
        kotaEl.getAttribute('data-current') || '',
        kecEl ? (kecEl.getAttribute('data-current') || '') : '',
        kelEl ? (kelEl.getAttribute('data-current') || '') : ''
      );
    }
  };
})();
