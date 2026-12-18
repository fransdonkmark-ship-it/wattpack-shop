<?php
/* wattpack beheer op wattpack.nl/beheer, met wachtwoord en inlogrem. */
declare(strict_types=1);
require dirname(__DIR__) . '/app/lib.php';
$GLOBALS['WP_LANG'] = 'nl';
$host = strtolower($_SERVER['HTTP_HOST'] ?? '');


header('X-Frame-Options: DENY'); header('X-Content-Type-Options: nosniff'); header('Referrer-Policy: no-referrer'); header('X-Robots-Tag: noindex, nofollow');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob: https:; style-src 'self' 'unsafe-inline'; script-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'self'");

/* eigen sessie voor beheer */
session_name('wp_adm');
session_set_cookie_params(['lifetime' => 0, 'path' => '/beheer', 'secure' => !empty($_SERVER['HTTPS']) || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https', 'httponly' => true, 'samesite' => 'Strict']);
session_start();
function acsrf(): string { if (empty($_SESSION['c'])) $_SESSION['c'] = bin2hex(random_bytes(16)); return $_SESSION['c']; }
function acsrf_ok(): bool { $t = $_POST['c'] ?? ''; return is_string($t) && !empty($_SESSION['c']) && hash_equals($_SESSION['c'], $t); }
function authed(): bool { return !empty($_SESSION['ok']) && ($_SESSION['t'] ?? 0) > time() - 8 * 3600 && ($_SESSION['h'] ?? '') === substr(settings()['pass_hash'], -12); }
function go(string $q, string $flash = ''): void { if ($flash) $_SESSION['flash'] = $flash; header('Location: /beheer/' . ($q ? '?' . $q : ''), true, 303); exit; }
function sraw(): array { return wp_read('settings.json'); }
function ssave(array $chg): void { $s = sraw(); foreach ($chg as $k => $v) $s[$k] = $v; settings_save($s); }
function fnum($x): ?float { $x = trim(str_replace(['€', ' '], '', (string)$x)); if ($x === '') return null; if (preg_match('/,\d{1,2}$/', $x)) $x = str_replace(['.', ','], ['', '.'], $x); else $x = str_replace(',', '', $x); return is_numeric($x) ? (float)$x : null; }
$a = fn($n) => '<input type="hidden" name="c" value="' . acsrf() . '"><input type="hidden" name="a" value="' . h($n) . '">';

$p = $_GET['p'] ?? 'dash';
$s = settings();

/* ---------- eerste keer: wachtwoord instellen met eenmalige link ---------- */
$setupFile = dirname(__DIR__) . '/app/setup.json';
if ($s['pass_hash'] === '') {
    $setup = is_file($setupFile) ? json_decode((string)file_get_contents($setupFile), true) : null;
    $tok = (string)($_GET['t'] ?? $_POST['t'] ?? '');
    $valid = $setup && $tok !== '' && time() < (int)$setup['until'] && hash_equals($setup['hash'], hash('sha256', $tok));
    $err = '';
    if ($valid && $_SERVER['REQUEST_METHOD'] === 'POST' && acsrf_ok()) {
        $pw = (string)($_POST['pw'] ?? ''); $pw2 = (string)($_POST['pw2'] ?? '');
        if (mb_strlen($pw) < 12) $err = 'Kies minstens 12 tekens.'; elseif ($pw !== $pw2) $err = 'De twee wachtwoorden zijn niet gelijk.';
        else { ssave(['pass_hash' => password_hash($pw, PASSWORD_DEFAULT)]); @unlink($setupFile); wp_log('beheer: wachtwoord ingesteld'); go('', 'Wachtwoord ingesteld. Log nu in.'); }
    }
    ahead('Beheer instellen');
    if (!$valid) { echo '<div class="login"><h1>Beheer</h1><p>Open de persoonlijke instellink die je van ons hebt gekregen.</p></div>'; afoot(); exit; }
    echo '<form class="login" method="post"><h1>Kies je wachtwoord</h1><p class="mut">Minstens 12 tekens. Een zin van een paar woorden werkt goed.</p>' . ($err ? '<p class="err">' . h($err) . '</p>' : '') .
        '<input type="hidden" name="c" value="' . acsrf() . '"><input type="hidden" name="t" value="' . h($tok) . '"><label>Wachtwoord<input type="password" name="pw" autocomplete="new-password" required minlength="12"></label><label>Nog een keer<input type="password" name="pw2" autocomplete="new-password" required></label><button class="b b-amb">Opslaan</button></form>';
    afoot(); exit;
}

/* ---------- inloggen ---------- */
if ($p === 'uit') { $_SESSION = []; session_destroy(); go(''); }
if (!authed()) {
    $err = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['a'] ?? '') === 'login') {
        if (!acsrf_ok()) $err = 'Sessie verlopen, probeer opnieuw.';
        elseif (!rate('login:' . ip(), 8, 900)) $err = 'Te veel pogingen. Wacht een kwartier.';
        elseif (password_verify((string)($_POST['pw'] ?? ''), $s['pass_hash'])) {
            session_regenerate_id(true); $_SESSION['ok'] = 1; $_SESSION['t'] = time(); $_SESSION['h'] = substr($s['pass_hash'], -12);
            wp_log('beheer: ingelogd vanaf ' . substr(hash('sha256', ip()), 0, 10)); go('');
        } else { $err = 'Wachtwoord klopt niet.'; usleep(400000); }
    }
    ahead('Inloggen');
    echo '<form class="login" method="post"><img src="/assets/img/wattpack-logo-op-zwart.svg" alt="wattpack" width="160"><h1>Beheer</h1>' . (($f = $_SESSION['flash'] ?? '') ? '<p class="ok">' . h($f) . '</p>' : '') . ($err ? '<p class="err">' . h($err) . '</p>' : '') .
        '<input type="hidden" name="c" value="' . acsrf() . '"><input type="hidden" name="a" value="login"><label>Wachtwoord<input type="password" name="pw" autocomplete="current-password" required autofocus></label><button class="b b-amb">Inloggen</button></form>';
    unset($_SESSION['flash']); afoot(); exit;
}
$_SESSION['t'] = time();

/* ---------- download verkopen-export (ZIP met mappen per jaar en maand) ---------- */
if ($p === 'export' && isset($_GET['dl'])) {
    require_once dirname(__DIR__) . '/app/export.php';
    $ym = preg_match('/^\d{4}-\d{2}$/', (string)$_GET['dl']) ? (string)$_GET['dl'] : '';
    $f = export_zip($ym);
    header('Content-Type: application/zip'); header('Content-Disposition: attachment; filename="wattpack-verkopen-' . ($ym ?: 'alles-' . date('Y-m-d')) . '.zip"');
    header('Content-Length: ' . filesize($f)); readfile($f); @unlink($f); exit;
}

