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

  function lines(t, maxW) { var w = String(t || '').split(' '), out = [], line = ''; w.forEach(function (word) { var test = line ? line + ' ' + word : word; if (x.measureText(test).width > maxW && line) { out.push(line); line = word; } else line = test; }); if (line) out.push(line); return out; }
  /* tekstblok dat kleiner wordt (en zo nodig regels laat vallen) tot het boven maxB past */
  function para(t, X, Y, maxW, size, lh, maxB, wgt, fam) { var sz = size, L, r; do { x.font = wgt + ' ' + sz + 'px ' + (fam || 'Figtree, sans-serif'); L = lines(t, maxW); r = lh * sz / size; if (Y + (L.length - 1) * r <= maxB) break; sz *= .92; } while (sz > size * .42);
    while (L.length > 1 && Y + (L.length - 1) * r > maxB) { L.pop(); CUT = true; } L.forEach(function (l, k) { x.fillText(l, X, Y + k * r); }); return Y + (L.length - 1) * r; }
  function cover(img, X, Y, W2, H2, fx) { if (!img) { x.fillStyle = '#1b2328'; x.fillRect(X, Y, W2, H2); return; } var r = Math.max(W2 / img.width, H2 / img.height), w = img.width * r, h = img.height * r; x.save(); x.beginPath(); x.rect(X, Y, W2, H2); x.clip(); x.drawImage(img, X + (W2 - w) * fx, Y + (H2 - h) / 2, w, h); x.restore(); }
  function contain(img, X, Y, W2, H2) { if (!img) return; var r = Math.min(W2 / img.width, H2 / img.height), w = img.width * r, h = img.height * r; x.drawImage(img, X + (W2 - w) / 2, Y + (H2 - h) / 2, w, h); }
  function check(X, Y, sz) { x.strokeStyle = AMB; x.lineWidth = sz * .18; x.lineCap = 'round'; x.lineJoin = 'round'; x.beginPath(); x.moveTo(X, Y - sz * .35); x.lineTo(X + sz * .3, Y - sz * .05); x.lineTo(X + sz * .85, Y - sz * .75); x.stroke(); }

  var cur = null, CUT = false;
  function draw(ov) {
    CUT = false; var o = Object.assign(Object.fromEntries(new FormData(f)), ov || {}), it = D.items.find(function (i) { return i.id === o.pid; }) || D.items[0];
    var wh = o.fmt.split('x').map(Number), W = wh[0], H = wh[1]; cv.width = W; cv.height = H;
    var wide = W / H > 1.3, s = W / 1080, pad = 70 * s, showP = !!o.showprice && it && it.price;
    $$('.only-photo').forEach(function (e) { e.hidden = !(o.look === 'thuis' || o.look === 'som'); }); $$('.only-som').forEach(function (e) { e.hidden = o.look !== 'som'; });
    var warn = function () { var w = $('#pwarn'); if (w) w.hidden = !CUT; };
    return Promise.all([load('/assets/img/wattpack-logo-op-zwart.svg'), load('/assets/img/kat-op-logo.webp'), load('/assets/img/kat-rond.webp'), load(it && it.img), load(o.bgimg), load(o.blogo && it && it.blogo ? it.blogo : null), load(D.wwk ? D.wwkmark : null)]).then(function (L) {
      var logo = L[0], cat = L[1], catR = L[2], pim = L[3], bgi = L[4], fx = (Number(o.bgx) || 50) / 100, bl = L[5], wm = L[6];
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
        x.font = '600 ' + 26 * s + 'px ' + FB; x.fillStyle = dark ? M : K; x.textAlign = 'right'; x.fillText('wattpack.nl', W - pad, H - pad - 8 * s); x.textAlign = 'left'; };

      /* gedeelde bouwstenen voor Thuis, Rekensom en carrousel */
      var name = it.pkg ? it.name : it.model, warTxt = it.war ? (/garantie/i.test(it.war) ? it.war : it.war + ' garantie') : 'Fabrieksgarantie';
      var trust = ['14 dagen bedenktijd', warTxt.length > 30 ? warTxt.slice(0, 29) + '…' : warTxt, 'Nederlandse webshop'].concat(D.wwk ? ['WebwinkelKeur'] : []);
      var tf = (wide ? 20 : 24) * s, tg = 26 * s, tmax = W - 2 * pad - (wide ? 400 : 130) * s, tRows = [[]], tw = 0;
      x.font = '600 ' + tf + 'px ' + FB; trust.forEach(function (t) { var w = x.measureText(t).width + tf * 1.3 + tg; if (tw + w > tmax + tg && tRows[tRows.length - 1].length) { tRows.push([]); tw = 0; } tRows[tRows.length - 1].push(t); tw += w; });
      var stripH = ((wide ? 96 : 190) + (tRows.length - 1) * 38) * s;
      var strip = function () {
        var y0 = H - stripH; x.fillStyle = A; x.fillRect(0, y0, W, stripH); x.fillStyle = AMB; x.fillRect(0, y0, W, 6 * s);
        x.font = '600 ' + tf + 'px ' + FB;
        tRows.forEach(function (row, r) { var X = pad + (wide ? 200 * s : 0), Y = y0 + (wide ? 56 - (tRows.length - 1) * 19 : 54) * s + r * 38 * s; row.forEach(function (t) { if (wm && t === 'WebwinkelKeur') x.drawImage(wm, X - 2 * s, Y - tf * .95, tf * 1.15, tf * 1.15); else check(X, Y, tf); x.fillStyle = M; x.fillText(t, X + tf * 1.2, Y); X += x.measureText(t).width + tf * 1.3 + tg; }); });
        if (logo) { var lw = (wide ? 170 : 230) * s, lh = lw * logo.height / logo.width; x.drawImage(logo, pad, wide ? y0 + (stripH - lh) / 2 + 3 * s : H - pad * .55 - lh, lw, lh); }
        x.font = '700 ' + (wide ? 22 : 28) * s + 'px ' + FB; x.fillStyle = M; x.textAlign = 'right'; var rr2 = (wide ? 38 : 54) * s;
        x.fillText('wattpack.nl', W - pad - (catR ? 2 * rr2 + 18 * s : 0), wide ? y0 + stripH / 2 + 10 * s : H - pad * .55 - 10 * s); x.textAlign = 'left';
        if (catR) { var cx = W - pad - rr2, cy = wide ? y0 + stripH / 2 + 3 * s : H - pad * .55 - rr2 + 4 * s; x.save(); x.beginPath(); x.arc(cx, cy, rr2, 0, 7); x.clip(); x.fillStyle = PET; x.fill(); x.drawImage(catR, cx - rr2, cy - rr2, 2 * rr2, 2 * rr2); x.restore(); x.strokeStyle = AMB; x.lineWidth = 4 * s; x.beginPath(); x.arc(cx, cy, rr2, 0, 7); x.stroke(); }
      };
      var pill = function (X, Y, hh, dry) { var lw = Math.min(300 * s, hh * .62 * bl.width / bl.height), lh = lw * bl.height / bl.width, pw = lw + hh * .5; if (!dry) { x.fillStyle = '#FFFFFF'; rr(X, Y, pw, hh, hh / 2); x.fill(); x.drawImage(bl, X + hh * .25, Y + (hh - lh) / 2, lw, lh); } return pw; };
      /* kop met merk (logo of tekst), productnaam en opslag; dry = alleen meten */
      var titleBlock = function (X, Y, maxW, big, dry) {
        var y = Y;
        if (bl) { pill(X, Y - 38 * s, 56 * s, dry); y = Y + 30 * s; }
        else if (!dry) { x.fillStyle = AMB; x.font = '800 ' + 28 * s + 'px ' + FB; x.fillText((it.brand + (it.pkg ? ' · pakket' : (it.plugin ? ' · stekkerbatterij' : ' · thuisbatterij'))).toUpperCase(), X, Y); }
        x.font = '800 ' + big + 'px ' + FH; var Ls = lines(name, maxW).slice(0, 2); if (!dry) { x.fillStyle = '#FFFFFF'; Ls.forEach(function (l, k) { x.fillText(l, X, y + big * 1.05 * (k + 1)); }); }
        var yy = y + big * 1.05 * Ls.length;
        if (it.cap) { x.font = '600 ' + 30 * s + 'px ' + FB; var ct = lines(String(it.cap).replace('.', ',') + ' kWh opslag' + (it.pkg && it.parts ? ' · ' + it.parts : ''), maxW)[0]; if (!dry) { x.fillStyle = '#E6EBEE'; x.fillText(ct, X, yy + 44 * s); } yy += 44 * s; }
        return yy;
      };
      var card = function (X, Y, sz) { x.save(); x.shadowColor = 'rgba(0,0,0,.45)'; x.shadowBlur = 40 * s; x.shadowOffsetY = 14 * s; x.fillStyle = '#FFFFFF'; rr(X, Y, sz, sz, 28 * s); x.fill(); x.restore(); contain(pim, X + 28 * s, Y + 28 * s, sz - 56 * s, sz - 56 * s); };
      var priceBlock = function (X, Y, w) {
        var q = wide ? .68 : 1, h = 200 * s * q; x.fillStyle = AMB; rr(X, Y, w, h, 22 * s); x.fill(); x.fillStyle = K;
        if (showP) { var pf = fit(eur(it.price), '800 #px ' + FH, w - 60 * s, 104 * s * q); x.font = '800 ' + pf + 'px ' + FH; x.fillText(eur(it.price), X + 30 * s, Y + 112 * s * q);
          x.font = '600 ' + 24 * s * (wide ? .85 : 1) + 'px ' + FB; x.fillText((D.vat ? 'incl. btw' : 'geen btw') + (D.free && it.price >= D.free ? ' · gratis bezorgd' : ' · thuis bezorgd') + (it.ref ? ' · was ' + eur(it.ref) : ''), X + 30 * s, Y + 160 * s * q); }
        else { x.font = '800 ' + 64 * s + 'px ' + FH; x.fillText('Nu bij Wattpack', X + 30 * s, Y + 100 * s); x.font = '600 ' + 24 * s + 'px ' + FB; x.fillText('Thuis bezorgd, eerlijk advies', X + 30 * s, Y + 150 * s); }
        if (D.until && showP) { x.font = '700 ' + 22 * s + 'px ' + FB; x.fillText('t/m ' + D.until.split('-').reverse().join('-'), X + w - 30 * s - x.measureText('t/m 00-00-0000').width, Y + 44 * s); }
        return h;
      };
      var shade = function (Y0, Y1, a0, a1) { var g = x.createLinearGradient(0, Y0, 0, Y1); g.addColorStop(0, 'rgba(0,0,0,' + a0 + ')'); g.addColorStop(1, 'rgba(0,0,0,' + a1 + ')'); x.fillStyle = g; x.fillRect(0, Y0, W, Y1 - Y0); };

      if (o.look === 'thuis' && !wide) {
        /* van onder naar boven plannen: strook, dan prijs en regel eronder, dan de foto; zo valt er nooit tekst weg */
        var lim = H - stripH - 26 * s, tall = H / W > 1.5, gap = 30 * s, pq = 200 * s;
        x.font = '500 ' + 30 * s + 'px ' + FB; var sl = lines(o.sub, W - 2 * pad); if (sl.length > (tall ? 3 : 2)) { sl = sl.slice(0, tall ? 3 : 2); CUT = true; }
        var ty = titleBlock(pad, pad + 26 * s, W - 2 * pad, 76 * s, true);
        var need = gap + pq + (sl.length ? 24 * s + sl.length * 40 * s : 0);
        var PH = Math.max(ty + 150 * s, Math.min(H * (tall ? .62 : .58), lim - need));
        if (lim - PH < need && sl.length > 1) { sl = sl.slice(0, 1); CUT = true; need = gap + pq + 64 * s; PH = Math.max(ty + 150 * s, Math.min(H * (tall ? .62 : .58), lim - need)); }
        x.fillStyle = K; x.fillRect(0, 0, W, H); cover(bgi, 0, 0, W, PH, fx); shade(0, Math.min(PH, ty + 60 * s), .75, .1); shade(PH * .45, PH, 0, 1);
        titleBlock(pad, pad + 26 * s, W - 2 * pad, 76 * s);
        var cs = pim ? Math.max(0, Math.min(W * .4, PH - ty - 30 * s + (lim - PH) * .9, (lim - PH) / .38 + 0)) : 0, cyc = pim ? Math.min(PH - cs * .62, lim - cs) : 0;
        if (pim && cyc < ty + 20 * s) { cs = Math.max(0, cs - (ty + 20 * s - cyc)); cyc = ty + 20 * s; }
        var cx0 = pim && cs > 140 * s ? W - pad - cs : W - pad + 30 * s; if (pim && cs > 140 * s) card(cx0, cyc, cs);
        var hw = cx0 - pad - 30 * s, hs, hl, top = ty + 14 * s;
        for (hs = 54; hs >= 26; hs -= 2) { x.font = '800 ' + hs * s + 'px ' + FH; hl = lines(o.head, hw); if (hl.length <= 5 && PH - 40 * s - (hl.length - 1) * (hs + 6) * s - hs * s * .8 >= top) break; }
        hs = Math.max(hs, 26); x.fillStyle = '#FFFFFF'; x.font = '800 ' + hs * s + 'px ' + FH; hl = lines(o.head, hw); while (hl.length > 1 && PH - 40 * s - (hl.length - 1) * (hs + 6) * s - hs * s * .8 < top) { hl.pop(); CUT = true; }
        hl.forEach(function (l, k) { x.fillText(l, pad, PH - 40 * s - (hl.length - 1 - k) * (hs + 6) * s); });
        var py = PH + gap, bw = (pim && cs > 140 * s && cyc + cs > py ? cx0 - pad - 30 * s : W * .62), bh = priceBlock(pad, py, Math.max(bw, 420 * s));
        x.fillStyle = '#C9D0D5'; x.font = '500 ' + 30 * s + 'px ' + FB; sl.forEach(function (l, k) { x.fillText(l, pad, py + bh + 50 * s + k * 40 * s); });
        strip();
      } else if (o.look === 'thuis' || (o.look === 'som' && wide)) {
        cover(bgi, 0, 0, W, H, fx); var g = x.createLinearGradient(0, 0, W, 0); g.addColorStop(0, 'rgba(0,0,0,.15)'); g.addColorStop(.45, 'rgba(0,0,0,.55)'); g.addColorStop(.62, 'rgba(0,0,0,.92)'); x.fillStyle = g; x.fillRect(0, 0, W, H);
        var X0 = W * .46, ty2 = titleBlock(X0, pad * .8, W - X0 - pad, 42 * s);
        x.fillStyle = '#FFFFFF'; x.font = '800 ' + 30 * s + 'px ' + FH; var wl = lines(o.look === 'som' ? (o.num + ' ' + o.numtxt) : o.head, W - X0 - pad).slice(0, 2); wl.forEach(function (l, k) { x.fillText(l, X0, ty2 + 56 * s + k * 36 * s); });
        if (pim) { var cw2 = Math.min(H - stripH - pad * 1.2, X0 - 2 * pad); card(pad, pad * .6, cw2); }
        priceBlock(X0, ty2 + 56 * s + wl.length * 36 * s, W - X0 - pad);
        strip();
      } else if (o.look === 'som') {
        var lim2 = H - stripH - 26 * s, ty3 = titleBlock(pad, pad + 26 * s, W - 2 * pad, 60 * s, true), PH2 = Math.max(ty3 + 40 * s, H * .36);
        var nf = fit(o.num || '', '800 #px ' + FH, W - 2 * pad, (H / W > 1.5 ? 300 : 240) * s), nl, notl, csz, tries = 0, total;
        do { x.font = '700 ' + 46 * s + 'px ' + FH; nl = lines(o.numtxt, W - 2 * pad); if (nl.length > 2) { nl = nl.slice(0, 2); CUT = true; } csz = pim ? Math.min(W * .3, 260 * s) : 0;
          x.font = '500 ' + 22 * s + 'px ' + FB; notl = lines(o.note, W - 2 * pad).slice(0, 3);
          total = PH2 + nf * .8 + 20 * s + nl.length * 54 * s + 30 * s + 200 * s + (notl.length ? 20 * s + notl.length * 30 * s : 0);
          if (total <= lim2) break; if (nf > 150 * s) nf *= .88; else if (PH2 > ty3 + 50 * s) PH2 = Math.max(ty3 + 40 * s, PH2 - (total - lim2)); else if (notl.length > 1) notl = notl.slice(0, 1); tries++; } while (tries < 12);
        x.fillStyle = K; x.fillRect(0, 0, W, H); cover(bgi, 0, 0, W, PH2, fx); shade(0, PH2 * .7, .72, .15); shade(PH2 * .55, PH2, 0, 1);
        titleBlock(pad, pad + 26 * s, W - 2 * pad, 60 * s);
        var ny = PH2 + nf * .8; x.fillStyle = AMB; x.font = '800 ' + nf + 'px ' + FH; x.fillText(o.num || '', pad - nf * .03, ny);
        x.fillStyle = '#FFFFFF'; x.font = '700 ' + 46 * s + 'px ' + FH; nl.forEach(function (l, k) { x.fillText(l, pad, ny + 66 * s + k * 54 * s); });
        var py2 = ny + 20 * s + nl.length * 54 * s + 30 * s, cs2 = pim ? Math.min(csz, 200 * s) : 0;
        var bh2 = priceBlock(pad, py2, W - 2 * pad - (cs2 ? cs2 + 30 * s : 0)); if (cs2) card(W - pad - cs2, py2, cs2);
        x.fillStyle = '#8F9AA1'; x.font = '500 ' + 22 * s + 'px ' + FB; x.font = '500 ' + 22 * s + 'px ' + FB; notl = lines(o.note, W - 2 * pad).slice(0, notl.length); notl.forEach(function (l, k) { x.fillText(l, pad, py2 + bh2 + 40 * s + k * 30 * s); });
        strip();
      } else if (o.look === 'c1') {
        cover(bgi, 0, 0, W, H, fx); shade(0, H, .35, .85);
        x.fillStyle = AMB; x.font = '800 ' + 30 * s + 'px ' + FB; x.fillText('ZONNESTROOM VOOR \'S AVONDS', pad, H * .3);
        x.fillStyle = '#FFFFFF'; x.font = '800 ' + (wide ? 60 : 96) * s + 'px ' + FH; lines('Overdag stroom over. \'s Avonds stroom kopen?', W - 2 * pad).forEach(function (l, k) { x.fillText(l, pad, H * .3 + (wide ? 80 : 120) * s + k * (wide ? 64 : 100) * s); });
        x.fillStyle = '#E6EBEE'; x.font = '500 ' + 36 * s + 'px ' + FB; lines('Een thuisbatterij bewaart je eigen zonnestroom voor de avond.', W - 2 * pad).forEach(function (l, k) { x.fillText(l, pad, H * (wide ? .78 : .66) + k * 46 * s); });
        x.fillStyle = AMB; x.font = '800 ' + 34 * s + 'px ' + FB; x.textAlign = 'right'; x.fillText('Swipe →', W - pad, H - pad - 140 * s); x.textAlign = 'left';
        strip();
      } else if (o.look === 'c3') {
        x.fillStyle = K; x.fillRect(0, 0, W, H);
        var y3 = pad + 40 * s; x.fillStyle = AMB; x.font = '800 ' + 28 * s + 'px ' + FB; x.fillText('ZO GAAT HET BIJ WATTPACK', pad, y3);
        x.fillStyle = '#FFFFFF'; x.font = '800 ' + 64 * s + 'px ' + FH; lines(name, W - 2 * pad).slice(0, 2).forEach(function (l, k) { x.fillText(l, pad, y3 + 80 * s + k * 70 * s); });
        var y3b = y3 + 230 * s, steps = ['Bestel online, betaal veilig via iDEAL of Klarna', 'Wij bezorgen thuis op een afgesproken moment', 'Stekker erin of aansluiten in de meterkast', 'Vragen? Je krijgt eerlijk advies van ons'];
        x.font = '600 ' + 34 * s + 'px ' + FB; steps.forEach(function (t, k) { var yy = y3b + k * 78 * s; check(pad, yy, 32 * s); x.fillStyle = M; lines(t, W - 2 * pad - 60 * s).slice(0, 1).forEach(function (l) { x.fillText(l, pad + 54 * s, yy); }); });
        var py3 = y3b + steps.length * 78 * s + 30 * s, cs3 = Math.min(W * .32, H - stripH - py3 - 60 * s); priceBlock(pad, py3, W - 2 * pad - (pim && cs3 > 140 * s ? cs3 + 30 * s : 0)); if (pim && cs3 > 140 * s) card(W - pad - cs3, py3, cs3);
        strip();
      } else if (o.look === 'bar') {
        x.fillStyle = BG || K; x.fillRect(0, 0, W, H);
        x.fillStyle = AMB; x.font = '700 ' + 26 * s + 'px ' + FB; x.fillText((it.brand + (it.plugin ? ' · stekkerbatterij' : '')).toUpperCase(), pad, pad + 20 * s);
        x.fillStyle = TX; x.font = '800 ' + (wide ? 64 : 92) * s + 'px ' + FH; para(o.head, pad, pad + (wide ? 100 : 130) * s, W - 2 * pad, (wide ? 64 : 92) * s, (wide ? 66 : 94) * s, H * (wide ? .5 : .42) - 40 * s, '800', FH);
        var bw = wide ? W * .5 : W - 2 * pad - 30 * s, bh = wide ? 150 * s : 260 * s, by = wide ? H * .5 : H * .42;
        battery(pad, by, bw, bh, frac, TX);
        x.fillStyle = K; x.font = '800 ' + bh * .3 + 'px ' + FH; var bt = it.cap ? String(it.cap).replace('.', ',') + ' kWh' : it.model; x.font = '800 ' + fit(bt, '800 #px ' + FH, bw * frac > bh ? bw - bh * .5 : bw - bh * .5, bh * .3) + 'px ' + FH; x.fillText(bt, pad + bh * .22, by + bh * .62);
        x.fillStyle = SUB; x.font = '500 ' + 34 * s + 'px ' + FB; para(o.sub, pad, by + bh + 70 * s, wide ? W * .5 : W - 2 * pad, 34 * s, 44 * s, H - pad - 110 * s, '500');
        priceLine(wide ? W * .62 : pad, wide ? by + bh * .7 : by + bh + 230 * s, (wide ? 96 : 130) * s, TX);
        if (pim && !wide) { var ih = 260 * s, iw = ih * pim.width / pim.height; x.drawImage(pim, W - pad - iw, H - pad - ih - 90 * s, iw, ih); }
        foot(!LIGHT);
      } else if (o.look === 'night') {
        var gr = x.createLinearGradient(0, 0, 0, H); gr.addColorStop(0, '#FFCF4D'); gr.addColorStop(.38, '#E8892B'); gr.addColorStop(.6, PET); gr.addColorStop(1, '#03161B'); x.fillStyle = gr; x.fillRect(0, 0, W, H);
        var hz = H * (wide ? .45 : .48); x.fillStyle = AMB; x.beginPath(); x.arc(W * .7, hz, (wide ? 120 : 170) * s, Math.PI, 0); x.fill();
        x.fillStyle = BG || '#03161B'; x.fillRect(0, hz, W, H - hz);
        x.fillStyle = 'rgba(255,255,255,.7)'; for (var i = 0; i < 40; i++) { var sy = hz + 20 + ((i * 71) % 100) / 100 * (H - hz - 140 * s); x.fillRect((i * 263) % W, sy, 2 * s, 2 * s); }
        x.fillStyle = K; x.font = '800 ' + (wide ? 60 : 90) * s + 'px ' + FH; para(o.head, pad, pad + 70 * s, W * .75, (wide ? 60 : 90) * s, (wide ? 64 : 92) * s, H * (wide ? .45 : .48) - 90 * s, '800', FH);
        x.font = '700 ' + 30 * s + 'px ' + FB; x.fillText('16:00  zon  →  21:00  batterij', pad, hz - 30 * s);
        var bw2 = wide ? W * .36 : W * .55, bh2 = bw2 * .32, bx = pad, by2 = hz + (wide ? 40 : 70) * s;
        battery(bx, by2, bw2, bh2, frac, TX);
        var bt2 = it.cap ? String(it.cap).replace('.', ',') + ' kWh' : ''; x.fillStyle = K; x.font = '800 ' + fit(bt2, '800 #px ' + FH, bw2 - bh2 * .5, bh2 * .32) + 'px ' + FH; x.fillText(bt2, bx + bh2 * .25, by2 + bh2 * .62);
        x.fillStyle = TX; var nmW = wide ? W - bx - bw2 - 80 * s - pad : W - 2 * pad; x.font = '700 ' + fit(it.name, '700 #px ' + FB, nmW, 36 * s) + 'px ' + FB; x.fillText(it.name, wide ? bx + bw2 + 80 * s : pad, wide ? by2 + 40 * s : by2 + bh2 + 70 * s);
        x.font = '500 ' + 30 * s + 'px ' + FB; x.fillStyle = SUB; para(o.sub, wide ? bx + bw2 + 80 * s : pad, wide ? by2 + 86 * s : by2 + bh2 + 116 * s, wide ? W - bx - bw2 - 80 * s - pad : W - 2 * pad, 30 * s, 40 * s, wide ? by2 + 130 * s : by2 + bh2 + 160 * s, '500');
        priceLine(wide ? bx + bw2 + 80 * s : pad, wide ? by2 + 190 * s : by2 + bh2 + 240 * s, (wide ? 64 : 96) * s, LIGHT ? K : AMB);
        foot(!LIGHT);
      } else if (o.look === 'cat') {
        var CL = BG ? LIGHT : true, CT = CL ? K : M;
        x.fillStyle = BG || AMB; x.fillRect(0, 0, W, H);
        var ch = wide ? H * .7 : H * .4, cw = cat ? ch * cat.width / cat.height : 0;
        if (cat) x.drawImage(cat, W - cw - pad * .4, H - ch - pad * 1.6, cw, ch);
        x.fillStyle = CT; x.font = '800 ' + (wide ? 66 : 104) * s + 'px ' + FH; para(o.head, pad, pad + 90 * s, wide ? W * .55 : W - 2 * pad, (wide ? 66 : 104) * s, (wide ? 68 : 104) * s, H * (wide ? .5 : .42) - 40 * s, '800', FH);
        var bx3 = pad, by3 = wide ? H * .5 : H * .42, bw3 = wide ? W * .52 : W * .6;
        x.fillStyle = K; rr(bx3, by3, bw3, (wide ? 200 : 330) * s, 26 * s); x.fill();
        x.fillStyle = AMB; x.font = '700 ' + 26 * s + 'px ' + FB; x.fillText(it.brand.toUpperCase(), bx3 + 34 * s, by3 + 56 * s);
        x.fillStyle = M; x.font = '800 ' + 44 * s + 'px ' + FH; wrap(it.model, bx3 + 34 * s, by3 + 108 * s, bw3 - 68 * s, 48 * s);
        if (showP) { x.fillStyle = AMB; x.font = '800 ' + (wide ? 64 : 92) * s + 'px ' + FH; x.fillText(eur(it.price), bx3 + 34 * s, by3 + (wide ? 175 : 280) * s); }
        x.fillStyle = CT; x.font = '600 ' + 32 * s + 'px ' + FB; para(o.sub + (showP ? ' ' + (D.vat ? 'Incl. btw.' : '') : ''), pad, by3 + (wide ? 250 : 400) * s, wide ? W * .5 : W * .55, 32 * s, 42 * s, H - pad - 110 * s, '600');
        foot(!CL);
      } else {
        x.fillStyle = BG || K; x.fillRect(0, 0, W, H);
        var big = showP ? eur(it.price).replace(',-', '') : (it.cap ? String(it.cap).replace('.', ',') + 'kWh' : 'wattpack');
        var fs = fit(big, '800 #px ' + FH, W - 2 * pad, 420 * s); x.fillStyle = LIGHT ? K : AMB; x.font = '800 ' + fs + 'px ' + FH; x.fillText(big, pad - fs * .03, H * (wide ? .7 : .55));
        x.fillStyle = TX; x.font = '800 ' + (wide ? 54 : 80) * s + 'px ' + FH; para(o.head, pad, pad + 70 * s, W - 2 * pad, (wide ? 54 : 80) * s, (wide ? 58 : 84) * s, H * (wide ? .7 : .55) - fs * .78 - 20 * s, '800', FH);
        x.fillStyle = TX; x.font = '700 ' + 38 * s + 'px ' + FB; x.fillText(it.name, pad, H * (wide ? .7 : .55) + 80 * s);
        x.fillStyle = SUB; x.font = '500 ' + 30 * s + 'px ' + FB; para(o.sub + (showP && D.vat ? ' Incl. btw.' : ''), pad, H * (wide ? .7 : .55) + 130 * s, W - 2 * pad - (wide ? 0 : 320 * s), 30 * s, 40 * s, H - pad - 110 * s, '500');
        if (catR && !wide) { var r = 150 * s; x.save(); x.beginPath(); var cy = H - pad - r - 110 * s; x.arc(W - pad - r, cy, r, 0, 7); x.clip(); x.fillStyle = PET; x.fill(); x.drawImage(catR, W - pad - 2 * r, cy - r, 2 * r, 2 * r); x.restore(); }
        foot(!LIGHT);
      }
      warn();
    });
  }
  Promise.all([document.fonts.load('800 80px "Bricolage Grotesque"'), document.fonts.load('600 30px Figtree'), document.fonts.load('500 30px Figtree'), document.fonts.load('700 30px Figtree')]).then(function () { draw(); }, function () { draw(); });
  f.addEventListener('input', function () { draw(); }); f.addEventListener('change', function () { draw(); });
  var car = $('#pcar'); if (car) car.addEventListener('click', function () {
    var it = D.items.find(function (i) { return i.id === f.pid.value; }) || D.items[0], base = 'wattpack-' + (it ? it.id : 'poster'), out = [];
    car.disabled = true;
    var step = function (look, n) { return draw({ look: look }).then(function () { out.push([cv.toDataURL('image/png'), base + '-dia' + n + '.png']); }); };
    step('c1', 1).then(function () { return step(f.look.value === 'som' ? 'som' : 'thuis', 2); }).then(function () { return step('c3', 3); }).then(function () {
      out.forEach(function (d, k) { setTimeout(function () { var a = document.createElement('a'); a.href = d[0]; a.download = d[1]; document.body.appendChild(a); a.click(); a.remove(); }, k * 400); });
      car.disabled = false; draw();
    });
  });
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

