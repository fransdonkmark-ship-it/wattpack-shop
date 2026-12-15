<?php
/* Dagelijkse voorraadcheck, gestart door de cron job van Hostinger (alleen via de opdrachtregel). */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$_SERVER['HTTP_HOST'] = 'wattpack.nl';
require __DIR__ . '/lib.php';
require __DIR__ . '/stock.php';
@set_time_limit(600);
$r = stock_check();
echo date('c') . ' gecontroleerd ' . $r['checked'] . ', uit ' . count($r['off']) . ', aan ' . count($r['on']) . ', fouten ' . count($r['errors']) . "\n";
