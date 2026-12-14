<?php
/* Waarom wattpack: één aanspreekpunt, je wettelijke rechten en hoe we werken. */
$s = settings(); $en = lang() === 'en'; $days = h($s['delivery_days']);
page_head(t('why_h') . ' · wattpack', $en ? 'One point of contact for your battery and its warranty: wattpack.' : 'Eén aanspreekpunt voor je batterij en de garantie: wattpack.', 'p-why');
$pts = $en ? [
  ['One point of contact', 'Bought from wattpack? Then we are your point of contact, from advice to delivery and beyond. You never have to chase a manufacturer abroad yourself. We handle the warranty claim with the brand for you.'],
  ['Your rights, in plain words', 'Under Dutch law the seller is responsible for a product doing what you may reasonably expect (Article 7:17 of the Dutch Civil Code). If a defect appears within one year of delivery, it is presumed to have been there from the start, unless we prove otherwise. The manufacturer\'s warranty comes on top of these rights and never replaces them.'],
  ['Honest advice', 'Every battery shows its price per kWh, what you still need and whether an installer is required. Our calculator sometimes simply advises a smaller battery, or tells you a battery hardly pays off in your situation.'],
  ['Delivered to your home', "We agree a moment with you and deliver your order to your home in the Netherlands, within $days after payment. Prefer to pick it up yourself? That is possible too."],
  ['14 days to change your mind', 'Changed your mind? You have 14 days after receipt to withdraw, as the law says. Our withdrawal page explains how it works.'],
  ['Secure payment', 'You pay via Mollie with iDEAL, Bancontact or credit card. We never see your bank or card details.'],
] : [
  ['Eén aanspreekpunt', 'Gekocht bij wattpack? Dan zijn wij je aanspreekpunt, van advies tot aflevering en daarna. Je hoeft nooit zelf achter een fabrikant in het buitenland aan. Wij regelen de garantieclaim met het merk voor je.'],
  ['Je rechten, gewoon uitgelegd', 'Volgens de wet is de verkoper verantwoordelijk dat een product doet wat je ervan mag verwachten (artikel 7:17 Burgerlijk Wetboek). Komt er binnen een jaar na levering een gebrek aan het licht, dan wordt aangenomen dat het er vanaf het begin al was, tenzij wij het tegendeel aantonen. De fabrieksgarantie komt daar bovenop en vervangt die rechten nooit.'],
  ['Eerlijk advies', 'Bij elke batterij zie je de prijs per kWh, wat je nog nodig hebt en of er een installateur bij moet. Onze rekenhulp adviseert soms gewoon een kleinere batterij, of zegt eerlijk dat een batterij in jouw situatie weinig oplevert.'],
  ['Thuis afgeleverd', "We spreken samen een moment af en leveren je bestelling bij je thuis af, in Nederland en binnen $days na betaling. Liever zelf afhalen? Dat kan ook."],
  ['14 dagen bedenktijd', 'Toch niet tevreden? Je hebt 14 dagen na ontvangst om van de koop af te zien, zoals de wet zegt. Op onze herroepingspagina lees je hoe dat werkt.'],
  ['Veilig betalen', 'Je betaalt via Mollie met iDEAL, Bancontact of creditcard. Wij zien je bank- of kaartgegevens nooit.'],
];
?>
<section class="band edu-head calc-head">
  <div class="wrap calc-head-in">
    <div><span class="eyebrow">wattpack</span><h1><?= t('why_h') ?></h1><p class="lead"><?= $en ? 'One shop, one point of contact. If something is wrong with your battery, you call on us and we sort it out.' : 'Eén winkel, één aanspreekpunt. Is er iets met je batterij, dan klop je bij ons aan en regelen wij het.' ?></p></div>
  </div>
</section>
<section class="band light">
  <div class="wrap why-grid">
    <div class="why-list">
      <?php foreach ($pts as $i => [$hh, $p]): ?>
      <div class="why-pt"><span class="why-n"><?= $i + 1 ?></span><div><h2 class="h3"><?= h($hh) ?></h2><p><?= h($p) ?></p></div></div>
      <?php endforeach; ?>
      <?= volt_tip('why') ?>
      <p><a class="btn btn-amber" href="<?= u('shop') ?>"><?= t('nav_shop') ?> →</a> <a class="btn btn-ghost" href="<?= u('herroeping') ?>"><?= t('pg_withdraw') ?></a></p>
    </div>
    <div class="why-photos">
      <?= site_photo('woonkamer', '', '', true) ?>
      <?= site_photo('installateur') ?>
      <p class="idline"><?= $en ? 'wattpack is part of' : 'wattpack is onderdeel van' ?> <?= h($s['company']) ?><?= $s['kvk'] ? ' · ' . t('kvk') . ' ' . h($s['kvk']) : '' ?> · <a href="mailto:<?= h($s['email']) ?>"><?= h($s['email']) ?></a></p>
    </div>
  </div>
</section>
<?php page_foot();
