<?php
/* Kop en voet van de winkel. */
function page_head(string $title, string $desc = '', string $bodyClass = '', array $alt = []): void {
    $s = settings(); $l = lang(); $path = $GLOBALS['WP_PATH'] ?? '';
    $other = $l === 'nl' ? 'en' : 'nl';
    $cc = cart_count();
    header('Content-Type: text/html; charset=utf-8');
    header('X-Content-Type-Options: nosniff'); header('Referrer-Policy: strict-origin-when-cross-origin');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data: https://www.mollie.com; style-src 'self' 'unsafe-inline'; script-src 'self'; form-action 'self' https://www.mollie.com; frame-ancestors 'none'; base-uri 'self'");
    ?><!DOCTYPE html>
<html lang="<?= $l ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?></title>
<?php if ($desc): ?><meta name="description" content="<?= h($desc) ?>"><?php endif; ?>
<?php if (!site_open() || $s['noindex']): ?><meta name="robots" content="noindex, nofollow"><?php endif; ?>
<link rel="canonical" href="<?= h(shop_url() . '/' . $l . '/' . $path) ?>">
<link rel="alternate" hreflang="nl" href="<?= h(shop_url() . '/nl/' . $path) ?>"><link rel="alternate" hreflang="en" href="<?= h(shop_url() . '/en/' . $path) ?>">
<link rel="icon" href="/assets/img/wattpack-favicon.svg" type="image/svg+xml">
<meta name="theme-color" content="#000000">
<meta property="og:title" content="<?= h($title) ?>"><meta property="og:image" content="<?= h(shop_url()) ?>/assets/img/og.png">
<link rel="preload" href="/assets/fonts/bricolage-grotesque-latin.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="/assets/fonts/fonts.css?v=<?= WP_VERSION ?>">
<link rel="stylesheet" href="/assets/css/shop.css?v=<?= filemtime(dirname(__DIR__) . '/assets/css/shop.css') ?>">
<link rel="stylesheet" href="/assets/css/promo.css?v=<?= filemtime(dirname(__DIR__) . '/assets/css/promo.css') ?>">
</head>
<body class="<?= h($bodyClass) ?>" data-lang="<?= $l ?>" data-csrf="<?= h(csrf()) ?>">
<a class="skip" href="#inhoud"><?= t('skip') ?></a>
<?php if (!live()): ?><div class="testbar" role="note"><?= site_open() ? t('soon_bar') : t('test_bar') ?></div><?php endif; ?>
<header class="top">
  <div class="wrap top-in">
    <a class="logo" href="<?= u() ?>" aria-label="wattpack home"><img src="/assets/img/wattpack-logo-op-zwart.svg" alt="wattpack" width="150" height="41"><span class="logo-cat" aria-hidden="true"></span></a>
    <nav class="nav" aria-label="<?= t('menu') ?>" id="nav">
      <a href="<?= u('shop') ?>"<?= str_starts_with($path, 'shop') || $path === 'pakketten' || str_starts_with($path, 'product') ? ' aria-current="page"' : '' ?>><?= t('nav_shop') ?></a>
      <a href="<?= u('calculator') ?>"<?= $path === 'calculator' ? ' aria-current="page"' : '' ?>><?= t('nav_calc') ?></a>
      <a href="<?= u('tips') ?>"<?= $path === 'tips' ? ' aria-current="page"' : '' ?>><?= t('nav_tips') ?></a>
      <a href="<?= u('acties') ?>"<?= $path === 'acties' ? ' aria-current="page"' : '' ?>><?= t('nav_actions') ?></a>
      <a href="<?= u('kennis') ?>"<?= str_starts_with($path, 'kennis') ? ' aria-current="page"' : '' ?>><?= t('nav_know') ?></a>
      <a href="<?= u('waarom-wattpack') ?>"<?= $path === 'waarom-wattpack' ? ' aria-current="page"' : '' ?>><?= t('nav_why') ?></a>
      <a class="lang" href="/<?= $other ?>/<?= h($path) ?>" hreflang="<?= $other ?>" lang="<?= $other ?>"><?= t('lang_switch') ?></a>
    </nav>
    <a class="cartbtn" href="<?= u('winkelmand') ?>" aria-label="<?= t('nav_cart') ?>">
      <svg width="34" height="20" viewBox="0 0 34 20" aria-hidden="true"><rect x="1" y="1" width="28" height="18" rx="4" fill="none" stroke="currentColor" stroke-width="2"/><rect x="30" y="6" width="3" height="8" rx="1" fill="currentColor"/><rect class="cf" x="4" y="4" width="<?= min(22, $cc * 6) ?>" height="12" rx="2" fill="#FFB800"/></svg>
      <span class="cc" data-cc><?= $cc ?></span>
    </a>
    <button class="menubtn" type="button" aria-expanded="false" aria-controls="nav"><span></span><span></span><span></span><b class="sr"><?= t('menu') ?></b></button>
  </div>
  <div class="trust"><div class="wrap"><?php if (wwk_member()): ?><a class="t-wwk" href="<?= h(wwk_url()) ?>" target="_blank" rel="noopener"><?= wwk_mark(16) ?> <?= t('wwk_cert') ?></a><?php endif; ?><span>✓ <?= t('trust_1') ?></span><span>✓ <?= t('trust_2') ?></span><span>✓ <?= t('trust_3') ?></span><span>✓ <?= t('trust_4') ?></span></div></div>
</header>
<main id="inhoud">
<?php
}

