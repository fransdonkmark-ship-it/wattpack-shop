<?php
page_head(t('calc_h') . ' · wattpack', t('calc_p'), 'p-calc');
$r = fn($name, $opts, $def) => implode('', array_map(fn($v, $l) => '<label class="pill"><input type="radio" name="' . $name . '" value="' . h($v) . '"' . ($v === $def ? ' checked' : '') . '><span>' . h($l) . '</span></label>', array_keys($opts), $opts));
?>
<section class="band edu-head calc-head">
  <div class="wrap calc-head-in">
    <div><span class="eyebrow">PowerScan</span><h1><?= t('calc_h') ?></h1><p class="lead"><?= t('calc_p') ?></p></div>
    <img src="/assets/img/kat-rond.webp" alt="<?= t('mascot_alt') ?>" width="180" height="180">
  </div>
</section>
<section class="band light calc">
  <div class="wrap calc-grid">
    <form class="calc-form" id="calc" data-api="<?= h(u('api/calc')) ?>" data-lang="<?= lang() ?>" novalidate>
      <h2 class="h3"><?= t('calc_s1') ?></h2>
      <fieldset><legend><?= t('c_home') ?></legend><div class="pills"><?= $r('home', ['own' => t('c_own'), 'rent' => t('c_rent'), 'apt' => t('c_apt')], 'own') ?></div></fieldset>
      <label class="fld"><span><?= t('c_use') ?> <output data-out="use">3.500</output> kWh</span>
        <input type="range" name="use" min="1000" max="12000" step="100" value="<?= max(1000, min(12000, (int)($_GET['use'] ?? 3500))) ?>"><small class="muted"><?= t('c_use_h') ?></small></label>
      <div class="fld2">
        <label class="fld"><span><?= t('c_pv') ?></span><input type="number" name="panels" min="0" max="80" value="<?= max(0, min(80, (int)($_GET['panels'] ?? 10))) ?>" inputmode="numeric"> <small></small></label>
        <label class="fld"><span><?= t('c_wp') ?></span><input type="number" name="wp" min="100" max="700" step="5" value="410" inputmode="numeric"></label>
      </div>
      <fieldset><legend><?= t('c_ctr') ?></legend><div class="pills"><?= $r('ctr', ['var' => t('c_var'), 'dyn' => t('c_dyn'), 'plan' => t('c_plan')], 'var') ?></div></fieldset>
      <fieldset><legend><?= t('c_hp') ?></legend><div class="pills"><?= $r('hp', ['none' => t('c_none'), 'hyb' => t('c_hyb'), 'full' => t('c_full')], 'none') ?></div></fieldset>
      <label class="chk"><input type="checkbox" name="ev" value="1"> <?= t('c_ev') ?></label>
      <fieldset><legend><?= t('c_ph') ?></legend><div class="pills"><?= $r('ph', ['0' => t('c_ph0'), '1' => t('phase_1'), '3' => t('phase_3')], '0') ?></div></fieldset>
      <fieldset><legend><?= t('c_goal') ?></legend><div class="pills"><?= $r('goal', ['self' => t('c_g1'), 'save' => t('c_g2'), 'backup' => t('c_g3'), 'indep' => t('c_g4')], 'self') ?></div></fieldset>
      <label class="fld"><span><?= t('c_budget') ?> <output data-out="budget"><?= t('c_nobudget') ?></output></span>
        <input type="range" name="budget" min="500" max="10000" step="250" value="10000"></label>
      <label class="chk"><input type="checkbox" name="plug" value="1"> <?= t('c_only_plug') ?></label>
      <?= volt_tip('calc') ?>
    </form>
    <div class="calc-out" aria-live="polite">
      <h2 class="h3"><?= t('calc_s2') ?></h2>
      <div class="advice" id="advice">
        <span class="adv-l"><?= t('c_need_l') ?></span>
        <div class="adv-meter"><div class="adv-fill" id="advFill"></div><span id="advKwh">–</span></div>
        <p id="advText" class="lead"></p>
        <ul class="adv-facts" id="advFacts"></ul>
      </div>
      <h2 class="h3"><?= t('calc_s3') ?></h2>
      <div id="matches" class="matches"><p class="muted"><?= t('c_loading') ?></p></div>
      <p class="indic"><b>*</b> <?= t('c_indic') ?></p>
      <details class="assume"><summary><?= t('c_assume_h') ?></summary><ul><?php for ($i = 1; $i <= 6; $i++): ?><li><?= t('c_as' . $i) ?></li><?php endfor; ?></ul><p class="small muted"><?= t('c_disc') ?></p></details>
    </div>
  </div>
</section>
<script type="application/json" id="calcT"><?= json_encode([
    'kwh' => 'kWh', 'per_year' => t('c_per_year'), 'payback' => t('c_payback'), 'years' => t('years'), 'add' => t('add'), 'view' => t('view'),
    'none' => t('c_none_fit'), 'plug' => t('c_rec_plug'), 'home' => t('c_rec_home'), 'big' => t('c_rec_big'), 'rent' => t('c_rec_rent'), 'small' => t('c_rec_small'),
    'with_exp' => t('c_with_exp'), 'need' => t('c_need'), 'kwp' => t('c_kwp'), 'future' => t('c_future'), 'plugtag' => t('plug_short'), 'inst' => t('needs_installer'), 'nobudget' => t('c_nobudget'),
    'need_l' => t('c_need_l'), 'inv' => t('c_inv'), 'inv_inst' => t('c_inv_inst'), 'save' => t('c_save'), 'pb' => t('c_pb'), 'nosave' => t('c_nosave'),
    'd_best' => t('d_best'), 'd_cheap' => t('d_cheap'), 'd_ppk' => t('d_ppk'), 'd_big' => t('d_big'), 'd_backup' => t('d_backup'), 'd_plug' => t('d_plug'), 'd_alt' => t('d_alt'),
    'd_vs' => t('d_vs'), 'd_more_kwh' => t('d_more_kwh'), 'd_less_kwh' => t('d_less_kwh'), 'd_same_kwh' => t('d_same_kwh'), 'd_more_eur' => t('d_more_eur'), 'd_less_eur' => t('d_less_eur'), 'ppk' => t('per_kwh'),
    'csrf' => csrf(), 'cart' => u('winkelmand'), 'added' => t('added'),
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?php page_foot();
