<?php
/* wattpack webshop – gedeelde functies voor winkel en beheer.
   Gegevens staan buiten public_html in ../wattpack-data (zelfde aanpak als BATTNEXUS).
   Geheimen (Mollie-sleutels, wachtwoord-hash) staan alleen daar, nooit in code of JavaScript. */
declare(strict_types=1);
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'lib.php') { http_response_code(404); exit; }
ini_set('display_errors', '0');
date_default_timezone_set('Europe/Amsterdam');
mb_internal_encoding('UTF-8');

const WP_VERSION = '1.0.0';
const WP_TYPES = ['stekker', 'thuis', 'uitbreiding', 'omvormer', 'accessoire'];
const WP_FUNCS = ['meter', 'montage', 'kabel', 'noodstroom', 'communicatie', 'overig'];

/* ---------- opslag ---------- */
function wp_dir(): string {
    static $d = null; if ($d) return $d;
    $pub = dirname(__DIR__);                       // public_html
    foreach ([dirname($pub) . '/wattpack-data', __DIR__ . '/data'] as $c) {
        if (!is_dir($c)) @mkdir($c, 0700, true);
        if (is_dir($c) && is_writable($c)) {
            foreach (['orders', 'media-src', 'log'] as $sub) if (!is_dir("$c/$sub")) @mkdir("$c/$sub", 0700, true);
            if (!is_file("$c/.htaccess")) @file_put_contents("$c/.htaccess", "Require all denied\nDeny from all\n");
            if (!is_file("$c/products.json")) @copy(__DIR__ . '/seed/products.json', "$c/products.json");
            if (!is_file("$c/suppliers.json")) @copy(__DIR__ . '/seed/suppliers.json', "$c/suppliers.json");
            return $d = $c;
        }
    }
    http_response_code(500); exit('Gegevensmap niet schrijfbaar.');
}
function wp_read(string $name, $def = []) { $f = wp_dir() . '/' . $name; if (!is_file($f)) return $def; $j = json_decode((string)file_get_contents($f), true); return is_array($j) ? $j : $def; }
function wp_write(string $name, array $d): void {
    $f = wp_dir() . '/' . $name; $t = $f . '.tmp' . bin2hex(random_bytes(3));
    file_put_contents($t, json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX); rename($t, $f);
}
function wp_log(string $msg): void { @file_put_contents(wp_dir() . '/log/' . date('Y-m') . '.log', date('c') . ' ' . $msg . "\n", FILE_APPEND | LOCK_EX); }
/* Foto's staan buiten public_html, zodat een nieuwe versie van de site ze niet overschrijft. */
function media_dir(): string { $d = wp_dir() . '/media'; if (!is_dir($d)) @mkdir($d, 0700, true); return $d; }

/* ---------- instellingen ---------- */
function settings(): array {
    static $s = null; if ($s !== null) return $s;
    return $s = wp_read('settings.json') + [
        'company' => 'WattNexus', 'brand' => 'wattpack', 'owner' => 'Mark Fransdonk', 'kvk' => '42025977', 'btw_nr' => '',
        'address' => '', 'postcode_city' => '', 'phone' => '', 'email' => 'info@wattnexus.nl', 'iban' => '',
        'vat_mode' => 'btw',            // btw = 21% rekenen en tonen; kor = kleineondernemersregeling, geen btw
        'vat_rate' => 21, 'admin_show' => 'incl',
        'ship_fee' => 0, 'free_from' => 0, 'return_cost' => 95, 'delivery_days' => '5 tot 10 werkdagen',
        'mode' => 'test', 'mollie_test_key' => '', 'mollie_live_key' => '', 'mollie_methods' => [], 'mollie_methods_at' => 0,
        'mail_from' => 'info@wattnexus.nl', 'admin_email' => 'info@wattnexus.nl',
        'base_url' => '', 'pass_hash' => '', 'setup_token' => '', 'setup_until' => 0, 'devices' => [],
        'instagram' => '', 'facebook' => '', 'noindex' => true,
    ];
}
function settings_save(array $s): void { wp_write('settings.json', $s); }
function vat_on(): bool { return settings()['vat_mode'] !== 'kor'; }
function vat_rate(): float { return vat_on() ? (float)settings()['vat_rate'] : 0.0; }
function ex_vat(float $incl): float { return vat_on() ? $incl / (1 + vat_rate() / 100) : $incl; }
function legal_ready(): bool { $s = settings(); return $s['kvk'] !== '' && $s['address'] !== '' && $s['postcode_city'] !== ''; }
function live(): bool { return settings()['mode'] === 'live' && legal_ready() && settings()['mollie_live_key'] !== ''; }
function base_url(): string {
    $b = settings()['base_url']; if ($b) return rtrim($b, '/');
    $host = $_SERVER['HTTP_HOST'] ?? 'wattpack.eu'; return 'https://' . preg_replace('/[^a-z0-9.\-:]/i', '', $host);
}
function shop_url(): string { return 'https://wattpack.eu'; }

