<?php
$G = $_GET;
$type = $G['type'] ?? '';
if (!in_array($type, array_merge(WP_TYPES, ['all', 'bat']), true)) $type = 'bat';   // standaard: alle batterijen
$brandSel = array_values(array_filter((array)($G['brand'] ?? []), 'is_string'));
$pr = $G['pr'] ?? ''; $kw = $G['kw'] ?? ''; $func = in_array($G['func'] ?? '', WP_FUNCS, true) ? $G['func'] : '';
$sort = in_array($G['sort'] ?? '', ['rel', 'low', 'high', 'kwh', 'cap'], true) ? $G['sort'] : 'rel';
$q = trim((string)($G['q'] ?? ''));

$all = array_filter(products(), fn($p) => !empty($p['visible']));
$brandsAll = array_values(array_unique(array_map(fn($p) => $p['brand'], $all))); sort($brandsAll);
$list = array_filter($all, function ($p) use ($type, $brandSel, $pr, $kw, $func, $q) {
    if ($type === 'bat' && !in_array($p['type'], ['stekker', 'thuis'], true)) return false;
    if (in_array($type, WP_TYPES, true) && $p['type'] !== $type) return false;
    if ($brandSel && !in_array($p['brand'], $brandSel, true)) return false;
    if ($func && $p['func'] !== $func) return false;
    $now = price_now($p); $cap = (float)($p['cap_kwh'] ?? 0);
    if ($pr !== '' && $now === null) return false;
    if ($pr === '0' && $now > 1000) return false; if ($pr === '1' && ($now < 1000 || $now > 2000)) return false; if ($pr === '2' && $now < 2000) return false;
    if ($kw === '0' && ($cap <= 0 || $cap > 3)) return false; if ($kw === '1' && ($cap < 3 || $cap > 6)) return false; if ($kw === '2' && $cap < 6) return false;
    if ($q !== '' && mb_stripos(p_name($p) . ' ' . $p['intro_nl'] . ' ' . $p['intro_en'], $q) === false) return false;
    return true;
});
$rank = fn($p) => [price_now($p) === null ? 1 : 0, ['stekker' => 0, 'thuis' => 1, 'uitbreiding' => 2, 'omvormer' => 3, 'accessoire' => 4][$p['type']], empty($p['featured']) ? 1 : 0];
usort($list, function ($a, $b) use ($sort, $rank) {
    $pa = price_now($a); $pb = price_now($b);
    switch ($sort) {
        case 'low': return [$pa === null, $pa] <=> [$pb === null, $pb];
        case 'high': return [$pa === null, -($pa ?? 0)] <=> [$pb === null, -($pb ?? 0)];
        case 'kwh': $ka = $pa && $a['cap_kwh'] ? $pa / $a['cap_kwh'] : INF; $kb = $pb && $b['cap_kwh'] ? $pb / $b['cap_kwh'] : INF; return $ka <=> $kb;
        case 'cap': return ($b['cap_kwh'] ?? 0) <=> ($a['cap_kwh'] ?? 0);
        default: return $rank($a) <=> $rank($b) ?: strcmp(p_name($a), p_name($b));
    }
});
$qs = function (array $change) use ($G) { $n = array_merge($G, $change); foreach ($n as $k => $v) if ($v === '' || $v === null || $v === []) unset($n[$k]); return u('shop' . ($n ? '?' . http_build_query($n) : '')); };
$title = $type === 'stekker' ? t('types_stekker') : ($type === 'thuis' ? t('types_thuis') : ($type === 'accessoire' ? t('types_accessoire') : t('shop_h')));
page_head($title . ' · wattpack', t('shop_p'), 'p-shop');
?>
<section class="band dark shop-head">
  <div class="wrap">
    <h1><?= h($title) ?></h1>
    <p class="muted"><?= vat_on() ? t('shop_p') : t('shop_p_kor') ?></p>
    <nav class="seg" aria-label="<?= t('f_type') ?>">
      <?php foreach (['bat' => t('f_all') . ' ' . mb_strtolower(t('shop_h')), 'stekker' => t('types_stekker'), 'thuis' => t('types_thuis'), 'uitbreiding' => t('types_uitbreiding'), 'omvormer' => t('types_omvormer'), 'accessoire' => t('types_accessoire')] as $k => $lab): ?>
        <a href="<?= $qs(['type' => $k, 'func' => $k === 'accessoire' ? $func : '']) ?>"<?= $type === $k ? ' aria-current="true"' : '' ?>><?= h($lab) ?></a>
      <?php endforeach; ?>
    </nav>
  </div>
