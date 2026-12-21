<script>
  (function () {
    var eyeSvg = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>';
    var eyeOffSvg = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" x2="22" y1="2" y2="22"/></svg>';

    document.querySelectorAll('input[type="password"]').forEach(function (inp) {
      if (inp.dataset.nrkPw === '1') return;
      inp.dataset.nrkPw = '1';

      var wrap = document.createElement('div');
      wrap.className = 'nrk-pw-wrap';
      inp.parentNode.insertBefore(wrap, inp);
      wrap.appendChild(inp);

      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'nrk-pw-toggle';
      btn.setAttribute('aria-label', 'Tampilkan password');
      btn.setAttribute('title', 'Tampilkan password');
      btn.innerHTML = eyeSvg;

      btn.addEventListener('click', function () {
        var isHidden = inp.type === 'password';
        inp.type = isHidden ? 'text' : 'password';
        btn.innerHTML = isHidden ? eyeOffSvg : eyeSvg;
        var label = isHidden ? 'Sembunyikan password' : 'Tampilkan password';
        btn.setAttribute('aria-label', label);
        btn.setAttribute('title', label);
      });

      wrap.appendChild(btn);
    });
  })();
</script>