/* ---------- producten ---------- */
function products(bool $fresh = false): array {
    static $p = null; if ($p !== null && !$fresh) return $p;
    $list = wp_read('products.json'); $p = [];
    foreach ($list as $x) $p[$x['id']] = $x;
    return $p;
}
function product(string $id): ?array { return products()[$id] ?? null; }
function products_save(array $map): void { wp_write('products.json', array_values($map)); products(true); }
function suppliers(): array { return wp_read('suppliers.json'); }
function supplier_name(string $k): string { return suppliers()[$k]['name'] ?? ucfirst($k); }

/* Prijs incl. btw zoals de klant betaalt (rekening houdend met lopende actie). */
function base_price(array $p): ?float { return isset($p['price']) && $p['price'] !== null && $p['price'] !== '' ? (float)$p['price'] : null; }
function price_now(array $p): ?float {
    $b = base_price($p); if ($b === null) return null;
    $a = action_for($p['id']);
    if ($a) {
        if ($a['type'] === 'price' && (float)$a['value'] > 0) return round((float)$a['value'], 2);
        if ($a['type'] === 'percent' && (float)$a['value'] > 0) return round($b * (1 - (float)$a['value'] / 100), 2);
    }
    return $b;
}
/* Omnibus: laagste prijs van de 30 dagen vóór de actie. */
function price_ref(array $p): ?float {
    $a = action_for($p['id']); if (!$a) return null;
    $start = strtotime($a['start'] ?: 'today'); $from = $start - 30 * 86400;
    $low = null; $log = $p['price_log'] ?? [];
    $cur = null;
    foreach ($log as $e) { $t = strtotime($e['d']); if ($t <= $from) $cur = (float)$e['p']; }
    if ($cur !== null) $low = $cur;
    foreach ($log as $e) { $t = strtotime($e['d']); if ($t > $from && $t < $start) $low = $low === null ? (float)$e['p'] : min($low, (float)$e['p']); }
    if ($low === null) $low = base_price($p);
    $now = price_now($p);
    return ($low !== null && $now !== null && $low > $now + 0.009) ? $low : null;
}
function sellable(array $p): bool { return !empty($p['visible']) && price_now($p) !== null; }
function best_offer(array $p): ?array {
    $best = null;
    foreach ($p['offers'] ?? [] as $o) {
        if (!empty($p['supplier_pref']) && $o['supplier'] === $p['supplier_pref']) return $o;
        if ($best === null || ($o['buy_ex'] !== null && ($best['buy_ex'] === null || $o['buy_ex'] < $best['buy_ex']))) $best = $o;
    }
    return $best;
}
function margin(array $p): ?array {
    $o = best_offer($p); $pr = base_price($p);
    if (!$o || $o['buy_ex'] === null || $o['buy_ex'] === '' || $pr === null) return null;
    $sale_ex = ex_vat($pr); $buy = (float)$o['buy_ex'];
    $m = $sale_ex - $buy;
    return ['sale_ex' => $sale_ex, 'buy' => $buy, 'eur' => $m, 'pct' => $sale_ex > 0 ? $m / $sale_ex * 100 : 0, 'supplier' => $o['supplier']];
}
function comp_low(array $p): ?array { $low = null; foreach ($p['comp'] ?? [] as $c) if ($c['price'] !== null && ($low === null || $c['price'] < $low['price'])) $low = $c; return $low; }
function p_name(array $p): string { return $p['brand'] . ' ' . $p['name']; }
function p_intro(array $p): string { return (lang() === 'en' && !empty($p['intro_en'])) ? $p['intro_en'] : ($p['intro_nl'] ?? ''); }
function p_cover(array $p): ?string { $im = $p['images'] ?? []; if (!$im) return null; $i = (int)($p['cover'] ?? 0); return $im[$i]['file'] ?? $im[0]['file'] ?? null; }