/* ---------- acties (POST) ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!acsrf_ok()) go('p=' . urlencode($p), 'Sessie verlopen, probeer opnieuw.');
    $act = $_POST['a'] ?? '';
    if ($act === 'mk_step') { // marktprijzen: één product opnieuw onderzoeken (aangeroepen vanuit beheer.js)
        header('Content-Type: application/json'); header('Cache-Control: no-store'); @set_time_limit(150); session_write_close();
        echo json_encode(mk_update_one((string)($_POST['id'] ?? ''), !empty($_POST['ai'])), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit;
    }
    $P = products();
    switch ($act) {
    case 'mk_done':
        $R = json_decode((string)($_POST['res'] ?? ''), true) ?: [];
        $ch = 0; $cost = 0.0; $fl = 0; foreach ($R as $r) { $ch += count($r['changes'] ?? []); $cost += (float)($r['cost'] ?? 0); $fl += count($r['failed'] ?? []) + (empty($r['ai_error']) ? 0 : 1); }
        $back = preg_replace('/[^a-z0-9=&_]/i', '', (string)($_POST['back'] ?? ''));
        mk_log_write(['at' => date('Y-m-d H:i'), 'n' => count($R), 'changes' => $ch, 'cost' => round($cost, 2), 'ai' => !empty($_POST['ai']), 'res' => array_slice($R, 0, 150)]);
        go('p=markt&run=1' . ($back ? '&' . $back : ''), count($R) . ' producten onderzocht: ' . ($ch ? $ch . ' prijs' . ($ch === 1 ? '' : 'zen') . ' nieuw of gewijzigd.' : 'geen nieuwe of gewijzigde prijzen gevonden.') . ($fl ? ' ' . $fl . ' keer lukte controleren niet, zie hieronder.' : ''));
    case 'mk_key':
        $k = trim((string)($_POST['key'] ?? ''));
        if (!empty($_POST['del'])) { ssave(['anthropic_key' => '']); go('p=markt', 'Sleutel verwijderd. De knop controleert nu alleen de bekende winkelpagina\'s.'); }
        if (!preg_match('/^sk-ant-[A-Za-z0-9_\-]{20,}$/', $k)) go('p=markt', 'Dit lijkt geen Anthropic API-sleutel. Hij begint met sk-ant-.');
        ssave(['anthropic_key' => $k]); go('p=markt', 'Sleutel opgeslagen. De knop zoekt nu ook naar nieuwe winkels.');
    case 'quick': // snelle bewerking in de productlijst
        foreach ((array)($_POST['r'] ?? []) as $id => $r) {
            if (!isset($P[$id])) continue; $x = &$P[$id];
            $np = fnum($r['price'] ?? ''); if ($np !== null && ($_POST['mode'] ?? 'incl') === 'excl' && vat_on()) $np = round($np * (1 + vat_rate() / 100), 2);
            set_price($x, $np);
            foreach (['visible', 'in_calc', 'featured', 'in_stock', 'promoted'] as $k) $x[$k] = !empty($r[$k]);
            unset($x);
        }
        products_save($P); go('p=producten&' . ($_POST['back'] ?? ''), 'Opgeslagen.');
    case 'pkg_promote': // één klik: pakket of product bovenaan zetten of eraf halen
        $id = (string)($_POST['id'] ?? ''); if (!isset($P[$id])) go('p=pakketten');
        $P[$id]['promoted'] = empty($P[$id]['promoted']); $on = $P[$id]['promoted'];
        products_save($P); go('p=' . (($_POST['back'] ?? '') === 'producten' ? 'producten' : 'pakketten'), p_name($P[$id]) . ($on ? ' staat nu bovenaan in de winkel.' : ' staat niet meer bovenaan.'));
    case 'pkg_quick':
        foreach ((array)($_POST['r'] ?? []) as $id => $r) {
            if (!isset($P[$id]) || !is_pkg($P[$id])) continue; $x = &$P[$id];
            $np = fnum($r['price'] ?? ''); if ($np !== null && ($_POST['mode'] ?? 'incl') === 'excl' && vat_on()) $np = round($np * (1 + vat_rate() / 100), 2);
            set_price($x, $np); $x['visible'] = !empty($r['visible']); unset($x);
        }
        products_save($P); go('p=pakketten', 'Pakketten opgeslagen.');
    case 'pkg_save': // nieuw pakket of onderdelen wijzigen
        $id = (string)($_POST['id'] ?? ''); $name = trim((string)($_POST['name'] ?? ''));
        $parts = [];
        foreach ((array)($_POST['part'] ?? []) as $i => $pid) { $pid = (string)$pid; $q = max(1, min(10, (int)($_POST['qty'][$i] ?? 1))); if ($pid !== '' && isset($P[$pid]) && !is_pkg($P[$pid])) $parts[] = ['id' => $pid, 'qty' => $q]; }
        if ($name === '' || count($parts) < 2) go('p=pakketten&edit=' . urlencode($id ?: 'new'), 'Geef het pakket een naam en kies minstens twee onderdelen.');
        $sup = isset(suppliers()[$_POST['supplier'] ?? '']) ? (string)$_POST['supplier'] : 'apex';
        $np = fnum($_POST['price'] ?? '');
        if ($id === '' || !isset($P[$id])) {
            $id = 'pakket-' . trim(preg_replace('/[^a-z0-9]+/', '-', mb_strtolower($name)), '-'); $base = $id; $n = 2; while (isset($P[$id])) $id = $base . '-' . $n++;
            $P[$id] = ['id' => $id, 'type' => 'pakket', 'func' => '', 'visible' => true, 'in_stock' => true, 'in_calc' => false, 'featured' => false, 'promoted' => false, 'sku_own' => '', 'comp' => [], 'price' => null, 'price_log' => [], 'updated' => date('Y-m-d')];
        }
        $x = &$P[$id];
        $x['name'] = $name; $x['brand'] = $P[$parts[0]['id']]['brand']; $x['bundle'] = $parts; $x['supplier_pref'] = $sup;
        $txt = implode(' + ', array_map(fn($pt) => ($pt['qty'] > 1 ? $pt['qty'] . '× ' : '') . $P[$pt['id']]['name'], $parts));
        if (trim((string)($_POST['intro_nl'] ?? '')) !== '') $x['intro_nl'] = trim((string)$_POST['intro_nl']); elseif (empty($x['intro_nl'])) $x['intro_nl'] = 'Compleet pakket: ' . $txt . '. Alles komt in één levering, en je betaalt minder dan wanneer je de onderdelen los koopt.';
        if (empty($x['intro_en'])) $x['intro_en'] = 'Complete bundle: ' . $txt . '. Everything arrives in one delivery, and you pay less than buying the parts separately.';
        set_price($x, $np); $x['updated'] = date('Y-m-d'); unset($x);
        products_save($P); go('p=pakketten', 'Pakket ' . $name . ' opgeslagen.');
    case 'product':
        $id = (string)$_POST['id']; if (!isset($P[$id])) go('p=producten');
        $x = &$P[$id];
        foreach (['p1', 'sku_own', 'ean', 'manual_url', 'manual_lang', 'name', 'brand', 'type', 'func', 'system', 'phase', 'ip', 'chem', 'intro_nl', 'intro_en', 'expansion_id', 'expansion_for', 'price_note', 'supplier_pref'] as $k) if (isset($_POST[$k])) $x[$k] = trim((string)$_POST[$k]);
        foreach (['cap_kwh', 'max_kwh', 'power_w', 'socket_w', 'cycles', 'warranty_y', 'weight_kg'] as $k) if (isset($_POST[$k])) $x[$k] = fnum($_POST[$k]);
        foreach (['plugin', 'installer', 'backup', 'pv_direct', 'visible', 'in_calc', 'featured', 'in_stock'] as $k) $x[$k] = !empty($_POST[$k]);
        if (!empty($x['manual_url']) && !preg_match('#^https://#', $x['manual_url'])) $x['manual_url'] = '';
        if (isset($x['ean'])) { $x['ean'] = preg_replace('/\D/', '', $x['ean']); if ($x['ean'] !== '' && !preg_match('/^\d{8,14}$/', $x['ean'])) go('p=product&id=' . urlencode($id), 'Een EAN-code heeft 8 tot 14 cijfers.'); }
        foreach ($P as $oid => $o) if ($oid !== $id && !empty($x['sku_own']) && ($o['sku_own'] ?? '') === $x['sku_own']) go('p=product&id=' . urlencode($id), 'Artikelnummer ' . $x['sku_own'] . ' is al in gebruik bij ' . p_name($o) . '.');
        $np = fnum($_POST['price'] ?? ''); if ($np !== null && ($_POST['mode'] ?? 'incl') === 'excl' && vat_on()) $np = round($np * (1 + vat_rate() / 100), 2);
        set_price($x, $np);
        foreach ($x['offers'] as $i => &$o) { $o['buy_ex'] = fnum($_POST['buy'][$i] ?? ''); $o['sku'] = trim((string)($_POST['sku'][$i] ?? $o['sku'])); $o['smart_delivery'] = !empty($_POST['sd'][$i]); } unset($o);
        $comp = [];
        foreach ((array)($_POST['comp'] ?? []) as $c) { $pr = fnum($c['price'] ?? ''); if (trim((string)($c['shop'] ?? '')) === '' || $pr === null) continue; $old = []; foreach ($x['comp'] ?? [] as $oc) if (mk_key((string)$oc['shop']) === mk_key(trim($c['shop']))) $old = $oc;
            $row = ['shop' => trim($c['shop']), 'price' => $pr, 'url' => filter_var($c['url'] ?? '', FILTER_VALIDATE_URL) ?: '', 'date' => $c['date'] ?: date('Y-m-d'), 'note' => trim((string)($c['note'] ?? ''))] + $old;
            if ($old && abs((float)($old['price'] ?? 0) - $pr) > 0.009) { $row['src'] = 'handmatig'; unset($row['stock']); }
            $comp[] = $row; }
        $x['comp'] = $comp; $x['updated'] = date('Y-m-d');
        $sm = (string)($_POST['stack_mode'] ?? '');
        if (in_array($sm, ['unit', 'module'], true)) {
            $x['stack'] = ['mode' => $sm, 'mod_id' => trim((string)($_POST['stack_mod_id'] ?? '')), 'max' => max(1, min(12, (int)($_POST['stack_max'] ?? 4))), 'min' => max(0, min(4, (int)($_POST['stack_min'] ?? ($sm === 'module' ? 1 : 0)))),
                           'label' => trim((string)($_POST['stack_label'] ?? '')), 'base_id' => trim((string)($_POST['stack_base_id'] ?? ''))];
        } elseif (isset($_POST['stack_mode'])) $x['stack'] = null;
        unset($x); products_save($P); go('p=product&id=' . urlencode($id), 'Product opgeslagen.');
    case 'brand':
        $B = brands(); $k = (string)($_POST['key'] ?? ''); $new = $k === '';
        if ($new) { $k = trim((string)($_POST['name'] ?? '')); if ($k === '' || isset($B[$k])) go('p=merken', 'Vul een nieuwe, unieke merknaam in.'); $B[$k] = ['name' => $k, 'logo' => '']; }
        if (!isset($B[$k])) go('p=merken');
        $b = &$B[$k];
        foreach (['name', 'web', 'about_nl', 'about_en', 'story_nl', 'story_en', 'support', 'warranty'] as $f) if (isset($_POST[$f])) $b[$f] = trim((string)$_POST[$f]);
        if (isset($_POST['rv_form'])) {
            $sc = fnum($_POST['rv_score'] ?? ''); $url = trim((string)($_POST['rv_url'] ?? ''));
            if ($url !== '' && !preg_match('#^https://#', $url)) $url = 'https://' . preg_replace('#^https?://#', '', $url);
            $dt = (string)($_POST['rv_date'] ?? ''); if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dt)) $dt = date('Y-m-d');
            $b['rv'] = ['score' => $sc !== null ? max(0, min(5, round($sc, 1))) : null, 'count' => max(0, (int)preg_replace('/\D/', '', (string)($_POST['rv_count'] ?? ''))), 'url' => $url,
                'label' => trim((string)($_POST['rv_label'] ?? '')) ?: 'Trustpilot', 'date' => $dt, 'show' => !empty($_POST['rv_show'])];
        }
        if ($b['name'] === '') $b['name'] = $k;
        if (!empty($b['web']) && !preg_match('#^https://#', $b['web'])) $b['web'] = 'https://' . preg_replace('#^https?://#', '', $b['web']);
        $msg = 'Merk opgeslagen.';
        $tmp = $_FILES['logo']['tmp_name'] ?? '';
        if ($tmp && is_uploaded_file($tmp)) {
            if ($_FILES['logo']['size'] > 4 << 20) $msg = 'Logo te groot (max 4 MB).';
            elseif ($fn = img_store((string)file_get_contents($tmp), 'logo-' . $k, 800)) {
                if (!empty($b['logo'])) @unlink(media_dir() . '/' . basename($b['logo']));
                $b['logo'] = $fn; $b['logo_license'] = trim((string)($_POST['logo_license'] ?? '')) ?: 'eigen upload ' . date('Y-m-d'); $msg = 'Logo vervangen. Het staat nu overal op de site.';
            } else $msg = 'Geen geldig logo (png, jpg of webp).';
        }
        if (!empty($_POST['logo_del']) && !empty($b['logo'])) { @unlink(media_dir() . '/' . basename($b['logo'])); $b['logo'] = ''; $msg = 'Logo verwijderd; de site toont nu de merknaam als tekst.'; }
        unset($b); brands_save($B); go('p=merken#m-' . rawurlencode($k), $msg);

    case 'img_up':
        $id = (string)$_POST['id']; if (!isset($P[$id])) go('p=producten');
        $n = 0;
        foreach ((array)($_FILES['f']['tmp_name'] ?? []) as $i => $tmp) {
            if (!is_uploaded_file($tmp) || $_FILES['f']['size'][$i] > 8 << 20) continue;
            $f = store_image((string)file_get_contents($tmp), $id); if (!$f) continue;
            $P[$id]['images'][] = ['file' => $f, 'source' => trim((string)($_POST['source'] ?? '')) ?: 'eigen upload', 'license' => trim((string)($_POST['license'] ?? '')), 'added' => date('Y-m-d')]; $n++;
        }
        products_save($P); go('p=product&id=' . urlencode($id) . '#fotos', $n ? "$n foto('s) toegevoegd." : 'Geen geldige afbeelding (jpg, png of webp, max 8 MB).');
    case 'img_import':
        $id = (string)$_POST['id']; $i = (int)$_POST['i']; if (!isset($P[$id]['image_sources'][$i])) go('p=producten');
        if (empty($_POST['ok'])) go('p=product&id=' . urlencode($id) . '#fotos', 'Vink eerst aan dat je toestemming hebt van de leverancier of fabrikant.');
        $src = &$P[$id]['image_sources'][$i];
        $data = fetch_image($src['url']);
        $f = $data ? store_image($data, $id) : null;
        if ($f) { $P[$id]['images'][] = ['file' => $f, 'source' => $src['url'], 'license' => 'Toestemming ' . supplier_name($src['supplier']) . ' (' . trim((string)($_POST['note'] ?? '')) . ')', 'added' => date('Y-m-d')]; $src['status'] = 'geimporteerd'; $src['permission'] = trim((string)($_POST['note'] ?? '')) . ' · ' . date('Y-m-d'); }
        unset($src); products_save($P); go('p=product&id=' . urlencode($id) . '#fotos', $f ? 'Foto overgenomen.' : 'Ophalen lukte niet. Download de foto zelf en upload hem.');
    case 'img':
        $id = (string)$_POST['id']; $i = (int)$_POST['i']; $im = &$P[$id]['images']; if (!isset($im[$i])) go('p=producten');
        $do = $_POST['do'] ?? '';
        if ($do === 'cover') $P[$id]['cover'] = $i;
        if ($do === 'up' && $i > 0) { [$im[$i - 1], $im[$i]] = [$im[$i], $im[$i - 1]]; fix_cover($P[$id], $i, $i - 1); }
        if ($do === 'down' && $i < count($im) - 1) { [$im[$i + 1], $im[$i]] = [$im[$i], $im[$i + 1]]; fix_cover($P[$id], $i, $i + 1); }
        if ($do === 'del') { @unlink(media_dir() . '/' . basename($im[$i]['file'])); array_splice($im, $i, 1); $c = (int)($P[$id]['cover'] ?? 0); if ($c >= $i && $c > 0) $P[$id]['cover'] = $c - 1; }
        unset($im); products_save($P); go('p=product&id=' . urlencode($id) . '#fotos');
    case 'sd_imgs': // alle SolarDeals-foto's in één keer overnemen
        if (empty($_POST['ok']) || trim((string)($_POST['note'] ?? '')) === '') go('p=leveranciers#solardeals', 'Vink aan dat je toestemming hebt en vul in van wie en wanneer.');
        $r = solardeals_imgs_import(trim((string)$_POST['note']), !empty($_POST['all']));
        go('p=leveranciers#solardeals', $r['done'] . ' foto\'s overgenomen' . ($r['fail'] ? ', ' . $r['fail'] . ' lukten niet' : '') . ($r['left'] ? '. Nog ' . $r['left'] . ' te gaan: klik nog een keer.' : '.'));
    case 'supplier':
        $S = suppliers(); $k = (string)$_POST['k']; if (!isset($S[$k])) go('p=leveranciers');
        foreach (['address', 'phone', 'email', 'web', 'account', 'dropship', 'notes', 'delivery_days'] as $f) if (isset($_POST[$f])) $S[$k][$f] = trim((string)$_POST[$f]);
        foreach (['ship_ex', 'ship_extra_ex', 'ship_heavy_ex', 'ship_heavy_extra_ex', 'ship_inverter_ex'] as $f) if (isset($_POST[$f])) $S[$k][$f] = fnum($_POST[$f]) ?? 0;
        wp_write('suppliers.json', $S); go('p=leveranciers', 'Leverancier opgeslagen.');
    case 'order':
        $o = order((string)$_POST['code']); if (!$o) go('p=bestellingen');
        if (isset($_POST['status'])) $o['status'] = (string)$_POST['status'];
        $o['supplier_ref'] = trim((string)($_POST['supplier_ref'] ?? '')); $o['admin_note'] = trim((string)($_POST['admin_note'] ?? ''));
        $o['log'][] = date('c') . ' status ' . $o['status']; order_save($o); go('p=bestelling&code=' . $o['code'], 'Bestelling bijgewerkt.');
    case 'order_del':
        $o = order((string)($_POST['code'] ?? '')); if (!$o) go('p=bestellingen');
        if (!order_deletable($o)) go('p=bestelling&code=' . $o['code'], 'Deze bestelling is betaald en heeft een factuur. Die moet je 7 jaar bewaren, dus verwijderen kan niet.');
        if (empty($_POST['sure'])) go('p=bestelling&code=' . $o['code'], 'Vink eerst aan dat je hem echt wilt verwijderen.');
        @unlink(order_file($o['code'])); go('p=bestellingen', 'Bestelling ' . $o['code'] . ' verwijderd.');
    case 'order_del_tests':
        if (empty($_POST['sure'])) go('p=bestellingen', 'Vink eerst aan dat je ze echt wilt verwijderen.');
        $n = 0; foreach (orders() as $o) if (!empty($o['test']) && @unlink(order_file($o['code']))) $n++;
        go('p=bestellingen', $n . ' testbestelling' . ($n === 1 ? '' : 'en') . ' verwijderd.');
    case 'stock_check':
        /* duurt een paar minuten (Apex remt snelle verzoeken af): eerst terug naar de pagina, dan op de achtergrond controleren */
        require_once dirname(__DIR__) . '/app/stock.php'; @set_time_limit(600); ignore_user_abort(true);
        $_SESSION['flash'] = 'Voorraadcontrole gestart. Dat duurt ongeveer 2 minuten; ververs daarna deze pagina. Wijzigingen krijg je ook per mail.';
        header('Location: /beheer/?p=producten', true, 303); header('Content-Length: 0'); session_write_close();
        if (function_exists('litespeed_finish_request')) litespeed_finish_request(); elseif (function_exists('fastcgi_finish_request')) fastcgi_finish_request(); else flush();
        stock_check(); exit;
    case 'poster_up':
        $tmp = $_FILES['f']['tmp_name'] ?? ''; $back = ($_POST['ajax'] ?? '') === '1';
        $ok = is_string($tmp) && is_uploaded_file($tmp) && ($_FILES['f']['size'] ?? 0) <= 15 << 20 && ($info = @getimagesize($tmp)) && isset(['image/jpeg' => 1, 'image/png' => 1, 'image/webp' => 1][$info['mime']]);
        if (!$ok) { if ($back) { http_response_code(400); exit; } go('p=posters', 'Dit bestand kan niet: kies een JPG, PNG of WebP van maximaal 15 MB.'); }
        $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$info['mime']];
        $file = 'poster-' . date('Ymd') . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
        move_uploaded_file($tmp, media_dir() . '/' . $file);
        $name = trim((string)($_POST['name'] ?? '')) ?: pathinfo((string)($_FILES['f']['name'] ?? 'poster'), PATHINFO_FILENAME);
        $PO = posters(); array_unshift($PO, ['file' => $file, 'name' => mb_substr($name, 0, 80), 'w' => $info[0], 'h' => $info[1], 'at' => date('c')]); wp_write('posters.json', $PO);
        if ($back) { header('Content-Type: application/json'); echo json_encode(['ok' => 1, 'file' => $file]); exit; }
        go('p=posters#mijn', 'Poster opgeslagen.');
    case 'bg_up':
        $tmp = $_FILES['f']['tmp_name'] ?? '';
        $ok = is_string($tmp) && is_uploaded_file($tmp) && ($_FILES['f']['size'] ?? 0) <= 15 << 20 && ($info = @getimagesize($tmp)) && isset(['image/jpeg' => 1, 'image/png' => 1, 'image/webp' => 1][$info['mime']]);
        if (!$ok) go('p=posters', 'Dit bestand kan niet: kies een JPG, PNG of WebP van maximaal 15 MB.');
        $file = 'bg-' . date('Ymd') . '-' . bin2hex(random_bytes(4)) . '.' . ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$info['mime']];
        move_uploaded_file($tmp, media_dir() . '/' . $file);
        $BG = wp_read('poster_bgs.json', []); array_unshift($BG, ['file' => $file, 'name' => mb_substr(trim((string)($_POST['name'] ?? '')) ?: pathinfo((string)($_FILES['f']['name'] ?? 'foto'), PATHINFO_FILENAME), 0, 60), 'at' => date('c')]); wp_write('poster_bgs.json', $BG);
        go('p=posters', 'Achtergrondfoto toegevoegd. Kies hem bij Achtergrondfoto.');
    case 'bg_del':
        $f = (string)($_POST['file'] ?? ''); $BG = array_values(array_filter(wp_read('poster_bgs.json', []), fn($q) => $q['file'] !== $f));
        if (preg_match('/^bg-[a-z0-9\-]+\.(jpg|png|webp)$/', $f)) @unlink(media_dir() . '/' . $f);
        wp_write('poster_bgs.json', $BG); go('p=posters', 'Achtergrondfoto verwijderd.');
    case 'poster_del':
        $f = (string)($_POST['file'] ?? ''); $PO = posters();
        $PO = array_values(array_filter($PO, fn($q) => $q['file'] !== $f));
        if (preg_match('/^poster-[a-z0-9\-]+\.(jpg|png|webp)$/', $f)) @unlink(media_dir() . '/' . $f);
        wp_write('posters.json', $PO); go('p=posters#mijn', 'Poster verwijderd.');
    case 'order_sync':
        $o = order((string)$_POST['code']); if ($o) { sync_payment($o); order_save($o); } go('p=bestelling&code=' . ($o['code'] ?? ''), 'Betaalstatus opgehaald bij Mollie.');
    case 'action_toggle':
        $A = actions(); $i = (int)($_POST['i'] ?? -1);
        if (isset($A[$i])) { $A[$i]['active'] = empty($A[$i]['active']); if ($A[$i]['active'] && !empty($A[$i]['end']) && strtotime($A[$i]['end'] . ' 23:59:59') < time()) $A[$i]['end'] = ''; actions_save($A); }
        go('p=acties', isset($A[$i]) ? (!empty($A[$i]['active']) ? 'Actie staat aan.' : 'Actie staat uit.') : 'Actie niet gevonden.');
    case 'poster_act':
        $f = (string)($_POST['file'] ?? ''); $A = actions(); $hit = null;
        foreach ($A as $k => $r) if (($r['poster'] ?? '') === $f) $hit = $k;
        if ($hit !== null) { $A[$hit]['active'] = empty($A[$hit]['active']); actions_save($A); go('p=posters#mijn', !empty($A[$hit]['active']) ? 'Poster staat op de actiepagina.' : 'Poster van de actiepagina gehaald.'); }
        if (!preg_match('/^poster-[a-z0-9\-]+\.(jpg|png|webp)$/', $f)) go('p=posters#mijn', 'Poster niet gevonden.');
        $A[] = ['title' => '', 'title_en' => '', 'text' => '', 'text_en' => '', 'type' => 'poster', 'poster' => $f, 'value' => 0, 'start' => date('Y-m-d'), 'end' => '', 'products' => [], 'active' => true];
        actions_save($A); go('p=posters#mijn', 'Poster staat op de actiepagina. Producten erbij zetten kan bij Acties.');
    case 'action':
        $A = actions(); $i = $_POST['i'] === '' ? null : (int)$_POST['i'];
        if (($_POST['do'] ?? '') === 'del' && $i !== null) { array_splice($A, $i, 1); actions_save($A); go('p=acties', 'Actie verwijderd.'); }
        $back = 'p=acties&i=' . ($i ?? 'new');
        $row = ['title' => trim((string)($_POST['title'] ?? '')), 'title_en' => trim((string)($_POST['title_en'] ?? '')), 'text' => trim((string)($_POST['text'] ?? '')), 'text_en' => trim((string)($_POST['text_en'] ?? '')),
            'type' => in_array($_POST['type'] ?? '', ['price', 'percent', 'feature', 'poster'], true) ? $_POST['type'] : 'percent', 'poster' => preg_match('/^poster-[a-z0-9\-]+\.(jpg|png|webp)$/', (string)($_POST['poster'] ?? '')) ? (string)$_POST['poster'] : '', 'value' => fnum($_POST['value'] ?? '') ?? 0, 'start' => (string)($_POST['start'] ?? '') ?: date('Y-m-d'), 'end' => (string)($_POST['end'] ?? ''),
            'products' => array_values(array_filter((array)($_POST['products'] ?? []), fn($id) => isset($P[$id]))), 'active' => !empty($_POST['active'])];
        if ($row['type'] === 'poster' && $row['poster'] === '') go($back, 'Kies een poster, of upload er eerst een onder Posters.');
        if ($row['type'] !== 'poster' && !$row['products']) go($back, 'Kies minstens één product of pakket.');
        if ($row['type'] === 'price' && count($row['products']) > 1) go($back, 'Een vaste actieprijs kan maar voor één product. Kies een percentage voor meer producten.');
        if (action_discount($row)) foreach ($row['products'] as $id) { $bp = base_price($P[$id]); $np = $row['type'] === 'price' ? $row['value'] : ($bp ?? 0) * (1 - $row['value'] / 100);
            if ($bp === null || $np >= $bp) go($back, 'De actieprijs van ' . p_name($P[$id]) . ' is niet lager dan de gewone prijs. Dat mag geen actie heten.'); }
        if ($i !== null) foreach (['key', 'ref'] as $k) if (isset($A[$i][$k]) && $row['type'] === ($A[$i]['type'] ?? '') && $row['products'] === ($A[$i]['products'] ?? [])) $row[$k] = $A[$i][$k];
        if ($i === null) $A[] = $row; else $A[$i] = $row;
        actions_save($A); go('p=acties', 'Actie opgeslagen.');
    case 'promo_preview': // live voorbeeld in beheer: kaart opbouwen uit het formulier zonder op te slaan
        header('Content-Type: text/html; charset=utf-8'); header('Cache-Control: no-store');
        $r = promo_from_post($P, promos()); echo promo_card($r); exit;
    case 'promo_toggle':
        $L = promos(); foreach ($L as &$r) if ($r['id'] === ($_POST['id'] ?? '')) { $r['active'] = empty($r['active']); $on = $r['active']; if ($on && !empty($r['end']) && strtotime($r['end'] . ' 23:59:59') < time()) $r['end'] = ''; } unset($r);
        promos_save($L); go('p=promoties', isset($on) ? ($on ? 'Promotie staat aan.' : 'Promotie staat uit.') : 'Promotie niet gevonden.');
    case 'promo_copy':
        $L = promos(); foreach ($L as $r) if ($r['id'] === ($_POST['id'] ?? '')) { $r['id'] = 'promo-' . bin2hex(random_bytes(4)); $r['name'] = 'Kopie van ' . ($r['name'] ?: $r['title']); $r['active'] = false; $L[] = $r; promos_save($L); go('p=promoties&id=' . $r['id'], 'Kopie gemaakt. Hij staat nog uit.'); }
        go('p=promoties');
    case 'promo':
        $L = promos(); $id = (string)($_POST['id'] ?? '');
        if (($_POST['do'] ?? '') === 'del') { $L = array_values(array_filter($L, fn($r) => $r['id'] !== $id)); promos_save($L); go('p=promoties', 'Promotie verwijderd.'); }
        $r = promo_from_post($P, $L); $back = 'p=promoties&id=' . urlencode($r['id'] ?: 'new');
        if ($r['title'] === '' && $r['product'] === '') go($back, 'Kies een product of vul een titel in.');
        if ($r['end'] !== '' && $r['end'] < $r['start']) go($back, 'De einddatum ligt voor de startdatum.');
        if ($r['id'] === '') $r['id'] = 'promo-' . bin2hex(random_bytes(4));
        $msg = 'Promotie opgeslagen.';
        $tmp = $_FILES['img']['tmp_name'] ?? '';
        if (is_string($tmp) && $tmp !== '' && is_uploaded_file($tmp)) {
            if (($_FILES['img']['size'] ?? 0) > 15 << 20 || !($fn = img_store((string)file_get_contents($tmp), 'promo-' . $r['id'], 1200))) $msg .= ' De foto kon niet: kies een JPG, PNG of WebP van maximaal 15 MB.';
            else { $r['image'] = $fn; }
        }
        $tmp = $_FILES['bgf']['tmp_name'] ?? '';
        if (is_string($tmp) && $tmp !== '' && is_uploaded_file($tmp)) {
            if (($_FILES['bgf']['size'] ?? 0) > 15 << 20 || !($fn = img_store((string)file_get_contents($tmp), 'bg-promo', 2000))) $msg .= ' De achtergrondfoto kon niet: kies een JPG, PNG of WebP van maximaal 15 MB.';
            else { $BG = wp_read('poster_bgs.json', []); array_unshift($BG, ['file' => $fn, 'name' => mb_substr(pathinfo((string)($_FILES['bgf']['name'] ?? 'foto'), PATHINFO_FILENAME), 0, 60), 'at' => date('c')]); wp_write('poster_bgs.json', $BG); $r['bgimg'] = '/media/' . $fn; if ($r['layout'] === 'strip') $r['layout'] = 'wide'; }
        }
        $hit = false; foreach ($L as $i => $o) if ($o['id'] === $r['id']) { $L[$i] = $r; $hit = true; }
        if (!$hit) $L[] = $r;
        promos_save($L);
        $st = promo_status($r);
        go('p=promoties&id=' . urlencode($r['id']), $msg . ($st === 'zichtbaar' ? ' Hij staat nu op de openingspagina.' : ' Status: ' . $st . '.'));
    case 'camp_spent': // uitgegeven per campagne bijwerken (overgenomen uit Google Ads en Meta Ads Manager)
        require_once dirname(__DIR__) . '/app/campaigns.php';
        $L = campaigns(); $n = 0;
        foreach ($L as &$c) { $v = fnum($_POST['spent'][$c['id']] ?? ''); if ($v !== null && abs($v - (float)$c['spent']) > 0.004) { $c['spent'] = round(max(0, $v), 2); $c['spent_at'] = date('Y-m-d H:i'); $n++; } } unset($c);
        campaigns_save($L); go('p=campagnes', $n ? 'Uitgaven bijgewerkt.' : 'Niets veranderd.');
    case 'camp_save':
        require_once dirname(__DIR__) . '/app/campaigns.php';
        $L = campaigns(); $id = (string)($_POST['id'] ?? '');
        if (($_POST['do'] ?? '') === 'del') { $L = array_values(array_filter($L, fn($c) => $c['id'] !== $id)); campaigns_save($L); go('p=campagnes', 'Campagne verwijderd.'); }
        $c = ['id' => $id, 'code' => mb_substr(trim((string)($_POST['code'] ?? '')), 0, 12), 'platform' => isset(camp_platforms()[$_POST['platform'] ?? '']) ? (string)$_POST['platform'] : 'google',
            'name' => mb_substr(trim((string)($_POST['name'] ?? '')), 0, 120), 'budget' => round(max(0, fnum($_POST['budget'] ?? '') ?? 0), 2), 'spent' => round(max(0, fnum($_POST['spent'] ?? '') ?? 0), 2),
            'match' => mb_substr(trim(preg_replace('/\s*,\s*/', ', ', strtolower((string)($_POST['match'] ?? '')))), 0, 200), 'note' => mb_substr(trim((string)($_POST['note'] ?? '')), 0, 300), 'paused' => !empty($_POST['paused'])];
        foreach (['start', 'end'] as $k) { $d = (string)($_POST[$k] ?? ''); $c[$k] = preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) ? $d : ''; }
        if ($c['name'] === '') go('p=campagnes&id=' . urlencode($id ?: 'new'), 'Geef de campagne een naam.');
        if ($c['start'] !== '' && $c['end'] !== '' && $c['end'] < $c['start']) go('p=campagnes&id=' . urlencode($id ?: 'new'), 'De einddatum ligt voor de startdatum.');
        $old = null; foreach ($L as $o) if ($o['id'] === $id) $old = $o;
        $c['spent_at'] = $old ? (abs((float)$old['spent'] - $c['spent']) < 0.005 ? (string)($old['spent_at'] ?? '') : date('Y-m-d H:i')) : ($c['spent'] > 0 ? date('Y-m-d H:i') : '');
        if (!$old) { $c['id'] = 'c-' . bin2hex(random_bytes(4)); $L[] = $c; } else foreach ($L as $i => $o) if ($o['id'] === $id) $L[$i] = $c;
        campaigns_save($L); go('p=campagnes', 'Campagne ' . ($c['code'] !== '' ? $c['code'] . ' ' : '') . 'opgeslagen.');
    case 'settings':
        $chg = [];
        foreach (['company', 'owner', 'kvk', 'btw_nr', 'address', 'postcode_city', 'phone', 'whatsapp', 'hours', 'email', 'iban', 'delivery_days', 'mail_from', 'admin_email', 'instagram', 'facebook', 'review_name', 'review_url', 'review_score', 'review_count'] as $k) if (isset($_POST[$k])) $chg[$k] = trim((string)$_POST[$k]);
        if (($chg['review_url'] ?? '') !== '' && !preg_match('#^https://#', $chg['review_url'])) $chg['review_url'] = '';
        $chg['vat_mode'] = ($_POST['vat_mode'] ?? 'btw') === 'kor' ? 'kor' : 'btw';
        foreach (['ship_fee', 'free_from', 'return_cost', 'redelivery_max'] as $k) $chg[$k] = fnum($_POST[$k] ?? '') ?? 0;
        $chg['noindex'] = !empty($_POST['noindex']); $chg['pickup'] = !empty($_POST['pickup']); $chg['whatsapp_off'] = !empty($_POST['whatsapp_off']); $chg['wwk_on'] = !empty($_POST['wwk_on']);
        if (isset($_POST['wwk_id'])) $chg['wwk_id'] = preg_replace('/\D/', '', (string)$_POST['wwk_id']);
        if (isset($_POST['wwk_delay'])) $chg['wwk_delay'] = max(0, min(60, (int)$_POST['wwk_delay']));
        $wk = trim((string)($_POST['wwk_key'] ?? '')); if ($wk !== '') { if (!preg_match('/^[a-f0-9]{16,64}$/i', $wk)) go('p=instellingen', 'Dit lijkt geen WebwinkelKeur API key. Kopieer hem bij API voor ontwikkelaars.'); $chg['wwk_key'] = $wk; @unlink(wp_dir() . '/wwk_summary.json'); }
        $tk = trim((string)($_POST['mollie_test_key'] ?? '')); $lk = trim((string)($_POST['mollie_live_key'] ?? ''));
        if ($tk !== '') { if (!preg_match('/^test_[A-Za-z0-9]{20,}$/', $tk)) go('p=instellingen', 'De testsleutel begint met test_. Controleer hem in je Mollie-dashboard.'); $chg['mollie_test_key'] = $tk; $chg['mollie_methods'] = []; }
        if ($lk !== '') { if (!preg_match('/^live_[A-Za-z0-9]{20,}$/', $lk)) go('p=instellingen', 'De livesleutel begint met live_.'); $chg['mollie_live_key'] = $lk; $chg['mollie_methods'] = []; }
        $sp = (string)($_POST['smtp_pass'] ?? ''); if ($sp !== '') $chg['smtp_pass'] = $sp; if (!empty($_POST['smtp_clear'])) $chg['smtp_pass'] = '';
        $mode = ($_POST['mode'] ?? 'test') === 'live' ? 'live' : 'test';
        $chg['mode'] = $mode; ssave($chg);
        $msg = 'Instellingen opgeslagen.';
        if ($mode === 'live' && !live()) $msg .= ' Let op: live staat aan, maar de winkel neemt pas bestellingen aan als KvK, adres en livesleutel zijn ingevuld.';
        go('p=instellingen', $msg);
    case 'mail_test':
        $to = settings()['admin_email'] ?: settings()['email'];
        $ok = send_mail($to, 'Testmail Wattpack', "Dit is een testmail vanuit beheer, verstuurd op " . date('d-m-Y H:i') . ".\n\nKomt deze in je inbox, dan is de mail goed ingesteld.\n\nWattpack");
        $last = ''; foreach (array_reverse(glob(wp_dir() . '/log/*.log') ?: []) as $lf) { foreach (array_reverse(file($lf) ?: []) as $l) if (str_contains($l, 'smtp mislukt')) { $last = trim(substr($l, 26)); break 2; } break; }
        go('p=instellingen', ($ok ? 'Testmail verstuurd naar ' . $to . (settings()['smtp_pass'] ? ' via de mailbox.' : ' via de server (zonder mailboxwachtwoord, meer kans op spam).') : 'Versturen mislukt.') . ($last && settings()['smtp_pass'] ? ' Laatste mailboxfout: ' . $last : ''));
    case 'mollie_test':
        $m = mollie_methods(true); go('p=instellingen', $m ? 'Mollie werkt. Actieve betaalmethoden: ' . implode(', ', array_column($m, 'name')) : 'Mollie gaf geen betaalmethoden terug. Controleer de sleutel en of er methoden aanstaan in je Mollie-dashboard.');
    case 'password':
        if (!password_verify((string)$_POST['old'], $s['pass_hash'])) go('p=instellingen', 'Huidig wachtwoord klopt niet.');
        if (mb_strlen((string)$_POST['new']) < 12) go('p=instellingen', 'Kies minstens 12 tekens.');
        $hsh = password_hash((string)$_POST['new'], PASSWORD_DEFAULT); ssave(['pass_hash' => $hsh]); $_SESSION['h'] = substr($hsh, -12); go('p=instellingen', 'Wachtwoord gewijzigd.');
    case 'admin_show':
        ssave(['admin_show' => ($_POST['v'] ?? '') === 'excl' ? 'excl' : 'incl']); go((string)($_POST['back'] ?? 'p=producten'));
    }
    go('');
}

