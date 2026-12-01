(function () {
  var $ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  // Sidebar mobile
  var mb = document.getElementById('menuBtn'), sb = document.getElementById('sidebar');
  if (mb && sb) mb.addEventListener('click', function () { sb.classList.toggle('open'); });
  if (sb) document.addEventListener('click', function (e) { if (sb.classList.contains('open') && !sb.contains(e.target) && !mb.contains(e.target)) sb.classList.remove('open'); });
  // Notifikasi hilang otomatis
  $('.alert').forEach(function (a) { setTimeout(function () { a.style.transition = 'opacity .5s'; a.style.opacity = '0'; setTimeout(function () { a.remove(); }, 600); }, 6000); });
  // Konfirmasi + wajib isi alasan pada tombol tertentu
  $('[data-require]').forEach(function (b) {
    b.addEventListener('click', function (e) {
      var f = b.form, el = f && f.elements[b.dataset.require];
      if (el && el.value.trim().length < 5) { e.preventDefault(); e.stopImmediatePropagation(); el.classList.add('err'); alert('Alasan penolakan wajib diisi (minimal 5 karakter).'); el.focus(); }
    });
  });
  $('[data-confirm]').forEach(function (b) {
    b.addEventListener('click', function (e) { if (!confirm(b.dataset.confirm)) e.preventDefault(); });
  });
  // Validasi form (pesan bahasa Indonesia)
  $('form[data-validate]').forEach(function (f) {
    $('input,select,textarea', f).forEach(function (el) {
      el.addEventListener('invalid', function () {
        var v = el.validity, m = 'Isian tidak valid.';
        if (v.valueMissing) m = 'Kolom ini wajib diisi.'; else if (v.tooShort) m = 'Minimal ' + el.minLength + ' karakter.';
        else if (v.rangeUnderflow) m = 'Nilai minimal ' + el.min + '.'; else if (v.rangeOverflow) m = 'Nilai maksimal ' + el.max + '.';
        else if (v.patternMismatch) m = 'Format tidak sesuai.'; else if (v.badInput) m = 'Nilai tidak valid.';
        el.setCustomValidity(m); el.classList.add('err');
      });
      el.addEventListener('input', function () { el.setCustomValidity(''); el.classList.remove('err'); });
    });
    f.addEventListener('submit', function (e) { if (!f.checkValidity()) { e.preventDefault(); f.reportValidity(); } });
  });
  // Pencarian langsung pada tabel/daftar
  $('[data-filter]').forEach(function (inp) {
    inp.addEventListener('input', function () {
      var t = inp.value.toLowerCase();
      $(inp.dataset.filter).forEach(function (r) { r.style.display = r.textContent.toLowerCase().indexOf(t) > -1 ? '' : 'none'; });
    });
  });
  // Form pengajuan: tampilkan bagian sesuai jenis, tambah/hapus baris barang
  var fa = document.getElementById('formAjukan');
  if (fa) {
    var sync = function () {
      var j = (fa.querySelector('input[name=jenis]:checked') || {}).value;
      $('[data-show]', fa).forEach(function (s) {
        var on = s.dataset.show === j; s.hidden = !on;
        $('input,select,textarea', s).forEach(function (i) { i.disabled = !on; });
      });
    };
    $('input[name=jenis]', fa).forEach(function (r) { r.addEventListener('change', sync); }); sync();
    var rows = document.getElementById('itemRows');
    document.getElementById('addRow').addEventListener('click', function () {
      var c = rows.firstElementChild.cloneNode(true); c.querySelector('select').value = '0'; c.querySelector('input').value = 1; rows.appendChild(c);
    });
    rows.addEventListener('click', function (e) {
      var b = e.target.closest('[data-remove-row]'); if (b && rows.children.length > 1) b.parentNode.remove();
    });
  }
  // Form pengembalian: tampilkan input jumlah rusak jika kondisi Rusak
  $('[data-kondisi]').forEach(function (s) {
    s.addEventListener('change', function () { var b = s.form.querySelector('.rusak-box'); if (b) b.hidden = s.value !== 'Rusak'; });
  });
  // Grafik batang (canvas native, tanpa library eksternal)
  function draw(c) {
    var d = JSON.parse(c.dataset.chart), dpr = window.devicePixelRatio || 1, w = c.parentNode.clientWidth - 40, h = 220;
    c.width = w * dpr; c.height = h * dpr; c.style.width = w + 'px'; c.style.height = h + 'px';
    var x = c.getContext('2d'); x.scale(dpr, dpr); x.clearRect(0, 0, w, h);
    var max = Math.max.apply(null, d.values.concat([4])), pl = 30, pb = 28, pt = 12, bw = (w - pl) / d.values.length;
    x.font = '12px Segoe UI, sans-serif'; x.strokeStyle = '#e3e8f1'; x.fillStyle = '#6b7589'; x.textAlign = 'right';
    for (var i = 0; i <= 4; i++) { var y = pt + (h - pb - pt) * (1 - i / 4); x.beginPath(); x.moveTo(pl, y); x.lineTo(w, y); x.stroke(); x.fillText(Math.round(max * i / 4), pl - 6, y + 4); }
    d.values.forEach(function (v, k) {
      var bh = (h - pb - pt) * v / max, bx = pl + k * bw + bw * .2, bwid = bw * .6, by = h - pb - bh;
      x.fillStyle = '#3b5bdb'; x.beginPath(); if (x.roundRect) x.roundRect(bx, by, bwid, bh, 5); else x.rect(bx, by, bwid, bh); x.fill();
      x.fillStyle = '#6b7589'; x.textAlign = 'center'; x.fillText(d.labels[k], bx + bwid / 2, h - 8);
      if (v > 0) { x.fillStyle = '#1b2437'; x.fillText(v, bx + bwid / 2, by - 4); }
    });
  }
  var charts = $('canvas.chart'); charts.forEach(draw);
  window.addEventListener('resize', function () { charts.forEach(draw); });
})();