</section>
<section class="band light shop">
  <div class="wrap shop-grid">
    <form class="filters" method="get" action="<?= u('shop') ?>" data-autosubmit>
      <input type="hidden" name="type" value="<?= h($type) ?>">
      <label class="fsearch"><span class="sr">Zoek</span><input type="search" name="q" value="<?= h($q) ?>" placeholder="Zoek op naam…"></label>
      <fieldset><legend><?= t('f_brand') ?></legend>
        <?php foreach ($brandsAll as $b): ?><label class="chk"><input type="checkbox" name="brand[]" value="<?= h($b) ?>"<?= in_array($b, $brandSel, true) ? ' checked' : '' ?>> <?= h($b) ?></label><?php endforeach; ?>
      </fieldset>
      <?php if ($type !== 'accessoire' && $type !== 'omvormer'): ?>
      <fieldset><legend><?= t('f_price') ?></legend>
        <label class="chk"><input type="radio" name="pr" value=""<?= $pr === '' ? ' checked' : '' ?>> <?= t('f_all') ?></label>
        <?php foreach (['0', '1', '2'] as $k): ?><label class="chk"><input type="radio" name="pr" value="<?= $k ?>"<?= $pr === $k ? ' checked' : '' ?>> <?= t('pr_' . $k) ?></label><?php endforeach; ?>
      </fieldset>
      <fieldset><legend><?= t('f_kwh') ?></legend>
        <label class="chk"><input type="radio" name="kw" value=""<?= $kw === '' ? ' checked' : '' ?>> <?= t('f_all') ?></label>
        <?php foreach (['0', '1', '2'] as $k): ?><label class="chk"><input type="radio" name="kw" value="<?= $k ?>"<?= $kw === $k ? ' checked' : '' ?>> <?= t('kw_' . $k) ?></label><?php endforeach; ?>
      </fieldset>
      <?php else: ?>
      <fieldset><legend><?= t('f_func') ?></legend>
        <label class="chk"><input type="radio" name="func" value=""<?= $func === '' ? ' checked' : '' ?>> <?= t('f_all') ?></label>
        <?php foreach (WP_FUNCS as $f): if (!array_filter($all, fn($p) => $p['func'] === $f)) continue; ?><label class="chk"><input type="radio" name="func" value="<?= $f ?>"<?= $func === $f ? ' checked' : '' ?>> <?= t('func_' . $f) ?></label><?php endforeach; ?>
      </fieldset>
      <?php endif; ?>
      <fieldset><legend><?= t('f_sort') ?></legend>
        <select name="sort"><?php foreach (['rel', 'low', 'high', 'kwh', 'cap'] as $s): ?><option value="<?= $s ?>"<?= $sort === $s ? ' selected' : '' ?>><?= t('s_' . $s) ?></option><?php endforeach; ?></select>
      </fieldset>
      <div class="fbtns"><button class="btn btn-dark btn-sm nojs" type="submit"><?= t('f_apply') ?></button><a class="reset" href="<?= u('shop?type=' . $type) ?>"><?= t('f_reset') ?></a></div>
    </form>
    <div>
      <p class="count"><?= t('n_found', count($list)) ?></p>
      <?php if (!$list): ?><p class="empty"><?= t('none_found') ?> <a href="<?= u('shop') ?>"><?= t('f_reset') ?></a></p><?php endif; ?>
      <?php if ($type === 'accessoire' && !$func):
          $groups = []; foreach ($list as $p) $groups[$p['brand']][$p['func'] ?: 'overig'][] = $p; ksort($groups);
          foreach ($groups as $b => $fs): ?>
            <h2 class="grp"><?= h($b) ?></h2>
            <?php foreach ($fs as $f => $ps): ?><h3 class="subgrp"><?= t('func_' . $f) ?></h3><div class="grid3"><?php foreach ($ps as $p) echo product_card($p); ?></div><?php endforeach; ?>
          <?php endforeach;
      else: ?>
        <div class="grid3"><?php foreach ($list as $p) echo product_card($p); ?></div>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php page_foot();