/* ---------- acties ---------- */
function actions(): array { return wp_read('actions.json'); }
function actions_save(array $a): void { wp_write('actions.json', array_values($a)); }
function action_active(array $a): bool {
    if (empty($a['active'])) return false; $t = time();
    if (!empty($a['start']) && strtotime($a['start']) > $t) return false;
    if (!empty($a['end']) && strtotime($a['end'] . ' 23:59:59') < $t) return false;
    return true;
}
function action_for(string $pid): ?array {
    static $map = null;
    if ($map === null) { $map = []; foreach (actions() as $a) if (action_active($a)) foreach ($a['products'] ?? [] as $id) $map[$id] = $map[$id] ?? $a; }
    return $map[$pid] ?? null;
}

/* ---------- taal ---------- */
function lang(): string { return $GLOBALS['WP_LANG'] ?? 'nl'; }
function t(string $k, ...$a): string {
    static $T = null; if ($T === null) { $T = require __DIR__ . '/i18n.php'; $M = require __DIR__ . '/i18n_more.php'; foreach ($M as $l => $a) $T[$l] = $a + $T[$l]; }
    $s = $T[lang()][$k] ?? $T['nl'][$k] ?? $k;
    return $a ? vsprintf($s, $a) : $s;
}
function u(string $path = ''): string { return '/' . lang() . '/' . ltrim($path, '/'); }
function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function eur($x, bool $cents = true): string {
    if ($x === null) return '–';
    $x = (float)$x; $dec = ($cents && abs($x - round($x)) > 0.004) ? 2 : 0;
    return lang() === 'en' ? '€' . number_format($x, $dec, '.', ',') : '€ ' . number_format($x, $dec, ',', '.') . ($dec ? '' : ',-');
}
function num($x, int $d = 1): string { if ($x === null || $x === '') return '–'; $x = (float)$x; $d = abs($x - round($x)) < 0.005 ? 0 : $d; return lang() === 'en' ? number_format($x, $d, '.', ',') : number_format($x, $d, ',', '.'); }
function type_label(string $t): string { return t('type_' . $t); }

