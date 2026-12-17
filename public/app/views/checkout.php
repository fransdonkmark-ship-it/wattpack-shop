<?php
$c = cart_lines();
if (!$c['lines'] || !empty($c['acc_only'])) { header('Location: ' . u('winkelmand'), true, 303); exit; }
$s = settings();
/* testbestellingen alleen voor jou (ingelogd geweest in beheer op dit apparaat), zodat bezoekers geen nepbestelling plaatsen */
/* ook als de winkel al live staat maar er nog geen livesleutel is, kun jij met de testlink testbestellingen blijven doen */
$open = live() || ($s['mollie_test_key'] !== '' && tester());
$closed = $s['mode'] === 'live' && !$open;
$methods = $open ? mollie_methods() : [];
$v = ['name' => '', 'email' => '', 'phone' => '', 'street' => '', 'postcode' => '', 'city' => '', 'ground' => '1', 'floor' => '', 'lift' => '0', 'note' => '', 'method' => '', 'terms' => '', 'fulfil' => 'ship'];
$err = []; $payErr = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($v as $k => $_) $v[$k] = trim((string)($_POST[$k] ?? ''));
    if (!csrf_ok()) $err['form'] = 1;
    if ($v['fulfil'] !== 'pickup' || empty($s['pickup'])) $v['fulfil'] = 'ship';
    if ($v['fulfil'] === 'pickup') { $c = cart_lines(true); $v['ground'] = '1'; $v['floor'] = ''; }
    if (mb_strlen($v['name']) < 2) $err['name'] = 1;
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $err['email'] = 1;
    if (!preg_match('/^[0-9+\-\s()]{9,20}$/', $v['phone'])) $err['phone'] = 1;
    if (mb_strlen($v['street']) < 4 || !preg_match('/\d/', $v['street'])) $err['street'] = 1;
    $v['postcode'] = strtoupper(preg_replace('/\s+/', '', $v['postcode']));
    if (!preg_match('/^[1-9][0-9]{3}[A-Z]{2}$/', $v['postcode'])) $err['postcode'] = 1;
    if (mb_strlen($v['city']) < 2) $err['city'] = 1;
    if ($v['ground'] === '0' && $v['floor'] === '') $err['floor'] = 1;
    if ($v['terms'] !== '1') $err['terms'] = 1;
    if ($methods && $v['method'] !== '' && !in_array($v['method'], array_column($methods, 'id'), true)) $v['method'] = '';
    if (!$open || $closed) $err['form'] = 1;
    if (!$err && !rate('co:' . ip(), 10, 3600)) $err['form'] = 1;
    if (!$err) {
        $items = [];
        foreach ($c['lines'] as $l) {
            $p = $l['p']; $o = best_offer($p) ?? [];
            $items[] = ['id' => $p['id'], 'sku_own' => $p['sku_own'] ?? '', 'name' => p_name($p) . (($po = p_preorder($p)) !== null ? ' (' . $po . ')' : ''), 'qty' => $l['qty'], 'price' => $l['price'], 'supplier' => $o['supplier'] ?? '', 'sku' => $o['sku'] ?? '',
                'buy_ex' => $o['buy_ex'] ?? null, 'smart_delivery' => !empty($o['smart_delivery']), 'supplier_url' => $o['url'] ?? ''];
        }
        $code = order_code();
        $ord = ['code' => $code, 'token' => bin2hex(random_bytes(12)), 'created' => date('c'), 'lang' => lang(), 'status' => 'open', 'pay_status' => 'open',
            'items' => $items, 'sub' => $c['sub'], 'ship' => $c['ship'], 'total' => round($c['total'], 2), 'vat' => round($c['vat'], 2), 'vat_mode' => $s['vat_mode'],
            'customer' => ['name' => $v['name'], 'email' => $v['email'], 'phone' => $v['phone'], 'street' => $v['street'], 'postcode' => $v['postcode'], 'city' => $v['city'], 'country' => 'NL'],
            'delivery' => ['ground' => $v['ground'] === '1', 'floor' => $v['floor'], 'lift' => $v['lift'] === '1'], 'note' => mb_substr($v['note'], 0, 1000), 'pickup' => $v['fulfil'] === 'pickup',
            'mollie_key_mode' => live() ? 'live' : 'test', 'test' => !live(),
            'camp' => mb_substr(preg_replace('/[^a-z0-9\-_. ·]/u', '', (string)($_POST['camp'] ?? '')), 0, 80)];
        $host = $_SERVER['HTTP_HOST'] ?? '';
        $body = ['amount' => ['currency' => 'EUR', 'value' => number_format($ord['total'], 2, '.', '')], 'description' => 'wattpack ' . $code,
            'redirectUrl' => base_url() . u('bedankt') . '?o=' . $code . '&t=' . $ord['token'], 'locale' => lang() === 'en' ? 'en_US' : 'nl_NL', 'metadata' => ['order' => $code]];
        if (!preg_match('/^(localhost|127\.|\[::1\])/', $host)) $body['webhookUrl'] = base_url() . '/mollie-webhook';
        if ($v['method']) $body['method'] = $v['method'];
        $pay = mollie('POST', '/payments', $body);
        if (empty($pay['_err']) && !empty($pay['_links']['checkout']['href'])) {
            $ord['payment_id'] = $pay['id']; order_save($ord); wp_log("order $code created, payment {$pay['id']}");
            $_SESSION['cart'] = []; $_SESSION['last_order'] = $code;
            header('Location: ' . $pay['_links']['checkout']['href'], true, 303); exit;
        }
        $payErr = t('co_err_pay'); wp_log('mollie create failed: ' . ($pay['_err'] ?? '?'));
    }
}
$f = fn($k) => isset($err[$k]) ? ' aria-invalid="true"' : '';
page_head(t('co_h') . ' · wattpack', '', 'p-checkout');
?>
<section class="band light co">
  <div class="wrap co-grid">
    <div>
      <ol class="costeps"><li><a href="<?= u('winkelmand') ?>"><?= t('co_steps_1') ?></a></li><li aria-current="step"><?= t('co_steps_2') ?></li><li><?= t('co_steps_3') ?></li></ol>
      <h1><?= t('co_h') ?></h1><p class="muted"><?= t('co_noaccount') ?></p>
      <?php if ($closed || !$open): ?><p class="note note-err"><?= t('co_closed') ?></p><?php endif; ?>
      <?php if ($err): ?><p class="note note-err" role="alert"><?= t('co_err') ?></p><?php endif; ?>
      <?php if ($payErr): ?><p class="note note-err" role="alert"><?= h($payErr) ?></p><?php endif; ?>
      <form method="post" action="<?= u('afrekenen') ?>" class="coform" novalidate>
        <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
        <fieldset><legend><?= t('co_you') ?></legend>
          <label class="fld"><span><?= t('co_name') ?></span><input name="name" value="<?= h($v['name']) ?>" autocomplete="name" required<?= $f('name') ?>></label>
          <div class="fld2">
            <label class="fld"><span><?= t('co_email') ?></span><input type="email" name="email" value="<?= h($v['email']) ?>" autocomplete="email" required<?= $f('email') ?>><small class="muted"><?= t('co_email_h', h(settings()['email'])) ?></small></label>
            <label class="fld"><span><?= t('co_phone') ?></span><input type="tel" name="phone" value="<?= h($v['phone']) ?>" autocomplete="tel" required<?= $f('phone') ?>><small class="muted"><?= t('co_phone_h') ?></small></label>
          </div>
        </fieldset>
        <fieldset><legend><?= t('co_addr') ?></legend>
          <label class="fld"><span><?= t('co_street') ?></span><input name="street" value="<?= h($v['street']) ?>" autocomplete="street-address" required<?= $f('street') ?>></label>
          <div class="fld2">
            <label class="fld"><span><?= t('co_pc') ?></span><input name="postcode" value="<?= h($v['postcode']) ?>" autocomplete="postal-code" required maxlength="7"<?= $f('postcode') ?>></label>
            <label class="fld"><span><?= t('co_city') ?></span><input name="city" value="<?= h($v['city']) ?>" autocomplete="address-level2" required<?= $f('city') ?>></label>
          </div>
          <p class="small muted"><?= t('co_nl_only') ?></p>
        </fieldset>
        <?php if (!empty($s['pickup'])): ?>
        <fieldset><legend><?= t('co_fulfil') ?></legend>
          <div class="pills fulfil"><label class="pill"><input type="radio" name="fulfil" value="ship"<?= $v['fulfil'] !== 'pickup' ? ' checked' : '' ?>><span><?= t('co_ship') ?></span></label><label class="pill"><input type="radio" name="fulfil" value="pickup"<?= $v['fulfil'] === 'pickup' ? ' checked' : '' ?>><span><?= t('co_pickup') ?></span></label></div>
          <p class="small muted" data-pickup-note<?= $v['fulfil'] === 'pickup' ? '' : ' hidden' ?>><?= t('co_pickup_p') ?></p>
        </fieldset>
        <?php endif; ?>
        <fieldset class="deliv" data-shiponly<?= $v['fulfil'] === 'pickup' ? ' hidden' : '' ?>><legend><?= t('co_deliv') ?></legend>
          <p class="small"><?= t('co_deliv_p') ?></p>
          <div class="fld"><span><?= t('co_ground') ?></span><div class="pills"><label class="pill"><input type="radio" name="ground" value="1"<?= $v['ground'] === '1' ? ' checked' : '' ?>><span><?= t('yes') ?></span></label><label class="pill"><input type="radio" name="ground" value="0"<?= $v['ground'] === '0' ? ' checked' : '' ?>><span><?= t('no') ?></span></label></div></div>
          <div class="fld2" data-upstairs>
            <label class="fld"><span><?= t('co_floor') ?></span><input name="floor" value="<?= h($v['floor']) ?>" inputmode="numeric" maxlength="3"<?= $f('floor') ?>></label>
            <div class="fld"><span><?= t('co_lift') ?></span><div class="pills"><label class="pill"><input type="radio" name="lift" value="1"<?= $v['lift'] === '1' ? ' checked' : '' ?>><span><?= t('yes') ?></span></label><label class="pill"><input type="radio" name="lift" value="0"<?= $v['lift'] === '0' ? ' checked' : '' ?>><span><?= t('no') ?></span></label></div></div>
          </div>
          <label class="fld"><span><?= t('co_note') ?></span><textarea name="note" rows="2" maxlength="1000"><?= h($v['note']) ?></textarea></label>
        </fieldset>
        <?php if ($methods): ?>
        <fieldset><legend><?= t('co_method') ?></legend>
          <div class="methods">
            <?php foreach ($methods as $m): ?><label class="method"><input type="radio" name="method" value="<?= h($m['id']) ?>"<?= $v['method'] === $m['id'] ? ' checked' : '' ?>><?php if ($m['img']): ?><img src="<?= h($m['img']) ?>" alt="" width="32" height="24"><?php endif; ?><span><?= h($m['name']) ?></span></label><?php endforeach; ?>
          </div>
        </fieldset>
        <?php endif; ?>
        <label class="chk terms"<?= isset($err['terms']) ? ' data-err' : '' ?>><input type="checkbox" name="terms" value="1"<?= $v['terms'] === '1' ? ' checked' : '' ?> required> <span><?= sprintf(t('co_terms'), u('voorwaarden'), u('herroeping')) ?></span></label>
        <button class="btn btn-amber btn-block" type="submit"<?= ($closed || !$open) ? ' disabled' : '' ?>><?= live() ? t('co_pay') : t('co_pay_test') ?> · <?= eur($c['total']) ?></button>
        <p class="small muted"><?= t('co_secure') ?> <?= t('co_obligation') ?></p>
        <?php if (wwk_member()): ?><p class="co-wwk"><a href="<?= h(wwk_url()) ?>" target="_blank" rel="noopener"><?= wwk_mark(22) ?> <?= t('wwk_co') ?></a></p><?php endif; ?>
      </form>
    </div>
    <aside class="co-sum">
      <h2 class="h3"><?= t('co_summary') ?></h2>
      <ul class="sumlist"><?php foreach ($c['lines'] as $l): ?><li><span><?= (int)$l['qty'] ?> × <?= h(p_name($l['p'])) ?><?php if (($po = p_preorder($l['p'])) !== null): ?><small class="ppre"><?= h($po) ?></small><?php endif; ?></span><b><?= eur($l['sum']) ?></b></li><?php endforeach; ?></ul>
      <div class="totals">
        <div><span><?= t('shipping') ?></span><span data-shipcost><?= $v['fulfil'] === 'pickup' ? t('co_pickup') : ($c['ship'] > 0 ? eur($c['ship']) : t('free')) ?></span></div>
        <div class="tot"><span><?= t('total') ?></span><span><?= eur($c['total']) ?></span></div>
        <div class="muted small"><span><?= vat_on() ? t('incl_vat') : t('no_vat') ?></span><span><?= vat_on() ? eur($c['vat']) : '' ?></span></div>
      </div>
      <ul class="checks"><li><?= t('trust_2') ?></li><li><?= t('trust_3') ?></li><li><?php $pre = array_filter(array_map(fn($l) => p_preorder($l['p']), $c['lines'])); echo $pre ? h(reset($pre)) : t('stock', h(delivery_txt())); ?></li></ul>
    </aside>
  </div>
</section>
<?php page_foot();
