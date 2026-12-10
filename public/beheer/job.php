<?php
/* Eenmalige achtergrondtaken (foto's en merklogo's ophalen bij de leverancier).
   Alleen met het taaktoken, alleen op het beheeradres, en tijdelijk geldig. */
declare(strict_types=1);
require dirname(__DIR__) . '/app/lib.php';
header('Content-Type: application/json'); header('X-Robots-Tag: noindex'); header('Cache-Control: no-store');
$host = strtolower($_SERVER['HTTP_HOST'] ?? '');
$cfg = json_decode((string)@file_get_contents(dirname(__DIR__) . '/app/job.json'), true) ?: [];
$t = (string)($_GET['t'] ?? '');
if (preg_match('/(^|\.)wattpack\.(eu|nl)$/', $host) || !$cfg || strtotime($cfg['until'] . ' 23:59:59') < time() || !hash_equals((string)$cfg['hash'], hash('sha256', $t))) { http_response_code(404); echo '{}'; exit; }
if (!rate('job', 120, 3600)) { http_response_code(429); echo '{"err":"te vaak"}'; exit; }
@set_time_limit(110);
$job = $_GET['job'] ?? '';
$lic = 'Reseller-toestemming fabrikant/groothandel (Mark Fransdonk, 7-12-2026)';
if ($job === 'photos') {
    $n = max(1, min(20, (int)($_GET['n'] ?? 10))); $done = 0; $fail = []; $P = products(true); $t0 = time();
    foreach ($P as $id => &$p) {
        foreach ($p['image_sources'] ?? [] as $i => $src) {
            if ($done >= $n || time() - $t0 > 80) break 2;
            if (in_array($src['status'] ?? '', ['geimporteerd', 'mislukt'], true) || !in_array($src['supplier'] ?? '', ['apex', 'natec'], true)) continue; // toestemming geldt alleen voor Apex en Natec
            $d = img_fetch($src['url']); $f = $d ? img_store($d, $id) : null;
            if ($f) { $p['images'][] = ['file' => $f, 'source' => $src['url'], 'license' => $lic, 'added' => date('Y-m-d')]; $p['image_sources'][$i]['status'] = 'geimporteerd'; }
            else { $p['image_sources'][$i]['status'] = 'mislukt'; $fail[] = $src['url']; }
            $done++;
        }
    }
    unset($p); products_save($P);
    $left = 0; foreach ($P as $p) foreach ($p['image_sources'] ?? [] as $src) if (!in_array($src['status'] ?? '', ['geimporteerd', 'mislukt'], true) && in_array($src['supplier'] ?? '', ['apex', 'natec'], true)) $left++;
    echo json_encode(['done' => $done, 'failed' => $fail, 'left' => $left, 'gd' => function_exists('imagewebp')], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); exit;
}
if ($job === 'sitephotos') {
    $f = wp_dir() . '/site_photos.json'; $S = json_decode((string)@file_get_contents($f), true) ?: []; $out = [];
    foreach (site_photo_src() as $k => $src) {
        if (!empty($S[$k]) && empty($_GET['force'])) { $out[$k] = 'al aanwezig'; continue; }
        $d = img_fetch($src['url']); $fn = $d ? img_store($d, 'site-' . $k, 1800) : null;
        if ($fn) { $S[$k] = ['file' => $fn, 'source' => $src['url'], 'page' => $src['page'], 'photographer' => $src['by'], 'license' => 'Unsplash License (https://unsplash.com/license): gratis te gebruiken, ook commercieel, naamsvermelding niet verplicht', 'added' => date('Y-m-d')]; $out[$k] = $fn; }
        else $out[$k] = 'mislukt';
    }
    file_put_contents($f, json_encode($S, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), LOCK_EX);
    echo json_encode($out, JSON_UNESCAPED_SLASHES); exit;
}
if ($job === 'retry') { $P = products(true); foreach ($P as &$p) foreach ($p['image_sources'] ?? [] as $i => $src) if (($src['status'] ?? '') === 'mislukt') $p['image_sources'][$i]['status'] = 'toestemming_nodig'; unset($p); products_save($P); echo '{"ok":1}'; exit; }
if ($job === 'logos') {
    $B = brands(true); $out = [];
    foreach ($B as $k => &$b) {
        if (!empty($b['logo']) || empty($b['logo_src'])) continue;
        $d = img_fetch($b['logo_src']); $f = $d ? img_store($d, 'logo-' . $k, 600) : null;
        if ($f) { $b['logo'] = $f; $b['logo_license'] = $b['logo_note'] ?? $lic; } $out[$k] = $f ? ['file' => $f, 'size' => @getimagesize(media_dir() . '/' . $f)[0] . 'x' . @getimagesize(media_dir() . '/' . $f)[1]] : 'mislukt';
    }
    unset($b); brands_save($B); echo json_encode($out, JSON_UNESCAPED_SLASHES); exit;
}
if ($job === 'gallery') {
    header('Content-Type: text/html; charset=utf-8');
    $only = $_GET['src'] ?? 'apex'; $out = '<!doctype html><meta charset="utf-8"><style>body{font:12px sans-serif;display:flex;flex-wrap:wrap;gap:8px;background:#ccc}figure{margin:0;background:#fff;width:300px}img{width:300px;height:300px;object-fit:contain;display:block}</style>';
    foreach (products(true) as $id => $p) foreach ($p['images'] ?? [] as $i => $im) {
        if ($only !== 'all' && stripos($im['source'] ?? '', $only === 'apex' ? 'apexpowersupplies' : $only) === false && !($only === 'apex' && stripos($im['source'] ?? '', 'cdn.shopify') !== false)) continue;
        $out .= '<figure><img src="/media/' . h($im['file']) . '"><figcaption>' . h($id) . ' #' . $i . (!empty($im['edited']) ? ' (bewerkt)' : '') . '</figcaption></figure>';
    }
    echo $out; exit;
}
if ($job === 'edit') {
    $id = (string)($_GET['id'] ?? ''); $i = (int)($_GET['i'] ?? -1); $P = products(true);
    $im = $P[$id]['images'][$i] ?? null; if (!$im) { echo '{"err":"niet gevonden"}'; exit; }
    $src = media_dir() . '/' . basename($im['file']); $g = @imagecreatefromstring((string)file_get_contents($src)); if (!$g) { echo '{"err":"kan niet lezen"}'; exit; }
    $bk = wp_dir() . '/media-src/' . basename($im['file']); if (!is_file($bk)) copy($src, $bk);
    imagepalettetotruecolor($g); imagealphablending($g, true); imagesavealpha($g, true);
    $W = imagesx($g); $H = imagesy($g);
    foreach (explode(';', (string)($_GET['ops'] ?? '')) as $op) {
        $a = explode(',', $op); $k = array_shift($a); if (count($a) !== 4) continue;
        [$x, $y, $w, $hh] = array_map(fn($v) => (float)$v, $a); $x = (int)round($x * $W); $y = (int)round($y * $H); $w = (int)round($w * $W); $hh = (int)round($hh * $H);
        if ($k === 'fill') {
            // kleur van de rand rondom het vlak (meest voorkomende)
            $cnt = [];
            for ($t = 0; $t < 80; $t++) { foreach ([[$x - 3, $y + $t * $hh / 80], [$x + $w + 3, $y + $t * $hh / 80], [$x + $t * $w / 80, $y - 3], [$x + $t * $w / 80, $y + $hh + 3]] as [$px, $py]) {
                $px = (int)max(0, min($W - 1, $px)); $py = (int)max(0, min($H - 1, $py)); $c = imagecolorat($g, $px, $py); $cnt[$c] = ($cnt[$c] ?? 0) + 1; } }
            arsort($cnt); $col = (int)array_key_first($cnt);
            imagealphablending($g, false); imagefilledrectangle($g, $x, $y, $x + $w, $y + $hh, $col); imagealphablending($g, true);
        } elseif ($k === 'crop') {
            $n = imagecrop($g, ['x' => $x, 'y' => $y, 'width' => $w, 'height' => $hh]); if ($n) { imagedestroy($g); $g = $n; imagesavealpha($g, true); $W = imagesx($g); $H = imagesy($g); }
        }
    }
    $name = preg_replace('/[^a-z0-9\-]/', '', $id) . '-' . bin2hex(random_bytes(4)) . '.webp';
    imagewebp($g, media_dir() . '/' . $name, 86); imagedestroy($g);
    @unlink($src); $P[$id]['images'][$i]['file'] = $name; $P[$id]['images'][$i]['edited'] = date('Y-m-d') . ' leverancierslogo verwijderd';
    products_save($P); echo json_encode(['ok' => $name]); exit;
}
if ($job === 'drop') { // foto weghalen als bewerken niet netjes kan
    $id = (string)($_GET['id'] ?? ''); $i = (int)($_GET['i'] ?? -1); $P = products(true);
    if (!isset($P[$id]['images'][$i])) { echo '{"err":"niet gevonden"}'; exit; }
    $f = basename($P[$id]['images'][$i]['file']); @rename(media_dir() . '/' . $f, wp_dir() . '/media-src/' . $f);
    array_splice($P[$id]['images'], $i, 1); $P[$id]['cover'] = 0; products_save($P); echo '{"ok":1}'; exit;
}
if ($job === 'status') {
    $c = ['images' => 0, 'with' => 0, 'without' => []]; foreach (products(true) as $p) { $c['images'] += count($p['images'] ?? []); if (!empty($p['images'])) $c['with']++; elseif (!empty($p['visible'])) $c['without'][] = $p['id']; }
    $c['seed'] = @file_get_contents(wp_dir() . '/seed_version.txt'); $c['logos'] = array_map(fn($b) => $b['logo'] ?? '', brands(true));
    echo json_encode($c, JSON_UNESCAPED_SLASHES); exit;
}
http_response_code(400); echo '{"err":"onbekende taak"}';
