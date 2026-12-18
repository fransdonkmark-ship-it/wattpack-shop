<?php
/* Advertentiecampagnes van Google en Meta bij elkaar, voor het campagne-overzicht in beheer.
   - De campagnes zelf (naam, periode, budget, uitgegeven) staan in ../wattpack-data/campaigns.json.
     Wat er is uitgegeven vul je zelf in vanuit Google Ads en Meta Ads Manager: er is geen koppeling met hun
     systemen en er komt geen code van Google of Meta op de site.
   - Bezoeken, bestellingen en omzet komen uit de eigen statistieken (app/stats.php): aankomsten via een link
     met utm_campaign of Googles gclid, en betaalde bestellingen binnen 30 dagen daarna. */

function camp_platforms(): array {
    return [
        'google' => ['Google', 'https://ads.google.com/aw/campaigns'],
        'meta' => ['Meta (Facebook en Instagram)', 'https://adsmanager.facebook.com/adsmanager/manage/campaigns'],
    ];
}

/* De campagnes zoals ze op 18 december 2026 zijn aangemaakt; alleen gebruikt zolang er nog niets is opgeslagen. */
function camp_defaults(): array {
    return [
        ['id' => 'g1', 'code' => 'G1', 'platform' => 'google', 'name' => 'Shopping stekkerbatterijen', 'start' => '2026-12-18', 'end' => '2027-01-15', 'budget' => 140.0, 'spent' => 0.0, 'spent_at' => '', 'match' => 'g1', 'note' => 'Totaalbudget, kan niet worden overschreden.'],
        ['id' => 'g2', 'code' => 'G2', 'platform' => 'google', 'name' => 'Zoeken merk en model', 'start' => '2026-12-18', 'end' => '2027-01-15', 'budget' => 60.0, 'spent' => 0.0, 'spent_at' => '', 'match' => 'g2', 'note' => 'Totaalbudget, 6 merkgroepen.'],
        ['id' => 'm1', 'code' => 'M1', 'platform' => 'meta', 'name' => 'Salderen is gestopt', 'start' => '2027-01-01', 'end' => '2027-01-15', 'budget' => 50.0, 'spent' => 0.0, 'spent_at' => '', 'match' => 'm1', 'note' => 'Looptijdbudget, alleen feeds van Facebook en Instagram.'],
    ];
}

function campaigns(): array {
    $L = wp_read('campaigns.json', null);
    if (!is_array($L)) $L = camp_defaults();
    $L = array_values(array_filter($L, 'is_array'));
    usort($L, fn($a, $b) => [(string)$a['start'], (string)$a['code']] <=> [(string)$b['start'], (string)$b['code']]);
    return $L;
}
function campaigns_save(array $L): void { wp_write('campaigns.json', array_values($L)); }

/* Bij welk platform hoort een gemeten campagnenaam ("bron · campagne")? */
function camp_platform_of(string $measured): string {
    $src = strtolower(trim(explode(' · ', $measured)[0]));
    if (preg_match('/^(google|adwords|gads|youtube)/', $src)) return 'google';
    if (preg_match('/^(facebook|fb|instagram|ig|meta|an)$/', $src) || str_starts_with($src, 'facebook') || str_starts_with($src, 'instagram')) return 'meta';
    return 'overig';
}

/* Hoort een gemeten naam bij deze campagne? "match" is een komma-lijst met stukjes tekst, hoofdletters maken niet uit. */
function camp_matches(array $c, string $measured): bool {
    $m = strtolower($measured);
    foreach (explode(',', (string)($c['match'] ?? '')) as $t) {
        $t = strtolower(trim($t)); if ($t !== '' && str_contains($m, $t)) return true;
    }
    return false;
}

/* Telt bezoeken, bestellingen en omzet per gemeten campagnenaam over een reeks dagen (Y-m-d, beide inclusief). */
function camp_stats_between(string $from, string $to): array {
    $sum = ['camps' => [], 'camp_orders' => [], 'camp_rev' => [], 'visitors' => 0];
    $d0 = strtotime($from); $d1 = min(strtotime($to), strtotime(date('Y-m-d')));
    if (!$d0 || $d1 < $d0) return $sum;
    for ($t = $d0, $n = 0; $t <= $d1 && $n < 400; $t = strtotime('+1 day', $t), $n++) {
        $d = wp_read('stats/' . date('Y-m-d', $t) . '.json', []);
        $sum['visitors'] += (int)($d['visitors'] ?? 0);
        foreach (['camps', 'camp_orders', 'camp_rev'] as $g) foreach ($d[$g] ?? [] as $k => $v) $sum[$g][$k] = ($sum[$g][$k] ?? 0) + $v;
    }
    return $sum;
}