/* promoties: live voorbeeld, kleurensets en telefoon/computer-weergave */
(function () {
  var f = document.getElementById('promoform'), pv = document.getElementById('promo-pv');
  if (!f || !pv) return;
  var t = null, n = 0;
  function refresh() {
    clearTimeout(t);
    t = setTimeout(function () {
      var d = new FormData(f), my = ++n;
      d.set('a', 'promo_preview'); d.delete('img'); d.delete('bgf'); d.delete('do');
      fetch(location.pathname + '?p=promoties', { method: 'POST', body: d, credentials: 'same-origin' })
        .then(function (r) { return r.ok ? r.text() : null; })
        .then(function (h) { if (h && my === n) pv.innerHTML = h; });
    }, 200);
  }
  f.addEventListener('input', refresh); f.addEventListener('change', refresh);
  Array.prototype.forEach.call(f.querySelectorAll('.th'), function (b) {
    b.addEventListener('click', function () { f.elements.bg.value = b.getAttribute('data-bg'); f.elements.accent.value = b.getAttribute('data-ac'); refresh(); });
  });
  /* computer: kaart op ware breedte van de site (1136 px) en verkleind; telefoon: 380 px breed */
  var mode = '';
  function fit() {
    if (mode) { pv.style.width = mode + 'px'; pv.style.zoom = ''; return; }
    var w = pv.parentNode.clientWidth - 32; pv.style.width = '1136px'; pv.style.zoom = Math.min(1, w / 1136);
  }
  Array.prototype.forEach.call(document.querySelectorAll('[data-pvw]'), function (b) {
    b.addEventListener('click', function () {
      mode = b.getAttribute('data-pvw'); fit();
      Array.prototype.forEach.call(document.querySelectorAll('[data-pvw]'), function (x) { x.classList.toggle('on', x === b); });
    });
  });
  window.addEventListener('resize', fit); fit();
  pv.addEventListener('click', function (e) { if (e.target.closest('a')) e.preventDefault(); });
})();
