<?php
page_head(lang() === 'en' ? 'wattpack · plug-in and home batteries, honestly explained' : 'wattpack · stekkerbatterijen en thuisbatterijen, eerlijk uitgelegd',
    lang() === 'en' ? 'Plug-in and home batteries from Marstek, Zendure, Jackery, Anker SOLIX and more. Real prices, honest advice, delivered to your home.' : 'Stekkerbatterijen en thuisbatterijen van Marstek, Zendure, Jackery, Anker SOLIX en meer. Echte prijzen, eerlijk advies, bezorgd aan huis.', 'p-home');
$feat = array_filter(products(), fn($p) => !empty($p['featured']) && sellable($p));
if (count($feat) < 3) $feat = array_slice(array_filter(products(), fn($p) => $p['type'] === 'stekker' && sellable($p)), 0, 3);
$brands = array_values(array_unique(array_map(fn($p) => $p['brand'], array_filter(products(), fn($p) => !empty($p['visible']) && in_array($p['type'], ['stekker', 'thuis'], true)))));
sort($brands);
$tp = [];
foreach (['stekker', 'thuis'] as $ty) { $ps = array_filter(products(), fn($p) => $p['type'] === $ty && sellable($p) && !empty($p['visible'])); $pr = array_filter(array_map('price_now', $ps), fn($x) => $x !== null); $tp[$ty] = [count($ps), $pr ? min($pr) : null]; }
?>
<?= promo_block('top') ?>
<section class="hero hero-photo-bg">
  <div class="hero-bg" aria-hidden="true"><img src="/assets/img/hero-thuisbatterij.webp" srcset="/assets/img/hero-thuisbatterij-1200.webp 1200w, /assets/img/hero-thuisbatterij.webp 1920w" sizes="100vw" alt="" width="1920" height="1008" fetchpriority="high"></div>
  <div class="wrap hero-in">
    <div class="hero-txt">
      <span class="eyebrow"><?= t('hero_eyebrow') ?></span>
      <h1><?= t('hero_h') ?></h1>
      <p class="lead"><?= t('hero_p') ?></p>
      <div class="hchoice">
        <a class="hc" href="<?= u('shop?type=stekker') ?>"><svg class="pick-ic" viewBox="0 0 44 44" aria-hidden="true"><rect x="9" y="14" width="26" height="18" rx="5" fill="none" stroke="currentColor" stroke-width="3"/><path d="M16 14V6M28 14V6M22 32v8" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
          <b><?= t('hc_plug_h') ?></b><span><?= t('hc_plug_p') ?></span><em><?= t('hc_models', $tp['stekker'][0]) ?><?= $tp['stekker'][1] !== null ? ' · ' . t('hc_from', eur($tp['stekker'][1], false)) : '' ?> →</em></a>
        <a class="hc" href="<?= u('shop?type=thuis') ?>"><svg class="pick-ic" viewBox="0 0 44 44" aria-hidden="true"><path d="M7 21L22 8l15 13v15H7z" fill="none" stroke="currentColor" stroke-width="3" stroke-linejoin="round"/><path d="M24 20l-5 8h6l-3 7" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
          <b><?= t('hc_home_h') ?></b><span><?= t('hc_home_p') ?></span><em><?= t('hc_models', $tp['thuis'][0]) ?><?= $tp['thuis'][1] !== null ? ' · ' . t('hc_from', eur($tp['thuis'][1], false)) : '' ?> →</em></a>
      </div>
      <form class="qcalc" method="get" action="<?= u('calculator') ?>" data-qcalc>
        <b><?= t('qc_h') ?></b>
        <div class="qc-row">
          <label><span><?= t('qc_use') ?></span><input type="number" name="use" min="1000" max="12000" step="100" value="3500" inputmode="numeric"></label>
          <label><span><?= t('qc_panels') ?></span><input type="number" name="panels" min="0" max="80" value="10" inputmode="numeric"></label>
          <button class="btn btn-amber btn-sm" type="submit"><?= t('qc_go') ?> →</button>
        </div>
        <small class="muted" data-qc-out></small>
      </form>
      <?= review_badge() ?>
    </div>
    <?php if (false): ?>
    <div class="hero-art has-photo"><?= $hph ?><div class="chargebar" aria-hidden="true"><i></i><b>16:00</b><b>21:00</b></div></div>
    <?php else: ?>
    <div class="hero-art" aria-hidden="true">
      <div class="daycycle"><span class="sun"></span><span class="moon"></span></div>
      <img src="/assets/img/kat-op-logo.webp" alt="" width="520" height="520">
      <div class="chargebar"><i></i><b>16:00</b><b>21:00</b></div>
    </div>
    <?php endif; ?>
  </div>
