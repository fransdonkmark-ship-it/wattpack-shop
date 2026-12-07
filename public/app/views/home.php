<?php
page_head(lang() === 'en' ? 'wattpack · plug-in and home batteries, honestly explained' : 'wattpack · stekkerbatterijen en thuisbatterijen, eerlijk uitgelegd',
    lang() === 'en' ? 'Plug-in and home batteries from Marstek, Zendure, Jackery, Anker SOLIX and more. Real prices, honest advice, delivered to your home.' : 'Stekkerbatterijen en thuisbatterijen van Marstek, Zendure, Jackery, Anker SOLIX en meer. Echte prijzen, eerlijk advies, bezorgd aan huis.', 'p-home');
$feat = array_filter(products(), fn($p) => !empty($p['featured']) && sellable($p));
if (count($feat) < 3) $feat = array_slice(array_filter(products(), fn($p) => $p['type'] === 'stekker' && sellable($p)), 0, 3);
$brands = array_values(array_unique(array_map(fn($p) => $p['brand'], array_filter(products(), fn($p) => !empty($p['visible']) && in_array($p['type'], ['stekker', 'thuis'], true)))));
sort($brands);
?>
<section class="hero">
  <div class="wrap hero-in">
    <div class="hero-txt">
      <span class="eyebrow"><?= t('hero_eyebrow') ?></span>
      <h1><?= t('hero_h') ?></h1>
      <p class="lead"><?= t('hero_p') ?></p>
      <div class="btns"><a class="btn btn-amber" href="<?= u('shop?type=stekker') ?>"><?= t('hero_cta') ?> →</a></div>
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
    <div class="hero-art" aria-hidden="true">
      <div class="daycycle"><span class="sun"></span><span class="moon"></span></div>
      <img src="/assets/img/kat-op-logo.webp" alt="" width="520" height="520">
      <div class="chargebar"><i></i><b>16:00</b><b>21:00</b></div>
    </div>
  </div>
</section>

<section class="band pick">
  <div class="wrap">
    <h2 class="h2"><?= t('pick_h') ?></h2>
    <div class="pick-grid">
      <a class="pick-c" href="<?= u('shop?type=stekker') ?>"><svg class="pick-ic" viewBox="0 0 44 44" aria-hidden="true"><rect x="9" y="14" width="26" height="18" rx="5" fill="none" stroke="currentColor" stroke-width="3"/><path d="M16 14V6M28 14V6M22 32v8" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg><b><?= t('pick_plug') ?></b><span><?= t('pick_plug_p') ?></span></a>
      <a class="pick-c" href="<?= u('shop?type=thuis') ?>"><svg class="pick-ic" viewBox="0 0 44 44" aria-hidden="true"><path d="M7 21L22 8l15 13v15H7z" fill="none" stroke="currentColor" stroke-width="3" stroke-linejoin="round"/><path d="M24 20l-5 8h6l-3 7" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg><b><?= t('pick_home') ?></b><span><?= t('pick_home_p') ?></span></a>
      <div class="pick-c pick-budget">
        <b><?= t('pick_budget') ?></b><span><?= t('pick_budget_p') ?></span>
        <div class="chips"><a href="<?= u('shop?type=stekker&pr=0') ?>"><?= t('pr_0') ?></a><a href="<?= u('shop?type=stekker&pr=1') ?>"><?= t('pr_1') ?></a><a href="<?= u('shop?type=stekker&pr=2') ?>"><?= t('pr_2') ?></a></div>
      </div>
      <div class="pick-c pick-brand">
        <b><?= t('pick_brand') ?></b>
        <div class="chips"><?php foreach ($brands as $b): ?><a href="<?= u('shop?brand[]=' . urlencode($b)) ?>"><?= h($b) ?></a><?php endforeach; ?></div>
      </div>
    </div>
  </div>
</section>

<section class="band light">
  <div class="wrap">
    <div class="sec-head"><h2 class="h2"><?= t('feat_h') ?></h2><p class="muted"><?= t('feat_p') ?></p></div>
    <div class="grid3"><?php foreach (array_slice($feat, 0, 3) as $p) echo product_card($p); ?></div>
  </div>
</section>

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

<section class="band faq-band">
  <div class="wrap narrow">
    <h2 class="h2"><?= t('faq_h') ?></h2>
    <?php foreach (['p1', 'w800', 'war'] as $k): ?><details class="faq"><summary><?= t('faq_q_' . $k) ?></summary><p><?= t('faq_a_' . $k) ?></p></details><?php endforeach; ?>
    <?= volt_tip('800') ?>
  </div>
</section>
<section class="band light nl-band">
  <div class="wrap narrow"><h2 class="h2"><?= t('nl_h') ?></h2><p><?= t('nl_p') ?></p><?= newsletter_form('home') ?></div>
</section>
<?php page_foot();
