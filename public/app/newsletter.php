<?php
/* Nieuwsbrief over acties: aanmelden met dubbele bevestiging, afmelden met één klik. */
function subscribers(): array { return wp_read('subscribers.json'); }
function subscribers_save(array $s): void { wp_write('subscribers.json', array_values($s)); }

function newsletter_route(string $arg): void {
    $back = fn($m) => header('Location: ' . u('acties') . '?nl=' . $m . '#nieuwsbrief', true, 303);
    if ($arg === '' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $mail = strtolower(trim((string)($_POST['email'] ?? '')));
        if (!csrf_ok() || ($_POST['website'] ?? '') !== '' || empty($_POST['ok']) || !filter_var($mail, FILTER_VALIDATE_EMAIL)) { $back('err'); return; }
        if (!rate('nl:' . ip(), 5, 3600)) { $back('sent'); return; }
        $subs = subscribers(); $found = null;
        foreach ($subs as $i => $x) if ($x['email'] === $mail) $found = $i;
        if ($found !== null && $subs[$found]['status'] === 'on') { $back('sent'); return; }
        $tok = bin2hex(random_bytes(16));
        $row = ['email' => $mail, 'status' => 'pending', 'token' => $tok, 'created' => date('c'), 'confirmed' => '', 'src' => substr((string)($_POST['src'] ?? ''), 0, 20), 'lang' => lang(), 'ip_hash' => substr(hash('sha256', ip()), 0, 16)];
        if ($found !== null) $subs[$found] = $row; else $subs[] = $row;
        subscribers_save($subs);
        $link = shop_url() . '/' . lang() . '/nieuwsbrief/bevestig?t=' . $tok;
        $en = lang() === 'en';
        send_mail($mail, $en ? 'Confirm your wattpack sign-up' : 'Bevestig je aanmelding bij wattpack',
            ($en ? "Hi,\n\nYou (or someone using your address) signed up for emails about wattpack offers. Click to confirm:\n\n$link\n\nDidn't do this? Then ignore this email and you will not hear from us.\n"
                 : "Hoi,\n\nJij (of iemand met jouw adres) heeft zich aangemeld voor mails over acties van wattpack. Klik om te bevestigen:\n\n$link\n\nNiet aangemeld? Negeer dan deze mail; je hoort niets meer van ons.\n") . "\nwattpack · " . settings()['company']);
        $back('sent'); return;
    }
    $tok = (string)($_GET['t'] ?? '');
    if (!preg_match('/^[a-f0-9]{32}$/', $tok)) { $back('err'); return; }
    $subs = subscribers();
    foreach ($subs as &$x) {
        if (!hash_equals($x['token'], $tok)) continue;
        if ($arg === 'bevestig') { $x['status'] = 'on'; $x['confirmed'] = date('c'); subscribers_save($subs); $back('confirmed'); return; }
        if ($arg === 'af') { $x['status'] = 'off'; $x['off'] = date('c'); subscribers_save($subs); $back('off'); return; }
    }
    $back('err');
}
