<?php
/** @var array $p */
$now = price_now($p); $ref = price_ref($p); $cap = (float)($p['cap_kwh'] ?? 0); $a = action_for($p['id']);
$sys = array_filter(products(), fn($x) => $x['id'] !== $p['id'] && !empty($x['visible']) && $p['system'] && $x['system'] === $p['system']);
if (!empty($p['expansion_id']) && ($e = product($p['expansion_id'])) && !empty($e['visible'])) $sys[$e['id']] = $e;
if (!empty($p['expansion_for']) && ($e = product($p['expansion_for'])) && !empty($e['visible'])) $sys[$e['id']] = $e;
$exps = expansions_of($p); foreach ($exps as $k => $_) unset($sys[$k]);
$st = stack_cfg($p);
$base = ($p['type'] === 'uitbreiding' && !empty($p['expansion_for'])) ? product($p['expansion_for']) : null;
$sd = (bool)array_filter($p['offers'] ?? [], fn($o) => !empty($o['smart_delivery']));
$yn = fn($v) => $v ? t('yes') : t('no');
$specs = [];
if ($cap) $specs[t('sp_cap')] = num($cap, 2) . ' kWh';
if (!empty($p['max_kwh']) && $p['max_kwh'] > $cap) $specs[t('sp_max')] = num($p['max_kwh'], 1) . ' kWh';
if (!empty($p['power_w'])) $specs[t('sp_pw')] = num($p['power_w']) . ' W';
if (!empty($p['plugin'])) $specs[t('sp_sock')] = num($p['socket_w'] ?: 800) . ' W';
if (in_array($p['type'], ['stekker', 'thuis'], true)) $specs[t('sp_install')] = $p['installer'] ? t('needs_installer') : t('inst_self');
if (!empty($p['phase'])) $specs[t('sp_phase')] = t('phase_' . $p['phase']);
if (!empty($p['backup']) || in_array($p['type'], ['stekker', 'thuis'], true)) $specs[t('sp_backup')] = $yn(!empty($p['backup']));
if (!empty($p['chem'])) $specs[t('sp_chem')] = $p['chem'];
if (!empty($p['cycles'])) $specs[t('sp_cyc')] = num($p['cycles']);
if (!empty($p['ip'])) $specs[t('sp_ip')] = $p['ip'];
if (($w = p_warranty($p)) !== '') $specs[t('sp_war')] = $w;
if (($p['p1'] ?? '') !== '') $specs[t('sp_p1')] = ($p['p1'] === 'incl' ? t('p1_incl') : t('p1_los'));
if (!empty($p['weight_kg'])) $specs[t('sp_kg')] = num($p['weight_kg'], 1) . ' kg';
$specs[t('sp_type')] = type_label($p['type']);
if (!empty($p['pv_direct'])) $specs[t('sp_pv')] = t('yes');
if (!empty($p['sku_own'])) $specs[t('sp_sku')] = $p['sku_own'];
$imgs = $p['images'] ?? [];
if ($imgs) { $c = (int)($p['cover'] ?? 0); if (isset($imgs[$c])) { $first = $imgs[$c]; unset($imgs[$c]); array_unshift($imgs, $first); } }
$GLOBALS['wa_about'] = p_name($p);
page_head(p_name($p) . ' · wattpack', mb_substr(p_intro($p), 0, 155), 'p-product');
require_once dirname(__DIR__) . '/feed.php'; echo product_jsonld($p);
?>
<nav class="crumbs wrap" aria-label="breadcrumb"><a href="<?= u('shop') ?>"><?= t('nav_shop') ?></a> / <a href="<?= u('shop?type=' . $p['type']) ?>"><?= t('types_' . $p['type']) ?></a> / <span><?= h($p['name']) ?></span></nav>
<section class="band light prod">
  <div class="wrap prod-grid">
    <div class="gallery">
      <?php if ($imgs): ?>
        <figure class="g-main"><img src="/media/<?= h($imgs[0]['file']) ?>" alt="<?= h(p_name($p)) ?>" width="640" data-gmain></figure>
        <?php if (count($imgs) > 1): ?><div class="g-thumbs"><?php foreach ($imgs as $i => $im): ?><button type="button" data-gsrc="/media/<?= h($im['file']) ?>"<?= $i === 0 ? ' aria-current="true"' : '' ?>><img src="/media/<?= h($im['file']) ?>" alt="" width="90" loading="lazy"></button><?php endforeach; ?></div><?php endif; ?>
      <?php else: ?>
        <figure class="g-main g-art"><?= product_art($p, 640) ?><figcaption class="muted small"><?= t('art_note') ?></figcaption></figure>
      <?php endif; ?>
    </div>
    <div class="buybox">
      <div class="bb-top"><a class="bb-logo" href="<?= brand_url($p['brand']) ?>" title="<?= h($p['brand']) ?>"><?= brand_logo($p['brand']) ?></a><span class="pbrand"><?= h(type_label($p['type'])) ?></span></div>
      <h1><?= h($p['name']) ?></h1>
      <?php require_once dirname(__DIR__) . '/reviews.php'; echo review_line($p); ?>
      <?= p_badges($p) ?>
      <p class="lead"><?= h(p_intro($p)) ?></p>
      <?php if ($p['type'] === 'uitbreiding'): ?><p class="note-exp"><?= t('exp_note') ?><?php if ($base): ?> <a href="<?= u('product/' . $base['id']) ?>"><?= t('exp_base_link', h(p_name($base))) ?></a><?php endif; ?></p><?php endif; ?>
      <?php if (is_pkg($p)): $sep = pkg_sep_price($p); $sv = pkg_saving($p); ?>
      <div class="pkg-box"><b><?= t('pkg_has') ?>:</b><ul><?php foreach (pkg_parts($p) as $pt): ?><li><?= $pt['qty'] > 1 ? $pt['qty'] . '× ' : '' ?><a href="<?= u('product/' . $pt['p']['id']) ?>"><?= h(p_name($pt['p'])) ?></a></li><?php endforeach; ?></ul>
        <p class="small"><?= t('pkg_one') ?><?php if ($sep && $sv): ?> <?= t('pkg_sep', eur($sep)) ?>, <b><?= t('pkg_save', eur($sv)) ?></b>.<?php endif; ?></p></div>
      <?php endif; ?>
      <?php if ($cap > 0): ?><div class="capbar big"><span style="--f:<?= min(100, round($cap / 10 * 100)) ?>%"></span><em><?= num($cap, 2) ?> kWh</em></div><?php endif; ?>
      <?php if ($now !== null): ?>
        <div class="price big">
          <?php if ($ref): ?><s><?= eur($ref) ?></s><?php endif; ?><b><?= eur($now) ?></b>
          <small><?= vat_on() ? t('incl_vat_short') : t('no_vat') ?><?php if ($cap > 0): ?> · <?= eur($now / $cap, false) ?> <?= t('per_kwh') ?><?php endif; ?></small>
          <?php if ($ref): ?><small class="omni"><?= t('from_price') ?>: <?= eur($ref) ?><?= !empty($a['end']) ? ' · ' . t('act_until', date('j-n-Y', strtotime($a['end']))) : '' ?></small><?php endif; ?>
        </div>
        <form method="post" action="<?= u('winkelmand') ?>" class="addbig" data-add>
          <input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="add" value="<?= h($p['id']) ?>">
          <label class="qty"><span class="sr"><?= t('qty') ?></span><input type="number" name="qty" value="1" min="1" max="10" inputmode="numeric"></label>
          <button class="btn btn-amber" type="submit"><?= t('add') ?></button>
        </form>
        <ul class="checks">
          <?php if (($po = p_preorder($p)) !== null): ?><li class="instock preorder"><b><?= h($po) ?></b></li><?php else: ?><li class="<?= in_stock($p) ? 'instock' : 'nostock' ?>"><?= in_stock($p) ? t('in_stock') : t('no_stock') ?> · <?= t('stock', h(p_delivery_txt($p))) ?><?php if (in_stock($p) && ($ex = p_delivery_expect($p)) !== ''): ?><br><b><?= h(t('exp_date', $ex)) ?></b><?php endif; ?></li><?php endif; ?>
          <?php if (in_array($p['type'], ['stekker', 'thuis', 'uitbreiding', 'pakket', 'omvormer'], true) && ($w = p_warranty($p)) !== ''): ?><li><b><?= h($w) ?></b> · <?= t('war_claim') ?></li><?php endif; ?>
          <?php if (!empty(settings()['pickup'])): ?><li><?= t('pickup_ok') ?></li><?php endif; ?>
          <?php if (in_array($p['type'], ['stekker', 'thuis', 'uitbreiding'], true)): ?><li><?= t('deliv_threshold') ?></li><?php endif; ?>
          <li><?= t('trust_3') ?></li>
          <?php if (wwk_member()): ?><li class="li-wwk"><a href="<?= h(wwk_url()) ?>" target="_blank" rel="noopener"><?= wwk_mark(18) ?> <?= t('wwk_buy') ?></a></li><?php endif; ?>
          <?php if (($wl = wa_link(p_name($p))) !== ''): ?><li class="wa-ask"><a href="<?= h($wl) ?>" target="_blank" rel="noopener"><?= t('wa_ask') ?></a><?= hours_txt() !== '' ? ' <small>(' . h(hours_txt()) . ')</small>' : '' ?></li><?php endif; ?>
        </ul>
      <?php else: ?>
        <div class="price big"><span class="muted"><?= t('on_request') ?></span></div>
        <p><a class="btn btn-dark" href="mailto:<?= h(settings()['email']) ?>?subject=<?= rawurlencode(p_name($p)) ?>"><?= t('ask_price') ?></a></p>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php if ($st):
  $mods = []; for ($i = 1; $i <= $st['max']; $i++) $mods[] = $i;
  $modImg = product_img($st['mod'], 'stk-img', 300);
  $baseImg = $st['mode'] === 'unit' ? product_img($p, 'stk-img', 300) : ($st['base'] ? product_img($st['base'], 'stk-img', 300) : '');
  $cfg = ['mode' => $st['mode'], 'bc' => $st['base_cap'], 'mc' => $st['mod_cap'], 'bp' => $st['base_price'], 'mp' => $st['mod_price'], 'min' => $st['min'], 'max' => $st['max'], 'lang' => lang()];
