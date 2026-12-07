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
            if (in_array($src['status'] ?? '', ['geimporteerd', 'mislukt'], true)) continue;
            $d = img_fetch($src['url']); $f = $d ? img_store($d, $id) : null;
            if ($f) { $p['images'][] = ['file' => $f, 'source' => $src['url'], 'license' => $lic, 'added' => date('Y-m-d')]; $p['image_sources'][$i]['status'] = 'geimporteerd'; }
            else { $p['image_sources'][$i]['status'] = 'mislukt'; $fail[] = $src['url']; }
            $done++;
        }
    }
    unset($p); products_save($P);
    $left = 0; foreach ($P as $p) foreach ($p['image_sources'] ?? [] as $src) if (!in_array($src['status'] ?? '', ['geimporteerd', 'mislukt'], true)) $left++;
    echo json_encode(['done' => $done, 'failed' => $fail, 'left' => $left, 'gd' => function_exists('imagewebp')], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); exit;
}
if ($job === 'retry') { $P = products(true); foreach ($P as &$p) foreach ($p['image_sources'] ?? [] as $i => $src) if (($src['status'] ?? '') === 'mislukt') $p['image_sources'][$i]['status'] = 'toestemming_nodig'; unset($p); products_save($P); echo '{"ok":1}'; exit; }
if ($job === 'logos') {
    $B = brands(true); $out = [];
    foreach ($B as $k => &$b) {
        if (!empty($b['logo']) || empty($b['logo_src'])) continue;
        $d = img_fetch($b['logo_src']); $f = $d ? img_store($d, 'logo-' . $k, 600) : null;
        if ($f) { $b['logo'] = $f; $b['logo_license'] = $lic; } $out[$k] = $f ? ['file' => $f, 'size' => @getimagesize(media_dir() . '/' . $f)[0] . 'x' . @getimagesize(media_dir() . '/' . $f)[1]] : 'mislukt';
    }
    unset($b); brands_save($B); echo json_encode($out, JSON_UNESCAPED_SLASHES); exit;
}
if ($job === 'status') {
    $c = ['images' => 0, 'with' => 0, 'without' => []]; foreach (products(true) as $p) { $c['images'] += count($p['images'] ?? []); if (!empty($p['images'])) $c['with']++; elseif (!empty($p['visible'])) $c['without'][] = $p['id']; }
    $c['seed'] = @file_get_contents(wp_dir() . '/seed_version.txt'); $c['logos'] = array_map(fn($b) => $b['logo'] ?? '', brands(true));
    echo json_encode($c, JSON_UNESCAPED_SLASHES); exit;
}
http_response_code(400); echo '{"err":"onbekende taak"}';
