<?php
$en = lang() === 'en';
$tips = $en ? [
    ['Look at your evening first', 'A battery earns its money between sunset and bedtime. Open your smart meter app and check how much you use from about 6 pm to midnight. That number says more than your annual total.'],
    ['Bigger is not automatically better', 'Rule of thumb: 1 to 1.5 kWh of storage per kWp of solar and per 1,000 kWh of use. Storage that is never full or never empty is money sitting on a shelf.'],
    ['800 W through a socket', 'A plug-in battery may export at most 800 W via a normal socket. Use a circuit without heavy users like a washing machine or oven, or have an electrician fit a dedicated circuit.'],
    ['A cool, dry spot', 'Inside, frost-free, out of direct sun. LFP cells like 10 to 30 °C. Put a smoke detector nearby and keep the space around it free.'],
    ['Your contract matters', 'With a dynamic contract the battery can also charge when power is cheap and discharge when it is expensive, in winter too. With a fixed contract it mainly stores your own solar power.'],
    ['Register it', 'Register the battery free of charge at energieleveren.nl with DigiD and tell your home insurer. It takes ten minutes.'],
    ['A meter makes it smart', 'Without a P1 reader or CT meter the battery does not know what your house uses. With one, it delivers exactly what you need and no more.'],
    ['Count the losses', 'Charging and discharging costs about 10 to 15 percent. Add standby use. Good batteries keep that small, and the calculator takes it into account.'],
] : [
    ['Kijk eerst naar je avond', 'Een batterij verdient zijn geld tussen zonsondergang en bedtijd. Open de app van je slimme meter en kijk hoeveel je gebruikt van ongeveer 18:00 tot middernacht. Dat getal zegt meer dan je jaarverbruik.'],
    ['Groter is niet vanzelf beter', 'Vuistregel: 1 tot 1,5 kWh opslag per kWp panelen en per 1.000 kWh verbruik. Opslag die nooit vol of nooit leeg raakt, is geld dat op de plank ligt.'],
    ['800 W via het stopcontact', 'Een stekkerbatterij mag via een gewoon stopcontact maximaal 800 W terugleveren. Kies een groep zonder wasmachine of oven, of laat een elektricien een eigen groep aanleggen.'],
    ['Koel en droog neerzetten', 'Binnen, vorstvrij en niet in de volle zon. LFP-cellen houden van 10 tot 30 °C. Hang een rookmelder in de buurt en houd de ruimte eromheen vrij.'],
    ['Je contract telt mee', 'Met een dynamisch contract laadt de batterij ook als stroom goedkoop is en levert hij als stroom duur is, ook in de winter. Met een vast contract slaat hij vooral je eigen zonnestroom op.'],
    ['Meld hem aan', 'Meld de batterij gratis aan op energieleveren.nl met DigiD en laat het je opstalverzekeraar weten. Tien minuten werk.'],
    ['Een meter maakt hem slim', 'Zonder P1-lezer of CT-meter weet de batterij niet wat je huis gebruikt. Met zo\'n meter levert hij precies wat je nodig hebt, niet meer.'],
    ['Reken het verlies mee', 'Laden en ontladen kost zo\'n 10 tot 15 procent. Daar komt het sluimerverbruik bij. Goede batterijen houden dat klein, en de rekenhulp rekent ermee.'],
];
$myths = $en ? [
    ['With a home battery you are off the grid.', 0, 'A home battery covers an evening or a day, not a Dutch winter. You stay connected and keep using the grid.'],
    ['After 2027 a battery always pays for itself.', 0, 'It depends on your evening use, your solar panels and your contract. For some homes it is a good step, for others not yet.'],
    ['LFP batteries last thousands of charge cycles.', 1, 'Correct. Most LFP home batteries are rated for 6,000 cycles or more, which is well over ten years of daily use.'],
    ['A plug-in battery does not need to be registered.', 0, 'It does. Register it free at energieleveren.nl, just like solar panels.'],
    ['Every battery gives backup power during an outage.', 0, 'Only batteries with a backup or emergency function. Many plug-in batteries switch off during an outage, for safety.'],
    ['The bigger the battery, the more you save.', 0, 'Only up to what you actually use in the evening. Above that you pay for storage that stays full.'],
    ['With a dynamic contract a battery is useful in winter too.', 1, 'Correct. It charges at night or on windy days when power is cheap and discharges at the expensive evening peak.'],
    ['You can put a plug-in battery on any circuit, next to the washing machine.', 0, 'Better not. Together with heavy appliances the circuit can be overloaded. Choose a quiet circuit or a dedicated one.'],
] : [
    ['Met een thuisbatterij ben je van het net af.', 0, 'Een thuisbatterij overbrugt een avond of een dag, geen Hollandse winter. Je blijft aangesloten en gebruikt het net gewoon.'],
    ['Na 2027 verdient een batterij zich altijd terug.', 0, 'Dat hangt af van je avondverbruik, je panelen en je contract. Voor het ene huis een goede stap, voor het andere nog niet.'],
    ['Een LFP-batterij gaat duizenden laadcycli mee.', 1, 'Klopt. De meeste LFP-thuisbatterijen zijn getest op 6.000 cycli of meer. Dat is ruim tien jaar dagelijks gebruik.'],
    ['Een stekkerbatterij hoef je niet aan te melden.', 0, 'Wel. Je meldt hem gratis aan op energieleveren.nl, net als zonnepanelen.'],
    ['Elke batterij geeft noodstroom bij een stroomstoring.', 0, 'Alleen batterijen met een noodstroomfunctie. Veel stekkerbatterijen schakelen bij een storing juist uit, voor de veiligheid.'],
    ['Hoe groter de batterij, hoe meer je bespaart.', 0, 'Alleen tot wat je \'s avonds echt gebruikt. Daarboven betaal je voor opslag die vol blijft staan.'],
    ['Met een dynamisch contract is een batterij ook in de winter nuttig.', 1, 'Klopt. Hij laadt \'s nachts of op winderige dagen als stroom goedkoop is en levert in de dure avondpiek.'],
    ['Een stekkerbatterij kan op elke groep, ook naast de wasmachine.', 0, 'Liever niet. Samen met zware apparaten kan de groep overbelast raken. Kies een rustige groep of een eigen groep.'],
];
page_head(t('tips_h') . ' · wattpack', t('tips_p'), 'p-tips');
?>
<section class="band edu-head tips-head">
  <div class="wrap tips-head-in">
    <div><span class="eyebrow">8 + 8</span><h1><?= t('tips_h') ?></h1><p class="lead"><?= t('tips_p') ?></p></div>
    <div class="tipbat" aria-label="<?= t('tips_meter') ?>"><div class="tipbat-in"><?php for ($i = 0; $i < 8; $i++): ?><i data-cell="<?= $i ?>"></i><?php endfor; ?></div><b><span data-tippct>0</span>% <?= t('tips_meter') ?></b></div>
  </div>