/* Status van een campagne op een dag. */
function camp_status(array $c, ?string $today = null): string {
    $today ??= date('Y-m-d');
    if (!empty($c['paused'])) return 'gepauzeerd';
    if ($c['start'] !== '' && $today < $c['start']) return 'gepland';
    if ($c['end'] !== '' && $today > $c['end']) return 'afgelopen';
    return 'loopt';
}

/* Hoeveel van de looptijd is voorbij (0..1)? */
function camp_time_share(array $c, ?string $today = null): float {
    $today ??= date('Y-m-d');
    if ($c['start'] === '' || $c['end'] === '') return 0.0;
    $tot = (strtotime($c['end']) - strtotime($c['start'])) / 86400 + 1; if ($tot <= 0) return 0.0;
    $done = (strtotime(min($today, $c['end'])) - strtotime($c['start'])) / 86400 + 1;
    return max(0.0, min(1.0, $done / $tot));
}

/* Alles wat het overzicht nodig heeft: per campagne, per platform, totalen en gemeten namen die nergens bij horen. */
function camp_overview(): array {
    $L = campaigns(); $today = date('Y-m-d');
    $to = $today; $starts = array_filter(array_map(fn($c) => (string)($c['start'] ?? ''), $L));
    $from = $starts ? min(min($starts), $today) : date('Y-m-d', strtotime('-29 day'));
    $S = camp_stats_between($from, $to);
    $names = array_unique(array_merge(array_keys($S['camps']), array_keys($S['camp_orders'])));
    $plat = []; foreach (array_keys(camp_platforms()) + ['x' => 'overig'] as $p) $plat[$p] = ['budget' => 0.0, 'spent' => 0.0, 'visits' => 0, 'orders' => 0, 'rev' => 0.0, 'n' => 0];
    $used = [];
    foreach ($L as &$c) {
        $c += ['paused' => false, 'note' => '', 'match' => '', 'spent_at' => ''];
        $c['visits'] = 0; $c['orders'] = 0; $c['rev'] = 0.0; $c['names'] = [];
        foreach ($names as $nm) {
            if (!camp_matches($c, (string)$nm)) continue;
            /* alleen meetellen binnen de eigen periode (bestellingen tot 30 dagen na het einde) */
            $c['names'][] = (string)$nm; $used[$nm] = true;
        }
        if ($c['names']) {
            $CS = camp_stats_between($c['start'] ?: $from, $c['end'] !== '' ? date('Y-m-d', strtotime($c['end'] . ' +30 day')) : $to);
            $CV = camp_stats_between($c['start'] ?: $from, $c['end'] ?: $to);
            foreach ($c['names'] as $nm) { $c['visits'] += (int)($CV['camps'][$nm] ?? 0); $c['orders'] += (int)($CS['camp_orders'][$nm] ?? 0); $c['rev'] += (float)($CS['camp_rev'][$nm] ?? 0); }
        }
        $c['status'] = camp_status($c, $today); $c['tshare'] = camp_time_share($c, $today);
        $p = isset($plat[$c['platform']]) ? $c['platform'] : 'overig';
        $plat[$p]['budget'] += (float)$c['budget']; $plat[$p]['spent'] += (float)$c['spent']; $plat[$p]['n']++;
    }
    unset($c);
    /* per platform: alle gemeten aankomsten van dat platform, ook als ze (nog) niet aan een campagne gekoppeld zijn */
    foreach ($names as $nm) {
        $p = camp_platform_of((string)$nm);
        $plat[$p]['visits'] += (int)($S['camps'][$nm] ?? 0); $plat[$p]['orders'] += (int)($S['camp_orders'][$nm] ?? 0); $plat[$p]['rev'] += (float)($S['camp_rev'][$nm] ?? 0);
    }
    $loose = [];
    foreach ($names as $nm) if (empty($used[$nm])) $loose[$nm] = ['visits' => (int)($S['camps'][$nm] ?? 0), 'orders' => (int)($S['camp_orders'][$nm] ?? 0), 'rev' => (float)($S['camp_rev'][$nm] ?? 0), 'platform' => camp_platform_of((string)$nm)];
    $tot = ['budget' => 0.0, 'spent' => 0.0, 'visits' => 0, 'orders' => 0, 'rev' => 0.0];
    foreach ($plat as $p => $r) if ($p !== 'overig') foreach ($tot as $k => $_) $tot[$k] += $r[$k];
    return ['list' => $L, 'platforms' => $plat, 'loose' => $loose, 'total' => $tot, 'from' => $from, 'to' => $to, 'visitors' => $S['visitors']];
}