function page_foot(): void {
    $s = settings(); $l = lang();
    $kvk = $s['kvk'] ?: t('missing');
    ?>
</main>
<footer class="foot">
  <div class="wrap foot-grid">
    <div>
      <img src="/assets/img/wattpack-logo-op-zwart.svg" alt="wattpack" width="140" height="38">
      <p class="muted"><?= h(t('footer_about', 'Wattpack')) ?></p>
    </div>
    <nav aria-label="<?= t('f_shop') ?>"><b><?= t('f_shop') ?></b>
      <a href="<?= u('shop?type=stekker') ?>"><?= t('types_stekker') ?></a><a href="<?= u('shop?type=thuis') ?>"><?= t('types_thuis') ?></a><a href="<?= u('shop?type=accessoire') ?>"><?= t('types_accessoire') ?></a><a href="<?= u('calculator') ?>"><?= t('nav_calc') ?></a><a href="<?= u('acties') ?>"><?= t('nav_actions') ?></a><a href="<?= u('kennis') ?>"><?= t('nav_know') ?></a><a href="<?= u('waarom-wattpack') ?>"><?= t('nav_why') ?></a><a href="<?= u('over-ons') ?>"><?= t('nav_about') ?></a>
    </nav>
    <nav aria-label="<?= t('f_legal') ?>"><b><?= t('f_legal') ?></b>
      <a href="<?= u('bezorging') ?>"><?= t('pg_delivery') ?></a><a href="<?= u('herroeping') ?>"><?= t('pg_withdraw') ?></a><a href="<?= u('voorwaarden') ?>"><?= t('pg_terms') ?></a><a href="<?= u('privacy') ?>"><?= t('pg_privacy') ?></a><a href="<?= u('cookies') ?>"><?= t('pg_cookies') ?></a><a href="<?= u('klachten') ?>"><?= t('pg_complaints') ?></a><a class="foot-withdraw" href="<?= u('herroeping') ?>#retour"><?= t('withdraw_btn') ?></a>
    </nav>
    <div><b><?= t('f_contact') ?></b>
      <span>Wattpack</span>
      <?php if ($s['address']): ?><span><?= h($s['address']) ?>, <?= h($s['postcode_city']) ?></span><?php endif; ?>
      <a href="mailto:<?= h($s['email']) ?>"><?= h($s['email']) ?></a>
      <?php if ($s['phone']): ?><a href="tel:<?= h(preg_replace('/[^0-9+]/', '', $s['phone'])) ?>"><?= h($s['phone']) ?></a><?php endif; ?>
      <?php if (($wl = wa_link()) !== ''): ?><a href="<?= h($wl) ?>" target="_blank" rel="noopener"><?= t('wa_short') ?></a><?php endif; ?>
      <?php if (hours_txt() !== ''): ?><span><?= h(t('hours_lbl', hours_txt())) ?></span><?php endif; ?>
      <span><?= t('kvk') ?> <?= h($kvk) ?><?= $s['btw_nr'] ? ' · btw ' . h($s['btw_nr']) : '' ?></span>
      <?php foreach (['instagram' => 'Instagram', 'facebook' => 'Facebook'] as $sk => $sn): $su = trim((string)($s[$sk] ?? '')); if (preg_match('~^https://~i', $su)): ?><a href="<?= h($su) ?>" target="_blank" rel="noopener"><?= $sn ?></a><?php endif; endforeach; ?>
      <?= review_badge() ?>
    </div>
  </div>
  <?php if (wwk_member()): ?><div class="wrap"><div class="wwk-seal"><a class="wwk-seal-logo" href="<?= h(wwk_url()) ?>" target="_blank" rel="noopener" title="<?= t('wwk_seal_link') ?>" aria-label="<?= t('wwk_seal_link') ?>"><?= wwk_logo_html(170) ?></a><span class="wwk-seal-txt"><b><?= t('wwk_seal_h') ?></b><span><?= t('wwk_seal_p') ?></span></span></div></div><?php endif; ?>
  <div class="wrap foot-bottom">
    <span>© <?= date('Y') ?> Wattpack</span>
    <span class="pay">iDEAL · Bancontact · creditcard · via Mollie</span>
  </div>
</footer>
<div class="ckbar" id="ckbar" hidden><p><?= t('ck_bar') ?> <a href="<?= u('cookies') ?>"><?= t('ck_more') ?></a></p><button type="button" class="btn btn-amber btn-sm" data-ck-ok><?= t('ck_ok') ?></button></div>
<div class="toast" id="toast" role="status" aria-live="polite"></div>
<?php if (($wl = wa_link((string)($GLOBALS['wa_about'] ?? ''))) !== ''): ?><a class="wa-fab" href="<?= h($wl) ?>" target="_blank" rel="noopener" aria-label="<?= t('wa_label') ?>" title="<?= t('wa_label') ?><?= hours_txt() !== '' ? ' · ' . h(hours_txt()) : '' ?>"><svg viewBox="0 0 32 32" width="30" height="30" aria-hidden="true"><path fill="#fff" d="M16 3a13 13 0 0 0-11.2 19.6L3 29l6.6-1.7A13 13 0 1 0 16 3zm0 23.6c-2 0-4-.5-5.7-1.6l-.4-.2-3.9 1 1-3.8-.3-.4A10.6 10.6 0 1 1 16 26.6zm5.8-7.9c-.3-.2-1.9-.9-2.2-1s-.5-.2-.7.2-.8 1-1 1.2-.4.2-.7 0a8.7 8.7 0 0 1-4.3-3.8c-.3-.6.3-.5.9-1.7.1-.2 0-.4 0-.5l-1-2.4c-.3-.6-.5-.5-.7-.5h-.6a1.2 1.2 0 0 0-.9.4 3.7 3.7 0 0 0-1.1 2.7 6.4 6.4 0 0 0 1.3 3.4 14.7 14.7 0 0 0 5.6 5c2.1.9 2.9 1 4 .8a3.3 3.3 0 0 0 2.2-1.5 2.7 2.7 0 0 0 .2-1.5c-.1-.2-.3-.3-.6-.4z"/></svg></a><?php endif; ?>
<script src="/assets/js/shop.js?v=<?= filemtime(dirname(__DIR__) . '/assets/js/shop.js') ?>"></script>
</body>
</html>
<?php
}

