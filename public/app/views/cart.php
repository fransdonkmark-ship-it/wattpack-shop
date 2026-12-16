<?php
$c = cart_lines();
page_head(t('cart_h') . ' · wattpack', '', 'p-cart');
?>
<section class="band light cartp">
  <div class="wrap narrow">
    <ol class="costeps"><li aria-current="step"><?= t('co_steps_1') ?></li><li><?= t('co_steps_2') ?></li><li><?= t('co_steps_3') ?></li></ol>
    <h1><?= t('cart_h') ?></h1>
    <?php if (!$c['lines']): ?>
      <div class="empty-cart"><p><?= t('cart_empty') ?></p><a class="btn btn-amber" href="<?= u('shop') ?>"><?= t('nav_shop') ?></a> <a class="btn btn-dark" href="<?= u('calculator') ?>"><?= t('nav_calc') ?></a></div>
    <?php else: ?>
    <form method="post" action="<?= u('winkelmand') ?>" class="cartf">
      <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
      <table class="ctable">
        <thead><tr><th><?= t('cart_prod') ?></th><th><?= t('qty') ?></th><th class="r"><?= t('total') ?></th><th><span class="sr"><?= t('remove') ?></span></th></tr></thead>
        <tbody>
        <?php foreach ($c['lines'] as $l): $p = $l['p']; ?>
          <tr>
            <td><a class="cprod" href="<?= u('product/' . $p['id']) ?>"><span class="cthumb"><?= product_img($p, '', 96) ?></span><span><b><?= h(p_name($p)) ?></b><small><?= eur($l['price']) ?></small><?php if (($po = p_preorder($p)) !== null): ?><small class="ppre"><?= h($po) ?></small><?php endif; ?></span></a></td>
            <td><label class="qty"><span class="sr"><?= t('qty') ?></span><input type="number" name="set[<?= h($p['id']) ?>]" value="<?= (int)$l['qty'] ?>" min="0" max="20" data-qtysubmit></label></td>
            <td class="r"><?= eur($l['sum']) ?></td>
            <td><button class="linkbtn" type="submit" name="del" value="<?= h($p['id']) ?>" aria-label="<?= t('remove') ?> <?= h(p_name($p)) ?>">×</button></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <button class="btn btn-ghost btn-sm nojs" type="submit"><?= t('update') ?></button>
    </form>
    <div class="totals">
      <div><span><?= t('subtotal') ?></span><span><?= eur($c['sub']) ?></span></div>
      <div><span><?= t('shipping') ?> <small class="muted">(<?= t('deliv_threshold') ?>)</small></span><span><?= $c['ship'] > 0 ? eur($c['ship']) : t('free') ?></span></div>
      <div class="tot"><span><?= t('total') ?></span><span><?= eur($c['total']) ?></span></div>
      <div class="muted small"><span><?= vat_on() ? t('incl_vat') : t('no_vat') ?></span><span><?= vat_on() ? eur($c['vat']) : '' ?></span></div>
    </div>
    <?php if (!empty($c['acc_only'])): ?><p class="note note-err"><?= lang() === 'en' ? 'We deliver accessories together with a battery or inverter. Only need an accessory? Email us at ' : 'Accessoires leveren we samen met een batterij of omvormer. Heb je alleen een accessoire nodig? Mail ons via ' ?><a href="mailto:<?= h(settings()['email']) ?>"><?= h(settings()['email']) ?></a>.</p><?php endif; ?>
    <div class="cartbtns"><a class="btn btn-ghost" href="<?= u('shop') ?>">← <?= t('continue') ?></a><?php if (empty($c['acc_only'])): ?><a class="btn btn-amber" href="<?= u('afrekenen') ?>"><?= t('to_checkout') ?> →</a><?php endif; ?></div>
    <?php endif; ?>
  </div>
</section>
<?php page_foot();