</section>
<?= promo_block('hero') ?>

<section class="band pick">
  <div class="wrap">
    <h2 class="h2"><?= t('pick_h') ?></h2>
    <div class="pick-grid">
      <div class="pick-c pick-budget">
        <b><?= t('pick_kw') ?></b><span><?= t('pick_kw_p') ?></span>
        <div class="chips"><?php for ($k = 0; $k <= 4; $k++): ?><a href="<?= u('shop?kw=' . $k) ?>"><?= t('kw2_' . $k) ?></a><?php endfor; ?></div>
      </div>
      <div class="pick-c pick-brand">
        <b><?= t('pick_brand') ?></b>
        <div class="chips"><?php foreach ($brands as $b): ?><a href="<?= u('shop?brand[]=' . urlencode($b)) ?>"><?= h($b) ?></a><?php endforeach; ?></div>
      </div>
    </div>
  </div>
</section>

<?= promo_block('feat') ?>
<section class="band light">
  <div class="wrap">
    <div class="sec-head"><h2 class="h2"><?= t('feat_h') ?></h2><p class="muted"><?= t('feat_p') ?></p></div>
    <div class="grid3"><?php foreach (array_slice($feat, 0, 3) as $p) echo product_card($p); ?></div>
  </div>
</section>

<?php if (site_photo('woonkamer')): ?>
<section class="band photos">
  <div class="wrap">
    <h2 class="h2"><?= t('ph_h') ?></h2>
    <div class="ph-grid">
      <?= site_photo('dak', '', t('ph_1')) ?>
      <?= site_photo('installateur', '', t('ph_2')) ?>
      <?= site_photo('woonkamer', '', t('ph_3')) ?>
    </div>
    <p class="why-strip"><b><?= t('why_strip') ?></b> <a href="<?= u('waarom-wattpack') ?>"><?= t('why_more') ?> →</a></p>
  </div>
</section>
<?php endif; ?>

<?= promo_block('how') ?>
<section class="band how">
  <div class="wrap">
    <h2 class="h2"><?= t('how_h') ?></h2>
    <ol class="steps4">
      <li><span class="cell c1"></span><b><?= t('how_1h') ?></b><p><?= t('how_1p') ?></p></li>
      <li><span class="cell c2"></span><b><?= t('how_2h') ?></b><p><?= t('how_2p') ?></p></li>
      <li><span class="cell c3"></span><b><?= t('how_3h') ?></b><p><?= t('how_3p') ?></p></li>
      <li><span class="cell c4"></span><b><?= t('how_4h') ?></b><p><?= t('how_4p') ?></p></li>
    </ol>
  </div>
</section>

<?= promo_block('sald') ?>
<section class="band petrol sald">
  <div class="wrap sald-in">
    <div class="sald-date"><b>1</b><span>jan<br>2027</span></div>
    <div><h2 class="h2"><?= t('sald_h') ?></h2><p><?= t('sald_p') ?></p></div>
    <a class="btn btn-amber" href="<?= u('calculator') ?>"><?= t('sald_cta') ?> →</a>
  </div>
  <div class="wrap"><?= volt_tip('sald', 'on-dark') ?></div>
</section>

<section class="band cat">
  <div class="wrap cat-in">
    <img src="/assets/img/kat-rond.webp" alt="<?= t('mascot_alt') ?>" width="320" height="320" loading="lazy">
    <div><h2 class="h2"><?= t('cat_h') ?></h2><p class="lead"><?= t('cat_p') ?></p><a class="btn btn-dark" href="<?= u('tips') ?>"><?= t('nav_tips') ?> →</a></div>
  </div>
</section>

<section class="band faq-band edu">
  <div class="wrap narrow">
    <h2 class="h2"><?= t('faq_h') ?></h2>
    <?php foreach (['p1', 'w800', 'war'] as $k): ?><details class="faq"><summary><?= t('faq_q_' . $k) ?></summary><p><?= t('faq_a_' . $k) ?></p></details><?php endforeach; ?>
    <?= volt_tip('800') ?>
  </div>
</section>
<?= promo_block('end') ?>
<section class="band light nl-band">
  <div class="wrap narrow"><h2 class="h2"><?= t('nl_h') ?></h2><p><?= t('nl_p') ?></p><?= newsletter_form('home') ?></div>
</section>
<?php page_foot();
