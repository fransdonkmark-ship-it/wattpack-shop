/* wattpack winkel – klein en zonder bibliotheken. */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var body = document.body, csrf = body.getAttribute('data-csrf'), lang = body.getAttribute('data-lang') || 'nl';
  document.documentElement.classList.add('js');

  /* menu */
  var mb = $('.menubtn');
  if (mb) mb.addEventListener('click', function () {
    var open = mb.getAttribute('aria-expanded') !== 'true';
    mb.setAttribute('aria-expanded', open); body.classList.toggle('menu-open', open);
  });

  /* toast */
  var toastT;
  function toast(msg) {
    var t = $('#toast'); if (!t) return;
    t.textContent = msg; t.classList.add('on'); clearTimeout(toastT);
    toastT = setTimeout(function () { t.classList.remove('on'); }, 2600);
  }
  function setCount(n) {
    $$('[data-cc]').forEach(function (e) { e.textContent = n; });
    var f = $('.cartbtn .cf'); if (f) f.setAttribute('width', Math.min(22, n * 6));
    var b = $('.cartbtn'); if (b) { b.classList.remove('bump'); void b.offsetWidth; b.classList.add('bump'); }
  }

  /* in winkelmand zonder herladen */
  function addForm(form) {
    var fd = new FormData(form);
    return fetch(form.action, { method: 'POST', body: fd, headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
      .then(function (r) { if (!r.ok) throw r; return r.json(); })
      .then(function (j) { setCount(j.count); toast(j.msg); });
  }
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (f.hasAttribute('data-add')) {
      e.preventDefault();
      var btn = $('button', f); if (btn) btn.disabled = true;
      addForm(f).catch(function () { f.submit(); }).then(function () { if (btn) btn.disabled = false; });
    }
  });

  /* filters direct toepassen */
  $$('form[data-autosubmit]').forEach(function (f) {
    var tm;
    f.addEventListener('change', function () { f.submit(); });
    var q = $('input[type=search]', f);
    if (q) q.addEventListener('input', function () { clearTimeout(tm); tm = setTimeout(function () { f.submit(); }, 700); });
  });
  $$('[data-qtysubmit]').forEach(function (i) { i.addEventListener('change', function () { i.form.submit(); }); });

  /* galerij */
  var gm = $('[data-gmain]');
  $$('[data-gsrc]').forEach(function (b) {
    b.addEventListener('click', function () {
      gm.src = b.getAttribute('data-gsrc');
      $$('[data-gsrc]').forEach(function (x) { x.removeAttribute('aria-current'); }); b.setAttribute('aria-current', 'true');
    });
  });

  /* afrekenen: verdieping alleen tonen als niet begane grond */
  var up = $('[data-upstairs]');
  if (up) {
    var sync = function () { var g = $('input[name=ground]:checked'); up.hidden = !g || g.value === '1'; };
    $$('input[name=ground]').forEach(function (r) { r.addEventListener('change', sync); }); sync();
  }
  /* bezorgen of afhalen */
  var ful = $$('input[name=fulfil]');
  if (ful.length) {
    var so = $('[data-shiponly]'), pn = $('[data-pickup-note]'), sc = $('[data-shipcost]'), sc0 = sc ? sc.textContent : '';
    var fsync = function () { var pk = ($('input[name=fulfil]:checked') || {}).value === 'pickup'; if (so) so.hidden = pk; if (pn) pn.hidden = !pk; if (sc) sc.textContent = pk ? ($('input[name=fulfil][value=pickup]').nextElementSibling.textContent) : sc0; };
    ful.forEach(function (r) { r.addEventListener('change', fsync); }); fsync();
  }

  /* advertentiecampagne: bewaart 30 dagen alleen de campagnenaam (bijv. "google · advertentie") in deze browser,
     zodat de winkel kan tellen welke campagne bestellingen oplevert. Geen bezoekersgegevens, niets naar derden. */
  try {
    var qs = new URLSearchParams(location.search), clean = function (x) { return String(x || '').toLowerCase().replace(/[^a-z0-9\-_.]/g, ''); };
    var cc = clean(qs.get('utm_campaign')), cs = clean(qs.get('utm_source')), lab = '';
    if (cc) lab = (cs ? cs + ' · ' : '') + cc; else if (qs.get('gclid') || qs.get('gbraid') || qs.get('wbraid')) lab = 'google · advertentie';
    if (lab) localStorage.setItem('wp_camp', JSON.stringify({ c: lab.slice(0, 80), t: Date.now() }));
    var cf = $('form.coform'), cv = JSON.parse(localStorage.getItem('wp_camp') || 'null');
    if (cv && Date.now() - cv.t > 30 * 864e5) { localStorage.removeItem('wp_camp'); cv = null; }
    if (cf && cv) { var hi = document.createElement('input'); hi.type = 'hidden'; hi.name = 'camp'; hi.value = cv.c; cf.appendChild(hi); }
  } catch (e) {}

  /* cookiemelding: alleen informatief, er zijn geen tracking-cookies */
  var ck = $('#ckbar');
  try {
    if (ck && !localStorage.getItem('wp_cookie_ok')) ck.hidden = false;
    var okb = $('[data-ck-ok]');
    if (okb) okb.addEventListener('click', function () { localStorage.setItem('wp_cookie_ok', String(Date.now())); ck.hidden = true; });
  } catch (e) { if (ck) ck.hidden = true; }

  /* tips: elke geopende tip laadt een cel */
  var tips = $$('[data-tip]');
  if (tips.length) {
    var seen = {};
    var upd = function () {
      var n = Object.keys(seen).length, pct = Math.round(n / tips.length * 100);
      $$('[data-cell]').forEach(function (c, i) { c.classList.toggle('on', i < n); });
      var p = $('[data-tippct]'); if (p) p.textContent = pct;
      var full = $('[data-tipfull]'); if (full) full.hidden = n < tips.length;
    };
    tips.forEach(function (d) { d.addEventListener('toggle', function () { if (d.open) { seen[d.getAttribute('data-tip')] = 1; upd(); } }); });
    var tr = $('[data-tips-reset]');
    if (tr) tr.addEventListener('click', function () { tips.forEach(function (d) { d.open = false; }); seen = {}; upd(); tips[0].scrollIntoView({ behavior: 'smooth', block: 'center' }); });
  }

  /* fabel-quiz */
  var quiz = $('[data-quiz]');
  if (quiz) {
    var score = 0, done = 0, total = +quiz.getAttribute('data-total'), fmt = quiz.getAttribute('data-fmt');
    $$('.qcard', quiz).forEach(function (c) {
      $$('[data-pick]', c).forEach(function (b) {
        b.addEventListener('click', function () {
          if (c.classList.contains('done')) return;
          var right = b.getAttribute('data-pick') === c.getAttribute('data-answer');
          c.classList.add('done', right ? 'right' : 'wrong'); b.classList.add('picked');
          $('.qres', c).hidden = false; $(right ? '[data-right]' : '[data-wrong]', c).hidden = false;
          done++; if (right) score++;
          var s = $('[data-qscore]'); s.hidden = false; s.textContent = fmt.replace('%d', score).replace('%d', done);
        });
      });
    });
    var qr = $('[data-quiz-reset]');
    if (qr) qr.addEventListener('click', function () {
      score = 0; done = 0; $('[data-qscore]').hidden = true;
      $$('.qcard', quiz).forEach(function (c) {
        c.classList.toggle('done', false); c.classList.toggle('right', false); c.classList.toggle('wrong', false);
        $$('.picked', c).forEach(function (b) { b.classList.toggle('picked', false); });
        $('.qres', c).hidden = true; $('[data-right]', c).hidden = true; $('[data-wrong]', c).hidden = true;
      });
    });
  }

  /* rekenhulp (overgenomen uit de PowerScan en omgebouwd naar alle merken in de winkel) */
  var cf = $('#calc');
  if (cf) {
    var T = JSON.parse($('#calcT').textContent), items = [];
    var nf = function (x, d) { return Number(x).toLocaleString(lang === 'en' ? 'en-GB' : 'nl-NL', { minimumFractionDigits: d || 0, maximumFractionDigits: d || 0 }); };
    var eur = function (x) { return '€' + (lang === 'en' ? '' : ' ') + nf(Math.round(x)) + (lang === 'en' ? '' : ',-'); };
    var val = function (n) { var e = cf.elements[n]; if (!e) return null; if (e.length && !e.tagName) { for (var i = 0; i < e.length; i++) if (e[i].checked) return e[i].value; return null; } return e.type === 'checkbox' ? e.checked : e.value; };
    var esc = function (s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };

    function advise() {
      var use = +val('use'), kwp = (+val('panels') || 0) * (+val('wp') || 0) / 1000;
      var hp = val('hp'), ev = val('ev'), ctr = val('ctr'), goal = val('goal'), home = val('home'), ph = val('ph');
      var future = use + (hp === 'hyb' ? 600 : hp === 'full' ? 1500 : 0) + (ev ? 1500 : 0);
      var U = future / 1000 * 1.25, Sv = kwp * 1.25, dyn = ctr !== 'var';
      var need = kwp > 0 ? (dyn ? Math.max(U, Sv) : Math.min(U, Sv) * 1.1) : (dyn ? U : 0);
      if (goal === 'backup') need *= 1.15; if (goal === 'indep') need *= 1.25; if (goal === 'save') need *= 0.95;
      var small = need < 2.5;
      need = Math.max(small ? 2 : 4, Math.round(need * 2) / 2);
      if (need > 20) need = 20;
      var txt;
      if (small) txt = T.small; else if (home !== 'own') txt = T.rent; else if (need > 10 || ph === '3' && need > 8) txt = T.big; else if (need > 7) txt = T.home; else txt = T.plug;
      /* besparing: eigen zonnestroom verschuiven + bij dynamisch handel tussen goedkope en dure uren */
      var eff = 0.88;
      var solarShift = function (cap) { var daily = Math.min(cap * 0.9, Sv / 1.25 * 2.6, U / 1.25 * 1.6); return 250 * daily * eff * (0.27 - 0.05); };
      var arb = function (cap) { return dyn ? 300 * cap * 0.8 * eff * 0.09 * (kwp > 0 ? 0.6 : 1) : 0; };
      return { use: use, future: future, kwp: kwp, need: need, txt: txt, save: function (cap) { return kwp > 0 || dyn ? solarShift(kwp > 0 ? cap : 0) + arb(cap) : 0; } };
    }

    function render() {
      var a = advise(), plugOnly = val('plug') || a.need <= 0, budget = +val('budget');
      $('[data-out=use]').textContent = nf(a.use);
      $('[data-out=budget]').textContent = budget >= 10000 ? T.nobudget : eur(budget);
      $('#advKwh').textContent = nf(a.need, a.need % 1 ? 1 : 0) + ' kWh';
      $('#advFill').style.width = Math.min(100, a.need / 15 * 100) + '%';
      $('#advText').textContent = a.txt.replace('%s', nf(a.need, a.need % 1 ? 1 : 0));
      $('#advFacts').innerHTML = '<li><b>' + nf(a.kwp, 1) + '</b> ' + T.kwp + '</li><li><b>' + nf(a.future) + '</b> ' + T.future + '</li>';
      var home = val('home');
      var res = [];
      items.forEach(function (p) {
        if ((plugOnly || home !== 'own') && !p.plugin) return;
        var n = 0, cap = p.cap, price = p.price;
        if (p.exp && cap < a.need * 0.85) {
          while (cap + p.exp.cap <= Math.max(a.need * 1.15, cap + 0.1) && cap + p.exp.cap <= p.max + 0.01 && n < 5) { n++; cap += p.exp.cap; price += p.exp.price; }
        }
        if (budget < 10000 && price > budget) return;
        var fit = Math.abs(cap - a.need) / a.need, s = a.save(cap);
        res.push({ p: p, n: n, cap: cap, price: price, fit: fit, save: s, score: fit + (price / cap) / 1000 });
      });
      res.sort(function (x, y) { return x.score - y.score; });
      var box = $('#matches');
      if (!res.length) { box.innerHTML = '<p class="muted">' + esc(T.none) + '</p>'; return; }
      /* top 3: beste match, plus twee alternatieven die echt iets anders bieden */
      var top = [res[0]], pick = function (fn, lab) { if (top.length >= 3) return; var c = res.filter(function (r) { return top.indexOf(r) < 0; }).sort(fn)[0]; if (c) { c.lab = lab; top.push(c); } };
      res[0].lab = T.d_best;
      if (!res[0].p.plugin) pick(function (x, y) { return (x.p.plugin ? 0 : 1) - (y.p.plugin ? 0 : 1) || x.score - y.score; }, T.d_plug);
      pick(function (x, y) { return x.price / x.cap - y.price / y.cap; }, T.d_ppk);
      pick(function (x, y) { return x.price - y.price; }, T.d_cheap);
      pick(function (x, y) { return (y.p.backup ? 1 : 0) - (x.p.backup ? 1 : 0) || x.score - y.score; }, T.d_backup);
      pick(function (x, y) { return x.score - y.score; }, T.d_alt);
      top.forEach(function (r, i) { if (i && r.lab === T.d_plug && !r.p.plugin) r.lab = T.d_alt; if (i && r.lab === T.d_backup && !r.p.backup) r.lab = T.d_alt; });
      var b0 = top[0], INST = 1150;
      box.innerHTML = top.map(function (r, i) {
        var inv = r.price + (r.p.inst ? INST : 0), pb = r.save > 20 ? inv / r.save : 0;
        var add = '<input type="hidden" name="add_many[' + esc(r.p.id) + ']" value="1">' + (r.n ? '<input type="hidden" name="add_many[' + esc(r.p.exp.id) + ']" value="' + r.n + '">' : '');
        var diff = '';
        if (i) {
          var dk = r.cap - b0.cap, de = r.price - b0.price;
          diff = '<p class="m-diff">' + esc(T.d_vs) + ' ' + esc(Math.abs(dk) < 0.05 ? T.d_same_kwh : (dk > 0 ? T.d_more_kwh : T.d_less_kwh).replace('%s', nf(Math.abs(dk), 1))) +
            (Math.abs(de) >= 1 ? ', ' + esc((de > 0 ? T.d_more_eur : T.d_less_eur).replace('%s', eur(Math.abs(de)))) : '') +
            (r.p.plugin !== b0.p.plugin ? ', ' + esc(r.p.plugin ? T.plugtag : T.inst).toLowerCase() : '') + '</p>';
        }
        return '<article class="match' + (i === 0 ? ' best' : '') + '">' +
          '<span class="m-lab">' + (i + 1) + ' · ' + esc(r.lab) + '</span>' +
          '<div class="m-cap"><div class="capbar"><span style="--f:' + Math.min(100, r.cap / 15 * 100) + '%"></span><em>' + nf(r.cap, 1) + ' kWh</em></div></div>' +
          '<div class="m-main"><a href="' + esc(r.p.url) + '"><b>' + esc(r.p.name) + '</b></a>' + (r.n ? ' <small>' + esc(T.with_exp.replace('%d', r.n)) + '</small>' : '') +
          '<div class="m-tags"><span>' + (r.p.plugin ? esc(T.plugtag) : esc(T.inst)) + '</span>' + (r.p.pw ? '<span>' + nf(r.p.pw / 1000, 1) + ' kW</span>' : '') + '<span>' + eur(r.price / r.cap) + ' ' + esc(T.ppk) + '</span></div>' + diff + '</div>' +
          '<dl class="m-num"><div><dt>' + esc(T.inv) + '</dt><dd><b>' + eur(r.price) + '</b>' + (r.p.inst ? '<small>' + esc(T.inv_inst) + '</small>' : '') + '</dd></div>' +
          (r.save > 20 ? '<div><dt>' + esc(T.save) + '*</dt><dd>≈ ' + eur(r.save) + '</dd></div><div><dt>' + esc(T.pb) + '*</dt><dd>≈ ' + nf(pb, 0) + ' ' + esc(T.years) + '</dd></div>' : '<div><dd><small>' + esc(T.nosave) + '</small></dd></div>') + '</dl>' +
          '<form method="post" action="' + esc(T.cart) + '" data-add><input type="hidden" name="csrf" value="' + esc(T.csrf) + '">' + add + '<button class="btn btn-amber btn-sm" type="submit">' + esc(T.add) + '</button></form>' +
          '</article>';
      }).join('');
    }
    cf.addEventListener('input', render); cf.addEventListener('change', render);
    fetch(cf.getAttribute('data-api'), { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) { items = j; render(); })
      .catch(function () { $('#matches').innerHTML = '<p class="muted">–</p>'; });
    render();
  }

  /* merkband over de volle breedte, ook als hij in een smallere kolom staat */
  function bleed() {
    var w = document.documentElement.clientWidth;
    $$('[data-fullbleed]').forEach(function (m) {
      m.style.marginLeft = '0px'; m.style.width = '';
      var r = m.getBoundingClientRect(); m.style.marginLeft = (-r.left) + 'px'; m.style.width = w + 'px';
    });
  }
  if ($('[data-fullbleed]')) { bleed(); window.addEventListener('resize', bleed); }

  /* stapelanimatie */
  var sv = $('[data-stack]');
  if (sv) {
    var C = JSON.parse(sv.getAttribute('data-stack')), sf = $('[data-stackform]'), mods = $$('.stk-mod', sv), cur = -1;
    var fmt = function (x, d) { return x.toLocaleString(C.lang === 'en' ? 'en-GB' : 'nl-NL', { minimumFractionDigits: 0, maximumFractionDigits: d }); };
    var eur = function (x) { return C.lang === 'en' ? '€' + fmt(x, 2) : '€ ' + fmt(x, 2) + (Math.round(x) === x ? ',-' : ''); };
    var set = function (n) {
      mods.forEach(function (m) {
        var i = +m.getAttribute('data-i'), on = i <= n;
        if (on && m.hidden) { m.hidden = false; if (cur >= 0) { m.classList.toggle('drop', false); void m.offsetWidth; m.classList.add('drop'); } }
        else if (!on) { m.hidden = true; m.classList.toggle('drop', false); }
      });
      cur = n;
      var cap = C.bc + n * C.mc, pr = null;
      if (C.mode === 'unit') { if (C.bp != null && (n === 0 || C.mp != null)) pr = C.bp + n * (C.mp || 0); }
      else if (C.mp != null) pr = n * C.mp + (C.bp || 0);
      $('[data-o=cap]').textContent = fmt(cap, 2) + ' kWh';
      $('[data-o=price]').textContent = pr == null ? (C.lang === 'en' ? 'on request' : 'op aanvraag') : eur(pr);
      var nIn = sf && $('[data-n]', sf);
      if (nIn) { nIn.value = n; nIn.disabled = n === 0; }
    };
    $$('input[name=stk]').forEach(function (r) { r.addEventListener('change', function () { set(+r.value); }); });
    var chk = $('input[name=stk]:checked'); set(chk ? +chk.value : C.min);
  }

  /* uitleg bij de kenmerk-labels */
  var pop = null, popBtn = null;
  var closePop = function () { if (pop) { pop.remove(); pop = null; } if (popBtn) { popBtn.setAttribute('aria-expanded', 'false'); popBtn = null; } };
  document.addEventListener('click', function (e) {
    var b = e.target.closest ? e.target.closest('[data-info]') : null;
    if (!b) { if (pop && !pop.contains(e.target)) closePop(); return; }
    e.preventDefault();
    if (popBtn === b) { closePop(); return; }
    closePop();
    pop = document.createElement('div'); pop.className = 'bdpop'; pop.setAttribute('role', 'note');
    pop.innerHTML = '<b></b><p></p>'; pop.firstChild.textContent = b.textContent; pop.lastChild.textContent = b.getAttribute('data-info');
    document.body.appendChild(pop);
    var r = b.getBoundingClientRect(), w = Math.min(300, document.documentElement.clientWidth - 24);
    pop.style.width = w + 'px';
    pop.style.left = Math.max(12, Math.min(r.left + window.scrollX, window.scrollX + document.documentElement.clientWidth - w - 12)) + 'px';
    pop.style.top = (r.bottom + window.scrollY + 8) + 'px';
    b.setAttribute('aria-expanded', 'true'); popBtn = b;
  });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closePop(); });

  /* rekenhulp-snelstart op de homepage */
  var qc = $('[data-qcalc]');
  if (qc) {
    var qo = $('[data-qc-out]', qc), qf = function () {
      var u = +qc.use.value || 0, n = +qc.panels.value || 0, y = Math.round(n * 410 * 0.85 / 10) * 10;
      var nf = function (x) { return x.toLocaleString(lang === 'en' ? 'en-GB' : 'nl-NL'); };
      qo.textContent = n > 0 ? (lang === 'en' ? 'Your panels produce roughly ' + nf(y) + ' kWh a year; you use ' + nf(u) + ' kWh.' : 'Je panelen wekken ongeveer ' + nf(y) + ' kWh per jaar op; je gebruikt ' + nf(u) + ' kWh.') : '';
    };
    qc.addEventListener('input', qf); qf();
  }
})();
