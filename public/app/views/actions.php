<?php
$act = array_values(array_filter(actions(), 'action_active'));
page_head(t('act_h') . ' · wattpack', t('act_p'), 'p-actions');
$msg = $_GET['nl'] ?? '';
?>
<section class="band dark act-head">
  <div class="wrap"><span class="eyebrow"><?= t('act_eyebrow') ?></span><h1><?= t('act_h') ?></h1><p class="lead"><?= t('act_p') ?></p></div>
</section>
<?php if ($act): foreach ($act as $a):
    $ps = array_filter(array_map('product', $a['products'] ?? []), fn($p) => $p && sellable($p));
    $poster = !empty($a['poster']) && preg_match('/^poster-[a-z0-9\-]+\.(jpg|png|webp)$/', $a['poster']) && is_file(media_dir() . '/' . $a['poster']) ? $a['poster'] : '';
    if (!$ps && !$poster) continue;
    $title = lang() === 'en' && !empty($a['title_en']) ? $a['title_en'] : $a['title'];
    $text = lang() === 'en' && !empty($a['text_en']) ? $a['text_en'] : ($a['text'] ?? ''); ?>
<section class="band light act">
  <div class="wrap">
    <?php if ($title !== '' || !empty($a['end'])): ?><div class="act-tag"><?php if ($title !== ''): ?><b><?= h($title) ?></b><?php endif; ?><?php if (!empty($a['end'])): ?><span><?= t('act_until', date('j-n-Y', strtotime($a['end']))) ?></span><?php endif; ?></div><?php endif; ?>
    <?php if ($text): ?><p class="lead"><?= nl2br(h($text)) ?></p><?php endif; ?>
    <?php if ($poster): ?><figure class="act-poster"><img src="/media/<?= h($poster) ?>" alt="<?= h($title !== '' ? $title : 'Wattpack actie') ?>" loading="lazy"></figure><?php endif; ?>
    <?php if ($ps): ?><div class="grid3"><?php foreach ($ps as $p) echo product_card($p); ?></div><?php endif; ?>
  </div>
</section>
<?php endforeach; else: ?>
<section class="band light"><div class="wrap narrow act-empty"><img src="/assets/img/kat-rond.webp" alt="<?= t('mascot_alt') ?>" width="160" height="160"><p class="lead"><?= t('act_none') ?></p></div></section>
<?php endif; ?>
<section class="band petrol nl-band" id="nieuwsbrief">
  <div class="wrap narrow">
    <h2 class="h2"><?= t('nl_h') ?></h2><p><?= t('nl_p') ?></p>
    <?php if (in_array($msg, ['sent', 'confirmed', 'off', 'err'], true)): ?><p class="note note-<?= $msg === 'err' ? 'err' : 'ok' ?>" role="status"><?= t('nl_' . $msg) ?></p><?php endif; ?>
    <?= newsletter_form('acties') ?>
  </div>
</section>
<?php page_foot();
