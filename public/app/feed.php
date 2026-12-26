<?php
/* Productfeed voor Google Merchant Center (gratis vermeldingen en Shopping), Beslist.nl en andere vergelijkers
   die het Google-formaat lezen. Adres: /feed/google.xml (Nederlands) of /feed/google-en.xml.
   Alleen producten die te koop zijn én een eigen foto hebben: Google weigert items zonder echte productfoto. */

function feed_items(): array {
    $in = []; $out = [];
    foreach (products() as $p) {
        if (!sellable($p)) continue;
        if (!p_cover($p)) { $out[] = $p; continue; }
        $in[] = $p;
    }
    usort($in, fn($a, $b) => shop_rank($a) <=> shop_rank($b));
    return [$in, $out];
}

/* Pre-order: Google wil availability 'preorder' plus de datum waarop het product leverbaar is (ISO 8601). */
function feed_preorder_date(array $p): ?string {
    if (!function_exists('p_preorder') || p_preorder($p) === null) return null;
    $t = strtotime((string)($p['preorder']['until'] ?? '')); return $t ? date('Y-m-d', $t) . 'T00:00+01:00' : null;
}

function feed_money(float $x): string { return number_format($x, 2, '.', '') . ' EUR'; }

function feed_desc(array $p): string {
    $en = lang() === 'en'; $bits = [];
    $intro = trim(p_intro($p)); if ($intro !== '') $bits[] = rtrim($intro, '.') . '.';
    if (is_pkg($p)) $bits[] = ($en ? 'Bundle with: ' : 'Pakket met: ') . pkg_parts_txt($p) . '.';
    if (!empty($p['cap_kwh'])) $bits[] = ($en ? 'Storage ' : 'Opslag ') . num((float)$p['cap_kwh'], 2) . ' kWh.';
    if (!empty($p['power_w'])) $bits[] = ($en ? 'Power ' : 'Vermogen ') . (int)$p['power_w'] . ' W.';
    $w = p_warranty($p); if ($w !== '') $bits[] = (preg_match('/garantie|warranty/i', $w) ? ucfirst($w) : ($en ? 'Warranty: ' : 'Garantie: ') . $w) . '.';
    $bits[] = $en ? 'Order from Wattpack: honest advice, 14 days to change your mind.' : 'Bestel bij Wattpack: eerlijk advies en 14 dagen bedenktijd.';
    return mb_substr(implode(' ', $bits), 0, 4900);
}

