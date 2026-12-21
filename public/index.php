<?php
/* wattpack webshop – voorkant. Alle verzoeken komen hier binnen via .htaccess. */
declare(strict_types=1);
require __DIR__ . '/app/lib.php';
require __DIR__ . '/app/layout.php';

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$uri = '/' . trim(rawurldecode($uri), '/');
/* De kale domeinnaam en /nl of /en zonder slash sturen we permanent (301) door naar de
   taalhome met slash. Met een tijdelijke 302 houdt Google wattpack.nl/ aan als canonieke
   pagina en negeert het onze canonical op /nl/ ("Dubbele pagina" in Search Console). */
$qs = ($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : '';
if ($uri === '/') {
    $al = strtolower((string)($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? ''));
    header('Vary: Accept-Language');
    header('Location: /' . (str_starts_with($al, 'nl') || !$al || str_contains(substr($al, 0, 12), 'nl') ? 'nl' : 'en') . '/' . $qs, true, 301); exit;
}
if (($uri === '/nl' || $uri === '/en') && !str_ends_with((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/')) {
    header('Location: ' . $uri . '/' . $qs, true, 301); exit;
}
/* ---------- robots.txt en sitemap voor Google ---------- */
if ($uri === '/robots.txt') {
    header('Content-Type: text/plain; charset=utf-8');
    echo site_open() && !settings()['noindex'] ? "User-agent: *\nDisallow: /beheer/\nDisallow: /nl/winkelmand\nDisallow: /en/winkelmand\nDisallow: /nl/afrekenen\nDisallow: /en/afrekenen\n\nSitemap: " . shop_url() . "/sitemap.xml\n" : "User-agent: *\nDisallow: /\n";
    exit;
}
if ($uri === '/sitemap.xml') {
    header('Content-Type: application/xml; charset=utf-8');
    $paths = ['', 'shop', 'pakketten', 'calculator', 'tips', 'acties', 'kennis', 'waarom-wattpack', 'over-ons', 'contact', 'bezorging', 'herroeping', 'modelformulier', 'klachten', 'voorwaarden', 'privacy'];
    foreach (['stekker', 'thuis', 'uitbreiding', 'omvormer', 'accessoire'] as $t) $paths[] = 'shop?type=' . $t;
    foreach (products() as $x) if (sellable($x)) $paths[] = 'product/' . $x['id'];
    foreach (array_keys(brands()) as $bn) $paths[] = 'merk/' . brand_slug($bn);
    foreach (array_keys(require __DIR__ . '/app/articles.php') as $k) $paths[] = 'kennis/' . $k;
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
    foreach ($paths as $pp) foreach (['nl', 'en'] as $lg) {
        $loc = fn($l) => htmlspecialchars(shop_url() . '/' . $l . '/' . $pp, ENT_XML1);
        echo '<url><loc>' . $loc($lg) . '</loc><xhtml:link rel="alternate" hreflang="nl" href="' . $loc('nl') . '"/><xhtml:link rel="alternate" hreflang="en" href="' . $loc('en') . '"/><xhtml:link rel="alternate" hreflang="x-default" href="' . $loc('nl') . '"/></url>' . "\n";
    }
    echo '</urlset>'; exit;
}
/* ---------- productfeed voor Google Shopping en vergelijkingssites ---------- */
if ($uri === '/feed/google.xml' || $uri === '/feed/google-en.xml') {
    $GLOBALS['WP_LANG'] = $uri === '/feed/google-en.xml' ? 'en' : 'nl';
    require __DIR__ . '/app/feed.php';
    header('Content-Type: application/xml; charset=utf-8'); header('Cache-Control: public, max-age=3600');
    echo feed_xml(); exit;
}
$parts = explode('/', ltrim($uri, '/'));
$GLOBALS['WP_LANG'] = in_array($parts[0], ['nl', 'en'], true) ? array_shift($parts) : 'nl';
$page = $parts[0] ?? ''; $arg = $parts[1] ?? '';
$GLOBALS['WP_PATH'] = trim(implode('/', $parts) . (($_SERVER['QUERY_STRING'] ?? '') && $page === 'shop' ? '?' . $_SERVER['QUERY_STRING'] : ''), '/');

/* ---------- testmodus aanzetten via de link uit beheer ---------- */
if (isset($_GET['testmodus'])) {
    $tk = (string)$_GET['testmodus'];
    if (settings()['pass_hash'] !== '' && (hash_equals(tester_link_token(), $tk) || hash_equals(tester_link_token(1), $tk) || hash_equals(keur_link_token(), $tk) || hash_equals(keur_link_token(1), $tk))) {
        setcookie('wp_tester', tester_token(), ['expires' => time() + 30 * 86400, 'path' => '/', 'secure' => !empty($_SERVER['HTTPS']) || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https', 'httponly' => true, 'samesite' => 'Lax']);
    }
    header('Location: ' . strtok($_SERVER['REQUEST_URI'] ?? '/', '?'), true, 303); exit;
}
/* ---------- productfoto's ---------- */
if (str_starts_with($uri, '/media/')) {
    $f = basename($uri); $p = media_dir() . '/' . $f;
    if (!preg_match('/^[a-z0-9\-]+\.(jpg|png|webp)$/', $f) || !is_file($p)) { http_response_code(404); exit; }
    header('Content-Type: ' . ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'][pathinfo($f, PATHINFO_EXTENSION)]);
    header('Cache-Control: public, max-age=2592000'); header('X-Content-Type-Options: nosniff');
    readfile($p); exit;
}
/* ---------- API en acties zonder pagina ---------- */
if ($page === 'mollie-webhook') {
    $id = (string)($_POST['id'] ?? '');
    if (!preg_match('/^tr_[A-Za-z0-9]{6,}$/', $id)) { http_response_code(200); exit; }
    $code = '';
    foreach (glob(wp_dir() . '/orders/WP-*.json') ?: [] as $f) { $o = json_decode((string)file_get_contents($f), true); if (($o['payment_id'] ?? '') === $id) { $code = $o['code']; break; } }
    if (!$code) { http_response_code(200); exit; }
    $fp = fopen(order_file($code) . '.lock', 'c'); flock($fp, LOCK_EX);
    $o = order($code); sync_payment($o); order_save($o);
    flock($fp, LOCK_UN); fclose($fp); http_response_code(200); echo 'ok'; exit;
}
if ($page === 'api' && $arg === 'calc') {
    header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
    $out = [];
    foreach (products() as $p) {
        if (empty($p['in_calc']) || !sellable($p) || empty($p['cap_kwh'])) continue;
        $e = $p['expansion_id'] ? product($p['expansion_id']) : null;
        $out[] = ['id' => $p['id'], 'name' => p_name($p), 'brand' => $p['brand'], 'type' => $p['type'], 'plugin' => (bool)$p['plugin'], 'inst' => !empty($p['installer']), 'cap' => (float)$p['cap_kwh'],
            'max' => (float)($p['max_kwh'] ?: $p['cap_kwh']), 'pw' => (int)($p['power_w'] ?? 0), 'backup' => (bool)$p['backup'], 'price' => price_now($p),
            'exp' => $e && sellable($e) ? ['id' => $e['id'], 'name' => p_name($e), 'cap' => (float)$e['cap_kwh'], 'price' => price_now($e)] : null,
            'url' => u('product/' . $p['id']), 'img' => p_cover($p) ? '/media/' . p_cover($p) : null];
    }
    echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit;
}
if ($page === 'winkelmand' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $ajax = ($_SERVER['HTTP_ACCEPT'] ?? '') === 'application/json';
    if (!csrf_ok()) { http_response_code(400); exit('Sessie verlopen, ververs de pagina.'); }
    if (!empty($_POST['add'])) { $id = (string)$_POST['add']; $p = product($id); if ($p && sellable($p)) cart_set($id, (cart()[$id] ?? 0) + max(1, (int)($_POST['qty'] ?? 1))); }
    if (!empty($_POST['add_many']) && is_array($_POST['add_many'])) foreach ($_POST['add_many'] as $id => $q) { $p = product((string)$id); if ($p && sellable($p) && (int)$q > 0) cart_set((string)$id, (cart()[$id] ?? 0) + (int)$q); }
    if (isset($_POST['set']) && is_array($_POST['set'])) foreach ($_POST['set'] as $id => $q) cart_set((string)$id, (int)$q);
    if (!empty($_POST['del'])) cart_set((string)$_POST['del'], 0);
    if ($ajax) { header('Content-Type: application/json'); echo json_encode(['count' => cart_count(), 'msg' => t('added')]); exit; }
    header('Location: ' . u('winkelmand'), true, 303); exit;
}
if ($page === 'modelformulier' && $arg === 'pdf') {
    require __DIR__ . '/app/modelform.php';
    $en = lang() === 'en'; $pdf = modelform_pdf($en);
    header('Content-Type: application/pdf'); header('Content-Disposition: attachment; filename="' . ($en ? 'model-withdrawal-form' : 'modelformulier-herroeping') . '-wattpack.pdf"');
    header('Content-Length: ' . strlen($pdf)); header('X-Content-Type-Options: nosniff');
    echo $pdf; exit;
}
if ($page === 'factuur') {
    require __DIR__ . '/app/invoice.php'; invoice_route(); exit;
}
if ($page === 'nieuwsbrief') {
    require __DIR__ . '/app/newsletter.php'; newsletter_route($arg); exit;
}

/* ---------- pagina's ---------- */
$views = __DIR__ . '/app/views/';
/* bezoek tellen (zonder cookies) nadat de pagina naar de bezoeker is gestuurd */
register_shutdown_function(function () use ($page, $arg) {
    try {
        if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
        if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
        require_once __DIR__ . '/app/stats.php'; stats_track((string)$page, (string)$arg);
    } catch (Throwable $e) { }
});
switch ($page) {
    case '': require $views . 'home.php'; break;
    case 'shop': require $views . 'shop.php'; break;
    case 'pakketten': $_GET['type'] = 'pakket'; require $views . 'shop.php'; break;
    case 'product': $p = product($arg); if (!$p || empty($p['visible'])) { not_found(); break; } require $views . 'product.php'; break;
    case 'calculator': require $views . 'calculator.php'; break;
    case 'tips': require $views . 'tips.php'; break;
    case 'merk': $bk = brand_by_slug((string)$arg); if (!$bk) { not_found(); break; } require $views . 'brand.php'; break;
    case 'acties': require $views . 'actions.php'; break;
    case 'kennis': require $views . 'kennis.php'; break;
    case 'waarom-wattpack': require $views . 'why.php'; break;
    case 'winkelmand': require $views . 'cart.php'; break;
    case 'afrekenen': require $views . 'checkout.php'; break;
    case 'bedankt': require $views . 'thanks.php'; break;
    case 'over-ons': case 'contact': case 'voorwaarden': case 'herroeping': case 'privacy': case 'cookies': case 'bezorging': case 'klachten': case 'modelformulier':
        require $views . 'pages.php'; legal_page($page); break;
    default: not_found();
}
function not_found(): void {
    http_response_code(404);
    page_head('404 · wattpack', '', 'p-404');
    echo '<section class="band light"><div class="wrap narrow"><h1>' . t('nf_h') . '</h1><p>' . t('nf_p') . '</p><p><a class="btn btn-amber" href="' . u('shop') . '">' . t('nav_shop') . '</a> <a class="btn btn-dark" href="' . u('calculator') . '">' . t('nav_calc') . '</a></p></div></section>';
    page_foot();
}
