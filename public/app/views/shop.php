<?php
$G = $_GET;
$type = $G['type'] ?? '';
if (!in_array($type, array_merge(WP_TYPES, ['all', 'bat']), true)) $type = 'bat';   // standaard: alle batterijen
$brandSel = array_values(array_filter((array)($G['brand'] ?? []), 'is_string'));
$pr = $G['pr'] ?? ''; $kw = $G['kw'] ?? ''; $func = in_array($G['func'] ?? '', WP_FUNCS, true) ? $G['func'] : '';
$sort = in_array($G['sort'] ?? '', ['rel', 'low', 'high', 'kwh', 'cap'], true) ? $G['sort'] : 'rel';
$q = trim((string)($G['q'] ?? '')); $stk = ($G['stock'] ?? '') === '1' ? '1' : '';

$all = array_filter(products(), fn($p) => !empty($p['visible']));
$brandsAll = array_values(array_unique(array_map(fn($p) => $p['brand'], $all))); sort($brandsAll);
/* prijs- en opslagklassen; aantallen tellen mee met de andere gekozen filters */
$PR = ['0' => [0, 1000], '1' => [1000, 2000], '2' => [2000, 3000], '3' => [3000, INF]];
$KW = ['0' => [0, 3], '1' => [3, 6], '2' => [6, 7.5], '3' => [7.5, 10], '4' => [10, INF]];
$match = function ($p, $skip = '') use ($type, $brandSel, &$pr, &$kw, $func, $q, &$stk, $PR, $KW) {
    if ($type === 'bat' && !in_array($p['type'], ['stekker', 'thuis'], true)) return false;
    if (in_array($type, WP_TYPES, true) && $p['type'] !== $type) return false;
    if ($brandSel && !in_array($p['brand'], $brandSel, true)) return false;
    if ($func && $p['func'] !== $func) return false;
    $now = price_now($p); $cap = (float)($p['cap_kwh'] ?? 0);
    if ($skip !== 'pr' && isset($PR[$pr]) && ($now === null || $PR[$pr][0] > 0 && $now <= $PR[$pr][0] || $now > $PR[$pr][1])) return false;
    if ($skip !== 'kw' && isset($KW[$kw]) && ($cap <= 0 || $cap <= $KW[$kw][0] && $kw !== '0' || $cap > $KW[$kw][1])) return false;
    if ($skip !== 'stock' && $stk === '1' && !in_stock($p)) return false;
    if ($q !== '' && mb_stripos(p_name($p) . ' ' . $p['intro_nl'] . ' ' . $p['intro_en'], $q) === false) return false;
    return true;
};
$cnt = function (string $dim, string $val) use ($all, $match, &$pr, &$kw, &$stk) {
    $keep = [$pr, $kw, $stk]; if ($dim === 'pr') $pr = $val; if ($dim === 'kw') $kw = $val; if ($dim === 'stock') $stk = $val;
    $n = 0; foreach ($all as $p) if ($match($p)) $n++;
    [$pr, $kw, $stk] = $keep; return $n;
};
$list = array_filter($all, fn($p) => $match($p));
/* standaard: per soort, merken bij elkaar, en binnen een merk van klein naar groot */
$rank = fn($p) => [['stekker' => 0, 'thuis' => 1, 'uitbreiding' => 2, 'omvormer' => 3, 'accessoire' => 4][$p['type']], mb_strtolower($p['brand']), (float)($p['cap_kwh'] ?? 0) ?: 999, (float)($p['power_w'] ?? 0), price_now($p) ?? INF];
usort($list, function ($a, $b) use ($sort, $rank) {
    $pa = price_now($a); $pb = price_now($b);
    switch ($sort) {
        case 'low': return [$pa === null, $pa] <=> [$pb === null, $pb];
        case 'high': return [$pa === null, -($pa ?? 0)] <=> [$pb === null, -($pb ?? 0)];
        case 'kwh': $ka = $pa && $a['cap_kwh'] ? $pa / $a['cap_kwh'] : INF; $kb = $pb && $b['cap_kwh'] ? $pb / $b['cap_kwh'] : INF; return $ka <=> $kb;
        case 'cap': return ($b['cap_kwh'] ?? 0) <=> ($a['cap_kwh'] ?? 0);
        default: return $rank($a) <=> $rank($b) ?: strnatcasecmp($a['name'], $b['name']);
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
      <?php foreach (['bat' => (lang() === 'en' ? 'All batteries' : 'Alle batterijen'), 'stekker' => t('types_stekker'), 'thuis' => t('types_thuis'), 'uitbreiding' => t('types_uitbreiding'), 'omvormer' => t('types_omvormer'), 'accessoire' => t('types_accessoire')] as $k => $lab): ?>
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
      <fieldset><legend><?= t('f_kwh2') ?></legend>
        <label class="chk"><input type="radio" name="kw" value=""<?= $kw === '' ? ' checked' : '' ?>> <?= t('f_all') ?> <span class="fc"><?= $cnt('kw', '') ?></span></label>
        <?php foreach (array_keys($KW) as $k): $n = $cnt('kw', (string)$k); ?><label class="chk<?= $n ? '' : ' zero' ?>"><input type="radio" name="kw" value="<?= $k ?>"<?= $kw === (string)$k ? ' checked' : '' ?>> <?= t('kw2_' . $k) ?> <span class="fc"><?= $n ?></span></label><?php endforeach; ?>
      </fieldset>
      <fieldset><legend><?= t('f_price2') ?></legend>
        <label class="chk"><input type="radio" name="pr" value=""<?= $pr === '' ? ' checked' : '' ?>> <?= t('f_all') ?> <span class="fc"><?= $cnt('pr', '') ?></span></label>
        <?php foreach (array_keys($PR) as $k): $n = $cnt('pr', (string)$k); ?><label class="chk<?= $n ? '' : ' zero' ?>"><input type="radio" name="pr" value="<?= $k ?>"<?= $pr === (string)$k ? ' checked' : '' ?>> <?= t('pr2_' . $k) ?> <span class="fc"><?= $n ?></span></label><?php endforeach; ?>
      </fieldset>
      <?php else: ?>
      <fieldset><legend><?= t('f_func') ?></legend>
        <label class="chk"><input type="radio" name="func" value=""<?= $func === '' ? ' checked' : '' ?>> <?= t('f_all') ?></label>
        <?php foreach (WP_FUNCS as $f): if (!array_filter($all, fn($p) => $p['func'] === $f)) continue; ?><label class="chk"><input type="radio" name="func" value="<?= $f ?>"<?= $func === $f ? ' checked' : '' ?>> <?= t('func_' . $f) ?></label><?php endforeach; ?>
      </fieldset>
      <?php endif; ?>
      <fieldset><legend><?= t('f_stock') ?></legend>
        <label class="chk"><input type="checkbox" name="stock" value="1"<?= $stk === '1' ? ' checked' : '' ?>> <?= t('f_stock_only') ?> <span class="fc"><?= $cnt('stock', '1') ?></span></label>
      </fieldset>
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
        <?php if ($type === 'uitbreiding'): ?><p class="note-exp"><?= t('exp_only_note') ?></p><?php endif; ?>
        <?php $list = array_values($list); $cut = count($list) > 8 ? 6 : 0; ?>
        <div class="grid3"><?php foreach ($cut ? array_slice($list, 0, $cut) : $list as $p) echo product_card($p); ?></div>
        <?php if ($cut): ?><?= brand_band() ?><div class="grid3"><?php foreach (array_slice($list, $cut) as $p) echo product_card($p); ?></div><?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php page_foot();
