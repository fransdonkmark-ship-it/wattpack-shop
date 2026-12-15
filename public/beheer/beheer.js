(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  $$('[data-auto]').forEach(function (e) { e.addEventListener('change', function () { e.form.submit(); }); });
  document.addEventListener('click', function (e) {
    var c = e.target.closest('[data-confirm]');
    if (c && !window.confirm(c.getAttribute('data-confirm'))) e.preventDefault();
    var b = e.target.closest('.cp');
    if (b) {
      var txt = b.hasAttribute('data-copy-pre') ? $('[data-copyblock]', b.parentNode).textContent : b.getAttribute('data-copy');
      navigator.clipboard.writeText(txt).then(function () { b.classList.add('done'); b.textContent = 'gekopieerd'; setTimeout(function () { b.classList.remove('done'); b.textContent = 'kopieer'; }, 1500); });
    }
  });


  /* marktprijzen: product voor product opnieuw onderzoeken */
  var mkb = $('#mk-go');
  if (mkb) mkb.addEventListener('click', function () {
    var D = JSON.parse($('#mk-data').textContent), ai = $('#mk-ai') && $('#mk-ai').checked ? '1' : '', res = [], i = 0, stop = false;
    var bar = $('#mk-prog .mk-bar span'), now = $('#mk-now'), log = $('#mk-log');
    mkb.disabled = true; mkb.textContent = 'Bezig…'; $('#mk-prog').hidden = false; log.textContent = '';
    window.addEventListener('beforeunload', function (e) { if (!stop) { e.preventDefault(); e.returnValue = ''; } });
    function line(t, cls) { var li = document.createElement('li'); li.textContent = t; if (cls) li.className = cls; log.insertBefore(li, log.firstChild); }
    function next() {
      if (i >= D.ids.length) { stop = true; now.textContent = 'Klaar, resultaat opslaan…'; var f = $('#mk-done'); f.res.value = JSON.stringify(res); f.ai.value = ai; f.submit(); return; }
      var it = D.ids[i]; now.textContent = (i + 1) + ' van ' + D.ids.length + ': ' + it.name + (ai ? ' (zoeken kan een minuut duren)' : '');
      var fd = new FormData(); fd.append('c', D.c); fd.append('a', 'mk_step'); fd.append('id', it.id); fd.append('ai', ai);
      fetch('/beheer/?p=markt', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) {
        res.push(r);
        var ch = (r.changes || []).length;
        line(it.name + ': ' + (ch ? r.changes.join(' · ') : 'geen wijziging') + (r.ai_error ? ' · ' + r.ai_error : ''), ch ? 'chg' : (r.ai_error ? 'err' : ''));
      }).catch(function () { res.push({ id: it.id, name: it.name, changes: [], failed: ['product kon niet worden onderzocht'] }); line(it.name + ': niet gelukt', 'err'); })
        .then(function () { i++; bar.style.width = (i / D.ids.length * 100) + '%'; next(); });
    }
    next();
  });

  /* postermaker */
  var cv = $('#pc'); if (!cv) return;
  var D = JSON.parse($('#pdata').textContent), f = $('#pform'), x = cv.getContext('2d');
  var K = '#000', A = '#15191D', M = '#F4F6F7', AMB = '#FFB800', PET = '#0F4C5C', G = '#1E9E61';
  var imgs = {}, load = function (src) { if (!src) return Promise.resolve(null); if (imgs[src]) return Promise.resolve(imgs[src]); return new Promise(function (res) { var i = new Image(); i.onload = function () { imgs[src] = i; res(i); }; i.onerror = function () { res(null); }; i.src = src; }); };
  var FH = '"Bricolage Grotesque", sans-serif', FB = 'Figtree, sans-serif';
  var eur = function (v) { var r = Math.abs(v - Math.round(v)) > 0.004; return '€ ' + v.toLocaleString('nl-NL', { minimumFractionDigits: r ? 2 : 0, maximumFractionDigits: r ? 2 : 0 }) + (r ? '' : ',-'); };
  function rr(X, Y, W, H, R) { x.beginPath(); x.moveTo(X + R, Y); x.arcTo(X + W, Y, X + W, Y + H, R); x.arcTo(X + W, Y + H, X, Y + H, R); x.arcTo(X, Y + H, X, Y, R); x.arcTo(X, Y, X + W, Y, R); x.closePath(); }
  function wrap(t, X, Y, maxW, lh) { var w = t.split(' '), line = '', n = 0; w.forEach(function (word) { var test = line ? line + ' ' + word : word; if (x.measureText(test).width > maxW && line) { x.fillText(line, X, Y + n * lh); line = word; n++; } else line = test; }); x.fillText(line, X, Y + n * lh); return n + 1; }
  function fit(t, font, maxW, start) { var s = start; do { x.font = font.replace('#', s); s -= 4; } while (x.measureText(t).width > maxW && s > 20); return s + 4; }
  function battery(X, Y, W, H, frac, stroke) {
    x.lineWidth = Math.max(6, W / 45); x.strokeStyle = stroke; rr(X, Y, W, H, H * 0.18); x.stroke();
    x.fillStyle = stroke; rr(X + W + x.lineWidth, Y + H * 0.3, W * 0.03, H * 0.4, 6); x.fill();
    var p = x.lineWidth * 1.6; x.fillStyle = AMB; rr(X + p, Y + p, Math.max(H * 0.2, (W - 2 * p) * frac), H - 2 * p, H * 0.12); x.fill();
  }

  function draw() {
    var o = Object.fromEntries(new FormData(f)), it = D.items.find(function (i) { return i.id === o.pid; }) || D.items[0];
    var wh = o.fmt.split('x').map(Number), W = wh[0], H = wh[1]; cv.width = W; cv.height = H;
    var wide = W / H > 1.3, s = W / 1080, pad = 70 * s, showP = !!o.showprice && it && it.price;
    Promise.all([load('/assets/img/wattpack-logo-op-zwart.svg'), load('/assets/img/kat-op-logo.webp'), load('/assets/img/kat-rond.webp'), load(it && it.img)]).then(function (L) {
      var logo = L[0], cat = L[1], catR = L[2], pim = L[3];
      x.textBaseline = 'alphabetic'; x.textAlign = 'left';
      /* eigen achtergrondkleur: tekst wordt automatisch licht of donker zodat hij leesbaar blijft */
      var BG = o.usebg && /^#[0-9a-f]{6}$/i.test(o.bg || '') ? o.bg : null;
      var lum = function (c) { var n = parseInt(c.slice(1), 16), r = (n >> 16) / 255, g = (n >> 8 & 255) / 255, b = (n & 255) / 255; return .2126 * r + .7152 * g + .0722 * b; };
      var LIGHT = BG ? lum(BG) > .55 : false, TX = LIGHT ? K : M, SUB = LIGHT ? '#3A4248' : '#C9D0D5';
      var frac = Math.min(1, (it.cap || 1.5) / 10);
      var priceLine = function (X, Y, size, col) {
        if (!showP) return;
        x.fillStyle = col; x.font = '800 ' + size + 'px ' + FH; x.fillText(eur(it.price), X, Y);
        var off = x.measureText(eur(it.price)).width;
        if (it.ref) { x.font = '600 ' + size * 0.38 + 'px ' + FB; x.globalAlpha = .75; x.fillText('was ' + eur(it.ref), X + off + 18 * s, Y); x.globalAlpha = 1; }
        x.font = '500 ' + size * 0.26 + 'px ' + FB; x.fillText((D.vat ? 'incl. btw' : 'geen btw') + (it.cap ? ' · ' + eur(it.price / it.cap) + ' per kWh' : '') + (D.until ? ' · t/m ' + D.until.split('-').reverse().join('-') : ''), X, Y + size * 0.42);
      };
      var foot = function (dark) { if (logo) { var lw = 260 * s * (wide ? .8 : 1), lh = lw * logo.height / logo.width; if (!dark) { x.fillStyle = K; rr(pad - 14 * s, H - pad - lh - 14 * s, lw + 28 * s, lh + 28 * s, 14 * s); x.fill(); } x.drawImage(logo, pad, H - pad - lh, lw, lh); }
        x.font = '600 ' + 26 * s + 'px ' + FB; x.fillStyle = dark ? M : K; x.textAlign = 'right'; x.fillText('wattpack.eu', W - pad, H - pad - 8 * s); x.textAlign = 'left'; };

      if (o.look === 'bar') {
        x.fillStyle = BG || K; x.fillRect(0, 0, W, H);
        x.fillStyle = AMB; x.font = '700 ' + 26 * s + 'px ' + FB; x.fillText((it.brand + (it.plugin ? ' · stekkerbatterij' : '')).toUpperCase(), pad, pad + 20 * s);
        x.fillStyle = TX; x.font = '800 ' + (wide ? 64 : 92) * s + 'px ' + FH; var n = wrap(o.head, pad, pad + (wide ? 100 : 130) * s, W - 2 * pad, (wide ? 66 : 94) * s);
        var bw = wide ? W * .5 : W - 2 * pad - 30 * s, bh = wide ? 150 * s : 260 * s, by = wide ? H * .5 : H * .42;
        battery(pad, by, bw, bh, frac, TX);
        x.fillStyle = K; x.font = '800 ' + bh * .3 + 'px ' + FH; x.fillText(it.cap ? String(it.cap).replace('.', ',') + ' kWh' : it.model, pad + bh * .22, by + bh * .62);
        x.fillStyle = SUB; x.font = '500 ' + 34 * s + 'px ' + FB; wrap(o.sub, pad, by + bh + 70 * s, wide ? W * .5 : W - 2 * pad, 44 * s);
        priceLine(wide ? W * .62 : pad, wide ? by + bh * .7 : by + bh + 230 * s, (wide ? 96 : 130) * s, TX);
        if (pim && !wide) { var ih = 260 * s, iw = ih * pim.width / pim.height; x.drawImage(pim, W - pad - iw, H - pad - ih - 90 * s, iw, ih); }
        foot(!LIGHT);
      } else if (o.look === 'night') {
        var gr = x.createLinearGradient(0, 0, 0, H); gr.addColorStop(0, '#FFCF4D'); gr.addColorStop(.38, '#E8892B'); gr.addColorStop(.6, PET); gr.addColorStop(1, '#03161B'); x.fillStyle = gr; x.fillRect(0, 0, W, H);
        var hz = H * (wide ? .62 : .48); x.fillStyle = AMB; x.beginPath(); x.arc(W * .7, hz, (wide ? 120 : 170) * s, Math.PI, 0); x.fill();
        x.fillStyle = BG || '#03161B'; x.fillRect(0, hz, W, H - hz);
        x.fillStyle = 'rgba(255,255,255,.7)'; for (var i = 0; i < 40; i++) { var sy = hz + 20 + ((i * 71) % 100) / 100 * (H - hz - 140 * s); x.fillRect((i * 263) % W, sy, 2 * s, 2 * s); }
        x.fillStyle = K; x.font = '800 ' + (wide ? 60 : 90) * s + 'px ' + FH; wrap(o.head, pad, pad + 70 * s, W * .75, (wide ? 64 : 92) * s);
        x.font = '700 ' + 30 * s + 'px ' + FB; x.fillText('16:00  zon  →  21:00  batterij', pad, hz - 30 * s);
        var bw2 = wide ? W * .36 : W * .55, bh2 = bw2 * .32, bx = pad, by2 = hz + (wide ? 40 : 70) * s;
        battery(bx, by2, bw2, bh2, frac, TX);
        x.fillStyle = K; x.font = '800 ' + bh2 * .32 + 'px ' + FH; x.fillText(it.cap ? String(it.cap).replace('.', ',') + ' kWh' : '', bx + bh2 * .25, by2 + bh2 * .62);
        x.fillStyle = TX; x.font = '700 ' + 36 * s + 'px ' + FB; x.fillText(it.name, wide ? bx + bw2 + 80 * s : pad, wide ? by2 + 40 * s : by2 + bh2 + 70 * s);
        x.font = '500 ' + 30 * s + 'px ' + FB; x.fillStyle = SUB; wrap(o.sub, wide ? bx + bw2 + 80 * s : pad, wide ? by2 + 86 * s : by2 + bh2 + 116 * s, wide ? W * .4 : W - 2 * pad, 40 * s);
        priceLine(wide ? bx + bw2 + 80 * s : pad, wide ? by2 + 210 * s : by2 + bh2 + 240 * s, (wide ? 80 : 96) * s, LIGHT ? K : AMB);
        foot(!LIGHT);
      } else if (o.look === 'cat') {
        var CL = BG ? LIGHT : true, CT = CL ? K : M;
        x.fillStyle = BG || AMB; x.fillRect(0, 0, W, H);
        var ch = wide ? H * .7 : H * .4, cw = cat ? ch * cat.width / cat.height : 0;
        if (cat) x.drawImage(cat, W - cw - pad * .4, H - ch - pad * 1.6, cw, ch);
        x.fillStyle = CT; x.font = '800 ' + (wide ? 66 : 104) * s + 'px ' + FH; wrap(o.head, pad, pad + 90 * s, wide ? W * .55 : W - 2 * pad, (wide ? 68 : 104) * s);
        var bx3 = pad, by3 = wide ? H * .5 : H * .42, bw3 = wide ? W * .52 : W * .6;
        x.fillStyle = K; rr(bx3, by3, bw3, (wide ? 200 : 330) * s, 26 * s); x.fill();
        x.fillStyle = AMB; x.font = '700 ' + 26 * s + 'px ' + FB; x.fillText(it.brand.toUpperCase(), bx3 + 34 * s, by3 + 56 * s);
        x.fillStyle = M; x.font = '800 ' + 44 * s + 'px ' + FH; wrap(it.model, bx3 + 34 * s, by3 + 108 * s, bw3 - 68 * s, 48 * s);
        if (showP) { x.fillStyle = AMB; x.font = '800 ' + (wide ? 64 : 92) * s + 'px ' + FH; x.fillText(eur(it.price), bx3 + 34 * s, by3 + (wide ? 175 : 280) * s); }
        x.fillStyle = CT; x.font = '600 ' + 32 * s + 'px ' + FB; wrap(o.sub + (showP ? ' ' + (D.vat ? 'Incl. btw.' : '') : ''), pad, by3 + (wide ? 250 : 400) * s, wide ? W * .5 : W * .55, 42 * s);
        foot(!CL);
      } else {
        x.fillStyle = BG || K; x.fillRect(0, 0, W, H);
        var big = showP ? eur(it.price).replace(',-', '') : (it.cap ? String(it.cap).replace('.', ',') + 'kWh' : 'wattpack');
        var fs = fit(big, '800 #px ' + FH, W - 2 * pad, 420 * s); x.fillStyle = LIGHT ? K : AMB; x.font = '800 ' + fs + 'px ' + FH; x.fillText(big, pad - fs * .03, H * (wide ? .7 : .55));
        x.fillStyle = TX; x.font = '800 ' + (wide ? 54 : 80) * s + 'px ' + FH; wrap(o.head, pad, pad + 70 * s, W - 2 * pad, (wide ? 58 : 84) * s);
        x.fillStyle = TX; x.font = '700 ' + 38 * s + 'px ' + FB; x.fillText(it.name, pad, H * (wide ? .7 : .55) + 80 * s);
        x.fillStyle = SUB; x.font = '500 ' + 30 * s + 'px ' + FB; wrap(o.sub + (showP && D.vat ? ' Incl. btw.' : ''), pad, H * (wide ? .7 : .55) + 130 * s, W - 2 * pad - (wide ? 0 : 320 * s), 40 * s);
        if (catR && !wide) { var r = 150 * s; x.save(); x.beginPath(); var cy = H - pad - r - 110 * s; x.arc(W - pad - r, cy, r, 0, 7); x.clip(); x.fillStyle = PET; x.fill(); x.drawImage(catR, W - pad - 2 * r, cy - r, 2 * r, 2 * r); x.restore(); }
        foot(!LIGHT);
      }
    });
  }
  Promise.all([document.fonts.load('800 80px "Bricolage Grotesque"'), document.fonts.load('600 30px Figtree'), document.fonts.load('500 30px Figtree'), document.fonts.load('700 30px Figtree')]).then(draw, draw);
  f.addEventListener('input', draw); f.addEventListener('change', draw);
  document.querySelectorAll('.swatches .sw').forEach(function (b) { b.addEventListener('click', function () { f.bg.value = b.getAttribute('data-c'); f.usebg.checked = true; draw(); }); });
  f.bg.addEventListener('input', function () { f.usebg.checked = true; });
  var sv = $('#psave'); if (sv) sv.addEventListener('click', function () {
    sv.disabled = true; sv.textContent = 'Bewaren…';
    cv.toBlob(function (b) {
      var fd = new FormData($('#psaveform')), it = D.items.find(function (i) { return i.id === f.pid.value; });
      fd.append('f', b, 'poster.png'); fd.append('name', (it ? it.name : 'Poster') + ' · ' + f.fmt.value);
      fetch('/beheer/?p=posters', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { if (!r.ok) throw 0; location.href = '/beheer/?p=posters#mijn'; location.reload(); })
        .catch(function () { sv.disabled = false; sv.textContent = 'Bewaren mislukt, probeer opnieuw'; });
    }, 'image/png');
  });
  $('#pdl').addEventListener('click', function () {
    cv.toBlob(function (b) { var a = document.createElement('a'); a.href = URL.createObjectURL(b); a.download = 'wattpack-' + f.pid.value + '-' + f.look.value + '-' + f.fmt.value + '.png'; document.body.appendChild(a); a.click(); a.remove(); }, 'image/png');
  });
})();
/* actieformulier: kortingsveld alleen bij korting */
(function () { var s = document.getElementById('atype'); if (!s) return; var d = s.form.querySelector('.only-disc');
  function u() { d.hidden = !(s.value === 'percent' || s.value === 'price'); } s.addEventListener('change', u); u(); })();