?>
<section class="band stack-band" id="stapelen">
  <div class="wrap stack-grid">
    <div class="stack-vis" data-stack='<?= h(json_encode($cfg)) ?>'>
      <div class="stk-base<?= $st['mode'] === 'module' ? ' is-ctrl' : '' ?>">
        <?php if ($baseImg && ($st['mode'] === 'unit' || $st['base'])): ?><div class="stk-pic"><?= $baseImg ?></div><?php endif; ?>
        <span class="stk-lab"><?= h($st['mode'] === 'unit' ? short_name($p) : ($st['base'] ? p_name($st['base']) : $st['base_label'])) ?><small><?= $st['mode'] === 'unit' ? num($st['base_cap'], 2) . ' kWh · ' . t('stk_base') : t('stk_ctrl') ?></small></span>
      </div>
      <div class="stk-mods">
        <?php foreach ($mods as $i): ?><div class="stk-mod has-img" data-i="<?= $i ?>"<?= $i > max($st['min'], $st['mode'] === 'unit' ? 1 : $st['min']) ? ' hidden' : '' ?>><i class="stk-mpic"><?= $modImg ?></i><span><?= h(short_name($st['mod'])) ?></span><b><?= num($st['mod_cap'], 2) ?> kWh</b></div><?php endforeach; ?>
      </div>
      <div class="stk-plinth"></div>
    </div>
    <div class="stack-ctl">
      <span class="eyebrow"><?= t('stk_eyebrow') ?></span>
      <h2 class="h2"><?= t('stk_h') ?></h2>
      <p><?= $st['mode'] === 'unit' ? t('stk_p_unit', h(short_name($p)), h(short_name($st['mod']))) : t('stk_p_mod', h($st['base'] ? short_name($st['base']) : $st['base_label']), h(short_name($p))) ?></p>
      <fieldset class="stk-pick"><legend><?= t('stk_n') ?></legend>
        <?php for ($i = $st['min']; $i <= $st['max']; $i++): ?><label><input type="radio" name="stk" value="<?= $i ?>"<?= $i === max($st['min'], $st['mode'] === 'unit' ? 1 : $st['min']) ? ' checked' : '' ?>><span><?= $i ?></span></label><?php endfor; ?>
      </fieldset>
      <dl class="stk-out">
        <div><dt><?= t('stk_total') ?></dt><dd data-o="cap">–</dd></div>
        <div><dt><?= t('stk_price') ?></dt><dd data-o="price">–</dd></div>
      </dl>
      <?php if ($st['mode'] === 'module' && !$st['base_price']): ?><p class="small muted"><?= t('stk_ctrl_sep') ?></p><?php endif; ?>
      <form method="post" action="<?= u('winkelmand') ?>" data-add data-stackform>
        <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
        <?php if ($st['mode'] === 'unit'): ?><input type="hidden" name="add_many[<?= h($p['id']) ?>]" value="1"><input type="hidden" name="add_many[<?= h($st['mod']['id']) ?>]" value="1" data-n>
        <?php else: ?><?php if ($st['base_price']): ?><input type="hidden" name="add_many[<?= h($st['base']['id']) ?>]" value="1"><?php endif; ?><input type="hidden" name="add_many[<?= h($p['id']) ?>]" value="<?= $st['min'] ?>" data-n><?php endif; ?>
        <button class="btn btn-amber" type="submit"<?= ($st['mode'] === 'unit' ? ($st['base_price'] && $st['mod_price']) : $st['mod_price']) ? '' : ' disabled' ?>><?= t('stk_add') ?></button>
      </form>
    </div>
  </div>