/* Promotie uit het formulier (opslaan én live voorbeeld). Eigen foto's blijven staan zolang je niets anders kiest. */
function promo_from_post(array $P, array $L): array {
    $id = (string)($_POST['id'] ?? ''); $old = []; foreach ($L as $o) if ($o['id'] === $id) $old = $o;
    $r = promo_defaults(); $r['id'] = $old ? $id : '';
    foreach (['name', 'label', 'label_en', 'title', 'title_en', 'text', 'text_en', 'cta', 'cta_en', 'link'] as $k) $r[$k] = mb_substr(trim((string)($_POST[$k] ?? '')), 0, $k === 'text' || $k === 'text_en' ? 400 : 120);
    if ($r['link'] !== '' && !preg_match('#^(https://|/)#', $r['link'])) $r['link'] = '/' . ltrim($r['link'], '/');
    $r['active'] = !empty($_POST['active']); $r['showprice'] = !empty($_POST['showprice']);
    foreach (['place' => promo_places(), 'layout' => promo_layouts(), 'shape' => promo_shapes()] as $k => $opts) $r[$k] = isset($opts[$_POST[$k] ?? '']) ? (string)$_POST[$k] : $r[$k];
    $r['bg'] = promo_hex((string)($_POST['bg'] ?? ''), '#FFFFFF'); $r['accent'] = promo_hex((string)($_POST['accent'] ?? ''), '#FFB800');
    $bgimg = (string)($_POST['bgimg'] ?? ''); $r['bgimg'] = promo_bg_ok($bgimg) ? $bgimg : '';
    $r['dim'] = max(0, min(85, (int)($_POST['dim'] ?? 45)));
    $pid = (string)($_POST['product'] ?? ''); $r['product'] = isset($P[$pid]) ? $pid : '';
    $im = (string)($_POST['image'] ?? 'product');
    $r['image'] = $im === 'none' ? 'none' : ($im === 'own' && !empty($old['image']) && !in_array($old['image'], ['', 'none'], true) ? $old['image'] : '');
    foreach (['start', 'end'] as $k) { $d = (string)($_POST[$k] ?? ''); $r[$k] = preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) ? $d : ($k === 'start' ? date('Y-m-d') : ''); }
    $r['sort'] = max(0, min(99, (int)($_POST['sort'] ?? 0)));
    return $r;
}
function set_price(array &$x, ?float $np): void {
    $old = base_price($x);
    if ($np === $old || ($np !== null && $old !== null && abs($np - $old) < 0.005)) return;
    if (empty($x['price_log']) && $old !== null) $x['price_log'][] = ['d' => $x['updated'] ?? date('Y-m-d', strtotime('-31 days')), 'p' => $old];
    $x['price'] = $np; if ($np !== null) $x['price_log'][] = ['d' => date('Y-m-d H:i'), 'p' => $np];
    $x['price_log'] = array_slice($x['price_log'] ?? [], -60); $x['updated'] = date('Y-m-d');
}
function fix_cover(array &$p, int $a, int $b): void { $c = (int)($p['cover'] ?? 0); if ($c === $a) $p['cover'] = $b; elseif ($c === $b) $p['cover'] = $a; }
function store_image(string $data, string $id): ?string { return img_store($data, $id); }
function fetch_image(string $url): ?string { return img_fetch($url); }

/* ---------- menu: onderwerpen per hoofdstuk, zodat er bovenin maar zes knoppen staan ---------- */
function amenu(): array {
    return [
        'dash' => ['Overzicht', ['dash' => ['Overzicht', 'Omzet, marge en wat er nog moet gebeuren']]],
        'verkoop' => ['Verkoop', [
            'bestellingen' => ['Bestellingen', 'Betaald, inkopen, verzenden en retouren'],
            'export' => ['Export', 'Verkopen per maand voor de boekhouding'],
        ]],
        'assortiment' => ['Assortiment', [
            'producten' => ['Producten', 'Prijzen, foto\'s, teksten en voorraad'],
            'pakketten' => ['Pakketten', 'Batterij met modules of omvormer als één aanbieding'],
            'merken' => ['Merken', 'Logo\'s, merkverhalen en reviews'],
        ]],
        'inkoop' => ['Inkoop & prijzen', [
            'leveranciers' => ['Leveranciers', 'Apex, Natec en SolarDeals: adressen en verzendkosten'],
            'markt' => ['Marktprijzen', 'Wat andere winkels vragen'],
        ]],
        'marketing' => ['Marketing', [
            'promoties' => ['Promoties', 'Banners op de openingspagina'],
            'acties' => ['Acties', 'Kortingen en de actiepagina'],
            'posters' => ['Posters', 'Beelden voor Instagram en Facebook'],
            'nieuwsbrief' => ['Nieuwsbrief', 'Aanmeldingen en export voor je mailprogramma'],
            'campagnes' => ['Campagnes', 'Google en Meta bij elkaar: budget, uitgaven en resultaat'],
            'bezoekers' => ['Bezoekers', 'Hoeveel mensen komen er en wat bekijken ze'],
        ]],
        'instellingen' => ['Instellingen', ['instellingen' => ['Instellingen', 'Bedrijf, betalen, mail en keurmerk']]],
    ];
}
function amenu_alias(string $p): string { return ['product' => 'producten', 'bestelling' => 'bestellingen'][$p] ?? $p; }
function amenu_on(string $p, string $k): bool { return amenu_alias($p) === $k; }
function amenu_group(string $p): ?string { $p = amenu_alias($p); foreach (amenu() as $gk => [, $items]) if (isset($items[$p])) return $gk; return null; }

