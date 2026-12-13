(function () {
  'use strict';

  var idr = function (n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); };

  /* Menu mobile */
  var toggle = document.querySelector('.nav-toggle');
  var menu = document.getElementById('menu');
  if (toggle && menu) {
    toggle.addEventListener('click', function () {
      var open = menu.classList.toggle('is-open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  /* Konfirmasi sebelum aksi yang menghapus */
  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (ev) {
      if (!window.confirm(form.getAttribute('data-confirm'))) { ev.preventDefault(); ev.stopImmediatePropagation(); }
    });
  });

  /* Status loading pada tombol kirim */
  document.querySelectorAll('form[data-busy]').forEach(function (form) {
    form.addEventListener('submit', function (ev) {
      if (ev.defaultPrevented) { return; }
      var btn = ev.submitter || form.querySelector('button[type=submit]');
      if (!btn) { return; }
      window.setTimeout(function () {
        btn.setAttribute('aria-busy', 'true');
        btn.dataset.label = btn.textContent;
        btn.textContent = form.getAttribute('data-busy') + '...';
        form.querySelectorAll('button[type=submit]').forEach(function (b) { b.classList.add('is-disabled'); });
      }, 0);
    });
  });
  window.addEventListener('pageshow', function (ev) {
    if (!ev.persisted) { return; }
    document.querySelectorAll('[aria-busy=true]').forEach(function (b) {
      b.removeAttribute('aria-busy');
      if (b.dataset.label) { b.textContent = b.dataset.label; }
      b.classList.remove('is-disabled');
    });
  });

  /* Pratinjau gambar unggahan */
  document.querySelectorAll('input[type=file][data-preview]').forEach(function (input) {
    input.addEventListener('change', function () {
      var img = document.querySelector(input.getAttribute('data-preview'));
      var file = input.files && input.files[0];
      if (!img) { return; }
      if (!file) { img.hidden = true; return; }
      img.src = URL.createObjectURL(file);
      img.hidden = false;
    });
  });

  /* Salin nomor rekening */
  document.querySelectorAll('[data-copy]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var text = btn.getAttribute('data-copy');
      var done = function () {
        var old = btn.textContent;
        btn.textContent = 'Tersalin';
        window.setTimeout(function () { btn.textContent = old; }, 1600);
      };
      if (navigator.clipboard) { navigator.clipboard.writeText(text).then(done); } else { done(); }
    });
  });

  /* Panel metode pembayaran */
  var methodRadios = document.querySelectorAll('input[name=method]');
  var panels = document.querySelectorAll('[data-panel]');
  if (methodRadios.length && panels.length) {
    var syncPanels = function () {
      var current = document.querySelector('input[name=method]:checked');
      panels.forEach(function (p) { p.hidden = !!current && p.getAttribute('data-panel') !== current.value; });
    };
    methodRadios.forEach(function (r) { r.addEventListener('change', syncPanels); });
    syncPanels();
  }

  /* Hitung mundur batas bayar */
  var deadlineEl = document.querySelector('[data-deadline]');
  if (deadlineEl) {
    var target = new Date(deadlineEl.getAttribute('data-deadline')).getTime();
    var out = deadlineEl.querySelector('[data-left]');
    var tick = function () {
      var left = target - Date.now();
      if (left <= 0) {
        out.textContent = 'Waktu habis. Muat ulang halaman.';
        out.classList.add('is-late');
        return;
      }
      var h = Math.floor(left / 3600000);
      var m = Math.floor((left % 3600000) / 60000);
      var s = Math.floor((left % 60000) / 1000);
      out.textContent = 'Sisa ' + h + ' jam ' + String(m).padStart(2, '0') + ' menit ' + String(s).padStart(2, '0') + ' detik';
      window.setTimeout(tick, 1000);
    };
    tick();
  }

  /* Ganti foto utama dari thumbnail di halaman detail */
  var mainPhoto = document.getElementById('foto-utama');
  document.querySelectorAll('.thumbs button[data-foto]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      if (mainPhoto) { mainPhoto.src = btn.getAttribute('data-foto'); }
    });
  });

  /* Kalkulator sewa di halaman detail alat */
  var calc = document.getElementById('calc');
  if (calc) {
    var startEl = calc.querySelector('[name=tgl_sewa]');
    var endEl = calc.querySelector('[name=tgl_kembali]');
    var qtyEl = calc.querySelector('[name=jumlah]');
    var statusEl = calc.querySelector('[data-status]');
    var buttons = calc.querySelectorAll('[data-submit]');
    var price = Number(calc.dataset.price);
    var stock = Number(calc.dataset.stock);
    var api = calc.dataset.api;
    var out = {
      days: calc.querySelector('[data-out=days]'),
      total: calc.querySelector('[data-out=total]')
    };
    var timer = null;
    var controller = null;

    var setStatus = function (kind, msg) {
      statusEl.className = 'calc-status is-' + kind;
      statusEl.textContent = msg;
    };
    var setButtons = function (enabled) {
      buttons.forEach(function (b) {
        b.disabled = !enabled;
        b.classList.toggle('is-disabled', !enabled);
      });
    };
    var reset = function () {
      out.days.textContent = '-';
      out.total.textContent = '-';
    };
    var dayDiff = function (a, b) {
      return Math.round((Date.parse(b + 'T00:00:00Z') - Date.parse(a + 'T00:00:00Z')) / 86400000);
    };

    var update = function () {
      window.clearTimeout(timer);
      if (controller) { controller.abort(); }
      var s = startEl.value, e = endEl.value;
      var qty = Math.max(1, Math.min(stock, parseInt(qtyEl.value, 10) || 1));
      if (!s || !e) {
        reset(); setStatus('idle', 'Pilih tanggal sewa dan tanggal kembali.'); setButtons(false); return;
      }
      var days = dayDiff(s, e);
      if (days < 1) {
        reset(); setStatus('error', 'Tanggal kembali harus setelah tanggal sewa.'); setButtons(false); return;
      }
      out.days.textContent = days + ' hari';
      out.total.textContent = idr(price * days * qty);
      setStatus('loading', 'Memeriksa ketersediaan...');
      setButtons(false);

      timer = window.setTimeout(function () {
        controller = window.AbortController ? new AbortController() : null;
        var qs = '?id=' + encodeURIComponent(calc.dataset.id) + '&start=' + encodeURIComponent(s) +
                 '&end=' + encodeURIComponent(e) + '&qty=' + qty;
        fetch(api + qs, { signal: controller ? controller.signal : undefined, headers: { 'Accept': 'application/json' } })
          .then(function (r) { return r.json(); })
          .then(function (d) {
            if (!d.ok) { setStatus('error', d.message); setButtons(false); return; }
            setStatus(d.can_rent ? 'ok' : 'error', d.message);
            setButtons(d.can_rent);
          })
          .catch(function (err) {
            if (err && err.name === 'AbortError') { return; }
            setStatus('error', 'Gagal memeriksa ketersediaan. Periksa sambungan lalu coba lagi.');
            setButtons(false);
          });
      }, 250);
    };

    startEl.addEventListener('change', function () {
      if (startEl.value) {
        var d = new Date(startEl.value + 'T00:00:00Z');
        d.setUTCDate(d.getUTCDate() + 1);
        endEl.min = d.toISOString().slice(0, 10);
        if (endEl.value && endEl.value < endEl.min) { endEl.value = ''; }
      }
      update();
    });
    endEl.addEventListener('change', update);
    qtyEl.addEventListener('input', update);
    update();
  }
})();
