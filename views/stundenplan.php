<?php
$heute = date('Y-m-d');
$aktuell = null;
foreach ($wochen as $w) if ($w['bis'] >= $heute) { $aktuell = $w; break; }
$tage = [1 => 'Montag', 2 => 'Dienstag', 3 => 'Mittwoch', 4 => 'Donnerstag', 5 => 'Freitag'];
$proTag = [];
foreach ($stunden as $s) $proTag[(int)$s['tag']][] = $s;
?>
<?php if ($aktuell): ?>
<div class="karte naechste">
    <small><?= $aktuell['von'] <= $heute ? 'Diese Woche Schule' : 'Nächster Schulblock' ?></small>
    <strong><?= date('d.m.', strtotime($aktuell['von'])) ?> – <?= date('d.m.Y', strtotime($aktuell['bis'])) ?></strong>
    <?php if ($aktuell['hinweis']): ?><span class="marke"><?= e($aktuell['hinweis']) ?></span><?php endif ?>
</div>
<?php endif ?>

<h2 class="abschnitt">Wochenplan</h2>
<div class="woche">
    <?php foreach ($tage as $nr => $tag): ?>
    <section class="tag">
        <h3><?= $tag ?></h3>
        <?php foreach ($proTag[$nr] ?? [] as $s): ?>
        <div class="stunde">
            <span class="zeit"><?= e($s['von']) ?>–<?= e($s['bis']) ?></span>
            <strong><?= e($s['fach']) ?></strong>
            <small><?= e($s['lehrer']) ?><?= $s['raum'] ? ' · ' . e($s['raum']) : '' ?></small>
        </div>
        <?php endforeach ?>
    </section>
    <?php endforeach ?>
</div>

<h2 class="abschnitt">Schulwochen 2026/27 (Block A)</h2>
<ul class="liste wochen">
    <?php foreach ($wochen as $w): ?>
    <li class="<?= $w['bis'] < $heute ? 'vorbei' : '' ?><?= $aktuell && $w['id'] === $aktuell['id'] ? ' jetzt' : '' ?>">
        <span>KW <?= (int)$w['kw'] ?></span>
        <strong><?= date('d.m.', strtotime($w['von'])) ?> – <?= date('d.m.Y', strtotime($w['bis'])) ?></strong>
        <?php if ($w['hinweis']): ?><small><?= e($w['hinweis']) ?></small><?php endif ?>
    </li>
    <?php endforeach ?>
</ul>
<p class="fussnote">Quelle: Blockplan EMT 2026/27 und Untis. Ferien: Herbst 05.–16.10., Weihnachten 21.12.–01.01., Fastnacht 08.–12.02., Ostern 30.03.–09.04., Sommer ab 28.06.</p>