/* ---------- opmaak ---------- */
function ahead(string $title): void {
    $in = authed(); $p = $_GET['p'] ?? 'dash';
    /* wie ingelogd is in beheer, mag in testmodus testbestellingen doen in de winkel */
    if ($in && !tester()) setcookie('wp_tester', tester_token(), ['expires' => time() + 30 * 86400, 'path' => '/', 'secure' => !empty($_SERVER['HTTPS']) || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https', 'httponly' => true, 'samesite' => 'Lax']);
    header('Content-Type: text/html; charset=utf-8'); ?><!DOCTYPE html>
<html lang="nl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow">
<title><?= h($title) ?> · wattpack beheer</title><link rel="icon" href="/assets/img/wattpack-favicon.svg">
<link rel="stylesheet" href="/assets/fonts/fonts.css"><link rel="stylesheet" href="/beheer/beheer.css?v=<?= filemtime(__DIR__ . '/beheer.css') ?>"><link rel="stylesheet" href="/assets/css/promo.css?v=<?= filemtime(dirname(__DIR__) . '/assets/css/promo.css') ?>"></head>
<body class="<?= $in ? 'in' : 'out' ?>">
<?php if ($in): ?>
<header class="bar"><a class="lg" href="/beheer/"><img src="/assets/img/wattpack-logo-op-zwart.svg" alt="wattpack" width="120"><span>beheer</span></a>
<?php $G = amenu(); $cur = amenu_group($p); ?>
<nav class="nav" aria-label="Beheer"><?php foreach ($G as $gk => [$gl, $items]): $first = array_key_first($items); ?>
<div class="ng<?= $gk === $cur ? ' on' : '' ?>"><a class="nt" href="/beheer/?p=<?= $first ?>"<?= $gk === $cur ? ' aria-current="page"' : '' ?>><?= h($gl) ?><?= count($items) > 1 ? ' <i aria-hidden="true">▾</i>' : '' ?></a>
<?php if (count($items) > 1): ?><div class="dd"><?php foreach ($items as $k => [$l, $d]): ?><a href="/beheer/?p=<?= $k ?>"<?= amenu_on($p, $k) ? ' class="on"' : '' ?>><b><?= h($l) ?></b><small><?= h($d) ?></small></a><?php endforeach; ?></div><?php endif; ?></div>
<?php endforeach; ?>
<a class="nx" href="<?= h(shop_url()) ?>/nl/" target="_blank" rel="noopener">Winkel ↗</a><a class="nx" href="/beheer/?p=uit">Uitloggen</a></nav></header>
<?php if ($cur !== null && count($G[$cur][1]) > 1): ?><nav class="subnav" aria-label="<?= h($G[$cur][0]) ?>"><span><?= h($G[$cur][0]) ?></span><?php foreach ($G[$cur][1] as $k => [$l, $d]): ?><a href="/beheer/?p=<?= $k ?>" title="<?= h($d) ?>"<?= amenu_on($p, $k) ? ' class="on"' : '' ?>><?= h($l) ?></a><?php endforeach; ?></nav><?php endif; ?>
<?php if (!live()): ?><div class="tb">Testmodus: betalingen zijn testbetalingen<?= settings()['mollie_test_key'] ? '' : ', en er is nog geen Mollie-testsleutel' ?>.<?= legal_ready() ? '' : ' KvK en adres ontbreken nog.' ?><?php if (settings()['mollie_test_key']): ?> <a href="<?= h(shop_url()) ?>/nl/?testmodus=<?= tester_link_token() ?>" target="_blank" rel="noopener"><b>Testbestelling doen in de winkel →</b></a><?php endif; ?></div><?php endif; ?>
<?php if (!empty($_SESSION['flash'])): ?><div class="flash" role="status"><?= h($_SESSION['flash']) ?></div><?php unset($_SESSION['flash']); endif; ?>
<?php endif; ?>
<main class="m"><?php
}
function afoot(): void { echo '</main><script src="/beheer/beheer.js?v=' . filemtime(__DIR__ . '/beheer.js') . '"></script></body></html>'; }
function money($x): string { return $x === null ? '–' : '€ ' . number_format((float)$x, 2, ',', '.'); }
function showp(?float $incl): string { if ($incl === null) return '–'; return money(settings()['admin_show'] === 'excl' ? ex_vat($incl) : $incl); }
function vat_toggle(string $back): string {
    $m = settings()['admin_show']; $c = acsrf();
    return '<form method="post" class="tog"><input type="hidden" name="c" value="' . $c . '"><input type="hidden" name="a" value="admin_show"><input type="hidden" name="back" value="' . h($back) . '">Prijzen tonen <button name="v" value="incl"' . ($m === 'incl' ? ' class="on"' : '') . '>incl. btw</button><button name="v" value="excl"' . ($m === 'excl' ? ' class="on"' : '') . '>excl. btw</button></form>';
}
$P = products();

/* ---------- pagina's ---------- */
switch ($p) {
case 'dash':
    ahead('Overzicht');
    $O = orders(); $paid = array_filter($O, fn($o) => ($o['pay_status'] ?? '') === 'paid');
    $todo = array_filter($paid, fn($o) => $o['status'] === 'betaald');
    $noPrice = array_filter($P, fn($x) => !empty($x['visible']) && base_price($x) === null && in_array($x['type'], ['stekker', 'thuis'], true));
    $noBuy = array_filter($P, fn($x) => !empty($x['visible']) && base_price($x) !== null && !margin($x));
    $imgs = array_filter($P, fn($x) => !empty($x['visible']) && empty($x['images']));
    echo '<h1>Overzicht</h1><div class="tiles">';
    echo '<a class="tile' . ($todo ? ' hot' : '') . '" href="?p=bestellingen"><b>' . count($todo) . '</b>betaalde bestellingen nog inkopen</a>';
    echo '<a class="tile" href="?p=bestellingen"><b>' . count($paid) . '</b>betaalde bestellingen totaal</a>';
    echo '<a class="tile" href="?p=producten&f=noprice"><b>' . count($noPrice) . '</b>batterijen zichtbaar zonder prijs</a>';
    echo '<a class="tile" href="?p=producten&f=nobuy"><b>' . count($noBuy) . '</b>met prijs maar zonder inkoopprijs</a>';
    echo '<a class="tile" href="?p=producten&f=noimg"><b>' . count($imgs) . '</b>zichtbaar zonder foto</a>';
    require_once dirname(__DIR__) . '/app/campaigns.php'; $CO = camp_overview()['total'];
    echo '<a class="tile" href="?p=campagnes"><b>' . number_format($CO['visits'], 0, ',', '.') . '</b>bezoeken via Google en Meta · € ' . number_format($CO['spent'], 0, ',', '.') . ' van € ' . number_format($CO['budget'], 0, ',', '.') . ' uitgegeven →</a>';
    echo '</div>';
    /* omzetteller en marge: alleen echte (niet-test) betaalde bestellingen; marge wordt per bestelling vastgelegd */
    $real = array_filter($paid, fn($o) => empty($o['test'])); $tot = ['n' => 0, 'inc' => 0.0, 'rev' => 0.0, 'm' => 0.0]; $mon = []; $thisM = date('Y-m'); $inc = 0;
    foreach ($real as $o) {
        if (!isset($o['margin']['eur'])) { order_margin($o); order_save($o); }
        $mg = $o['margin']; $k = date('Y-m', strtotime((string)($o['paid_at'] ?? $o['created'])));
        $mon[$k] ??= ['n' => 0, 'inc' => 0.0, 'rev' => 0.0, 'm' => 0.0];
        foreach ([&$tot, &$mon[$k]] as &$r) { $r['n']++; $r['inc'] += (float)$o['total']; $r['rev'] += $mg['rev_ex']; $r['m'] += $mg['eur']; } unset($r);
        if (!empty($mg['incomplete'])) $inc++;
    }
    krsort($mon); $cm = $mon[$thisM] ?? ['n' => 0, 'inc' => 0.0, 'rev' => 0.0, 'm' => 0.0];
    $pct = fn($r) => $r['rev'] > 0 ? number_format($r['m'] / $r['rev'] * 100, 1, ',', '') . '%' : '–';
    echo '<h2>Verkopen</h2><div class="tiles counter">'
        . '<div class="tile big"><b>' . money($tot['inc']) . '</b>totaal besteld (incl. btw) · ' . $tot['n'] . ' bestelling' . ($tot['n'] === 1 ? '' : 'en') . '</div>'
        . '<div class="tile big"><b>' . money($tot['m']) . '</b>marge totaal · ' . $pct($tot) . ' van de omzet excl. btw</div>'
        . '<div class="tile"><b>' . money($cm['inc']) . '</b>besteld deze maand (incl. btw)</div>'
        . '<div class="tile"><b>' . money($cm['m']) . '</b>marge deze maand · ' . $pct($cm) . '</div></div>';
    echo '<p class="mut">Marge = omzet excl. btw min inkoop en verzendkosten van de leverancier (excl. btw), vastgelegd op het moment van betalen. Mollie-transactiekosten zitten er niet in. Testbestellingen tellen niet mee.' . ($inc ? ' <b>Let op:</b> bij ' . $inc . ' bestelling' . ($inc === 1 ? '' : 'en') . ' ontbrak een inkoopprijs, daar is de marge te hoog.' : '') . '</p>';
    if ($mon) {
        echo '<div class="tw"><table class="t"><thead><tr><th>Maand</th><th>Bestellingen</th><th>Besteld incl. btw</th><th>Omzet excl. btw</th><th>Marge</th><th>Marge %</th></tr></thead><tbody>';
        foreach (array_slice($mon, 0, 12, true) as $k => $r) { [$y, $mo] = explode('-', $k); echo '<tr><td><b>' . h(['', 'januari', 'februari', 'maart', 'april', 'mei', 'juni', 'juli', 'augustus', 'september', 'oktober', 'november', 'december'][(int)$mo] . ' ' . $y) . '</b></td><td>' . $r['n'] . '</td><td>' . money($r['inc']) . '</td><td>' . money($r['rev']) . '</td><td>' . money($r['m']) . '</td><td>' . $pct($r) . '</td></tr>'; }
        echo '</tbody></table></div>';
    }
    afoot(); break;

case 'producten':
    ahead('Producten'); echo '<style>.cheap{background:#DDF3E4;color:#14532D;border-radius:5px;padding:1px 4px;font-weight:700}.dear{background:#FDE2E1;color:#7F1D1D;border-radius:5px;padding:1px 4px}.row-cheap td{background:#F0FAF3}.row-dear td{background:#FEF4F4}.loss{background:#B91C1C;color:#fff;border-radius:5px;font-weight:800}td.loss small{color:#fff}.vis-off{color:#9CA3AF;font-style:italic}.vis-req{color:#B45309}.vis-on{color:#15803D}.prop{background:#FEF3C7;color:#92400E;border-radius:4px;padding:0 5px;font-weight:700}.src-apex{display:inline-block;font-size:.68rem;font-weight:800;padding:1px 6px;border-radius:5px;background:#E5F1F3;color:#0F5964;border:1px solid #B9DCE1;text-transform:uppercase;letter-spacing:.03em}</style>';
    $t = $_GET['t'] ?? ''; $b = $_GET['b'] ?? ''; $f = $_GET['f'] ?? ''; $q = trim((string)($_GET['q'] ?? ''));
    $list = array_filter($P, function ($x) use ($t, $b, $f, $q) {
        if ($t && $x['type'] !== $t) return false; if ($b && $x['brand'] !== $b) return false;
        if ($q !== '' && mb_stripos(p_name($x), $q) === false) return false;
        if ($f === 'shop' && !(sellable($x) && in_stock($x))) return false;
        if ($f === 'noprice' && !(!empty($x['visible']) && base_price($x) === null)) return false;
        if ($f === 'nobuy' && !(!empty($x['visible']) && base_price($x) !== null && !margin($x))) return false;
        if ($f === 'noimg' && !(!empty($x['visible']) && empty($x['images']))) return false;
        if ($f === 'multi' && count($x['offers'] ?? []) < 2) return false;
        if ($f === 'hidden' && !empty($x['visible'])) return false;
        if ($f === 'natec' && !natec_price($x)) return false;
        if ($f === 'apex' && !apex_price($x)) return false;
        if ($f === 'solardeals' && !array_filter($x['offers'] ?? [], fn($o) => $o['supplier'] === 'solardeals' && $o['buy_ex'] !== null)) return false;
        if (in_array($f, ['cheap_apex', 'cheap_natec', 'cheap_solardeals'], true) && cheapest_supplier($x) !== substr($f, 6)) return false;
        return true; });
    uasort($list, fn($a, $b) => [array_search($a['type'], WP_TYPES), $a['brand'], $a['name']] <=> [array_search($b['type'], WP_TYPES), $b['brand'], $b['name']]);
    $brands = array_unique(array_map(fn($x) => $x['brand'], $P)); sort($brands);
    $back = http_build_query(array_filter(['t' => $t, 'b' => $b, 'f' => $f, 'q' => $q]));
    echo '<div class="hd"><h1>Producten <small>' . count($list) . ' van ' . count($P) . '</small></h1>' . vat_toggle('p=producten&' . $back) . '</div>';
    $sr = wp_read('stock_report.json', []);
    echo '<form method="post" class="card stockbar">' . $a('stock_check') . '<b>Voorraadcheck Apex</b> ' . ($sr ? 'laatst ' . date('j-n H:i', strtotime($sr['at'])) . ': ' . (int)$sr['checked'] . ' gecontroleerd' . ($sr['off'] ? ', uitverkocht gezet: ' . h(implode(', ', $sr['off'])) : '') . ($sr['on'] ? ', weer op voorraad: ' . h(implode(', ', $sr['on'])) : '') . ($sr['errors'] ? ', ' . count($sr['errors']) . ' niet bereikbaar (' . h(implode(', ', array_slice($sr['errors'], 0, 5))) . (count($sr['errors']) > 5 ? ' en meer' : '') . ')' : '') : 'nog niet gedaan') . '. <button class="b b-sm">Nu controleren</button><br><small class="mut">Elke ochtend automatisch. Alleen-Apex-producten die daar uitverkocht zijn, gaan vanzelf op "niet op voorraad" en weer terug als ze leverbaar zijn. Natec toont voorraad alleen in het klantportaal en wordt niet gecontroleerd. Je krijgt een mail bij elke wijziging.</small></form>';
    echo '<form class="fl" method="get"><input type="hidden" name="p" value="producten"><input type="search" name="q" value="' . h($q) . '" placeholder="Zoek…"><select name="t" data-auto><option value="">Alle soorten</option>';
    foreach (WP_TYPES as $x) echo '<option value="' . $x . '"' . ($t === $x ? ' selected' : '') . '>' . h(t('types_' . $x)) . '</option>';
    echo '</select><select name="b" data-auto><option value="">Alle merken</option>'; foreach ($brands as $x) echo '<option' . ($b === $x ? ' selected' : '') . '>' . h($x) . '</option>';
    echo '</select><select name="f" data-auto><option value="">Alles</option>';
    foreach (['shop' => 'Zichtbaar in de webshop (te koop)', 'noprice' => 'Zichtbaar zonder prijs', 'nobuy' => 'Zichtbaar zonder inkoopprijs', 'noimg' => 'Zonder foto', 'multi' => 'Bij meer leveranciers', 'hidden' => 'Verborgen', 'natec' => 'Prijs van Natec', 'apex' => 'Prijs van Apex', 'solardeals' => 'Inkoop bij SolarDeals', 'cheap_apex' => 'Goedkoopst bij Apex', 'cheap_natec' => 'Goedkoopst bij Natec', 'cheap_solardeals' => 'Goedkoopst bij SolarDeals'] as $k => $l) echo '<option value="' . $k . '"' . ($f === $k ? ' selected' : '') . '>' . $l . '</option>';
    echo '</select><button class="b">Filter</button></form>';
    $mode = settings()['admin_show'];
    echo '<form method="post">' . $a('quick') . '<input type="hidden" name="mode" value="' . $mode . '"><input type="hidden" name="back" value="' . h($back) . '"><div class="tw"><table class="t"><thead><tr><th>Product</th><th>Verkoopprijs (' . $mode . ')</th><th>Inkoop excl.</th><th>Marge</th><th>Laagste concurrent</th><th title="Zichtbaar op de website">Site</th><th title="In de rekenhulp">Calc</th><th title="Uitgelicht op home">Home</th><th title="Op voorraad">Vrd</th><th title="Bovenaan in de winkel">Top</th></tr></thead><tbody>';
    foreach ($list as $x) {
        $m = margin($x); $cl = comp_low($x); $bp = base_price($x); $id = h($x['id']);
        $cs = cheapest_supplier($x);
        $offers = implode('<br>', array_map(fn($o) => '<span class="' . ($cs && $cs !== 'gelijk' && $o['buy_ex'] !== null ? ($o['supplier'] === $cs ? 'cheap' : 'dear') : '') . '" title="' . ($cs && $o['buy_ex'] !== null ? ($cs === 'gelijk' ? 'Even duur' : ($o['supplier'] === $cs ? 'Goedkoopste inkoop' : 'Duurder dan ' . h(supplier_name($cs)))) : '') . '"><span class="sup sup-' . h($o['supplier']) . '">' . h(supplier_name($o['supplier'])) . '</span> ' . ($o['buy_ex'] !== null ? money($o['buy_ex']) : '<i>?</i>') . '</span>' . (($os = offer_src($o)) && $o['supplier'] === 'apex' ? ' <small class="src-apex" title="Nettoprijs uit het Apex-partnerportaal">Apex-prijs</small>' : ''), $x['offers'] ?? []));
        $pv = $bp === null ? '' : number_format($mode === 'excl' ? ex_vat($bp) : $bp, 2, ',', '');
        echo '<tr' . (empty($x['visible']) ? ' class="dim"' : '') . '><td><a href="?p=product&id=' . urlencode($x['id']) . '"><b>' . h(p_name($x)) . '</b></a><br><small>' . h($x['sku_own'] ?? '') . ' · ' . h(t('type_' . $x['type'])) . (count($x['images'] ?? []) ? ' · ' . count($x['images']) . ' foto' : ' · geen foto') . (action_for($x['id']) ? ' · <em>actie</em>' : '') . '<br><span class="vis-' . (empty($x['visible']) ? 'off' : (base_price($x) === null ? 'req' : 'on')) . '">' . h(visibility_reason($x)) . '</span>' . (str_starts_with((string)($x['price_note'] ?? ''), 'voorstel') ? ' · <span class="prop" title="' . h($x['price_note']) . '">prijsvoorstel</span>' : '') . '</small></td>'
            . '<td><input class="pr" name="r[' . $id . '][price]" value="' . $pv . '" inputmode="decimal" placeholder="geen">' . (($ns = natec_price($x)) ? '<br><span class="sup sup-natec" title="Verkoopprijs uit de Natec-prijslijst: originele prijs excl. btw, de korting is je marge">Natec-prijs</span> <small>' . h(date('d-m-Y', strtotime($ns['date']))) . '</small>' : '') . '</td><td class="nw">' . $offers . '</td>'
            . '<td class="nw ' . ($m ? ($m['eur'] < 0 ? 'loss' : ($m['pct'] < 15 ? 'lo' : 'okm')) : '') . '" title="' . ($m ? ($m['eur'] < 0 ? 'Verlies: verkoopprijs excl. btw is lager dan inkoop + verzending' : ($m['pct'] < 15 ? 'Lage marge: minder dan 15% na verzending' : 'Goede marge: 10% of meer')) : '') . '">' . ($m ? money($m['eur']) . '<br><small>' . number_format($m['pct'], 1, ',', '') . '%' . ($m['eur'] < 0 ? ' verlies' : '') . ($m['ship'] > 0 ? ' · na € ' . number_format($m['ship'], 0, ',', '.') . ' verzending' : '') . '</small>' : '–') . '</td>'
            . '<td class="nw">' . ($cl ? showp((float)$cl['price']) . '<br><small>' . h($cl['shop']) . '</small>' : '–') . '</td>';
        foreach (['visible', 'in_calc', 'featured', 'in_stock', 'promoted'] as $k) echo '<td class="c"><input type="checkbox" name="r[' . $id . '][' . $k . ']" value="1"' . (($k === 'in_stock' ? in_stock($x) : !empty($x[$k])) ? ' checked' : '') . '></td>';
        echo '</tr>';
    }
    echo '</tbody></table></div><div class="sticky"><button class="b b-amb">Wijzigingen opslaan</button> <span class="mut">Marge = verkoopprijs excl. btw min inkoop excl. btw bij de gekozen leverancier (exclusief verzendkosten leverancier). Inkoop: <span class="cheap">groen</span> = goedkoopste leverancier, <span class="dear">rood</span> = duurder. Marge: <span class="okm">groen</span> = 10% of meer, <span class="lo">rood</span> = minder dan 10%, <span class="loss">rood blok</span> = verlies.</span></div></form>';
    afoot(); break;

case 'product':
    $x = $P[$_GET['id'] ?? ''] ?? null; if (!$x) go('p=producten');
    ahead(p_name($x)); echo '<style>.cheap{background:#DDF3E4;color:#14532D;border-radius:5px;padding:1px 4px;font-weight:700}.dear{background:#FDE2E1;color:#7F1D1D;border-radius:5px;padding:1px 4px}.row-cheap td{background:#F0FAF3}.row-dear td{background:#FEF4F4}.loss{background:#B91C1C;color:#fff;border-radius:5px;font-weight:800}td.loss small{color:#fff}.vis-off{color:#9CA3AF;font-style:italic}.vis-req{color:#B45309}.vis-on{color:#15803D}.prop{background:#FEF3C7;color:#92400E;border-radius:4px;padding:0 5px;font-weight:700}.src-apex{display:inline-block;font-size:.68rem;font-weight:800;padding:1px 6px;border-radius:5px;background:#E5F1F3;color:#0F5964;border:1px solid #B9DCE1;text-transform:uppercase;letter-spacing:.03em}</style>'; $mode = settings()['admin_show']; $bp = base_price($x); $m = margin($x);
    $id = h($x['id']);
    echo '<p class="crumb"><a href="?p=producten">← Producten</a> · <a href="' . h(shop_url()) . '/nl/product/' . urlencode($x['id']) . '" target="_blank" rel="noopener">Bekijk in winkel ↗</a></p>';
    echo '<div class="hd"><h1>' . h(p_name($x)) . '</h1>' . vat_toggle('p=product&id=' . urlencode($x['id'])) . '</div>';
    echo '<form method="post" class="pf">' . $a('product') . '<input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="mode" value="' . $mode . '">';
    echo '<section class="card"><h2>Prijs en zichtbaarheid</h2><div class="g3">';
    echo '<label>Verkoopprijs (' . $mode . ' btw)<input name="price" value="' . ($bp === null ? '' : number_format($mode === 'excl' ? ex_vat($bp) : $bp, 2, ',', '')) . '" inputmode="decimal" placeholder="leeg = op aanvraag"></label>';
    echo '<div class="kv"><span>Klant betaalt</span><b>' . money(price_now($x)) . '</b><span>Excl. btw</span><b>' . money($bp === null ? null : ex_vat($bp)) . '</b></div>';
    echo '<div class="kv"><span>Marge</span><b class="' . ($m ? ($m['eur'] < 0 ? 'loss' : ($m['pct'] < 15 ? 'lo' : 'okm')) : '') . '">' . ($m ? money($m['eur']) . ' (' . number_format($m['pct'], 1, ',', '') . '%' . ($m['eur'] < 0 ? ', verlies' : ($m['pct'] < 15 ? ', laag' : '')) . ')' : 'vul inkoop in') . '</b><span>via</span><b>' . ($m ? h(supplier_name($m['supplier'])) : '–') . '</b></div></div>';
    if ($ns = natec_price($x)) echo '<p class="natec-src" style="background:#FFFAEB;border:1px solid #F2DB9B;border-radius:8px;padding:8px 10px;font-size:.88rem;margin:10px 0"><span class="sup sup-natec">Natec-prijs</span> Uit de Natec-prijslijst van ' . h(date('d-m-Y', strtotime($ns['date']))) . ' (art.nr. ' . h($ns['sku']) . '): originele prijs <b>' . money($ns['list_ex']) . '</b> excl. btw, korting ' . h(rtrim(rtrim(number_format($ns['disc_pct'], 1, ',', ''), '0'), ',')) . '% = inkoop <b>' . money($ns['buy_ex']) . '</b>. De korting is je marge. Pas je de verkoopprijs aan, dan vervalt dit label.</p>';
    elseif (!empty($x['price_src']) && ($x['price_src']['supplier'] ?? '') === 'natec') echo '<p class="mut small">Eerder een Natec-prijs (' . h(date('d-m-Y', strtotime($x['price_src']['date']))) . ', ' . money($x['price_src']['price']) . ' incl. btw), daarna met de hand aangepast.</p>';
    echo '<p class="mut">' . h($x['price_note'] ?? '') . '</p><p class="small"><b>Zichtbaarheid:</b> ' . h(visibility_reason($x)) . '</p><div class="checks">';
    foreach (['visible' => 'Zichtbaar op de website', 'in_calc' => 'Tonen in de rekenhulp', 'featured' => 'Uitlichten op de homepage', 'in_stock' => 'Op voorraad'] as $k => $l) echo '<label><input type="checkbox" name="' . $k . '" value="1"' . (($k === 'in_stock' ? in_stock($x) : !empty($x[$k])) ? ' checked' : '') . '> ' . $l . '</label>';
    echo '</div>';
    if (!empty($x['price_log'])) { echo '<details><summary>Prijsgeschiedenis (voor de 30-dagenregel bij acties)</summary><ul class="log">'; foreach (array_reverse($x['price_log']) as $e) echo '<li>' . h($e['d']) . ' · ' . money($e['p']) . '</li>'; echo '</ul></details>'; }
    echo '</section>';

    if (is_pkg($x)) echo '<section class="card"><h2>Pakket</h2><p>Dit is een pakket: ' . h(pkg_parts_txt($x)) . '. De inkoop wordt uit de onderdelen berekend. Onderdelen, leverancier en prijs wijzig je bij <a href="?p=pakketten&edit=' . urlencode($x['id']) . '">Pakketten</a>.</p></section>';
    echo '<section class="card"' . (is_pkg($x) ? ' hidden' : '') . '><h2>Leveranciers en inkoop</h2><table class="t"><thead><tr><th>Leverancier</th><th>Artikelnr. leverancier (gekoppeld aan ' . h($x['sku_own'] ?? '') . ')</th><th>Inkoop excl. btw</th><th>Marge bij deze</th><th>Drempellevering</th></tr></thead><tbody>';
    foreach ($x['offers'] ?? [] as $i => $o) {
        $mm = ($o['buy_ex'] !== null && $bp !== null) ? ex_vat($bp) - $o['buy_ex'] : null;
        $cs = cheapest_supplier($x); $cl2 = ($cs && $cs !== 'gelijk' && $o['buy_ex'] !== null) ? ($o['supplier'] === $cs ? ' class="row-cheap"' : ' class="row-dear"') : '';
        echo '<tr' . $cl2 . '><td><span class="sup sup-' . h($o['supplier']) . '">' . h(supplier_name($o['supplier'])) . '</span>' . ($cl2 ? '<br><small><b>' . ($o['supplier'] === $cs ? 'goedkoopst' : 'duurder') . '</b></small>' : '') . (offer_src($o) && $o['supplier'] === 'apex' ? '<br><small class="src-apex">Apex-prijs</small>' : '') . '<br><a href="' . h($o['url']) . '" target="_blank" rel="noopener noreferrer"><small>productpagina ↗</small></a></td>'
            . '<td><input name="sku[' . $i . ']" value="' . h($o['sku']) . '" placeholder="artikelnr. leverancier"><br><small>' . h($o['ref']) . '</small></td>'
            . '<td><input name="buy[' . $i . ']" value="' . ($o['buy_ex'] === null ? '' : number_format((float)$o['buy_ex'], 2, ',', '')) . '" inputmode="decimal" placeholder="€">' . (!empty($o['buy_note']) ? '<br><small>' . h($o['buy_note']) . '</small>' : '') . '</td>'
            . '<td>' . ($mm === null ? '–' : money($mm)) . '</td><td class="c"><input type="checkbox" name="sd[' . $i . ']" value="1"' . (!empty($o['smart_delivery']) ? ' checked' : '') . '>' . ($o['supplier'] === 'natec' ? '<br><small>Smart Delivery</small>' : '<br><small>' . ($o['supplier'] === 'solardeals' ? 'levering navragen' : 'dropship') . ' € ' . h(number_format((float)(suppliers()[$o['supplier']]['ship_ex'] ?? 80), 0, ',', '.')) . '</small>') . '</td></tr>';
    }
    echo '</tbody></table>';
    if (count($x['offers'] ?? []) > 1) { echo '<label class="inl">Bestel bij <select name="supplier_pref"><option value="">goedkoopste inkoop</option>'; foreach ($x['offers'] as $o) echo '<option value="' . h($o['supplier']) . '"' . (($x['supplier_pref'] ?? '') === $o['supplier'] ? ' selected' : '') . '>' . h(supplier_name($o['supplier'])) . '</option>'; echo '</select></label>'; }
    echo '</section>';

    echo '<section class="card" id="concurrenten"><h2>Concurrenten</h2><p class="mut">Prijzen incl. btw zoals op de site van de concurrent. Datum = wanneer je hem hebt gecontroleerd.</p><table class="t"><thead><tr><th>Winkel</th><th>Prijs</th><th>Link</th><th>Datum</th><th>Notitie</th></tr></thead><tbody>';
    $comp = $x['comp'] ?? []; $comp[] = ['shop' => '', 'price' => null, 'url' => '', 'date' => '', 'note' => ''];
    foreach ($comp as $i => $c) echo '<tr><td><input name="comp[' . $i . '][shop]" value="' . h($c['shop']) . '"></td><td><input name="comp[' . $i . '][price]" value="' . ($c['price'] === null ? '' : number_format((float)$c['price'], 2, ',', '')) . '" inputmode="decimal"></td><td><input name="comp[' . $i . '][url]" value="' . h($c['url']) . '">' . ($c['url'] ? ' <a href="' . h($c['url']) . '" target="_blank" rel="noopener noreferrer">↗</a>' : '') . '</td><td><input type="date" name="comp[' . $i . '][date]" value="' . h($c['date']) . '"></td><td><input name="comp[' . $i . '][note]" value="' . h($c['note']) . '"></td></tr>';
    echo '</tbody></table><p class="mut">Rij leegmaken = verwijderen.</p></section>';

    echo '<section class="card"><h2>Gegevens</h2><div class="g3">';
    foreach (['sku_own' => 'Eigen artikelnummer', 'manual_url' => 'Handleiding (https-link)', 'manual_lang' => 'Taal handleiding (nl/en/de)', 'ean' => 'EAN-code (barcode, voor Google Shopping)', 'brand' => 'Merk', 'name' => 'Naam', 'system' => 'Systeem (koppelt producten)', 'cap_kwh' => 'Opslag kWh', 'max_kwh' => 'Uitbreidbaar tot kWh', 'power_w' => 'Vermogen W', 'socket_w' => 'Via stopcontact W', 'phase' => 'Fase (1, 3 of 13)', 'chem' => 'Celtype', 'cycles' => 'Cycli', 'ip' => 'IP', 'warranty_y' => 'Garantie jaar', 'weight_kg' => 'Gewicht kg', 'expansion_id' => 'Uitbreiding (product-id)', 'expansion_for' => 'Uitbreiding voor (product-id)'] as $k => $l) {
        $v = $x[$k] ?? ''; if (is_float($v) || is_int($v)) $v = rtrim(rtrim(number_format((float)$v, 2, ',', ''), '0'), ',');
        echo '<label>' . $l . '<input name="' . $k . '" value="' . h($v) . '"></label>';
    }
    echo '<label>Soort<select name="type">'; foreach (WP_TYPES as $tt) echo '<option value="' . $tt . '"' . ($x['type'] === $tt ? ' selected' : '') . '>' . h(t('type_' . $tt)) . '</option>'; echo '</select></label>';
    echo '<label>P1-meter<select name="p1">'; foreach (['' => 'n.v.t. (niet tonen)', 'los' => 'nodig, los te koop', 'incl' => 'inbegrepen'] as $pk => $pl) echo '<option value="' . $pk . '"' . (($x['p1'] ?? '') === $pk ? ' selected' : '') . '>' . $pl . '</option>'; echo '</select></label>';
    echo '<label>Functie (accessoires)<select name="func"><option value="">–</option>'; foreach (WP_FUNCS as $ff) echo '<option value="' . $ff . '"' . (($x['func'] ?? '') === $ff ? ' selected' : '') . '>' . h(t('func_' . $ff)) . '</option>'; echo '</select></label></div><div class="checks">';
    foreach (['pv_direct' => 'Zonnepanelen direct aansluiten (eigen MPPT)', 'plugin' => 'Stekkerbatterij (zelf aansluiten)', 'installer' => 'Installateur nodig', 'backup' => 'Noodstroom'] as $k => $l) echo '<label><input type="checkbox" name="' . $k . '" value="1"' . (!empty($x[$k]) ? ' checked' : '') . '> ' . $l . '</label>';
    echo '</div><label>Tekst NL<textarea name="intro_nl" rows="3">' . h($x['intro_nl']) . '</textarea></label><label>Tekst EN<textarea name="intro_en" rows="3">' . h($x['intro_en']) . '</textarea></label></section>';
    $S = $x['stack'] ?? []; $sm = $S['mode'] ?? '';
    echo '<section class="card"><h2>Stapelen (animatie op de productpagina)</h2><p class="mut">Basisunit: dit product is de basis en je stapelt er uitbreidingsmodules onder. Module: dit product is zelf de batterijmodule en heeft een omvormer of aansturing boven zich nodig.</p><div class="g3">';
    echo '<label>Soort<select name="stack_mode"><option value="">Niet stapelbaar</option><option value="unit"' . ($sm === 'unit' ? ' selected' : '') . '>Basisunit + modules</option><option value="module"' . ($sm === 'module' ? ' selected' : '') . '>Module onder omvormer</option></select></label>';
    echo '<label>Module (product-id, bij basisunit)<input name="stack_mod_id" value="' . h($S['mod_id'] ?? '') . '"></label>';
    echo '<label>Max. aantal modules<input name="stack_max" type="number" min="1" max="12" value="' . h((string)($S['max'] ?? '')) . '"></label>';
    echo '<label>Min. aantal modules<input name="stack_min" type="number" min="0" max="4" value="' . h((string)($S['min'] ?? '')) . '"></label>';
    echo '<label>Omvormer/aansturing (tekst, bij module)<input name="stack_label" value="' . h($S['label'] ?? '') . '"></label>';
    echo '<label>Omvormer (product-id, optioneel)<input name="stack_base_id" value="' . h($S['base_id'] ?? '') . '"></label></div></section>';
    echo '<div class="sticky"><button class="b b-amb">Product opslaan</button></div></form>';

    /* foto's */
    echo '<section class="card" id="fotos"><h2>Foto\'s</h2><p class="mut">De eerste foto met het sterretje is de openingsfoto in de winkel. Gebruik alleen foto\'s waarvoor je toestemming of een licentie hebt; noteer de bron.</p><div class="imgs">';
    foreach ($x['images'] ?? [] as $i => $im) {
        $cv = (int)($x['cover'] ?? 0) === $i;
        echo '<figure class="im' . ($cv ? ' cv' : '') . '"><img src="/media/' . h($im['file']) . '" alt="" loading="lazy"><figcaption><small>' . h($im['source']) . ($im['license'] ? '<br>' . h($im['license']) : '') . '</small><form method="post">' . $a('img') . '<input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="i" value="' . $i . '">'
            . '<button name="do" value="cover" title="Openingsfoto"' . ($cv ? ' class="on"' : '') . '>★</button><button name="do" value="up" title="Naar voren">←</button><button name="do" value="down" title="Naar achteren">→</button><button name="do" value="del" title="Verwijderen" data-confirm="Foto verwijderen?">✕</button></form></figcaption></figure>';
    }
    if (empty($x['images'])) echo '<p class="mut">Nog geen foto. De winkel toont nu een getekende illustratie.</p>';
    echo '</div><form method="post" enctype="multipart/form-data" class="up">' . $a('img_up') . '<input type="hidden" name="id" value="' . $id . '"><label>Foto\'s toevoegen<input type="file" name="f[]" accept="image/jpeg,image/png,image/webp" multiple required></label><label>Bron<input name="source" placeholder="bijv. eigen foto, of perskit Marstek"></label><label>Licentie / toestemming<input name="license" placeholder="bijv. mail Natec 12-12-2026"></label><button class="b">Uploaden</button></form>';
    if (!empty($x['image_sources'])) {
        echo '<h3>Foto\'s van de leveranciers</h3><p class="mut">Deze foto\'s staan op de sites van je leveranciers. Ze zijn van de fabrikant en mogen alleen gebruikt worden met toestemming. Vraag die (een mail is genoeg), vink aan en neem de foto over.</p><div class="imgs">';
        foreach ($x['image_sources'] as $i => $src) {
            echo '<figure class="im src"><img src="' . h($src['url']) . '" alt="" loading="lazy" referrerpolicy="no-referrer"><figcaption><small>' . h(supplier_name($src['supplier'])) . ' · ' . ($src['status'] === 'geimporteerd' ? 'overgenomen' : 'toestemming nodig') . '</small>';
            if ($src['status'] !== 'geimporteerd') echo '<form method="post">' . $a('img_import') . '<input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="i" value="' . $i . '"><label class="sm"><input type="checkbox" name="ok" value="1" required> Ik heb toestemming</label><input name="note" placeholder="van wie / wanneer" required><button class="b b-sm">Overnemen</button></form>';
            echo '</figcaption></figure>';
        }
        echo '</div>';
    }
    echo '</section>';
    afoot(); break;

case 'bestellingen':
    ahead('Bestellingen'); $O = orders();
    echo '<h1>Bestellingen</h1>';
    $nT = count(array_filter($O, fn($q) => !empty($q['test'])));
    if ($nT) echo '<form method="post" class="card delbar">' . $a('order_del_tests') . '<b>' . $nT . ' testbestelling' . ($nT === 1 ? '' : 'en') . '</b> <label class="ck"><input type="checkbox" name="sure" value="1" required> Ja, alle testbestellingen definitief verwijderen</label> <button class="b b-sm b-del">Verwijderen</button><p class="mut">Echte betaalde bestellingen blijven altijd staan: die moet je 7 jaar bewaren voor de Belastingdienst.</p></form>';
    if (!$O) echo '<p class="mut">Nog geen bestellingen.</p>';
    else { echo '<div class="tw"><table class="t"><thead><tr><th>Nummer</th><th>Datum</th><th>Klant</th><th>Totaal</th><th>Betaling</th><th>Status</th></tr></thead><tbody>';
        foreach ($O as $o) echo '<tr' . (!empty($o['test']) ? ' class="dim"' : '') . '><td><a href="?p=bestelling&code=' . h($o['code']) . '"><b>' . h($o['code']) . '</b></a>' . (!empty($o['test']) ? ' <small>test</small>' : '') . '</td><td>' . date('j-n-Y H:i', strtotime($o['created'])) . '</td><td>' . h($o['customer']['name']) . '<br><small>' . h($o['customer']['city']) . '</small></td><td>' . money($o['total']) . '</td><td><span class="pay pay-' . h($o['pay_status']) . '">' . h($o['pay_status']) . '</span></td><td>' . h(str_replace('_', ' ', $o['status'])) . '</td></tr>';
        echo '</tbody></table></div>'; }
    afoot(); break;

case 'bestelling':
    $o = order((string)($_GET['code'] ?? '')); if (!$o) go('p=bestellingen');
    ahead($o['code']); $c = $o['customer']; $d = $o['delivery']; $S = suppliers();
    echo '<p class="crumb"><a href="?p=bestellingen">← Bestellingen</a></p><div class="hd"><h1>' . h($o['code']) . (!empty($o['test']) ? ' <small>testbestelling</small>' : '') . '</h1><span class="pay pay-' . h($o['pay_status']) . '">' . h($o['pay_status']) . '</span></div>';
    echo '<div class="g2"><section class="card"><h2>Klant</h2><p><b>' . h($c['name']) . '</b><br>' . h($c['street']) . '<br>' . h($c['postcode']) . ' ' . h($c['city']) . '<br><a href="mailto:' . h($c['email']) . '">' . h($c['email']) . '</a><br>' . h($c['phone']) . '</p><p>' . (!empty($o['pickup']) ? '<b class="hot">AFHALEN</b>: mail de klant het afhaaladres en spreek een moment af. Laat de groothandel naar jouw adres leveren.' : 'Begane grond: <b>' . ($d['ground'] ? 'ja' : 'nee, verdieping ' . h($d['floor']) . ', lift ' . ($d['lift'] ? 'ja' : 'nee')) . '</b>') . '</p>' . ($o['note'] ? '<p class="note">' . nl2br(h($o['note'])) . '</p>' : '') . '</section>';
    echo '<section class="card"><h2>Bestelling</h2><table class="t"><tbody>'; foreach ($o['items'] as $it) echo '<tr><td>' . (int)$it['qty'] . '×</td><td>' . h($it['name']) . '</td><td class="r">' . money($it['price'] * $it['qty']) . '</td></tr>';
    echo '<tr><td></td><td>Bezorging</td><td class="r">' . money($o['ship']) . '</td></tr><tr><td></td><td><b>Totaal</b>' . ($o['vat_mode'] === 'kor' ? ' (KOR, geen btw)' : ' (btw ' . money($o['vat']) . ')') . '</td><td class="r"><b>' . money($o['total']) . '</b></td></tr></tbody></table>';
    echo '<form method="post">' . $a('order_sync') . '<input type="hidden" name="code" value="' . h($o['code']) . '"><button class="b b-sm">Betaalstatus verversen</button> <small class="mut">Mollie ' . h($o['payment_id'] ?? '') . ' · ' . h($o['pay_method'] ?? '') . '</small></form>'
        . (($o['pay_status'] ?? '') === 'paid' ? '<p><a class="b b-sm" target="_blank" href="/factuur?o=' . h(rawurlencode($o['code'])) . '&amp;t=' . h(rawurlencode((string)$o['token'])) . '">Factuur (PDF)' . (!empty($o['invoice']['nr']) ? ' ' . h($o['invoice']['nr']) : '') . '</a></p>' : '')
        . (!empty($o['wwk_invite']) ? '<p class="mut">WebwinkelKeur-uitnodiging: ' . ($o['wwk_invite']['ok'] ? 'ingepland op ' . h(date('d-m-Y H:i', strtotime($o['wwk_invite']['at']))) : 'mislukt (' . h($o['wwk_invite']['msg']) . ')') . '</p>' : '') . '</section></div>';
    /* leveranciersplan */
    echo '<h2>Inkopen bij de leverancier</h2>';
    foreach (supplier_plan($o) as $sup => $pl) {
        $cfg = $S[$sup] ?? []; $margin = ex_vat((float)array_sum(array_map(fn($i) => $i['price'] * $i['qty'], $pl['items']))) - $pl['buy_ex'] - $pl['ship_ex'];
        echo '<section class="card sup-card"><h3><span class="sup sup-' . h($sup) . '">' . h($cfg['name'] ?? $sup) . '</span> · ' . h($pl['method']) . '</h3>';
        echo '<p class="mut">' . h($cfg['address'] ?? '') . ' · ' . h($cfg['phone'] ?? '') . ($cfg['email'] ?? '' ? ' · ' . h($cfg['email']) : '') . '</p>';
        echo '<table class="t"><thead><tr><th>Aantal</th><th>Artikel</th><th>Ons nr.</th><th>Art.nr. leverancier</th><th>Inkoop excl.</th></tr></thead><tbody>';
        foreach ($pl['items'] as $it) echo '<tr><td>' . (int)$it['qty'] . '</td><td>' . h($it['name']) . ($it['weight_kg'] ? ' <small>(' . num($it['weight_kg']) . ' kg)</small>' : '') . '</td><td>' . h($it['sku_own'] ?? (product($it['id'])['sku_own'] ?? '')) . '</td><td>' . h($it['sku'] ?: '–') . '</td><td>' . ($it['buy_ex'] !== null ? money($it['buy_ex'] * $it['qty']) : '<i>onbekend</i>') . '</td></tr>';
        echo '</tbody></table><p>Verzendkosten leverancier (excl. btw): <b>' . money($pl['ship_ex']) . '</b> · Inkoop totaal: <b>' . money($pl['buy_ex']) . '</b> · Brutomarge na verzending: <b class="' . ($margin < 0 ? 'lo' : '') . '">' . money($margin) . '</b></p>';
        if ($sup === 'natec') {
            if (!$pl['all_sd']) echo '<p class="err">Niet alle artikelen staan op de Smart Delivery-lijst van Natec. Overleg met Natec of ze mee kunnen.</p>';
            $bat = array_filter($pl['items'], fn($i) => in_array($i['type'], ['stekker', 'thuis', 'uitbreiding'], true));
            $inv = array_filter($pl['items'], fn($i) => $i['type'] === 'omvormer'); $acc = array_filter($pl['items'], fn($i) => $i['type'] === 'accessoire');
            $lines = ['Naam organisatie' => settings()['company'], 'E-mailadres' => settings()['email'], 'Naam eindklant' => $c['name'], 'E-mailadres eindklant' => $c['email'], 'Telefoonnummer bewoner' => $c['phone'], 'Eigen referentie' => $o['code'],
                'Adres' => $c['street'] . ', ' . $c['postcode'] . ' ' . $c['city'], 'Begane grond' => $d['ground'] ? 'Ja' : 'Nee', 'Verdieping' => $d['ground'] ? '' : $d['floor'], 'Lift aanwezig' => $d['ground'] ? '' : ($d['lift'] ? 'Ja' : 'Nee'),
                'Batterij en aantal' => implode('; ', array_map(fn($i) => $i['qty'] . '× ' . $i['sku'] . ' ' . $i['name'], $bat)), 'Omvormer' => implode('; ', array_map(fn($i) => $i['qty'] . '× ' . $i['sku'] . ' ' . $i['name'], $inv)), 'Accessoires' => implode('; ', array_map(fn($i) => $i['qty'] . '× ' . $i['sku'] . ' ' . $i['name'], $acc))];
            echo '<h4>Gegevens voor het drempelleveringsformulier</h4><p class="mut">Kopieer per veld naar <a href="' . h($cfg['form'] ?? 'https://natec.com/drempelleveringen/') . '" target="_blank" rel="noopener noreferrer">natec.com/drempelleveringen ↗</a>. Levering binnen 7 werkdagen, alleen NL. Klant moet thuis zijn; anders extra kosten en de levertijd begint opnieuw.</p><dl class="copy">';
            foreach ($lines as $k => $v) echo '<div><dt>' . h($k) . '</dt><dd><span>' . h($v) . '</span>' . ($v !== '' ? '<button type="button" class="cp" data-copy="' . h($v) . '">kopieer</button>' : '') . '</dd></div>';
            echo '</dl>';
        } elseif ($sup === 'solardeals') {
            echo '<h4>Bestelling SolarDeals</h4><p class="mut">Bestel in je partneraccount op <a href="' . h($cfg['order_url'] ?? 'https://solardeals.nl/mijn-account/') . '" target="_blank" rel="noopener noreferrer">solardeals.nl ↗</a>. Of SolarDeals rechtstreeks bij de klant bezorgt, en wat dat kost, staat nog niet vast: vraag het na (085 080 5902). Lukt dat niet, laat het dan naar jouw adres leveren of haal het op in Zwijndrecht. Controleer de levering meteen: schade binnen één dag schriftelijk melden. Pre-orders levert SolarDeals pas als de voorraad binnen is.</p><pre class="copyblock" data-copyblock>' . h($c['name'] . "\n" . $c['street'] . "\n" . $c['postcode'] . ' ' . $c['city'] . "\nTel. " . $c['phone'] . "\n" . ($d['ground'] ? 'Begane grond' : 'Verdieping ' . $d['floor'] . ', lift ' . ($d['lift'] ? 'ja' : 'nee')) . "\nReferentie " . $o['code']) . '</pre><button type="button" class="b b-sm cp" data-copy-pre>Kopieer adresblok</button>';
        } else {
            echo '<h4>Dropship-bestelling Apex</h4><p class="mut">Bestel in je Apex-account met als afleveradres de klant hieronder. Verzendkosten dropship € 80 excl. btw per order. De klant moet op de afleverdatum thuis zijn.</p><pre class="copyblock" data-copyblock>' . h($c['name'] . "\n" . $c['street'] . "\n" . $c['postcode'] . ' ' . $c['city'] . "\nTel. " . $c['phone'] . "\n" . ($d['ground'] ? 'Begane grond' : 'Verdieping ' . $d['floor'] . ', lift ' . ($d['lift'] ? 'ja' : 'nee')) . "\nReferentie " . $o['code']) . '</pre><button type="button" class="b b-sm cp" data-copy-pre>Kopieer adresblok</button>';
        }
        echo '</section>';
    }
    echo '<section class="card"><h2>Status</h2><form method="post" class="g3">' . $a('order') . '<input type="hidden" name="code" value="' . h($o['code']) . '"><label>Status<select name="status">';
    foreach (['open' => 'Open (nog niet betaald)', 'betaald' => 'Betaald, nog inkopen', 'besteld' => 'Besteld bij leverancier', 'verzonden' => 'Onderweg', 'geleverd' => 'Geleverd', 'retour' => 'Herroepen / retour', 'geannuleerd' => 'Geannuleerd', 'niet_betaald' => 'Niet betaald'] as $k => $l) echo '<option value="' . $k . '"' . ($o['status'] === $k ? ' selected' : '') . '>' . $l . '</option>';
    echo '</select></label><label>Ordernummer leverancier<input name="supplier_ref" value="' . h($o['supplier_ref'] ?? '') . '"></label><label>Notitie<input name="admin_note" value="' . h($o['admin_note'] ?? '') . '"></label><button class="b b-amb">Opslaan</button></form>';
    echo '<p class="mut">Terugbetalen doe je in je Mollie-dashboard.</p>';
    if (!empty($o['log'])) echo '<details><summary>Logboek</summary><ul class="log"><li>' . implode('</li><li>', array_map('h', $o['log'])) . '</li></ul></details>';
    echo '</section>';
    if (order_deletable($o)) echo '<form method="post" class="card delbar">' . $a('order_del') . '<input type="hidden" name="code" value="' . h($o['code']) . '"><h2>Bestelling verwijderen</h2><p class="mut">' . (!empty($o['test']) ? 'Dit is een testbestelling.' : 'Deze bestelling is niet betaald en heeft geen factuur.') . ' Verwijderen kan niet ongedaan worden gemaakt.</p><label class="ck"><input type="checkbox" name="sure" value="1" required> Ja, definitief verwijderen</label> <button class="b b-sm b-del">Verwijderen</button></form>';
    afoot(); break;

case 'pakketten':
    ahead('Pakketten'); $mode = settings()['admin_show'];
    $pk = array_filter($P, 'is_pkg');
    uasort($pk, fn($x, $y) => shop_rank($x) <=> shop_rank($y));
    echo '<div class="hd"><h1>Pakketten <small>' . count($pk) . '</small></h1><a class="b b-amb" href="?p=pakketten&edit=new">Nieuw pakket</a></div>';
    echo '<p class="mut">Een pakket is één product met meerdere onderdelen. Inkoop en verzending worden uit de onderdelen berekend, in één zending bij de gekozen leverancier. Klik op <b>☆ Bovenaan</b> om een pakket of product bovenaan de winkel te zetten. Zonder gekozen sortering toont de winkel eerst wat bovenaan staat, en daarna de producten met de hoogste marge.</p>';
    $edit = $_GET['edit'] ?? null;
    if ($edit !== null) {
        $x = $edit !== 'new' && isset($pk[$edit]) ? $pk[$edit] : ['id' => '', 'name' => '', 'bundle' => [], 'supplier_pref' => 'apex', 'price' => null, 'intro_nl' => ''];
        $opts = array_filter($P, fn($y) => !is_pkg($y) && !empty($y['visible']));
        uasort($opts, fn($m, $n) => [array_search($m['type'], WP_TYPES), $m['brand'], $m['name']] <=> [array_search($n['type'], WP_TYPES), $n['brand'], $n['name']]);
        echo '<form method="post" class="card">' . $a('pkg_save') . '<input type="hidden" name="id" value="' . h($x['id']) . '"><h2>' . ($x['id'] ? 'Pakket wijzigen' : 'Nieuw pakket') . '</h2>';
        echo '<div class="g3"><label>Naam<input name="name" value="' . h($x['name']) . '" required placeholder="bijv. SolarCube Pro 6 + 3 kWh-uitbreiding (9 kWh)"></label><label>Leverancier<select name="supplier">';
        foreach (suppliers() as $k => $sx) echo '<option value="' . h($k) . '"' . (($x['supplier_pref'] ?? '') === $k ? ' selected' : '') . '>' . h($sx['name'] ?? $k) . '</option>';
        echo '</select></label><label>Verkoopprijs incl. btw<input name="price" value="' . ($x['price'] !== null ? number_format((float)$x['price'], 2, ',', '') : '') . '" inputmode="decimal"></label></div><fieldset><legend>Onderdelen (het eerste onderdeel bepaalt het merk)</legend>';
        $rows = $x['bundle']; while (count($rows) < 6) $rows[] = ['id' => '', 'qty' => 1];
        foreach ($rows as $i => $b) {
            echo '<div class="g2"><label>Onderdeel ' . ($i + 1) . '<select name="part[' . $i . ']"><option value="">–</option>';
            foreach ($opts as $y) echo '<option value="' . h($y['id']) . '"' . ($b['id'] === $y['id'] ? ' selected' : '') . '>' . h(p_name($y)) . ' (' . h(t('type_' . $y['type'])) . ', ' . money(base_price($y)) . ')</option>';
            echo '</select></label><label>Aantal<input type="number" name="qty[' . $i . ']" min="1" max="10" value="' . (int)$b['qty'] . '"></label></div>';
        }
        echo '</fieldset><label>Tekst NL (leeg = automatisch)<textarea name="intro_nl" rows="2">' . h($x['id'] ? ($x['intro_nl'] ?? '') : '') . '</textarea></label><button class="b b-amb">Opslaan</button> <a class="b" href="?p=pakketten">Annuleren</a></form>';
    }
    echo '<form method="post">' . $a('pkg_quick') . '<input type="hidden" name="mode" value="' . $mode . '"><div class="tw"><table class="t"><thead><tr><th>Pakket</th><th>Verkoopprijs (' . $mode . ')</th><th>Los in je winkel</th><th>Los bij concurrent</th><th>Inkoop + 1 zending</th><th>Marge na verzending</th><th>Min. 15%</th><th>Site</th><th></th></tr></thead><tbody>';
    foreach ($pk as $x) {
        $id = h($x['id']); $m = margin($x); $bp = base_price($x); $sep = pkg_sep_price($x); $o = best_offer($x);
        $cl = 0.0; foreach (pkg_parts($x) as $pt) { $c = comp_low($pt['p']); $cl = ($cl === null || !$c) ? null : $cl + (float)$c['price'] * $pt['qty']; }
        $pv = $bp === null ? '' : number_format($mode === 'excl' ? ex_vat($bp) : $bp, 2, ',', '');
        $mp = min_price($x); $ok = pkg_complete($x);
        echo '<tr' . (empty($x['visible']) ? ' class="dim"' : '') . '><td><b>' . h(p_name($x)) . '</b>' . (!empty($x['promoted']) ? ' <span class="cheap">bovenaan</span>' : '') . '<br><small>' . h(pkg_parts_txt($x)) . ($ok ? '' : ' · <b style="color:#B91C1C">onderdeel ontbreekt</b>') . '</small><br><small><a href="?p=pakketten&edit=' . urlencode($x['id']) . '">Onderdelen wijzigen</a> · <a href="?p=product&id=' . urlencode($x['id']) . '">Tekst en foto\'s</a> · <a href="' . h(shop_url()) . '/nl/product/' . urlencode($x['id']) . '" target="_blank" rel="noopener">Bekijk ↗</a></small></td>'
            . '<td><input class="pr" name="r[' . $id . '][price]" value="' . $pv . '" inputmode="decimal"></td>'
            . '<td class="nw">' . showp($sep) . ($sep && $bp ? '<br><small>klant bespaart ' . money($sep - $bp) . '</small>' : '') . '</td>'
            . '<td class="nw">' . ($cl ? showp($cl) . ($bp ? '<br><small>' . ($bp < $cl ? '<span class="cheap">' . money($cl - $bp) . ' goedkoper</span>' : '<span class="dear">' . money($bp - $cl) . ' duurder</span>') . '</small>' : '') : '–') . '</td>'
            . '<td class="nw">' . ($o ? money($o['buy_ex']) . ' + ' . money(ship_cost_ex($x, $o)) . '<br><small>' . h(supplier_name($o['supplier'])) . '</small>' : '–') . '</td>'
            . '<td class="nw ' . ($m ? ($m['eur'] < 0 ? 'loss' : ($m['pct'] < 15 ? 'lo' : 'okm')) : '') . '">' . ($m ? money($m['eur']) . '<br><small>' . number_format($m['pct'], 1, ',', '') . '%</small>' : '–') . '</td>'
            . '<td class="nw">' . showp($mp) . '</td>'
            . '<td class="c"><input type="checkbox" name="r[' . $id . '][visible]" value="1"' . (!empty($x['visible']) ? ' checked' : '') . '></td>'
            . '<td><button class="b" form="pr-' . $id . '">' . (!empty($x['promoted']) ? '★ Van boven halen' : '☆ Bovenaan') . '</button></td></tr>';
    }
    echo '</tbody></table></div><div class="sticky"><button class="b b-amb">Prijzen en zichtbaarheid opslaan</button> <span class="mut">Bedragen excl. btw, behalve de verkoopprijs als je incl. kiest. Marge = verkoopprijs excl. btw min inkoop min één zending.</span></div></form>';
    foreach ($pk as $x) echo '<form id="pr-' . h($x['id']) . '" method="post">' . $a('pkg_promote') . '<input type="hidden" name="id" value="' . h($x['id']) . '"></form>';
    afoot(); break;

case 'acties':
    ahead('Acties'); $A = actions(); $edit = $_GET['i'] ?? null; $PO = posters(); $PN = array_column($PO, 'name', 'file');
    $aname = function (array $r) use ($P, $PN): string { if (($r['title'] ?? '') !== '') return $r['title']; if (($r['poster'] ?? '') !== '') return 'Poster: ' . ($PN[$r['poster']] ?? $r['poster']); $id = $r['products'][0] ?? ''; return isset($P[$id]) ? p_name($P[$id]) . (count($r['products']) > 1 ? ' + ' . (count($r['products']) - 1) . ' meer' : '') : 'Actie'; };
    echo '<div class="hd"><h1>Acties</h1><a class="b b-amb" href="?p=acties&i=new">Nieuwe actie</a></div>';
    echo '<p class="mut">Zet een poster, een uitgelicht product of een echte korting op de actiepagina. Met de knop Aan/Uit in de lijst zet je een actie meteen aan of uit. Bij korting toont de winkel vanzelf de laagste prijs van de 30 dagen ervoor (ACM-regel).</p>';
    if ($edit !== null) {
        $i = $edit === 'new' ? null : (int)$edit; $r = $i !== null ? ($A[$i] ?? null) : null;
        $r = $r ?? ['title' => '', 'title_en' => '', 'text' => '', 'text_en' => '', 'type' => 'feature', 'value' => 10, 'start' => date('Y-m-d'), 'end' => '', 'products' => [], 'active' => true, 'poster' => ''];
        $types = ['poster' => 'Alleen een poster tonen', 'feature' => 'Product of pakket uitlichten (prijs blijft gelijk)', 'percent' => 'Korting in procenten', 'price' => 'Vaste actieprijs (1 product)'];
        echo '<form method="post" class="card actform">' . $a('action') . '<input type="hidden" name="i" value="' . ($i ?? '') . '">';
        echo '<div class="g3"><label>Wat wil je laten zien?<select name="type" id="atype">'; foreach ($types as $k => $l) echo '<option value="' . $k . '"' . ($r['type'] === $k ? ' selected' : '') . '>' . $l . '</option>'; echo '</select></label>';
        echo '<label>Poster<select name="poster"><option value="">Geen poster</option>'; foreach ($PO as $po) echo '<option value="' . h($po['file']) . '"' . (($r['poster'] ?? '') === $po['file'] ? ' selected' : '') . '>' . h($po['name']) . ' (' . date('j-n', strtotime($po['at'])) . ')</option>'; echo '</select><small class="mut">Nieuwe poster maken of uploaden: <a href="?p=posters#mijn">Posters</a>.</small></label>';
        echo '<label class="ck"><input type="checkbox" name="active" value="1"' . (!empty($r['active']) ? ' checked' : '') . '> Aan</label></div>';
        echo '<div class="g3 only-disc"><label>Korting (% of € incl. btw)<input name="value" value="' . h((string)$r['value']) . '" inputmode="decimal"></label></div>';
        $sel = array_filter($P, fn($x) => in_array($x['id'], $r['products'], true) || (sellable($x) && in_stock($x)));
        echo '<div class="prods"><p class="mut small">Producten of pakketten (bij alleen een poster mag dit leeg blijven).</p>';
        foreach (['pakket' => 'Pakketten', '' => 'Producten'] as $grp => $lab) {
            $L = array_filter($sel, fn($x) => $grp === 'pakket' ? is_pkg($x) : !is_pkg($x)); if (!$L) continue;
            usort($L, fn($a, $b) => [$a['type'], p_name($a)] <=> [$b['type'], p_name($b)]);
            echo '<fieldset class="plist"><legend>' . $lab . ' (zichtbaar in de winkel en op voorraad)</legend>';
            foreach ($L as $x) { $vis = sellable($x) && in_stock($x); echo '<label' . ($vis ? '' : ' class="dim"') . '><input type="checkbox" name="products[]" value="' . h($x['id']) . '"' . (in_array($x['id'], $r['products'], true) ? ' checked' : '') . '> ' . h(p_name($x)) . ' <small>' . money(base_price($x)) . ($vis ? '' : ' · niet meer te koop') . '</small></label>'; }
            echo '</fieldset>';
        }
        echo '</div>';
        $more = $r['title'] !== '' || $r['text'] !== '' || $r['title_en'] !== '' || $r['text_en'] !== '' || $r['end'] !== '' || $r['start'] > date('Y-m-d');
        echo '<details class="more"' . ($more ? ' open' : '') . '><summary>Meer opties (titel, tekst, Engels, periode) - niet verplicht</summary><div class="g2"><label>Titel NL<input name="title" value="' . h($r['title']) . '" placeholder="Leeg = geen titel"></label><label>Titel EN<input name="title_en" value="' . h($r['title_en']) . '"></label><label>Tekst NL<textarea name="text" rows="2">' . h($r['text']) . '</textarea></label><label>Tekst EN<textarea name="text_en" rows="2">' . h($r['text_en']) . '</textarea></label><label>Start<input type="date" name="start" value="' . h($r['start']) . '"></label><label>Einde (leeg = tot je hem uitzet)<input type="date" name="end" value="' . h($r['end']) . '"></label></div></details>';
        echo '<button class="b b-amb">Opslaan</button> ' . ($i !== null ? '<button class="b" name="do" value="del" data-confirm="Actie verwijderen?">Verwijderen</button>' : '') . '</form>';
    }
    if ($A) { echo '<table class="t"><thead><tr><th>Actie</th><th>Soort</th><th>Periode</th><th>Producten</th><th>Aan/uit</th><th></th></tr></thead><tbody>';
        $tl = ['feature' => 'uitgelicht', 'poster' => 'poster'];
        foreach ($A as $i => $r) { $on = action_active($r);
            echo '<tr' . ($on ? '' : ' class="dim"') . '><td><b>' . h($aname($r)) . '</b></td><td>' . (isset($tl[$r['type']]) ? $tl[$r['type']] : ($r['type'] === 'percent' ? h((string)$r['value']) . '% korting' : money($r['value']))) . (!empty($r['poster']) && $r['type'] !== 'poster' ? ' · poster' : '') . '</td><td>' . h($r['start']) . ' – ' . h($r['end'] ?: 'open') . '</td><td>' . count($r['products']) . '</td>';
            echo '<td><form method="post" style="display:inline">' . $a('action_toggle') . '<input type="hidden" name="i" value="' . $i . '"><button class="b b-sm' . (!empty($r['active']) ? ' b-amb' : '') . '">' . (!empty($r['active']) ? 'Aan' : 'Uit') . '</button></form>' . (!empty($r['active']) && !$on ? ' <small class="mut">(buiten periode)</small>' : '') . '</td>';
            echo '<td><a href="?p=acties&i=' . $i . '">bewerk</a> · <a href="?p=posters&act=' . $i . '">poster maken</a> · <a href="?p=promoties&id=new&from=' . $i . '">promotie maken</a></td></tr>'; }
        echo '</tbody></table>'; }
    afoot(); break;

case 'promoties':
    ahead('Promoties'); $L = promos(); $edit = $_GET['id'] ?? null;
    usort($L, fn($x, $y) => [array_search($x['place'], array_keys(promo_places()), true), (int)$x['sort']] <=> [array_search($y['place'], array_keys(promo_places()), true), (int)$y['sort']]);
    echo '<div class="hd"><h1>Promoties op de openingspagina</h1><a class="b b-amb" href="?p=promoties&id=new">Nieuwe promotie</a></div>';
    echo '<p class="mut">Een rustige kaart op de openingspagina die één aanbieding uitlicht. Kies zelf de plaats, de vorm, de kleuren, het product en eventueel een achtergrondfoto. Na de einddatum verdwijnt hij vanzelf, en een product dat niet meer te koop is wordt niet gepromoot. Hooguit ' . WP_PROMO_MAX . ' kaarten per plek; op de telefoon staan ze onder elkaar.</p>';
    if ($edit !== null) {
        $r = null; foreach ($L as $o) if ($o['id'] === $edit) $r = $o;
        $r = ($r ?? []) + promo_defaults();
        if ($edit === 'new' && isset($_GET['from']) && ($ac = actions()[(int)$_GET['from']] ?? null)) { // promotie maken vanuit een actie
            $r['product'] = $ac['products'][0] ?? ''; $r['title'] = $ac['title'] ?? ''; $r['title_en'] = $ac['title_en'] ?? ''; $r['text'] = $ac['text'] ?? ''; $r['text_en'] = $ac['text_en'] ?? '';
            $r['label'] = action_discount($ac) ? 'Actie' : ''; $r['label_en'] = action_discount($ac) ? 'Offer' : ''; $r['start'] = max(date('Y-m-d'), (string)($ac['start'] ?? '')); $r['end'] = (string)($ac['end'] ?? ''); $r['active'] = true;
            if (count($ac['products'] ?? []) !== 1) $r['link'] = '/nl/acties';
        }
        $sel = array_filter($P, fn($x) => $x['id'] === $r['product'] || (sellable($x) && in_stock($x)));
        $opt = fn(array $o, string $cur) => implode('', array_map(fn($k) => '<option value="' . h($k) . '"' . ((string)$k === $cur ? ' selected' : '') . '>' . h($o[$k]) . '</option>', array_keys($o)));
        echo '<div class="promo-ed"><form method="post" enctype="multipart/form-data" class="card" id="promoform">' . $a('promo') . '<input type="hidden" name="id" value="' . h($r['id']) . '">';
        echo '<div class="g2"><label>Naam (alleen voor jezelf)<input name="name" value="' . h($r['name']) . '" maxlength="120" placeholder="bijv. Pre-order Venus E 4.0"></label><label class="ck big"><input type="checkbox" name="active" value="1"' . (!empty($r['active']) ? ' checked' : '') . '> Aan (zichtbaar op de site binnen de periode)</label></div>';
        echo '<fieldset class="pf"><legend>1. Wat promoot je?</legend><label>Product of pakket<select name="product"><option value="">Geen product, alleen tekst</option>';
        foreach (['Pakketten' => true, 'Producten' => false] as $gl => $gp) { $G2 = array_filter($sel, fn($x) => is_pkg($x) === $gp); usort($G2, fn($x, $y) => p_name($x) <=> p_name($y)); if (!$G2) continue; echo '<optgroup label="' . $gl . '">'; foreach ($G2 as $x) { $af = action_for($x['id']); echo '<option value="' . h($x['id']) . '"' . ($x['id'] === $r['product'] ? ' selected' : '') . '>' . h(p_name($x)) . ' · ' . money(price_now($x)) . ($af && action_discount($af) ? ' (in actie)' : '') . '</option>'; } echo '</optgroup>'; }
        echo '</select><small class="mut">De prijs komt vanzelf uit de winkel. Loopt er een actie op het product, dan zie je de oude prijs doorgestreept.</small></label>';
        echo '<label class="ck"><input type="checkbox" name="showprice" value="1"' . (!empty($r['showprice']) ? ' checked' : '') . '> Prijs tonen</label></fieldset>';
        echo '<fieldset class="pf"><legend>2. Plaats en vorm</legend><div class="g2"><label>Plaats op de openingspagina<select name="place">' . $opt(promo_places(), $r['place']) . '</select></label><label>Volgorde op die plek<input type="number" name="sort" min="0" max="99" value="' . (int)$r['sort'] . '"><small class="mut">Laagste nummer staat links of bovenaan.</small></label></div>';
        echo '<div class="lay">'; foreach (promo_layouts() as $k => $l) echo '<label class="lay-o"><input type="radio" name="layout" value="' . $k . '"' . ($r['layout'] === $k ? ' checked' : '') . '><span class="lay-i lay-' . $k . '" aria-hidden="true"><i></i><i></i></span>' . h($l) . '</label>'; echo '</div>';
        echo '<label>Hoeken<select name="shape">' . $opt(promo_shapes(), $r['shape']) . '</select></label></fieldset>';
        echo '<fieldset class="pf"><legend>3. Kleuren</legend><div class="themes">'; foreach (promo_themes() as $k => [$l, $bg, $ac]) echo '<button type="button" class="th" data-bg="' . $bg . '" data-ac="' . $ac . '" style="background:' . $bg . ';color:' . promo_ink($bg) . '"><i style="background:' . $ac . '"></i>' . h($l) . '</button>'; echo '</div>';
        echo '<div class="g2"><label>Achtergrondkleur<input type="color" name="bg" value="' . h($r['bg']) . '"></label><label>Accentkleur (label en knop)<input type="color" name="accent" value="' . h($r['accent']) . '"></label></div><p class="mut small">De tekstkleur kiest de site zelf: zwart op lichte, wit op donkere achtergronden, zodat het altijd leesbaar blijft.</p></fieldset>';
        $ownImg = !in_array($r['image'], ['', 'none'], true);
        echo '<fieldset class="pf"><legend>4. Foto\'s</legend><div class="g2"><label>Productfoto<select name="image"><option value="product"' . ($r['image'] === '' ? ' selected' : '') . '>Foto van het product uit de winkel</option>' . ($ownImg ? '<option value="own" selected>Mijn eigen foto (geüpload)</option>' : '') . '<option value="none"' . ($r['image'] === 'none' ? ' selected' : '') . '>Geen foto</option></select></label><label>Of upload een eigen foto<input type="file" name="img" accept="image/jpeg,image/png,image/webp"><small class="mut">Bijv. een vrijstaande productfoto (PNG zonder achtergrond werkt het mooist).</small></label></div>';
        echo '<div class="g2"><label>Achtergrondfoto<select name="bgimg"><option value="">Geen, alleen de achtergrondkleur</option>' . $opt(promo_bg_choices(), $r['bgimg']) . '</select><small class="mut">Dezelfde fotobibliotheek als bij Posters. Met een foto wordt de tekst wit.</small></label><label>Of upload een achtergrondfoto<input type="file" name="bgf" accept="image/jpeg,image/png,image/webp"></label></div>';
        echo '<label>Foto donkerder maken (voor leesbare tekst) <input type="range" name="dim" min="0" max="85" value="' . (int)$r['dim'] . '"></label></fieldset>';
        echo '<fieldset class="pf"><legend>5. Tekst</legend><div class="g2"><label>Label (klein, in de accentkleur)<input name="label" value="' . h($r['label']) . '" maxlength="120" placeholder="bijv. Pre-order · € 50 extra korting"></label><label>Titel<input name="title" value="' . h($r['title']) . '" maxlength="120" placeholder="Leeg = productnaam"></label></div>';
        echo '<label>Tekst (één of twee korte zinnen)<textarea name="text" rows="3" maxlength="400">' . h($r['text']) . '</textarea></label><div class="g2"><label>Tekst op de knop<input name="cta" value="' . h($r['cta']) . '" maxlength="120"></label><label>Knop gaat naar <small class="mut">(leeg = productpagina)</small><input name="link" value="' . h($r['link']) . '" placeholder="bijv. /nl/acties of /nl/shop?brand[]=Marstek"></label></div>';
        echo '<details class="more"' . ($r['title_en'] . $r['text_en'] . $r['label_en'] !== '' ? '' : '') . '><summary>Engelse tekst (voor bezoekers van de Engelse site)</summary><div class="g2"><label>Label EN<input name="label_en" value="' . h($r['label_en']) . '" maxlength="120"></label><label>Titel EN<input name="title_en" value="' . h($r['title_en']) . '" maxlength="120"></label><label>Tekst EN<textarea name="text_en" rows="3" maxlength="400">' . h($r['text_en']) . '</textarea></label><label>Knop EN<input name="cta_en" value="' . h($r['cta_en']) . '" maxlength="120"></label></div></details></fieldset>';
        echo '<fieldset class="pf"><legend>6. Periode</legend><div class="g2"><label>Start<input type="date" name="start" value="' . h($r['start']) . '"></label><label>Einde <small class="mut">(leeg = tot je hem uitzet)</small><input type="date" name="end" value="' . h($r['end']) . '"></label></div></fieldset>';
        echo '<div class="sticky"><button class="b b-amb">Opslaan</button> ' . ($r['id'] !== '' ? '<a class="b" href="' . h(shop_url()) . '/nl/?promo=' . h(rawurlencode($r['id'])) . '#p-' . h($r['id']) . '" target="_blank" rel="noopener">Bekijk op de site ↗</a> <button class="b" name="do" value="del" data-confirm="Promotie verwijderen?" formnovalidate>Verwijderen</button>' : '') . '</div></form>';
        echo '<aside class="promo-pv"><div class="pv-h"><b>Voorbeeld</b><span class="tog"><button type="button" class="on" data-pvw="">Computer</button><button type="button" data-pvw="380">Telefoon</button></span></div><div class="pv-frame" id="promo-pv">' . promo_card($r) . '</div><p class="mut small">Het voorbeeld verandert mee terwijl je kiest. Een nieuw geüploade foto zie je na Opslaan.' . ($r['id'] !== '' ? ' Met "Bekijk op de site" zie je hem op de echte pagina, ook als hij nog uit staat (alleen voor jou).' : '') . '</p></aside></div>';
    }
    if ($L) {
        echo '<h2>Alle promoties</h2><div class="tw"><table class="t"><thead><tr><th>Promotie</th><th>Plaats</th><th>Vorm</th><th>Periode</th><th>Status</th><th>Aan/uit</th><th></th></tr></thead><tbody>';
        $pl = ['top' => 'Bovenaan', 'hero' => 'Onder openingsfoto', 'feat' => 'Boven uitgelichte producten', 'how' => 'Boven Hoe het werkt', 'sald' => 'Boven Salderen stopt', 'end' => 'Onderaan'];
        foreach ($L as $r) { $r += promo_defaults(); $st = promo_status($r);
            echo '<tr' . ($st === 'zichtbaar' ? '' : ' class="dim"') . '><td><span class="sw-mini" style="background:' . h($r['bg']) . ';border-color:' . h($r['accent']) . '"></span><b>' . h($r['name'] ?: $r['title'] ?: 'Promotie') . '</b>' . ($r['product'] !== '' && isset($P[$r['product']]) ? '<br><small class="mut">' . h(p_name($P[$r['product']])) . '</small>' : '') . '</td><td>' . h($pl[$r['place']] ?? $r['place']) . ($r['sort'] ? ' · ' . (int)$r['sort'] : '') . '</td><td>' . h(promo_layouts()[$r['layout']] ?? '') . '</td><td class="nw">' . h($r['start']) . ' – ' . h($r['end'] ?: 'open') . '</td><td><span class="pst pst-' . h(str_replace(' ', '-', $st)) . '">' . h($st) . '</span></td>';
            echo '<td><form method="post" style="display:inline">' . $a('promo_toggle') . '<input type="hidden" name="id" value="' . h($r['id']) . '"><button class="b b-sm' . (!empty($r['active']) ? ' b-amb' : '') . '">' . (!empty($r['active']) ? 'Aan' : 'Uit') . '</button></form></td>';
            echo '<td class="nw"><a href="?p=promoties&id=' . h(rawurlencode($r['id'])) . '">bewerk</a> · <form method="post" style="display:inline">' . $a('promo_copy') . '<input type="hidden" name="id" value="' . h($r['id']) . '"><button class="linkb">kopie</button></form></td></tr>'; }
        echo '</tbody></table></div>';
    } elseif ($edit === null) echo '<p class="mut">Nog geen promoties. Maak er een met de knop hierboven.</p>';
    echo '<div class="card tips"><h2>Zo blijft een promotie vriendelijk</h2><ul><li>Eén boodschap per kaart: één product, één voordeel, één knop.</li><li>Direct onder de openingsfoto wordt het meest gezien, zonder dat het de openingsfoto wegdrukt.</li><li>Gebruik de accentkleur spaarzaam: alleen voor het label en de knop.</li><li>Zet altijd een einddatum, dan staat er nooit een verlopen aanbieding op de site.</li><li>Een korting? Maak eerst de actie onder <a href="?p=acties">Acties</a>; dan toont de kaart vanzelf de doorgestreepte prijs (ACM-regel).</li></ul></div>';
    afoot(); break;

case 'posters':
    ahead('Posters');
    $items = []; foreach ($P as $x) if (sellable($x)) $items[] = ['id' => $x['id'], 'name' => p_name($x), 'brand' => $x['brand'], 'model' => $x['name'], 'cap' => (float)($x['cap_kwh'] ?? 0), 'price' => price_now($x), 'ref' => price_ref($x), 'plugin' => !empty($x['plugin']), 'img' => p_cover($x) ? '/media/' . p_cover($x) : null, 'pkg' => is_pkg($x), 'parts' => is_pkg($x) ? pkg_parts_txt($x) : '', 'war' => p_warranty($x), 'blogo' => ($bl = (string)(brand($x['brand'])['logo'] ?? '')) !== '' && is_file(media_dir() . '/' . basename($bl)) ? '/media/' . basename($bl) : null];
    $act = isset($_GET['act']) ? (actions()[(int)$_GET['act']] ?? null) : null;
    echo '<h1>Posters voor Instagram en Facebook</h1><p class="mut">Kies een product of actie, een vorm en een stijl. De poster wordt hier in je browser getekend; download hem als PNG en plaats hem zelf.</p>';
    echo '<div class="poster"><form class="card" id="pform"><label>Product of pakket<select name="pid">';
    foreach (['Pakketten' => true, 'Producten' => false] as $gl => $gp) { echo '<optgroup label="' . $gl . '">'; foreach ($items as $it) if ($it['pkg'] === $gp) echo '<option value="' . h($it['id']) . '"' . ($act && in_array($it['id'], $act['products'], true) ? ' selected' : '') . '>' . h($it['name']) . '</option>'; echo '</optgroup>'; }
    echo '</select></label>';
    echo '<label>Formaat<select name="fmt"><option value="1080x1350">Instagram-post 4:5 (1080×1350)</option><option value="1080x1080">Instagram vierkant (1080×1080)</option><option value="1080x1920">Story / Reel (1080×1920)</option><option value="1200x630">Facebook-link (1200×630)</option></select></label>';
    echo '<label>Stijl<select name="look"><option value="thuis">Thuis: sfeerfoto, product, prijs en vertrouwen (aanrader)</option><option value="som">Rekensom: één groot getal over wat het oplevert</option><option value="bar">Laadbalk: de prijs als lading</option><option value="night">Avondstroom: zon gaat onder, batterij neemt over</option><option value="cat">Volt kijkt om de hoek</option><option value="type">Alleen letters: groot en brutaal</option></select></label>';
    echo '<label>Kop<input name="head" value="' . h(($act['title'] ?? '') ?: 'Zonnestroom voor \'s avonds') . '" maxlength="90"></label><label>Regel eronder<input name="sub" value="' . h(($act['text'] ?? '') ?: 'Stekker erin, app koppelen, klaar.') . '" maxlength="140"></label>';
    $BGS = json_decode((string)@file_get_contents(dirname(__DIR__) . '/assets/img/poster-bg/lijst.json'), true) ?: []; $UBG = wp_read('poster_bgs.json', []);
    echo '<div class="only-photo"><label>Achtergrondfoto<select name="bgimg">'; foreach ($BGS as $b) echo '<option value="' . h($b['file']) . '">' . h($b['name']) . '</option>'; if ($UBG) { echo '<optgroup label="Mijn foto\'s">'; foreach ($UBG as $b) echo '<option value="/media/' . h($b['file']) . '">' . h($b['name']) . '</option>'; echo '</optgroup>'; } echo '</select></label><label>Foto verschuiven<input type="range" name="bgx" min="0" max="100" value="50"></label></div>';
    echo '<div class="only-som"><label>Groot getal<input name="num" value="3 kWh" maxlength="12"></label><label>Wat betekent het getal<input name="numtxt" value="zonnestroom per avond uit je eigen batterij" maxlength="90"></label><label>Kleine lettertjes (waar komt het getal vandaan)<input name="note" value="Indicatie bij 10 zonnepanelen op een zonnige dag. Werkelijk resultaat hangt af van verbruik en weer." maxlength="140"></label></div>';
    echo '<label>Achtergrondkleur <small class="mut">(leeg = standaard van de stijl)</small><span class="bgpick"><input type="color" name="bg" value="#000000" id="pbg"><label class="ck"><input type="checkbox" name="usebg" value="1"> eigen kleur gebruiken</label></span></label><div class="swatches">' . implode('', array_map(fn($c) => '<button type="button" class="sw" data-c="' . $c . '" style="background:' . $c . '" title="' . $c . '"></button>', ['#000000', '#0F4C5C', '#FFB800', '#F4F6F7', '#1E9E61', '#15191D', '#E8892B', '#FFFFFF'])) . '</div><label class="ck"><input type="checkbox" name="showprice" checked> Prijs tonen</label><span class="only-photo"><label class="ck"><input type="checkbox" name="blogo" value="1" checked> Merklogo van de fabrikant tonen</label></span><p class="pwarn" id="pwarn" hidden>Je tekst past niet helemaal in dit formaat, dus een deel valt weg. Maak de kop of regel korter, of kies een groter formaat.</p><button type="button" class="b b-amb" id="pdl">Download PNG</button> <button type="button" class="b" id="psave">Bewaar bij mijn posters</button> <button type="button" class="b" id="pcar">Carrousel (3 dia\'s) downloaden</button><p class="mut small">Tip: zet in je bericht dat de prijs inclusief btw is en hoe lang de actie loopt.</p></form>';
    echo '<div class="pv"><canvas id="pc" width="1080" height="1350"></canvas></div></div>';
    echo '<form method="post" id="psaveform" hidden>' . $a('poster_up') . '<input type="hidden" name="ajax" value="1"></form>';
    $PO = posters(); $onAct = []; foreach (actions() as $r) if (!empty($r['poster']) && action_active($r)) $onAct[$r['poster']] = true;
    echo '<h2 id="fotos">Achtergrondfoto\'s</h2><p class="mut">Voor de stijlen Thuis en Rekensom. Er staan al vrije stockfoto\'s klaar (Unsplash-licentie, gratis voor commercieel gebruik, geen naamsvermelding nodig). Upload hier je eigen foto\'s erbij.</p><form method="post" enctype="multipart/form-data" class="card up">' . $a('bg_up') . '<label>Naam<input name="name" maxlength="60" placeholder="bijv. Berging bij klant"></label><label>Foto (JPG, PNG of WebP, max. 15 MB)<input type="file" name="f" accept="image/jpeg,image/png,image/webp" required></label><button class="b b-amb">Foto toevoegen</button></form>';
    if ($UBG) { echo '<div class="plist-posters">'; foreach ($UBG as $b) echo '<figure class="card"><img src="/media/' . h($b['file']) . '" alt="" loading="lazy"><figcaption><b>' . h($b['name']) . '</b><br><form method="post" style="display:inline">' . $a('bg_del') . '<input type="hidden" name="file" value="' . h($b['file']) . '"><button class="b b-sm" data-confirm="Foto verwijderen?">Verwijderen</button></form></figcaption></figure>'; echo '</div>'; }
    echo '<h2 id="mijn">Mijn posters</h2><form method="post" enctype="multipart/form-data" class="card up">' . $a('poster_up') . '<label>Naam<input name="name" maxlength="80" placeholder="bijv. Hoymiles-pakket december"></label><label>Poster uploaden (JPG, PNG of WebP, max. 15 MB)<input type="file" name="f" accept="image/jpeg,image/png,image/webp" required></label><button class="b b-amb">Uploaden</button><p class="mut small">Gemaakt in Canva of een ander programma? Upload hem hier. Daarna kies je hem bij een actie (Acties → bewerk → Poster op de actiepagina) of download je hem voor social media.</p></form>';
    if ($PO) { echo '<div class="plist-posters">'; foreach ($PO as $po) echo '<figure class="card"><a href="/media/' . h($po['file']) . '" target="_blank"><img src="/media/' . h($po['file']) . '" alt="' . h($po['name']) . '" loading="lazy"></a><figcaption><b>' . h($po['name']) . '</b><br><small class="mut">' . (int)$po['w'] . '×' . (int)$po['h'] . ' · ' . date('j-n-Y', strtotime($po['at'])) . '</small><br><a class="b b-sm" href="/media/' . h($po['file']) . '" download>Download</a> <form method="post" style="display:inline">' . $a('poster_act') . '<input type="hidden" name="file" value="' . h($po['file']) . '"><button class="b b-sm' . (isset($onAct[$po['file']]) ? ' b-amb' : '') . '">' . (isset($onAct[$po['file']]) ? 'Op actiepagina: aan' : 'Op actiepagina zetten') . '</button></form> <form method="post" style="display:inline">' . $a('poster_del') . '<input type="hidden" name="file" value="' . h($po['file']) . '"><button class="b b-sm" data-confirm="Poster verwijderen?">Verwijderen</button></form></figcaption></figure>'; echo '</div>'; }
    else echo '<p class="mut">Nog geen posters bewaard.</p>';
    echo '<script type="application/json" id="pdata">' . json_encode(['items' => $items, 'vat' => vat_on(), 'until' => $act['end'] ?? '', 'wwk' => !empty(settings()['wwk_on']) && (string)settings()['wwk_id'] !== '', 'wwkmark' => is_file(media_dir() . '/wwk-beeldmerk.png') ? '/media/wwk-beeldmerk.png' : null, 'free' => (float)(settings()['free_from'] ?? 0)], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_UNESCAPED_SLASHES) . '</script>';
    afoot(); break;

case 'nieuwsbrief':
    require dirname(__DIR__) . '/app/newsletter.php';
    $L = subscribers();
    if (($_GET['csv'] ?? '') === '1') {
        header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="wattpack-nieuwsbrief-' . date('Ymd') . '.csv"');
        $out = fopen('php://output', 'w'); fputcsv($out, ['email', 'taal', 'bevestigd', 'bron']);
        foreach ($L as $r) if ($r['status'] === 'on') fputcsv($out, [$r['email'], $r['lang'], $r['confirmed'], $r['src']]);
        exit;
    }
    ahead('Nieuwsbrief'); $on = array_filter($L, fn($r) => $r['status'] === 'on');
    echo '<div class="hd"><h1>Nieuwsbrief <small>' . count($on) . ' bevestigd</small></h1><a class="b" href="?p=nieuwsbrief&csv=1">Exporteer CSV</a></div><p class="mut">Alleen bevestigde aanmeldingen (dubbele opt-in) mag je mailen. Zet in elke mail een afmeldlink; de persoonlijke link staat hieronder.</p>';
    echo '<table class="t"><thead><tr><th>E-mail</th><th>Status</th><th>Aangemeld</th><th>Afmeldlink</th></tr></thead><tbody>';
    foreach (array_reverse($L) as $r) echo '<tr' . ($r['status'] !== 'on' ? ' class="dim"' : '') . '><td>' . h($r['email']) . '</td><td>' . h($r['status']) . '</td><td>' . h(substr($r['confirmed'] ?: $r['created'], 0, 10)) . '</td><td><small>' . h(shop_url() . '/' . $r['lang'] . '/nieuwsbrief/af?t=' . $r['token']) . '</small></td></tr>';
    echo '</tbody></table>'; afoot(); break;

case 'markt':
    ahead('Marktprijzen');
    $t = (string)($_GET['t'] ?? 'bat'); $f = (string)($_GET['f'] ?? ''); $key = mk_ai_key() !== '';
    $list = array_filter($P, function ($x) use ($t, $f) {
        if ($t === 'bat' && !in_array($x['type'], MK_TYPES, true)) return false; if ($t !== 'bat' && $t !== '' && $x['type'] !== $t) return false;
        if ($f === 'none' && mk_stats($x)) return false; if ($f === 'some' && !mk_stats($x)) return false; if ($f === 'dear' && !(($st = mk_stats($x)) && base_price($x) !== null && base_price($x) > $st['low']['price'] + 0.009)) return false;
        return true; });
    uasort($list, fn($a, $b) => [array_search($a['type'], WP_TYPES), $a['brand'], $a['name']] <=> [array_search($b['type'], WP_TYPES), $b['brand'], $b['name']]);
    $withM = count(array_filter($list, 'mk_stats'));
    $eur = fn($v) => $v === null ? '–' : '€ ' . number_format((float)$v, 2, ',', '.');
    $shopLink = fn($c) => ($c['url'] ?? '') !== '' ? '<a href="' . h($c['url']) . '" target="_blank" rel="noopener noreferrer">' . h($c['shop']) . ' ↗</a>' : h($c['shop']);
    echo '<div class="hd"><h1>Marktprijzen <small>' . $withM . ' van ' . count($list) . ' producten met marktprijs</small></h1></div>';
    echo '<p class="mut">Wat andere webwinkels voor dezelfde producten vragen, incl. btw. Sets, uitverkochte en verdwenen aanbiedingen tellen niet mee voor laagste, gemiddelde en hoogste prijs. Zelf een winkel toevoegen of aanpassen doe je op de productpagina onder Concurrenten.</p>';
    /* knop opnieuw onderzoeken */
    $ids = array_values(array_map(fn($x) => ['id' => $x['id'], 'name' => p_name($x)], $list));
    echo '<section class="card mk-run"><div class="mk-top"><div><h2>Prijzen opnieuw onderzoeken</h2><p class="mut small">' . ($key
        ? 'Bekijkt de pagina\'s van alle bekende winkels opnieuw en zoekt met Claude op internet naar nieuwe winkels en prijzen. Kosten: ongeveer € 0,10 tot € 0,25 per product, betaald via je Anthropic-account.'
        : 'Bekijkt de pagina\'s van alle bekende winkels opnieuw en neemt gewijzigde prijzen over. Dit is gratis. Om ook nieuwe winkels te vinden is een Anthropic API-sleutel nodig (zie onderaan).') . '</p></div>';
    echo '<div class="mk-act">' . ($key ? '<label class="ck"><input type="checkbox" id="mk-ai" checked> ook nieuwe winkels zoeken</label>' : '') . '<button type="button" class="b b-amb" id="mk-go">Onderzoek ' . count($ids) . ' producten opnieuw</button></div></div>';
    echo '<div id="mk-prog" hidden><div class="mk-bar"><span></span></div><p class="small" id="mk-now"></p><ol class="mk-log" id="mk-log"></ol></div>';
    echo '<form method="post" id="mk-done" hidden>' . $a('mk_done') . '<input type="hidden" name="res"><input type="hidden" name="ai"><input type="hidden" name="back" value="' . h(http_build_query(array_filter(['t' => $t, 'f' => $f]))) . '"></form>';
    echo '<script type="application/json" id="mk-data">' . json_encode(['ids' => $ids, 'c' => acsrf()], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) . '</script></section>';
    /* laatste run */
    if (!empty($_GET['run']) && ($last = mk_log_read()[0] ?? null)) {
        echo '<section class="card"><h2>Resultaat van ' . h(date('d-m-Y H:i', strtotime($last['at']))) . '</h2>' . (!empty($last['ai']) ? '<p class="mut small">Kosten zoeken: ongeveer € ' . number_format((float)$last['cost'], 2, ',', '.') . '</p>' : '') . '<ul class="mk-res">';
        foreach ($last['res'] as $r) { if (empty($r['changes']) && empty($r['failed']) && empty($r['ai_error'])) continue;
            echo '<li><b>' . h($r['name'] ?? $r['id'] ?? '') . '</b>' . ($r['changes'] ? '<br>' . implode('<br>', array_map('h', $r['changes'])) : '') . (!empty($r['failed']) ? '<br><span class="mut">Niet gelukt: ' . h(implode(', ', $r['failed'])) . '</span>' : '') . (!empty($r['ai_error']) ? '<br><span class="err">' . h($r['ai_error']) . '</span>' : '') . '</li>'; }
        echo '</ul><p class="mut small">Producten zonder wijziging staan hier niet bij.</p></section>';
    }
    echo '<form class="fl" method="get"><input type="hidden" name="p" value="markt"><select name="t" data-auto><option value="bat"' . ($t === 'bat' ? ' selected' : '') . '>Batterijen en uitbreidingen</option><option value=""' . ($t === '' ? ' selected' : '') . '>Alle soorten</option>';
    foreach (WP_TYPES as $x) echo '<option value="' . $x . '"' . ($t === $x ? ' selected' : '') . '>' . h(t('types_' . $x)) . '</option>';
    echo '</select><select name="f" data-auto>'; foreach (['' => 'Alles', 'some' => 'Met marktprijs', 'none' => 'Nog zonder marktprijs', 'dear' => 'Wij zijn duurder dan de laagste'] as $k => $l) echo '<option value="' . $k . '"' . ($f === $k ? ' selected' : '') . '>' . $l . '</option>';
    echo '</select></form>';
    echo '<div class="tw"><table class="t mk"><thead><tr><th>Product</th><th>Onze prijs</th><th>Laagste</th><th>Gemiddeld</th><th>Hoogste</th><th>Wij t.o.v. laagste</th><th>Gecontroleerd</th></tr></thead><tbody>';
    foreach ($list as $x) {
        $st = mk_stats($x); $our = base_price($x);
        echo '<tr' . (empty($x['visible']) ? ' class="dim"' : '') . '><td><a href="?p=product&id=' . urlencode($x['id']) . '#concurrenten"><b>' . h(p_name($x)) . '</b></a><br><small>' . h(t('type_' . $x['type'])) . '</small></td><td class="nw">' . $eur($our) . '</td>';
        if (!$st) { echo '<td colspan="4" class="mut">Nog geen marktprijs gevonden' . (count($x['comp'] ?? []) ? ' (alleen sets of uitverkocht)' : '') . '</td><td class="nw small">' . h(isset($x['mk_checked']) ? date('d-m-Y', strtotime($x['mk_checked'])) : '–') . '</td></tr>'; continue; }
        $pos = '–';
        if ($our !== null) { $d = $our - (float)$st['low']['price']; $pc = $d / (float)$st['low']['price'] * 100;
            $pos = abs($d) < 0.01 ? '<span class="mk-eq">gelijk aan laagste</span>' : ($d < 0 ? '<span class="mk-lo">€ ' . number_format(-$d, 2, ',', '.') . ' goedkoper</span>' : '<span class="' . ($our > $st['high']['price'] + 0.009 ? 'mk-hi' : 'mk-mid') . '">€ ' . number_format($d, 2, ',', '.') . ' duurder (' . number_format($pc, 1, ',', '') . '%)</span>'); }
        echo '<td class="nw"><b>' . $eur($st['low']['price']) . '</b><br><small>' . $shopLink($st['low']) . '</small></td><td class="nw">' . $eur($st['avg']) . '<br><small class="mut">' . $st['n'] . ' winkel' . ($st['n'] === 1 ? '' : 's') . '</small></td><td class="nw"><b>' . $eur($st['high']['price']) . '</b><br><small>' . $shopLink($st['high']) . '</small></td><td class="nw">' . $pos . '</td>';
        echo '<td class="nw small">' . h(date('d-m-Y', strtotime(($x['mk_checked'] ?? '') ?: $st['last']))) . '</td></tr>';
        $all = $x['comp']; usort($all, fn($a, $b) => (float)($a['price'] ?? 1e9) <=> (float)($b['price'] ?? 1e9));
        echo '<tr class="mk-sub"><td colspan="7"><details><summary>Alle ' . count($all) . ' aanbiedingen</summary><table class="mk-all"><tbody>';
        foreach ($all as $c) {
            $tags = []; if (!empty($c['bundle'])) $tags[] = 'set, telt niet mee'; if (($c['stock'] ?? '') === 'uitverkocht') $tags[] = 'uitverkocht'; if (!empty($c['via'])) $tags[] = 'via ' . $c['via']; if (!empty($c['check_fail'])) $tags[] = 'pagina niet leesbaar bij laatste controle';
            echo '<tr' . (mk_counts($c) ? '' : ' class="dim"') . '><td>' . $shopLink($c) . '</td><td class="nw">' . $eur($c['price'] ?? null) . (isset($c['prev']) && $c['prev'] !== null ? ' <small class="mut">was ' . $eur($c['prev']) . '</small>' : '') . '</td><td class="small mut">' . h(implode(' · ', $tags)) . ($c['note'] ?? '' ? ' · ' . h($c['note']) : '') . '</td><td class="small mut nw">' . h(date('d-m-Y', strtotime(($c['checked'] ?? '') ?: ($c['date'] ?? 'today')))) . ' · ' . h(['onderzoek' => 'onderzoek', 'pagina' => 'pagina gecontroleerd', 'zoeken' => 'gevonden met zoeken', 'handmatig' => 'handmatig'][$c['src'] ?? 'handmatig'] ?? 'handmatig') . '</td></tr>';
        }
        echo '</tbody></table></details></td></tr>';
    }
    echo '</tbody></table></div>';
    /* sleutel voor zoeken */
    echo '<section class="card" id="sleutel"><h2>Nieuwe winkels zoeken met Claude</h2>';
    if ($key) { $k = mk_ai_key(); echo '<p>Er is een Anthropic API-sleutel ingesteld (' . h(substr($k, 0, 10) . '…' . substr($k, -4)) . '). De knop hierboven zoekt dan per product op internet naar Nederlandse winkels en hun prijs.</p><form method="post">' . $a('mk_key') . '<button class="b b-sm" name="del" value="1" data-confirm="Sleutel verwijderen?">Sleutel verwijderen</button></form>'; }
    else echo '<p class="mut">Met een eigen Anthropic API-sleutel zoekt de knop per product op internet naar winkels die we nog niet kennen. Maak een account op console.anthropic.com, zet er tegoed op (bijvoorbeeld € 10) en maak onder API Keys een sleutel aan. Eén keer alle batterijen onderzoeken kost ongeveer € 3 tot € 8. De sleutel staat alleen op de server, buiten de website-map.</p><form method="post" class="fl">' . $a('mk_key') . '<input name="key" autocomplete="off" placeholder="sk-ant-…" style="min-width:320px"><button class="b">Opslaan</button></form>';
    echo '</section>';
    afoot(); break;

case 'leveranciers':
    ahead('Leveranciers');
    echo '<h1>Leveranciers</h1><p class="mut">Inkoopadressen en voorwaarden voor het rechtstreeks laten bezorgen bij de klant.</p>';
    foreach (suppliers() as $k => $x) {
        if ($k === 'solardeals') {
            $todo = 0; $prods = 0; foreach ($P as $y) { $c0 = 0; foreach ($y['image_sources'] ?? [] as $s0) if (($s0['supplier'] ?? '') === 'solardeals' && ($s0['status'] ?? '') !== 'geimporteerd') $c0++; $todo += $c0; if ($c0) $prods++; }
            if ($todo) echo '<form method="post" class="card" id="solardeals">' . $a('sd_imgs') . '<h2>Productfoto\'s van SolarDeals</h2><p>Er staan <b>' . $todo . '</b> productfoto\'s van SolarDeals klaar bij ' . $prods . ' Marstek-producten. Ze zijn van de fabrikant; gebruik ze alleen met toestemming van SolarDeals (een mail is genoeg). Daarna neem je ze hier in één keer over, maximaal 20 per klik.</p><label class="sm"><input type="checkbox" name="ok" value="1" required> Ik heb toestemming</label> <input name="note" placeholder="van wie / wanneer, bijv. mail SolarDeals 16-12-2026" required style="min-width:300px"> <label class="sm"><input type="checkbox" name="all" value="1"> ook bij producten die al een foto hebben</label> <button class="b b-amb">Foto\'s overnemen</button></form>';
        }
        echo '<form method="post" class="card">' . $a('supplier') . '<input type="hidden" name="k" value="' . h($k) . '"><h2><span class="sup sup-' . h($k) . '">' . h($x['name']) . '</span></h2><div class="g3">';
        foreach (['address' => 'Inkoopadres', 'phone' => 'Telefoon', 'email' => 'E-mail', 'web' => 'Website', 'account' => 'Klantnummer / account', 'delivery_days' => 'Levertijd naar de klant (bijv. 3 tot 5 werkdagen; leeg = algemene levertijd)'] as $f => $l) echo '<label>' . $l . '<input name="' . $f . '" value="' . h($x[$f] ?? '') . '"></label>';
        foreach (['ship_ex' => 'Verzending per order / 1e batterij (excl.)', 'ship_extra_ex' => 'Per extra batterij', 'ship_heavy_ex' => 'Batterij > 65 kg', 'ship_heavy_extra_ex' => 'Per extra zware batterij', 'ship_inverter_ex' => 'Omvormer toeslag'] as $f => $l) if (array_key_exists($f, $x)) echo '<label>' . $l . '<input name="' . $f . '" value="' . h((string)$x[$f]) . '" inputmode="decimal"></label>';
        echo '</div><label>Voorwaarden drempellevering / dropship<textarea name="dropship" rows="5">' . h($x['dropship'] ?? '') . '</textarea></label><label>Eigen notities<textarea name="notes" rows="2">' . h($x['notes'] ?? '') . '</textarea></label>' . (!empty($x['kvk']) ? '<p class="mut">KvK ' . h($x['kvk']) . '</p>' : '') . (!empty($x['form']) ? '<p><a href="' . h($x['form']) . '" target="_blank" rel="noopener noreferrer">Formulier drempellevering ↗</a></p>' : '') . '<button class="b b-amb">Opslaan</button></form>';
    }
    afoot(); break;

case 'export':
    require_once dirname(__DIR__) . '/app/export.php';
    ahead('Export'); $M = sales_by_month();
    echo '<h1>Verkopen exporteren</h1><p class="mut">Download per maand een ZIP-bestand. Pak je hem uit in een vaste map op je computer (of in OneDrive, Google Drive of Dropbox), dan komt alles vanzelf in mappen per jaar en maand: <b>Wattpack verkopen / 2026 / 12 december</b>. Daarin staan een overzicht voor Excel, alle facturen als PDF en een kopie van elke bestelling. Testbestellingen tellen niet mee.</p>';
    if (!$M) echo '<section class="card"><p>Nog geen betaalde bestellingen om te exporteren.</p></section>';
    else {
        echo '<p><a class="b" href="?p=export&dl=alles">Alles in één keer downloaden</a></p><div class="tw"><table class="t"><thead><tr><th>Maand</th><th>Bestellingen</th><th>Omzet incl. btw</th><th>Btw</th><th></th></tr></thead><tbody>';
        foreach ($M as $k => $v) { [$y, $mo] = explode('-', $k); echo '<tr><td><b>' . h(ucfirst(WP_MONTHS[(int)$mo]) . ' ' . $y) . '</b></td><td>' . (int)$v['n'] . '</td><td>' . money($v['total']) . '</td><td>' . money($v['vat']) . '</td><td class="r"><a class="b b-sm" href="?p=export&dl=' . h($k) . '">Download ZIP</a></td></tr>'; }
        echo '</tbody></table></div>';
    }
    afoot(); break;

case 'campagnes':
    require_once dirname(__DIR__) . '/app/campaigns.php';
    ahead('Campagnes'); $O = camp_overview(); $PL = camp_platforms(); $edit = $_GET['id'] ?? null;
    $eur = fn($x) => '€ ' . number_format((float)$x, 2, ',', '.');
    $per = fn($cost, $n) => $n > 0 && $cost > 0 ? $eur($cost / $n) : '–';
    $roas = fn($rev, $cost) => $cost > 0 ? number_format($rev / $cost, 1, ',', '') . '×' : '–';
    $dt = fn($d) => $d === '' ? '…' : date('j-n-Y', strtotime($d));
    $T = $O['total'];
    echo '<div class="hd"><h1>Campagnes <small>Google en Meta bij elkaar</small></h1><a class="b b-amb" href="?p=campagnes&id=new">Campagne toevoegen</a></div>';
    echo '<p class="mut">Budget en uitgaven vul je hier zelf in (overnemen uit Google Ads en Meta Ads Manager). Bezoeken, bestellingen en omzet meet de webshop zelf, zonder cookies en zonder code van Google of Meta op de site. Gemeten vanaf ' . h($dt($O['from'])) . '.</p>';
    echo '<p class="camp-links">'
        . '<a class="b b-sm" href="https://ads.google.com/aw/campaigns" target="_blank" rel="noopener noreferrer">Google Ads ↗</a> '
        . '<a class="b b-sm" href="https://merchants.google.com/" target="_blank" rel="noopener noreferrer">Google Merchant Center ↗</a> '
        . '<a class="b b-sm" href="https://adsmanager.facebook.com/adsmanager/manage/campaigns" target="_blank" rel="noopener noreferrer">Meta Ads Manager ↗</a> '
        . '<a class="b b-sm" href="https://business.facebook.com/latest/insights/" target="_blank" rel="noopener noreferrer">Meta Business Suite: statistieken Facebook en Instagram ↗</a> '
        . '<a class="b b-sm" href="?p=bezoekers">Bezoekers op de webshop</a></p>';
    echo '<div class="tiles">'
        . '<div class="tile"><b>' . $eur($T['spent']) . '</b>uitgegeven van ' . $eur($T['budget']) . ' budget</div>'
        . '<div class="tile"><b>' . number_format($T['visits'], 0, ',', '.') . '</b>bezoeken via advertenties</div>'
        . '<div class="tile"><b>' . $T['orders'] . '</b>bestelling' . ($T['orders'] === 1 ? '' : 'en') . ' via advertenties · ' . $eur($T['rev']) . '</div>'
        . '<div class="tile"><b>' . $per($T['spent'], $T['visits']) . '</b>kosten per bezoek</div></div>';
    /* per platform */
    echo '<h2>Per platform</h2><div class="tw"><table class="t"><thead><tr><th>Platform</th><th class="r">Budget</th><th class="r">Uitgegeven</th><th class="r">Bezoeken</th><th class="r">Kosten per bezoek</th><th class="r">Bestellingen</th><th class="r">Omzet</th><th class="r">Omzet per € advertentie</th><th></th></tr></thead><tbody>';
    foreach ($O['platforms'] as $k => $r) {
        if ($k === 'overig' && !$r['visits'] && !$r['orders'] && !$r['n']) continue;
        echo '<tr><td><b>' . h($PL[$k][0] ?? 'Overig') . '</b></td><td class="r nw">' . $eur($r['budget']) . '</td><td class="r nw">' . $eur($r['spent']) . '</td><td class="r nw">' . $r['visits'] . '</td><td class="r nw">' . $per($r['spent'], $r['visits']) . '</td><td class="r nw">' . $r['orders'] . '</td><td class="r nw">' . $eur($r['rev']) . '</td><td class="r nw">' . $roas($r['rev'], $r['spent']) . '</td><td class="nw">' . (isset($PL[$k]) ? '<a href="' . h($PL[$k][1]) . '" target="_blank" rel="noopener noreferrer">open ↗</a>' : '') . '</td></tr>';
    }
    echo '</tbody></table></div>';
    /* per campagne, met uitgaven direct aan te passen */
    echo '<h2>Per campagne</h2>';
    if (!$O['list']) echo '<p class="mut">Nog geen campagnes. Voeg er een toe met de knop bovenaan.</p>';
    else {
        echo '<form method="post">' . $a('camp_spent') . '<div class="tw"><table class="t camp"><thead><tr><th>Campagne</th><th>Periode</th><th>Status</th><th class="r">Budget</th><th>Uitgegeven</th><th>Verbruik</th><th class="r">Bezoeken</th><th class="r">Per bezoek</th><th class="r">Bestellingen</th><th class="r">Omzet</th><th></th></tr></thead><tbody>';
        foreach ($O['list'] as $c) {
            $sh = (float)$c['budget'] > 0 ? min(1.0, (float)$c['spent'] / (float)$c['budget']) : 0.0;
            $warn = $c['status'] === 'loopt' && $sh > $c['tshare'] + 0.2;
            echo '<tr' . (in_array($c['status'], ['afgelopen', 'gepauzeerd'], true) ? ' class="dim"' : '') . '><td><span class="camp-pf camp-' . h($c['platform']) . '">' . h($c['platform'] === 'meta' ? 'Meta' : 'Google') . '</span> <b>' . h(trim($c['code'] . ' ' . $c['name'])) . '</b>'
                . ($c['note'] !== '' ? '<br><small class="mut">' . h($c['note']) . '</small>' : '')
                . '<br><small class="mut">Meet: ' . ($c['names'] ? h(implode(', ', $c['names'])) : ($c['match'] !== '' ? 'nog geen bezoeken met „' . h($c['match']) . '”' : 'niets gekoppeld')) . '</small></td>'
                . '<td class="nw">' . h($dt($c['start'])) . ' – ' . h($dt($c['end'])) . '</td><td><span class="camp-st camp-st-' . h($c['status']) . '">' . h($c['status']) . '</span></td>'
                . '<td class="r nw">' . $eur($c['budget']) . '</td>'
                . '<td class="nw"><input class="camp-in" name="spent[' . h($c['id']) . ']" value="' . h(number_format((float)$c['spent'], 2, ',', '')) . '" inputmode="decimal" aria-label="Uitgegeven ' . h($c['code']) . '">' . ($c['spent_at'] !== '' ? '<br><small class="mut">bijgewerkt ' . h(date('j-n H:i', strtotime($c['spent_at']))) . '</small>' : '') . '</td>'
                . '<td class="nw"><div class="camp-bar" title="' . round($sh * 100) . '% van het budget, ' . round($c['tshare'] * 100) . '% van de looptijd"><i style="width:' . round($sh * 100) . '%"' . ($warn ? ' class="hot"' : '') . '></i><s style="left:' . round($c['tshare'] * 100) . '%"></s></div><small class="mut">' . round($sh * 100) . '% budget · ' . round($c['tshare'] * 100) . '% tijd</small></td>'
                . '<td class="r nw">' . $c['visits'] . '</td><td class="r nw">' . $per((float)$c['spent'], $c['visits']) . '</td><td class="r nw">' . $c['orders'] . '</td><td class="r nw">' . $eur($c['rev']) . '</td>'
                . '<td class="nw"><a href="?p=campagnes&id=' . h(rawurlencode($c['id'])) . '">bewerk</a></td></tr>';
        }
        echo '</tbody></table></div><p><button class="b b-amb">Uitgaven opslaan</button> <small class="mut">Het streepje in de balk is hoe ver de looptijd is. Loopt het budget ver voor op de tijd, dan kleurt de balk rood.</small></p></form>';
    }
    if ($O['loose']) {
        echo '<section class="card"><h2>Gemeten, maar aan geen campagne gekoppeld</h2><table class="t"><thead><tr><th>Gemeten als</th><th>Platform</th><th class="r">Bezoeken</th><th class="r">Bestellingen</th><th class="r">Omzet</th></tr></thead><tbody>';
        foreach ($O['loose'] as $nm => $r) echo '<tr><td>' . h((string)$nm) . '</td><td>' . h($PL[$r['platform']][0] ?? 'Overig') . '</td><td class="r">' . $r['visits'] . '</td><td class="r">' . $r['orders'] . '</td><td class="r nw">' . $eur($r['rev']) . '</td></tr>';
        echo '</tbody></table><p class="mut small">Deze tellen wel mee per platform. <b>google · advertentie</b> is een klik op een Google-advertentie zonder campagnenaam in de link: dan weet de webshop niet of het G1 of G2 was. Zet in Google Ads per campagne bij <i>Achtervoegsel definitieve URL</i> bijvoorbeeld <code>utm_source=google&amp;utm_campaign=g1-shopping</code>, dan komt hij hier vanzelf bij de goede campagne.</p></section>';
    }
    if ($edit !== null) {
        $c = null; foreach ($O['list'] as $o) if ($o['id'] === $edit) $c = $o;
        $c ??= ['id' => '', 'code' => '', 'platform' => 'meta', 'name' => '', 'start' => date('Y-m-d'), 'end' => '', 'budget' => 0, 'spent' => 0, 'match' => '', 'note' => '', 'paused' => false];
        echo '<form method="post" class="card" id="campform">' . $a('camp_save') . '<input type="hidden" name="id" value="' . h($c['id']) . '"><h2>' . ($c['id'] === '' ? 'Nieuwe campagne' : 'Campagne bewerken') . '</h2>';
        echo '<div class="g3"><label>Platform<select name="platform">'; foreach ($PL as $k => [$l]) echo '<option value="' . $k . '"' . ($c['platform'] === $k ? ' selected' : '') . '>' . h($l) . '</option>'; echo '</select></label>';
        echo '<label>Code<input name="code" value="' . h($c['code']) . '" maxlength="12" placeholder="bijv. M0"></label><label>Naam<input name="name" value="' . h($c['name']) . '" maxlength="120" required></label></div>';
        echo '<div class="g3"><label>Start<input type="date" name="start" value="' . h($c['start']) . '"></label><label>Einde<input type="date" name="end" value="' . h($c['end']) . '"></label><label>Budget (totaal)<input name="budget" value="' . h(number_format((float)$c['budget'], 2, ',', '')) . '" inputmode="decimal"></label></div>';
        echo '<div class="g3"><label>Uitgegeven tot nu<input name="spent" value="' . h(number_format((float)$c['spent'], 2, ',', '')) . '" inputmode="decimal"></label><label>Meet bezoeken met<input name="match" value="' . h($c['match']) . '" maxlength="200" placeholder="bijv. m0, kerst"><small class="mut">Stukje van de campagnenaam in de link (utm_campaign). Meerdere met komma\'s.</small></label><label class="ck"><input type="checkbox" name="paused" value="1"' . (!empty($c['paused']) ? ' checked' : '') . '> Gepauzeerd</label></div>';
        echo '<label>Notitie<input name="note" value="' . h($c['note']) . '" maxlength="300"></label>';
        echo '<p><button class="b b-amb">Opslaan</button> <a class="b" href="?p=campagnes">Annuleren</a>' . ($c['id'] !== '' ? ' <button class="b" name="do" value="del" data-confirm="Campagne uit het overzicht verwijderen? In Google of Meta verandert er niets." formnovalidate>Verwijderen</button>' : '') . '</p></form>';
    }
    echo '<div class="card tips"><h2>Zo houd je het bij</h2><ul><li>Neem één of twee keer per week het bedrag over dat Google Ads en Meta Ads Manager bij <i>Kosten</i> of <i>Besteed bedrag</i> tonen. Meer is niet nodig: de budgetten zijn harde limieten.</li><li>Geef elke advertentielink een campagnenaam mee, bijvoorbeeld <code>?utm_source=facebook&amp;utm_campaign=m1-verkeer</code>. Dan zie je hier per campagne wat hij oplevert.</li><li>Bestellingen tellen mee als ze binnen 30 dagen na de klik betaald zijn, in dezelfde browser. Wie op de telefoon klikt en later op de computer bestelt, zie je dus niet: de echte opbrengst is meestal iets hoger.</li></ul></div>';
    afoot(); break;

case 'bezoekers':
    require_once dirname(__DIR__) . '/app/stats.php';
    ahead('Bezoekers'); $days = in_array((int)($_GET['d'] ?? 30), [1, 7, 30, 90, 365], true) ? (int)($_GET['d'] ?? 30) : 30; $S = stats_range($days);
    echo '<div class="hd"><h1>Bezoekers</h1><a class="b" href="?p=campagnes">Campagnes Google en Meta →</a></div><p class="mut">Geteld zonder cookies en zonder IP-adressen op te slaan. Zoekmachines, bots en jijzelf (ingelogd in beheer) tellen niet mee. Een bezoeker telt één keer per dag.</p>';
    echo '<p class="per">'; foreach ([1 => 'Vandaag', 7 => '7 dagen', 30 => '30 dagen', 90 => '90 dagen', 365 => 'Jaar'] as $k => $l) echo '<a class="b b-sm' . ($k === $days ? ' b-amb' : '') . '" href="?p=bezoekers&d=' . $k . '">' . $l . '</a> '; echo '</p>';
    echo '<div class="tiles"><div class="tile"><b>' . number_format($S['visitors'], 0, ',', '.') . '</b>bezoekers</div><div class="tile"><b>' . number_format($S['views'], 0, ',', '.') . '</b>paginaweergaven</div><div class="tile"><b>' . ($S['visitors'] ? number_format($S['views'] / $S['visitors'], 1, ',', '.') : '0') . '</b>pagina\'s per bezoeker</div></div>';
    if ($days > 1) {
        $mx = max(1, max(array_map(fn($x) => $x[0], $S['daily'])));
        echo '<section class="card"><h2>Bezoekers per dag</h2><div class="sbars">';
        foreach ($S['daily'] as $day => [$v, $pv]) echo '<div class="sbar" title="' . date('j-n', strtotime($day)) . ': ' . $v . ' bezoekers, ' . $pv . ' weergaven"><i style="height:' . round($v / $mx * 100) . '%"></i></div>';
        echo '</div><div class="sbar-x mut"><span>' . date('j-n', strtotime(array_key_first($S['daily']))) . '</span><span>vandaag</span></div></section>';
    }
    $tbl = function (string $title, array $rows, callable $label, int $n = 15, string $unit = 'weergaven') {
        $tot = array_sum($rows) ?: 1;
        echo '<section class="card"><h2>' . h($title) . '</h2>';
        if (!$rows) { echo '<p class="mut">Nog geen gegevens.</p></section>'; return; }
        echo '<table class="t"><tbody>';
        foreach (array_slice($rows, 0, $n, true) as $k => $c) echo '<tr><td>' . $label((string)$k) . '</td><td class="r nw">' . $c . '</td><td class="r mut nw">' . round($c / $tot * 100) . '%</td></tr>';
        echo '</tbody></table><p class="mut small">Aantal ' . $unit . '.</p></section>';
    };
    $PP = products();
    echo '<div class="g2">';
    $tbl('Populairste pagina\'s', $S['pages'], fn($k) => '<a href="' . h(shop_url()) . '/nl' . h($k === '/' ? '/' : $k) . '" target="_blank" rel="noopener">' . h($k) . '</a>');
    $tbl('Merken', $S['brands'], fn($k) => h(brands()[$k]['name'] ?? $k), 15, 'weergaven van merk- en productpagina\'s');
    $tbl('Populairste producten', $S['products'], fn($k) => isset($PP[$k]) ? '<a href="?p=product&id=' . h(rawurlencode($k)) . '">' . h(p_name($PP[$k])) . '</a>' : h($k));
    $tbl('Landen', $S['countries'], fn($k) => h(country_name($k)), 15, 'bezoekers');
    $tbl('Waar komen ze vandaan', $S['refs'], fn($k) => h($k === '(direct)' ? 'Direct of onbekend' : $k), 15, 'bezoekers');
    $tbl('Apparaat', $S['devices'], fn($k) => h(ucfirst($k)), 5, 'bezoekers');
    echo '<section class="card"><h2>Advertentiecampagnes</h2>';
    if (!$S['camps'] && !$S['camp_orders']) echo '<p class="mut">Nog geen gegevens.</p>';
    else {
        echo '<table class="t"><thead><tr><th>Campagne</th><th class="r">Bezoeken</th><th class="r">Bestellingen</th><th class="r">Omzet</th></tr></thead><tbody>';
        foreach (array_unique(array_merge(array_keys($S['camps']), array_keys($S['camp_orders']))) as $k)
            echo '<tr><td>' . h((string)$k) . '</td><td class="r nw">' . (int)($S['camps'][$k] ?? 0) . '</td><td class="r nw">' . (int)($S['camp_orders'][$k] ?? 0) . '</td><td class="r nw">€ ' . number_format((float)($S['camp_rev'][$k] ?? 0), 2, ',', '.') . '</td></tr>';
        echo '</tbody></table>';
    }
    echo '<p class="mut small">Bezoeken: aankomsten via een advertentielink. Bestellingen en omzet: betaalde bestellingen (incl. btw) binnen 30 dagen na die klik, in dezelfde browser.</p></section>';
    echo '</div><p class="mut small">Landen worden bepaald met de vrije IP-landentabel geo-whois-asn-country (CC0). Bij mobiel internet of een VPN kan het land soms afwijken.</p>';
    afoot(); break;

case 'merken':
    require_once dirname(__DIR__) . '/app/brand_reviews.php';
    ahead('Merken'); $B = brands(); $cnt = [];
    foreach ($P as $x) $cnt[$x['brand']] = ($cnt[$x['brand']] ?? 0) + 1;
    echo '<h1>Merken</h1><p class="mut">Een nieuw logo staat direct overal op de site: productpagina\'s, de rollende merkband en de merkinformatie. Zonder logo toont de site de merknaam als tekst. Liefst een liggend logo als png of webp met transparante achtergrond.</p>';
    foreach ($B as $k => $b) {
        $lf = $b['logo'] ?? '';
        echo '<form method="post" enctype="multipart/form-data" class="card brand" id="m-' . h(rawurlencode($k)) . '">' . $a('brand') . '<input type="hidden" name="key" value="' . h($k) . '">';
        echo '<div class="brand-h"><div class="logo-prev">' . ($lf ? '<img src="/media/' . h($lf) . '?v=' . @filemtime(media_dir() . '/' . $lf) . '" alt="">' : '<span>' . h($b['name'] ?? $k) . '</span>') . '</div><div><h2>' . h($b['name'] ?? $k) . '</h2><p class="mut">' . (int)($cnt[$k] ?? 0) . ' producten' . (!empty($b['logo_license']) ? ' · logo: ' . h($b['logo_license']) : '') . '</p></div></div>';
        echo '<div class="g3"><label>Naam op de site<input name="name" value="' . h($b['name'] ?? $k) . '"></label><label>Website fabrikant<input name="web" value="' . h($b['web'] ?? '') . '"></label><label>Fabrieksgarantie (tekst)<input name="warranty" value="' . h($b['warranty'] ?? '') . '"></label><label>Support (telefoon, mail of link)<input name="support" value="' . h($b['support'] ?? '') . '"></label>';
        $rv = brand_review_raw($k);
        echo '<fieldset class="rvf"><legend>Merkreviews (bijv. Trustpilot)</legend><input type="hidden" name="rv_form" value="1"><div class="g3">'
            . '<label>Score (uit 5)<input name="rv_score" inputmode="decimal" value="' . h($rv['score'] === null ? '' : str_replace('.', ',', (string)$rv['score'])) . '"></label>'
            . '<label>Aantal reviews<input name="rv_count" inputmode="numeric" value="' . h((string)($rv['count'] ?: '')) . '"></label>'
            . '<label>Gecontroleerd op<input type="date" name="rv_date" value="' . h($rv['date']) . '"></label></div><div class="g3">'
            . '<label>Link naar de reviewpagina<input name="rv_url" value="' . h($rv['url']) . '" placeholder="https://nl.trustpilot.com/review/..."></label>'
            . '<label>Bron zoals op de site<input name="rv_label" value="' . h($rv['label']) . '"></label>'
            . '<label class="ck"><input type="checkbox" name="rv_show" value="1"' . (!empty($rv['show']) ? ' checked' : '') . '> Tonen op merk- en productpagina\'s</label></div>'
            . '<p class="mut small">Neem de score en het aantal over van de reviewpagina en zet de datum op vandaag. Op de site staat altijd dat dit reviews over het merk zijn en niet over Wattpack.</p></fieldset>';
        echo '<label>Logo vervangen<input type="file" name="logo" accept="image/png,image/webp,image/jpeg"></label><label>Bron/toestemming logo<input name="logo_license" placeholder="bijv. perskit fabrikant"></label></div>';
        echo '<label>Merkverhaal op de merkpagina (NL) <small><a href="' . h(shop_url()) . '/nl/merk/' . h(brand_slug($k)) . '" target="_blank" rel="noopener">bekijk ↗</a></small><textarea name="story_nl" rows="6">' . h($b['story_nl'] ?? '') . '</textarea></label><label>Merkverhaal (EN)<textarea name="story_en" rows="4">' . h($b['story_en'] ?? '') . '</textarea></label>';
        echo '<label>Over het merk (NL)<textarea name="about_nl" rows="2">' . h($b['about_nl'] ?? '') . '</textarea></label><label>Over het merk (EN)<textarea name="about_en" rows="2">' . h($b['about_en'] ?? '') . '</textarea></label>';
        echo '<div class="row">' . ($lf ? '<label class="ck"><input type="checkbox" name="logo_del" value="1"> Logo verwijderen</label>' : '') . '<button class="b b-amb">Opslaan</button></div></form>';
    }
    echo '<form method="post" class="card">' . $a('brand') . '<input type="hidden" name="key" value=""><h2>Merk toevoegen</h2><div class="g3"><label>Merknaam (precies zoals bij de producten)<input name="name" required></label></div><button class="b">Toevoegen</button></form>';
    break;
case 'instellingen':
    ahead('Instellingen'); $s = settings(); $mask = fn($k) => $k ? substr($k, 0, 5) . '…' . substr($k, -4) : 'niet ingevuld';
    echo '<h1>Instellingen</h1><form method="post">' . $a('settings');
    echo '<section class="card"><h2>Bedrijf (verplicht in de winkel)</h2><div class="g3">';
    foreach (['company' => 'Bedrijfsnaam', 'owner' => 'Naam eigenaar', 'kvk' => 'KvK-nummer', 'btw_nr' => 'Btw-nummer (btw-id)', 'address' => 'Vestigingsadres (straat + nr)', 'postcode_city' => 'Postcode en plaats', 'phone' => 'Telefoon (optioneel)', 'whatsapp' => 'WhatsApp-nummer (leeg = je 06-telefoonnummer)', 'hours' => 'Bereikbaar (bijv. ma t/m vr 9:00 tot 18:00)', 'email' => 'E-mail klantcontact', 'iban' => 'IBAN (optioneel, niet getoond)'] as $k => $l) echo '<label>' . $l . '<input name="' . $k . '" value="' . h($s[$k]) . '"></label>';
    echo '</div><p class="mut">Een webwinkel moet een bezoek- of vestigingsadres tonen (geen postbus). Zonder KvK en adres neemt de winkel geen echte bestellingen aan.</p></section>';
    echo '<section class="card"><h2>Btw</h2><div class="checks"><label><input type="radio" name="vat_mode" value="btw"' . ($s['vat_mode'] === 'btw' ? ' checked' : '') . '> 21% btw rekenen (prijzen in de winkel incl. btw)</label><label><input type="radio" name="vat_mode" value="kor"' . ($s['vat_mode'] === 'kor' ? ' checked' : '') . '> Kleineondernemersregeling: geen btw rekenen</label></div><p class="mut">Vraag bij twijfel je boekhouder. Thuisbatterijen vallen niet onder het 0%-tarief van zonnepanelen.</p></section>';
    echo '<section class="card"><h2>Bezorging en retour</h2><div class="g3"><label>Bezorgkosten klant (€, 0 = gratis)<input name="ship_fee" value="' . h((string)$s['ship_fee']) . '"></label><label>Gratis vanaf (€, 0 = n.v.t.)<input name="free_from" value="' . h((string)$s['free_from']) . '"></label><label>Tweede bezorging maximaal (€)<input name="redelivery_max" value="' . h((string)$s['redelivery_max']) . '"></label><label>Geschatte retourkosten batterij (€)<input name="return_cost" value="' . h((string)$s['return_cost']) . '"></label><label>Levertijd (tekst)<input name="delivery_days" value="' . h($s['delivery_days']) . '"></label><label class="ck"><input type="checkbox" name="pickup" value="1"' . (!empty($s['pickup']) ? ' checked' : '') . '> Afhalen aanbieden (op afspraak, vooraf online betalen)</label></div></section>';
    echo '<section class="card"><h2>Mollie</h2><div class="g3"><label>Testsleutel <small>' . h($mask($s['mollie_test_key'])) . '</small><input name="mollie_test_key" autocomplete="off" placeholder="test_… (leeg laten = niet wijzigen)"></label><label>Livesleutel <small>' . h($mask($s['mollie_live_key'])) . '</small><input name="mollie_live_key" autocomplete="off" placeholder="live_… (leeg laten = niet wijzigen)"></label><label>Modus<select name="mode"><option value="test"' . ($s['mode'] === 'test' ? ' selected' : '') . '>Test</option><option value="live"' . ($s['mode'] === 'live' ? ' selected' : '') . '>Live</option></select></label></div><p class="mut">De sleutels staan alleen op de server, buiten de website-map, en komen nooit in de pagina\'s. Je vindt ze in je Mollie-dashboard onder Ontwikkelaars → API-sleutels. Webhook: ' . h(shop_url()) . '/mollie-webhook (wordt automatisch meegestuurd).</p></section>';
    echo '<section class="card"><h2>Mail via je mailbox (minder kans op spam)</h2><div class="g3"><label>Wachtwoord van de mailbox ' . h($s['mail_from']) . ' <small>' . ($s['smtp_pass'] ? 'ingesteld' : 'niet ingevuld') . '</small><input type="password" name="smtp_pass" autocomplete="new-password" placeholder="leeg laten = niet wijzigen"></label>' . ($s['smtp_pass'] ? '<label class="ck"><input type="checkbox" name="smtp_clear" value="1"> Wachtwoord wissen</label>' : '') . '</div><p class="mut">Met dit wachtwoord verstuurt de site bevestigingen en facturen via smtp.hostinger.com, net als je eigen mailprogramma. Mail krijgt dan de handtekening van wattpack.nl en komt veel minder vaak in de spam. Het wachtwoord staat alleen op de server, buiten de website.</p></section>';
    echo '<section class="card"><h2>E-mail en vindbaarheid</h2><div class="g3"><label>Afzender mails<input name="mail_from" value="' . h($s['mail_from']) . '"></label><label>Meldingen nieuwe bestellingen naar<input name="admin_email" value="' . h($s['admin_email']) . '"></label><label>Instagram (URL)<input name="instagram" value="' . h($s['instagram']) . '"></label><label>Facebook (URL)<input name="facebook" value="' . h($s['facebook']) . '"></label><label class="ck"><input type="checkbox" name="noindex" value="1"' . ($s['noindex'] ? ' checked' : '') . '> Verbergen voor Google (zolang je test)</label></div></section>';
    require_once dirname(__DIR__) . '/app/feed.php'; [$fIn, $fOut] = feed_items(); $fEan = count(array_filter($fIn, fn($q) => !empty($q['ean'])));
    echo '<section class="card"><h2>Productfeed (Google Shopping, Beslist.nl)</h2><p>Feed-adres (Nederlands): <code>' . h(shop_url()) . '/feed/google.xml</code><br>Engels: <code>' . h(shop_url()) . '/feed/google-en.xml</code></p><p class="mut">' . count($fIn) . ' producten in de feed, ' . $fEan . ' met EAN-code. ' . (count($fOut) ? count($fOut) . ' te koop zonder eigen foto en daarom niet in de feed: ' . h(implode(', ', array_map('p_name', array_slice($fOut, 0, 12)))) . (count($fOut) > 12 ? ' en meer' : '') . '. ' : '') . 'Een EAN-code (bij het product onder Gegevens) helpt Google je product te herkennen en vaker te tonen. De feed werkt zichzelf bij: prijzen, acties en voorraad komen er meteen in.</p></section>';
    echo '<section class="card"><h2>WebwinkelKeur</h2><label class="ck"><input type="checkbox" name="wwk_on" value="1"' . (!empty($s['wwk_on']) ? ' checked' : '') . '> Ik ben lid: toon de verwijzingen naar WebwinkelKeur (geschillen in voorwaarden en klachtenpagina, reviewtekst op Over ons, reviews in privacy) en stuur reviewuitnodigingen</label>'
        . '<div class="g3"><label>Webwinkel-ID<input name="wwk_id" value="' . h((string)$s['wwk_id']) . '" inputmode="numeric" placeholder="1227037"></label><label>API key <small>' . h($mask($s['wwk_key'])) . '</small><input name="wwk_key" autocomplete="off" placeholder="leeg laten = niet wijzigen"></label><label>Uitnodiging sturen na (dagen na betaling)<input name="wwk_delay" type="number" min="0" max="60" value="' . (int)$s['wwk_delay'] . '"></label></div>'
        . (wwk_ready() ? (($d = wwk_summary(true)) ? '<p class="ok">Verbonden met WebwinkelKeur: ' . (int)($d['own_amount'] ?? 0) . ' reviews, gemiddeld ' . number_format((float)($d['own_rating_average'] ?? 0), 1, ',', '') . '. De score verschijnt in de footer zodra er een review is.</p>' : '<p class="err">Geen verbinding met WebwinkelKeur. Controleer het ID en de API key.</p>') : '')
        . ($s['pass_hash'] !== '' ? '<p>Keuringslink voor WebwinkelKeur (minstens 14 dagen geldig; daarmee kunnen zij met testbetalingen tot en met betalen doorklikken):<br><input readonly onclick="this.select()" value="' . h(shop_url() . '/nl/?testmodus=' . keur_link_token()) . '" style="width:100%"></p>' : '') . '</section>';
    echo '<section class="card"><h2>Reviews (alleen echte)</h2><p class="mut">Vul dit pas in als je een account hebt bij een onafhankelijk reviewplatform (bijv. WebwinkelKeur, Kiyoh of Trustpilot) en daar echte beoordelingen staan. Neem de score en het aantal precies over. Zolang dit leeg is, toont de site niets.</p><div class="g3"><label>Platform<input name="review_name" value="' . h($s['review_name']) . '" placeholder="WebwinkelKeur"></label><label>Link naar je reviewpagina<input name="review_url" value="' . h($s['review_url']) . '" placeholder="https://…"></label><label>Score (zoals op het platform)<input name="review_score" value="' . h($s['review_score']) . '" placeholder="9,4/10"></label><label>Aantal reviews<input name="review_count" value="' . h($s['review_count']) . '"></label></div></section>';
    echo '<div class="sticky"><button class="b b-amb">Instellingen opslaan</button></div></form>';
    echo '<form method="post" class="card">' . $a('mail_test') . '<h2>Testmail sturen</h2><p class="mut">Stuurt een testmail naar ' . h($s['admin_email'] ?: $s['email']) . '. Kijk of hij in je inbox komt en niet in de spam.</p><button class="b">Testmail sturen</button></form>';
    echo '<div class="g2"><form method="post" class="card">' . $a('mollie_test') . '<h2>Mollie testen</h2><p class="mut">Haalt de betaalmethoden op die in je account aanstaan.</p><button class="b">Test verbinding</button>' . ($s['mollie_methods'] ? '<p>' . h(implode(', ', array_column($s['mollie_methods'], 'name'))) . '</p>' : '') . '</form>';
    echo '<form method="post" class="card">' . $a('password') . '<h2>Wachtwoord wijzigen</h2><label>Huidig<input type="password" name="old" autocomplete="current-password" required></label><label>Nieuw (min. 12 tekens)<input type="password" name="new" autocomplete="new-password" required minlength="12"></label><button class="b">Wijzigen</button></form></div>';
    afoot(); break;

default: go('');
}