/* ---------- sessie, CSRF, rem ---------- */
function sess(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_name('wp_sess');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => !empty($_SERVER['HTTPS']) || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https', 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
function csrf(): string { sess(); if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16)); return $_SESSION['csrf']; }
function csrf_ok(): bool { sess(); $t = $_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF'] ?? ''; return is_string($t) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $t); }
function ip(): string { return (string)($_SERVER['REMOTE_ADDR'] ?? '0'); }
function rate(string $key, int $n, int $sec): bool {
    $f = wp_dir() . '/rate.json'; $fp = fopen($f, 'c+'); flock($fp, LOCK_EX);
    $d = json_decode((string)stream_get_contents($fp), true) ?: []; $now = time();
    foreach ($d as $k => $v) { $d[$k] = array_values(array_filter($v, fn($t) => $t > $now - 86400)); if (!$d[$k]) unset($d[$k]); }
    $hits = array_filter($d[$key] ?? [], fn($t) => $t > $now - $sec); $ok = count($hits) < $n;
    if ($ok) $d[$key][] = $now;
    ftruncate($fp, 0); rewind($fp); fwrite($fp, json_encode($d)); flock($fp, LOCK_UN); fclose($fp);
    return $ok;
}

/* ---------- winkelmand ---------- */
function cart(): array { sess(); return $_SESSION['cart'] ?? []; }
function cart_set(string $id, int $qty): void { sess(); $c = $_SESSION['cart'] ?? []; if ($qty <= 0) unset($c[$id]); else $c[$id] = min(20, $qty); $_SESSION['cart'] = $c; }
function cart_lines(): array {
    $lines = []; $tot = 0.0;
    foreach (cart() as $id => $q) {
        $p = product((string)$id); if (!$p || !sellable($p)) continue;
        $pr = price_now($p); $lines[] = ['p' => $p, 'qty' => $q, 'price' => $pr, 'sum' => $pr * $q]; $tot += $pr * $q;
    }
    $s = settings(); $ship = (float)$s['ship_fee'];
    if ($s['free_from'] > 0 && $tot >= (float)$s['free_from']) $ship = 0.0;
    if (!$lines) $ship = 0.0;
    $total = $tot + $ship;
    return ['lines' => $lines, 'sub' => $tot, 'ship' => $ship, 'total' => $total, 'vat' => vat_on() ? $total - $total / (1 + vat_rate() / 100) : 0.0];
}
function cart_count(): int { return array_sum(cart()); }

/* ---------- bestellingen ---------- */
function order_code(): string { return 'WP-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 5)); }
function order_ok(string $c): bool { return (bool)preg_match('/^WP-\d{6}-[A-Z0-9]{5}$/', $c); }
function order_file(string $c): string { return wp_dir() . '/orders/' . $c . '.json'; }
function order(string $c): ?array { if (!order_ok($c)) return null; $f = order_file($c); return is_file($f) ? wp_read('orders/' . $c . '.json', null) : null; }
function order_save(array $o): void { $o['updated'] = date('c'); wp_write('orders/' . $o['code'] . '.json', $o); }
function orders(): array { $out = []; foreach (glob(wp_dir() . '/orders/WP-*.json') ?: [] as $f) { $o = json_decode((string)file_get_contents($f), true); if ($o) $out[] = $o; } usort($out, fn($a, $b) => strcmp($b['created'], $a['created'])); return $out; }

/* Leveranciersinstructies: per leverancier welke artikelen, wat de verzendkosten zijn (excl. btw) en wat er bij de bestelling nodig is. */
function supplier_plan(array $o): array {
    $S = suppliers(); $plan = [];
    foreach ($o['items'] as $it) {
        $p = product($it['id']); $sup = $it['supplier'] ?: 'apex';
        $plan[$sup]['items'][] = $it + ['weight_kg' => $p['weight_kg'] ?? null, 'type' => $p['type'] ?? '', 'sd' => $it['smart_delivery'] ?? false];
    }
    foreach ($plan as $sup => &$pl) {
        $cfg = $S[$sup] ?? [];
        if ($sup === 'natec') {
            $bat = 0; $heavy = false; $inv = 0;
            foreach ($pl['items'] as $it) {
                if (in_array($it['type'], ['stekker', 'thuis', 'uitbreiding'], true)) { $bat += $it['qty']; if (($it['weight_kg'] ?? 0) > 65) $heavy = true; }
                if ($it['type'] === 'omvormer') $inv += $it['qty'];
            }
            $cost = 0.0;
            if ($bat > 0) $cost = $heavy ? $cfg['ship_heavy_ex'] + max(0, $bat - 1) * $cfg['ship_heavy_extra_ex'] : $cfg['ship_ex'] + max(0, $bat - 1) * $cfg['ship_extra_ex'];
            if ($inv > 0) $cost += $cfg['ship_inverter_ex'] ?? 10;
            $pl['ship_ex'] = $cost; $pl['method'] = 'Natec Smart Delivery (drempellevering)';
            $pl['all_sd'] = !array_filter($pl['items'], fn($i) => empty($i['sd']));
        } else {
            $pl['ship_ex'] = (float)($cfg['ship_ex'] ?? 80); $pl['method'] = 'Apex dropship naar eindklant';
        }
        $pl['buy_ex'] = array_sum(array_map(fn($i) => ((float)($i['buy_ex'] ?? 0)) * $i['qty'], $pl['items']));
    }
    return $plan;
}

/* ---------- Mollie ---------- */
function mollie_key(): string { $s = settings(); return live() ? $s['mollie_live_key'] : $s['mollie_test_key']; }
function mollie(string $method, string $path, ?array $body = null, ?string $key = null): array {
    $key = $key ?? mollie_key();
    if (!$key) return ['_err' => 'Geen Mollie-sleutel ingesteld', '_status' => 0];
    $ch = curl_init('https://api.mollie.com/v2' . $path);
    $h = ['Authorization: Bearer ' . $key, 'Accept: application/json'];
    if ($body !== null) { $h[] = 'Content-Type: application/json'; curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body)); }
    curl_setopt_array($ch, [CURLOPT_CUSTOMREQUEST => $method, CURLOPT_HTTPHEADER => $h, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20]);
    $r = curl_exec($ch); $st = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); $e = curl_error($ch); curl_close($ch);
    $j = json_decode((string)$r, true) ?: [];
    if ($st < 200 || $st >= 300) { $j['_err'] = $j['detail'] ?? ($e ?: 'HTTP ' . $st); $j['_status'] = $st; }
    return $j;
}
/* Betaalmethoden die in het Mollie-account aan staan (1 uur in cache). */
function mollie_methods(bool $refresh = false): array {
    $s = settings();
    if (!$refresh && $s['mollie_methods'] && time() - (int)$s['mollie_methods_at'] < 3600) return $s['mollie_methods'];
    $r = mollie('GET', '/methods?locale=' . (lang() === 'en' ? 'en_US' : 'nl_NL') . '&amount[value]=100.00&amount[currency]=EUR');
    if (!empty($r['_err'])) return $s['mollie_methods'] ?: [];
    $m = [];
    foreach ($r['_embedded']['methods'] ?? [] as $x) $m[] = ['id' => $x['id'], 'name' => $x['description'], 'img' => $x['image']['svg'] ?? ''];
    $all = wp_read('settings.json'); $all['mollie_methods'] = $m; $all['mollie_methods_at'] = time(); settings_save($all);
    return $m;
}
function sync_payment(array &$o): void {
    if (empty($o['payment_id'])) return;
    $p = mollie('GET', '/payments/' . rawurlencode($o['payment_id']), null, $o['mollie_key_mode'] === 'live' ? settings()['mollie_live_key'] : settings()['mollie_test_key']);
    if (!empty($p['_err'])) return;
    $old = $o['pay_status'] ?? '';
    $o['pay_status'] = $p['status'] ?? $old; $o['pay_method'] = $p['method'] ?? '';
    if ($o['pay_status'] === 'paid' && $old !== 'paid') {
        $o['paid_at'] = date('c'); $o['status'] = 'betaald';
        mail_order_confirm($o); mail_admin_new($o);
    } elseif (in_array($o['pay_status'], ['canceled', 'expired', 'failed'], true) && $o['status'] === 'open') {
        $o['status'] = 'niet_betaald';
    }
}

