<?php
/** @var array $p */
$now = price_now($p); $ref = price_ref($p); $cap = (float)($p['cap_kwh'] ?? 0); $a = action_for($p['id']);
$sys = array_filter(products(), fn($x) => $x['id'] !== $p['id'] && !empty($x['visible']) && $p['system'] && $x['system'] === $p['system']);
if (!empty($p['expansion_id']) && ($e = product($p['expansion_id'])) && !empty($e['visible'])) $sys[$e['id']] = $e;
if (!empty($p['expansion_for']) && ($e = product($p['expansion_for'])) && !empty($e['visible'])) $sys[$e['id']] = $e;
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
if (!empty($p['warranty_y'])) $specs[t('sp_war')] = $p['warranty_y'] . ' ' . t('years');
if (!empty($p['weight_kg'])) $specs[t('sp_kg')] = num($p['weight_kg'], 1) . ' kg';
$specs[t('sp_type')] = type_label($p['type']);
$imgs = $p['images'] ?? [];
if ($imgs) { $c = (int)($p['cover'] ?? 0); if (isset($imgs[$c])) { $first = $imgs[$c]; unset($imgs[$c]); array_unshift($imgs, $first); } }
page_head(p_name($p) . ' · wattpack', mb_substr(p_intro($p), 0, 155), 'p-product');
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
      <span class="pbrand"><?= h($p['brand']) ?> · <?= h(type_label($p['type'])) ?></span>
      <h1><?= h($p['name']) ?></h1>
      <p class="lead"><?= h(p_intro($p)) ?></p>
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
          <li><?= t('stock', h(settings()['delivery_days'])) ?></li>
          <?php if (in_array($p['type'], ['stekker', 'thuis', 'uitbreiding'], true)): ?><li><?= t('deliv_threshold') ?><?= $sd ? ' · Smart Delivery' : '' ?></li><?php endif; ?>
          <li><?= t('trust_3') ?></li>
        </ul>
      <?php else: ?>
        <div class="price big"><span class="muted"><?= t('on_request') ?></span></div>
        <p><a class="btn btn-dark" href="mailto:<?= h(settings()['email']) ?>?subject=<?= rawurlencode(p_name($p)) ?>"><?= t('ask_price') ?></a></p>
      <?php endif; ?>
    </div>
  </div>
</section>
<section class="band prod-more">
  <div class="wrap prod-cols">
    <div>
      <h2 class="h3"><?= t('specs') ?></h2>
      <dl class="specs"><?php foreach ($specs as $k => $v): ?><div><dt><?= h($k) ?></dt><dd><?= h($v) ?></dd></div><?php endforeach; ?></dl>
    </div>
    <aside class="gtk">
      <img class="gtk-cat" src="/assets/img/kat-rond.webp" alt="" width="96" height="96" loading="lazy">
      <h2 class="h3"><?= t('good_to_know') ?></h2>
      <ul>
        <?php if (!empty($p['plugin'])): ?><li><?= t('gtk_plug') ?></li><?php endif; ?>
        <?php if (!empty($p['installer'])): ?><li><?= t('gtk_inst') ?></li><?php endif; ?>
        <?php if (in_array($p['type'], ['stekker', 'thuis'], true)): ?><li><?= t('gtk_reg') ?></li><?php endif; ?>
        <li><?= t('gtk_return') ?></li>
      </ul>
    </aside>
  </div>
</section>
<?php if ($sys): ?>
<section class="band light">
  <div class="wrap"><h2 class="h2"><?= t('fits_with') ?></h2><div class="grid3"><?php foreach (array_slice($sys, 0, 6) as $x) echo product_card($x); ?></div></div>
</section>
<?php endif; ?>
<?php page_foot();
