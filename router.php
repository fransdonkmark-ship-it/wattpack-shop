<?php
$p = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (preg_match('#^/beheer#', $p)) { $f = __DIR__ . '/public' . $p; if (is_file($f) && !str_ends_with($f, '.php')) return false; require __DIR__ . '/public/beheer/index.php'; return true; }
if ($p !== '/' && is_file(__DIR__ . '/public' . $p)) return false;
require __DIR__ . '/public/index.php';