/* ---------- mail ---------- */
function send_mail(string $to, string $subject, string $text): bool {
    $s = settings(); $from = $s['mail_from'] ?: 'info@wattnexus.nl';
    $headers = "From: wattpack <{$from}>\r\nReply-To: {$s['email']}\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n";
    $ok = @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $text, $headers, '-f' . $from);
    wp_log("mail to $to: $subject " . ($ok ? 'ok' : 'FAILED')); return $ok;
}
function order_text(array $o): string {
    $L = [];
    foreach ($o['items'] as $i) $L[] = sprintf("%d × %s  %s", $i['qty'], $i['name'], eur($i['price'] * $i['qty']));
    $L[] = ''; $L[] = 'Bezorging: ' . eur($o['ship']); $L[] = 'Totaal: ' . eur($o['total']) . (vat_on() ? ' (incl. ' . eur($o['vat']) . ' btw)' : '');
    $c = $o['customer'];
    $L[] = ''; $L[] = 'Afleveradres:'; $L[] = $c['name']; $L[] = $c['street']; $L[] = $c['postcode'] . ' ' . $c['city'];
    return implode("\n", $L);
}
function mail_order_confirm(array $o): void {
    $s = settings(); $en = ($o['lang'] ?? 'nl') === 'en';
    $txt = ($en ? "Thank you for your order {$o['code']}.\n\nWe have received your payment. We order your battery from our wholesaler right away; it is delivered over the threshold (inside your front door) within {$s['delivery_days']}. The carrier will contact you about the delivery moment.\n\n"
                : "Bedankt voor je bestelling {$o['code']}.\n\nWe hebben je betaling ontvangen. We bestellen je batterij direct bij onze groothandel; hij wordt binnen {$s['delivery_days']} over de drempel bij je afgeleverd. De vervoerder neemt contact met je op over het moment van bezorgen.\n\n")
        . order_text($o) . "\n\n"
        . ($en ? "You may withdraw from this purchase within 14 days after receipt. See " . shop_url() . "/en/herroeping\n" : "Je mag binnen 14 dagen na ontvangst zonder reden afzien van de koop. Zie " . shop_url() . "/nl/herroeping\n")
        . "\n{$s['brand']} · {$s['company']} · KvK {$s['kvk']}\n{$s['email']}";
    send_mail($o['customer']['email'], ($en ? 'Order confirmation ' : 'Bevestiging bestelling ') . $o['code'], $txt);
}
function mail_admin_new(array $o): void {
    send_mail(settings()['admin_email'], 'Nieuwe betaalde bestelling ' . $o['code'] . ' (' . eur($o['total']) . ')',
        "Er is een nieuwe betaalde bestelling binnen. Open het beheer om de inkoop bij de leverancier te doen.\n\n" . order_text($o));
}