function feed_xml(): string {
    [$items] = feed_items(); $s = settings(); $en = lang() === 'en'; $base = shop_url();
    $x = fn($v) => htmlspecialchars((string)$v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    $o = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<rss version="2.0" xmlns:g="http://base.google.com/ns/1.0"><channel>'
        . '<title>Wattpack</title><link>' . $x($base . '/' . lang() . '/') . '</link><description>' . $x($en ? 'Plug-in and home batteries from Wattpack' : 'Stekkerbatterijen en thuisbatterijen van Wattpack') . '</description>' . "\n";
    foreach ($items as $p) {
        $now = price_now($p); $reg = base_price($p);
        $ship = (float)$s['ship_fee']; if ($s['free_from'] > 0 && $now >= (float)$s['free_from']) $ship = 0.0;
        $imgs = array_values(array_filter(array_map(fn($im) => $im['file'] ?? '', $p['images'] ?? [])));
        $cover = p_cover($p); $extra = array_slice(array_values(array_diff($imgs, [$cover])), 0, 10);
        $ean = preg_replace('/\D/', '', (string)($p['ean'] ?? ''));
        $o .= '<item>'
            . '<g:id>' . $x($p['sku_own'] ?: $p['id']) . '</g:id>'
            . '<g:title>' . $x(mb_substr(p_name($p), 0, 150)) . '</g:title>'
            . '<g:description>' . $x(feed_desc($p)) . '</g:description>'
            . '<g:link>' . $x($base . u('product/' . $p['id'])) . '</g:link>'
            . '<g:image_link>' . $x($base . '/media/' . $cover) . '</g:image_link>';
        foreach ($extra as $f) $o .= '<g:additional_image_link>' . $x($base . '/media/' . $f) . '</g:additional_image_link>';
        $pre = feed_preorder_date($p);
        $o .= '<g:availability>' . ($pre ? 'preorder' : (in_stock($p) ? 'in_stock' : 'out_of_stock')) . '</g:availability>'
            . ($pre ? '<g:availability_date>' . $pre . '</g:availability_date>' : '')
            . '<g:condition>new</g:condition>'
            . '<g:brand>' . $x($p['brand']) . '</g:brand>';
        /* Alleen een sale_price als de 'van'-prijs echt gevraagd is (zelfde regel als de doorgestreepte prijs op de site). */
        $ref = price_ref($p);
        if ($ref !== null && $now !== null) $o .= '<g:price>' . feed_money($ref) . '</g:price><g:sale_price>' . feed_money($now) . '</g:sale_price>';
        else $o .= '<g:price>' . feed_money((float)$now) . '</g:price>';
        if ($ean !== '') $o .= '<g:gtin>' . $x($ean) . '</g:gtin>';
        else $o .= '<g:identifier_exists>no</g:identifier_exists>';
        $o .= '<g:product_type>' . $x(t('type_' . $p['type'])) . '</g:product_type>'
            . '<g:custom_label_0>' . $x($p['type']) . '</g:custom_label_0>'
            . (!empty($p['promoted']) ? '<g:custom_label_1>aanrader</g:custom_label_1>' : '')
            . (!empty($p['weight_kg']) ? '<g:shipping_weight>' . number_format((float)$p['weight_kg'], 1, '.', '') . ' kg</g:shipping_weight>' : '')
            . '<g:shipping><g:country>NL</g:country><g:price>' . feed_money($ship) . '</g:price></g:shipping>'
            . '</item>' . "\n";
    }
    return $o . '</channel></rss>' . "\n";
}

/* schema.org-gegevens op de productpagina: Google leest prijs, voorraad en retourbeleid ook rechtstreeks van de pagina. */
function product_jsonld(array $p): string {
    /* Alleen op de Nederlandse productpagina. De Engelse pagina is dezelfde aanbieding; met eigen Product-gegevens ziet
       Google hem als een los product en zet hij hem dubbel (met Engelse titel) in Merchant Center. */
    if (lang() === 'en') return '';
    $now = price_now($p); if ($now === null) return '';
    $base = shop_url(); $cover = p_cover($p); $ean = preg_replace('/\D/', '', (string)($p['ean'] ?? ''));
    $d = ['@context' => 'https://schema.org', '@type' => 'Product', 'name' => p_name($p), 'description' => mb_substr(p_intro($p), 0, 500),
        'sku' => $p['sku_own'] ?: $p['id'], 'brand' => ['@type' => 'Brand', 'name' => $p['brand']],
        'offers' => ['@type' => 'Offer', 'url' => $base . u('product/' . $p['id']), 'priceCurrency' => 'EUR', 'price' => number_format($now, 2, '.', ''),
            'availability' => feed_preorder_date($p) ? 'https://schema.org/PreOrder' : (in_stock($p) ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock'), 'itemCondition' => 'https://schema.org/NewCondition',
            'seller' => ['@type' => 'Organization', 'name' => 'Wattpack'],
            'hasMerchantReturnPolicy' => ['@type' => 'MerchantReturnPolicy', 'applicableCountry' => 'NL', 'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow', 'merchantReturnDays' => 14, 'returnMethod' => 'https://schema.org/ReturnByMail', 'returnFees' => 'https://schema.org/ReturnShippingFees']]];
    if ($cover) $d['image'] = [$base . '/media/' . $cover];
    if ($ean !== '') $d['gtin'] = $ean;
    return '<script type="application/ld+json">' . json_encode($d, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . '</script>';
}
