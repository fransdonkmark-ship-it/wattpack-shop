<?php
/** @var string $bk */
$B = brand($bk); $en = lang() === 'en';
$story = trim((string)($en ? ($B['story_en'] ?? '') : ($B['story_nl'] ?? ''))) ?: trim((string)($en ? ($B['about_en'] ?? '') : ($B['about_nl'] ?? '')));
$list = array_values(array_filter(products(), fn($p) => !empty($p['visible']) && $p['brand'] === $bk));
$tp = ['stekker' => 0, 'thuis' => 1, 'uitbreiding' => 2, 'omvormer' => 3, 'accessoire' => 4];
usort($list, fn($a, $b) => [$tp[$a['type']] ?? 9, (float)($a['cap_kwh'] ?? 0) ?: 999, $a['name']] <=> [$tp[$b['type']] ?? 9, (float)($b['cap_kwh'] ?? 0) ?: 999, $b['name']]);
$name = $B['name'] ?? $bk;
page_head($name . ' · wattpack', mb_substr(str_replace("\n", ' ', $story), 0, 155), 'p-brand');
?>
<section class="band dark brand-head">
  <div class="wrap brand-head-in">
    <div class="brand-logo-big"><?= brand_logo($bk, 'blogo-big') ?></div>
    <div><span class="eyebrow"><?= t('brand_eyebrow') ?></span><h1><?= h($name) ?></h1></div>
  </div>
</section>
<section class="band light">
  <div class="wrap brand-story">
    <div class="story"><?php foreach (preg_split('/\n\s*\n/', $story) as $i => $par): if (trim($par) === '') continue; ?><p<?= $i === 0 ? ' class="lead"' : '' ?>><?= h(trim($par)) ?></p><?php endforeach; ?></div>
    <aside class="brand-facts">
      <?php require_once dirname(__DIR__) . '/brand_reviews.php'; echo brand_review_html($bk); ?>
      <?php if (!empty($B['warranty'])): ?><p><b><?= t('sp_war') ?></b><br><?= h($B['warranty']) ?></p><?php endif; ?>
      <?php if (!empty($B['support'])): ?><p><b><?= t('brand_support') ?></b><br><?= h($B['support']) ?></p><?php endif; ?>
      <?php if (!empty($B['web'])): ?><p><a href="<?= h($B['web']) ?>" target="_blank" rel="noopener nofollow"><?= h(preg_replace('#^https?://(www\.)?#', '', $B['web'])) ?> ↗</a></p><?php endif; ?>
      <p><a class="btn btn-dark btn-sm" href="<?= u('shop?type=all&brand[]=' . urlencode($bk)) ?>"><?= t('brand_all', h($name)) ?></a></p>
    </aside>
  </div>
</section>
<?php if ($list): ?>
<section class="band">
  <div class="wrap"><h2 class="h2"><?= t('brand_range', h($name)) ?></h2><div class="grid3"><?php foreach ($list as $p) echo product_card($p); ?></div></div>
</section>
<?php endif; ?>
<?php page_foot();
