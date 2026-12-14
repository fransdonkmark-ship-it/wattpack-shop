<?php
/* Kennisbank: overzicht en losse artikelen. */
$A = require dirname(__DIR__) . '/articles.php'; $l = lang();
/* artikelfoto: eigen beeld uit /assets/img (img) of een sfeerfoto (photo) */
function kn_photo(array $a, string $cls = '', bool $eager = false): string {
    if (!empty($a['img'])) {
        [$f, $w, $hh, $nl, $en] = $a['img'];
        return '<figure class="sph ' . h($cls) . '"><img src="/assets/img/' . h($f) . '" alt="' . h(lang() === 'en' ? $en : $nl) . '" width="' . (int)$w . '" height="' . (int)$hh . '"' . ($eager ? '' : ' loading="lazy"') . ' decoding="async"></figure>';
    }
    return site_photo($a['photo'] ?? '', $cls, '', $eager);
}
$slug = (string)($arg ?? '');
if ($slug !== '' && !isset($A[$slug])) { not_found(); return; }
if ($slug === '') {
    page_head(t('kn_h') . ' · wattpack', t('kn_p'), 'p-know'); ?>
<section class="band edu-head calc-head">
  <div class="wrap"><span class="eyebrow"><?= t('nav_know') ?></span><h1><?= t('kn_h') ?></h1><p class="lead"><?= t('kn_p') ?></p></div>
</section>
<section class="band light">
  <div class="wrap kn-grid">
    <?php foreach ($A as $k => $a): [$ti, $in] = $a[$l]; ?>
    <a class="kn-card" href="<?= u('kennis/' . $k) ?>">
      <?= kn_photo($a) ?>
      <div><h2 class="h3"><?= h($ti) ?></h2><p><?= h($in) ?></p><span class="kn-more"><?= t('kn_read') ?> →</span></div>
    </a>
    <?php endforeach; ?>
  </div>
  <div class="wrap narrow"><?= volt_tip('know') ?></div>
</section>
<?php page_foot(); return; }

$a = $A[$slug]; [$ti, $in, $html] = $a[$l];
page_head($ti . ' · wattpack', $in, 'p-know');
?>
<section class="band edu-head kn-head">
  <div class="wrap narrow">
    <p class="crumbs"><a href="<?= u('kennis') ?>"><?= t('kn_h') ?></a></p>
    <h1><?= h($ti) ?></h1>
    <p class="lead"><?= h($in) ?></p>
  </div>
</section>
<article class="band light kn-art">
  <div class="wrap narrow">
    <?= kn_photo($a, 'kn-photo', true) ?>
    <div class="prose"><?= $html ?></div>
    <?= volt_tip('know') ?>
    <p><a class="btn btn-amber" href="<?= u('calculator') ?>"><?= t('kn_calc') ?> →</a> <a class="btn btn-ghost" href="<?= u('kennis') ?>"><?= t('kn_all') ?></a></p>
    <aside class="kn-src"><b><?= t('kn_src') ?></b><ul><?php foreach ($a['src'] as [$n, $url]): ?><li><a href="<?= h($url) ?>" rel="noopener nofollow" target="_blank"><?= h($n) ?></a></li><?php endforeach; ?></ul><small class="muted"><?= t('kn_upd') ?></small></aside>
  </div>
</article>
<?php page_foot();