/* ---------- productbeeld als er (nog) geen vrijgegeven foto is ---------- */
function product_art(array $p, int $w = 400): string {
    $cap = (float)($p['cap_kwh'] ?? 0); $fill = $cap > 0 ? min(1, $cap / 10) : 0.15;
    $type = $p['type']; $brand = h($p['brand']);
    $label = $cap > 0 ? num($cap, 2) . ' kWh' : h(type_label($type));
    $id = 'g' . substr(md5($p['id']), 0, 6);
    if ($type === 'accessoire' || $type === 'omvormer') {
        $icon = match ($p['func'] ?? '') {
            'meter' => '<circle cx="200" cy="150" r="58" fill="none" stroke="#F4F6F7" stroke-width="8"/><path d="M200 150 L236 118" stroke="#FFB800" stroke-width="10" stroke-linecap="round"/><circle cx="200" cy="150" r="9" fill="#FFB800"/>',
            'kabel' => '<path d="M110 190 C150 90 250 210 290 110" fill="none" stroke="#F4F6F7" stroke-width="10" stroke-linecap="round"/><rect x="280" y="92" width="34" height="26" rx="5" fill="#FFB800"/>',
            'montage' => '<rect x="120" y="190" width="160" height="16" rx="4" fill="#F4F6F7"/><rect x="150" y="96" width="100" height="94" rx="10" fill="none" stroke="#F4F6F7" stroke-width="7"/>',
            'noodstroom' => '<path d="M212 78 L168 160 H204 L188 222 L240 134 H204 Z" fill="#FFB800"/>',
            'communicatie' => '<path d="M150 150 a50 50 0 0 1 100 0 M126 150 a74 74 0 0 1 148 0" fill="none" stroke="#F4F6F7" stroke-width="8" stroke-linecap="round"/><circle cx="200" cy="160" r="12" fill="#FFB800"/>',
            default => '<rect x="130" y="92" width="140" height="120" rx="14" fill="none" stroke="#F4F6F7" stroke-width="8"/><path d="M206 118 L180 160 H202 L192 192 L224 148 H202 Z" fill="#FFB800"/>',
        };
        return '<svg class="art" viewBox="0 0 400 300" width="' . $w . '" role="img" aria-label="' . h(p_name($p)) . '"><rect width="400" height="300" rx="18" fill="#15191D"/>' . $icon . '<text x="24" y="276" fill="#B8C0C7" font-family="Figtree,sans-serif" font-size="17">' . $brand . '</text></svg>';
    }
    $bw = 252 * $fill;
    return '<svg class="art" viewBox="0 0 400 300" width="' . $w . '" role="img" aria-label="' . h(p_name($p)) . '">'
        . '<rect width="400" height="300" rx="18" fill="#15191D"/>'
        . '<rect x="60" y="92" width="268" height="116" rx="20" fill="none" stroke="#F4F6F7" stroke-width="8"/><rect x="334" y="128" width="12" height="44" rx="4" fill="#F4F6F7"/>'
        . '<rect x="72" y="104" width="' . round(max(18, $bw)) . '" height="92" rx="12" fill="#FFB800"><animate attributeName="width" from="18" to="' . round(max(18, $bw)) . '" dur="1.2s" fill="freeze"/></rect>'
        . '<text x="24" y="52" fill="#F4F6F7" font-family="\'Bricolage Grotesque\',sans-serif" font-weight="700" font-size="30">' . $label . '</text>'
        . '<text x="24" y="276" fill="#B8C0C7" font-family="Figtree,sans-serif" font-size="17">' . $brand . ($p['plugin'] ? ' · ' . h(t('plug_short')) : '') . '</text></svg>';
}
function product_img(array $p, string $cls = '', int $w = 400): string {
    $c = p_cover($p);
    if ($c) return '<img class="' . h($cls) . '" src="/media/' . h($c) . '" alt="' . h(p_name($p)) . '" loading="lazy" width="' . $w . '">';
    return product_art($p, $w);
}