/* Productkaart in lijsten. */
function product_card(array $p): string {
    $now = price_now($p); $ref = price_ref($p); $cap = (float)($p['cap_kwh'] ?? 0);
    ob_start(); ?>
<article class="pcard">
  <a class="pimg" href="<?= u('product/' . $p['id']) ?>"><?= product_img($p, 'pimg-i', 400) ?><?php $af = action_for($p['id']); if ($af && action_discount($af)): ?><span class="flag"><?= t('nav_actions') ?></span><?php elseif ($af || !empty($p['promoted'])): ?><span class="flag flag-promo"><?= t('pkg_promo') ?></span><?php endif; ?></a>
  <div class="pbody">
    <span class="pbrand"><?= h($p['brand']) ?> · <?= h(type_label($p['type'])) ?></span>
    <?php if ($p['type'] === 'uitbreiding' && !empty($p['expansion_for']) && ($bp = product($p['expansion_for']))): ?><span class="pfor"><?= t('exp_for', h(p_name($bp))) ?></span><?php endif; ?>
    <h3><a href="<?= u('product/' . $p['id']) ?>"><?= h($p['name']) ?></a></h3>
    <?php if (($po = p_preorder($p)) !== null): ?><span class="pfor ppre"><?= h($po) ?></span><?php endif; ?>
    <?php if ($cap > 0): ?>
    <div class="capbar" aria-label="<?= num($cap, 2) ?> kWh"><span style="--f:<?= min(100, round($cap / 10 * 100)) ?>%"></span><em><?= num($cap, 2) ?> kWh</em></div>
    <?php endif; ?>
    <?php if (is_pkg($p)): ?>
    <ul class="pkg-parts"><?php foreach (pkg_parts($p) as $pt): ?><li><?= $pt['qty'] > 1 ? $pt['qty'] . '× ' : '' ?><?= h(short_name($pt['p'])) ?></li><?php endforeach; ?></ul>
    <?php elseif (in_array($p['type'], ['stekker', 'thuis', 'uitbreiding'], true)):
      $pw = (int)($p['power_w'] ?? 0); $sw = (int)($p['socket_w'] ?? 0);
      $pwt = $pw <= 0 ? '–' : (!empty($p['plugin']) && $sw > 0 && $sw < $pw ? num($sw) . ' W ' . t('cs_sock') . ' · ' . t('cs_max', num($pw / 1000, 1)) : num($pw / 1000, 1) . ' kW');
      if ($p['type'] === 'uitbreiding') $pwt = '–';
      $mx = (float)($p['max_kwh'] ?? 0); $w = p_warranty($p);
      $rows = [
        [t('cs_cap'), $cap > 0 ? num($cap, 2) . ' kWh' : '–'],
        [t('cs_pw'), $pwt],
        [t('cs_exp'), $mx > $cap + 0.01 ? num($mx, 1) . ' kWh' : t('cs_no')],
        [t('cs_war'), $w !== '' ? $w : t('cs_unknown')],
        [t('cs_ppk'), $now !== null && $cap > 0 ? eur($now / $cap, false) : '–'],
      ];
      if (($fit = p_fit($p)) !== '') $rows[] = [t('cs_fit'), $fit];
      $nd = p_needs($p); $rows[] = [t('cs_need'), $nd ? implode(', ', $nd) : t('need_none')]; ?>
    <dl class="cspec"><?php foreach ($rows as [$k, $v]): ?><div><dt><?= h($k) ?></dt><dd><?= h($v) ?></dd></div><?php endforeach; ?></dl>
    <?php endif; ?>
    <?= p_badges($p) ?>
    <p class="pinst"><span class="<?= in_stock($p) ? 'instock' : 'nostock' ?>"><?= p_preorder($p) !== null ? 'Pre-order' : (in_stock($p) ? t('in_stock') : t('no_stock')) ?></span><?php if (!empty($p['installer'])): ?> · <?= t('needs_installer') ?><?php endif; ?></p>
    <div class="pbuy">
      <?php if ($now !== null): ?>
        <div class="price"><?php if ($ref): ?><s title="<?= t('from_price') ?>"><?= eur($ref) ?></s><?php endif; ?><b><?= eur($now) ?></b><?php if (is_pkg($p) && ($sv = pkg_saving($p))): ?><small class="pkg-save"><?= t('pkg_save', eur($sv)) ?></small><?php endif; ?></div>
        <form method="post" action="<?= u('winkelmand') ?>" class="addf" data-add><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="add" value="<?= h($p['id']) ?>"><button class="btn btn-amber btn-sm" type="submit"><?= t('add') ?></button></form>
      <?php else: ?>
        <div class="price"><span class="muted"><?= t('on_request') ?></span></div>
        <a class="btn btn-ghost btn-sm" href="<?= u('product/' . $p['id']) ?>"><?= t('view') ?></a>
      <?php endif; ?>
    </div>
  </div>
</article>
<?php return (string)ob_get_clean();
}

function newsletter_form(string $src = 'acties'): string {
    ob_start(); ?>
<form class="nlform" method="post" action="<?= u('nieuwsbrief') ?>">
  <input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="src" value="<?= h($src) ?>">
  <label class="sr" for="nlm-<?= h($src) ?>"><?= t('nl_mail') ?></label>
  <div class="nlrow"><input id="nlm-<?= h($src) ?>" type="email" name="email" required autocomplete="email" placeholder="<?= t('nl_mail') ?>"><button class="btn btn-amber" type="submit"><?= t('nl_btn') ?></button></div>
  <label class="chk"><input type="checkbox" name="ok" value="1" required> <span><?= t('nl_ok') ?></span></label>
  <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
</form>
<?php return (string)ob_get_clean();
}