</section>
<?php endif; ?>
<?php if ($exps): ?>
<section class="band light exp-band">
  <div class="wrap"><div class="sec-head"><h2 class="h2"><?= t('exp_h') ?></h2><p class="muted"><?= t('exp_p') ?></p></div><div class="grid3"><?php foreach ($exps as $x) echo product_card($x); ?></div></div>
</section>
<?php endif; ?>
<section class="band prod-more">
  <div class="wrap prod-cols">
    <div>
      <h2 class="h3"><?= t('specs') ?></h2>
      <?php $B = brand($p['brand']); $about = lang() === 'en' ? ($B['about_en'] ?? '') : ($B['about_nl'] ?? ''); ?>
      <dl class="specs"><?php foreach ($specs as $k => $v): ?><div><dt><?= h($k) ?></dt><dd><?= h($v) ?></dd></div><?php endforeach; ?></dl>
      <?php if (!empty($p['manual_url'])): ?><p class="manual"><a class="btn btn-light btn-sm" href="<?= h($p['manual_url']) ?>" target="_blank" rel="noopener nofollow"><?= t('manual') ?><?= ($p['manual_lang'] ?? '') === 'nl' ? '' : ' (' . h(strtoupper($p['manual_lang'] ?: 'en')) . ')' ?> ↗</a> <small class="muted"><?= t('manual_note') ?></small></p><?php endif; ?>
      <?php if ($about || !empty($B['support']) || !empty($B['warranty'])): ?>
      <div class="brandbox"><?= brand_logo($p['brand']) ?><div><?php if ($about): ?><p><?= h($about) ?></p><?php endif; ?>
        <?php if (!empty($B['warranty'])): ?><p class="small"><b><?= t('sp_war') ?>:</b> <?= h($B['warranty']) ?></p><?php endif; ?>
        <?php if (!empty($B['support'])): ?><p class="small"><b><?= t('brand_support') ?>:</b> <?= h($B['support']) ?></p><?php endif; ?>
        <p class="small"><a href="<?= brand_url($p['brand']) ?>"><?= t('brand_more', h($B['name'] ?? $p['brand'])) ?> →</a></p>
        <?php if (!empty($B['web'])): ?><p class="small"><a href="<?= h($B['web']) ?>" rel="noopener nofollow" target="_blank"><?= h(preg_replace('#^https?://(www\.)?#', '', $B['web'])) ?> ↗</a></p><?php endif; ?></div></div>
      <?php endif; ?>
      <?php require_once dirname(__DIR__) . '/brand_reviews.php'; echo brand_review_html($p['brand'], true); ?>
    </div>
    <aside class="gtk">
      <img class="gtk-cat" src="/assets/img/kat-rond.webp" alt="" width="96" height="96" loading="lazy">
      <h2 class="h3"><?= t('good_to_know') ?></h2>
      <ul>
        <?php if (!empty($p['plugin'])): ?><li><?= t('gtk_plug') ?></li><?php endif; ?>
        <?php if (in_array($p['type'], ['stekker', 'thuis'], true)): ?><li><?= t('volt_reg') ?></li><?php endif; ?>
        <?php if (!empty($p['installer'])): ?><li><?= t('gtk_inst') ?></li><?php endif; ?>
        <?php if (in_array($p['type'], ['stekker', 'thuis'], true)): ?><li><?= t('gtk_reg') ?></li><?php endif; ?>
        <li><?= t('gtk_return') ?></li>
      </ul>
    </aside>
  </div>
</section>
<?= review_section($p) ?>
<?php if ($sys): ?>
<section class="band light">
  <div class="wrap"><h2 class="h2"><?= t('fits_with') ?></h2><div class="grid3"><?php foreach (array_slice($sys, 0, 6) as $x) echo product_card($x); ?></div></div>
</section>
<?php endif; ?>
<?php page_foot();