</section>
<section class="band light">
  <div class="wrap">
    <ol class="tips" data-tips>
      <?php foreach ($tips as $i => [$h, $p]): ?>
      <li><details data-tip="<?= $i ?>"><summary><span class="tipn"><?= $i + 1 ?></span><b><?= h($h) ?></b></summary><p><?= h($p) ?></p></details></li>
      <?php endforeach; ?>
    </ol>
    <p class="btns-c"><button type="button" class="btn btn-light btn-sm" data-tips-reset><?= t('reset_tips') ?></button></p>
    <p class="tipfull" data-tipfull hidden><img src="/assets/img/kat-rond.webp" alt="" width="64" height="64"> <?= t('tips_full') ?></p>
  </div>
</section>
<section class="band petrol quiz-band">
  <div class="wrap">
    <h2 class="h2"><?= t('quiz_h') ?></h2><p><?= t('quiz_p') ?> <b class="qscore" data-qscore hidden></b> <button type="button" class="btn btn-sm btn-amber" data-quiz-reset><?= t('reset_quiz') ?></button></p>
    <div class="quiz" data-quiz data-total="<?= count($myths) ?>" data-fmt="<?= h(t('q_score')) ?>">
      <?php foreach ($myths as $i => [$q, $true, $why]): ?>
      <div class="qcard" data-q="<?= $i ?>" data-answer="<?= $true ?>">
        <p class="qtext"><?= h($q) ?></p>
        <div class="qbtns"><button type="button" class="btn btn-sm btn-light" data-pick="1"><?= t('q_true') ?></button><button type="button" class="btn btn-sm btn-light" data-pick="0"><?= t('q_myth') ?></button></div>
        <div class="qres" hidden><b class="qverdict"><?= $true ? t('q_true') : t('q_myth') ?>.</b> <span data-right hidden><?= t('q_right') ?></span><span data-wrong hidden><?= t('q_wrong') ?></span> <?= h($why) ?></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<section class="band light"><div class="wrap btns-c"><a class="btn btn-amber" href="<?= u('calculator') ?>"><?= t('hero_cta2') ?> →</a> <a class="btn btn-dark" href="<?= u('shop?type=stekker') ?>"><?= t('types_stekker') ?></a></div></section>
<?php page_foot();
