<?php
$code = (string)($_GET['o'] ?? ''); $tok = (string)($_GET['t'] ?? '');
$o = order($code);
if (!$o || !hash_equals($o['token'] ?? '', $tok)) { not_found(); return; }
if (($o['pay_status'] ?? '') !== 'paid') {
    $fp = fopen(order_file($code) . '.lock', 'c'); flock($fp, LOCK_EX);
    $o = order($code); sync_payment($o); order_save($o); flock($fp, LOCK_UN); fclose($fp);
}
$st = $o['pay_status'];
if (in_array($st, ['canceled', 'expired', 'failed'], true) && !cart() && (($_SESSION['last_order'] ?? '') === $code)) { foreach ($o['items'] as $it) cart_set($it['id'], (int)$it['qty']); }
page_head(t('th_h') . ' · wattpack', '', 'p-thanks');
?>
<section class="band light thanks">
  <div class="wrap narrow">
    <ol class="costeps"><li><?= t('co_steps_1') ?></li><li><?= t('co_steps_2') ?></li><li aria-current="step"><?= t('co_steps_3') ?></li></ol>
    <?php if ($st === 'paid'): ?>
      <div class="th-ok"><svg width="56" height="56" viewBox="0 0 56 56" aria-hidden="true"><circle cx="28" cy="28" r="26" fill="#1E9E61"/><path d="M16 29l8 8 16-17" fill="none" stroke="#fff" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/></svg>
      <h1><?= t('th_h') ?></h1></div>
      <p class="lead"><?= t('th_paid') ?></p>
    <?php elseif (in_array($st, ['canceled', 'expired', 'failed'], true)): ?>
      <h1><?= t('th_fail') ?></h1>
      <p><?= t('th_fail_p') ?></p>
      <p><a class="btn btn-amber" href="<?= u('winkelmand') ?>"><?= t('th_retry') ?></a></p>
    <?php else: ?>
      <h1><?= t('th_h') ?></h1><p class="lead"><?= t('th_open') ?></p>
    <?php endif; ?>
    <dl class="specs small"><div><dt><?= t('th_code') ?></dt><dd><?= h($o['code']) ?></dd></div><div><dt><?= t('total') ?></dt><dd><?= eur($o['total']) ?></dd></div></dl>
    <?php if ($st === 'paid'): ?><p><a class="btn btn-ghost" href="/factuur?o=<?= h(rawurlencode($o['code'])) ?>&amp;t=<?= h(rawurlencode($o['token'])) ?>" target="_blank" rel="noopener"><?= lang() === 'en' ? 'Download invoice (PDF)' : 'Download je factuur (PDF)' ?></a> <span class="muted small"><?= lang() === 'en' ? 'Also attached to your confirmation email.' : 'Je krijgt hem ook in je bevestigingsmail.' ?></span></p><?php endif; ?>
    <?php if ($st === 'paid'): ?>
    <div class="th-next"><img src="/assets/img/kat-rond.webp" alt="<?= t('mascot_alt') ?>" width="110" height="110"><div><h2 class="h3"><?= t('th_next') ?></h2><p><?= t('th_next_p', h(settings()['delivery_days'])) ?></p></div></div>
    <?php endif; ?>
  </div>
</section>
<?php page_foot();
