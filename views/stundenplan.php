<?php
$heute = date('Y-m-d');
$aktuell = null;
foreach ($wochen as $w) if ($w['bis'] >= $heute) { $aktuell = $w; break; }
$tage = [1 => ['Mo', 'Montag'], 2 => ['Di', 'Dienstag'], 3 => ['Mi', 'Mittwoch'], 4 => ['Do', 'Donnerstag'], 5 => ['Fr', 'Freitag']];
$proTag = [];
foreach ($stunden as $s) $proTag[(int)$s['tag']][] = $s;
$namen = [];
foreach (faecher() as $f) $namen[fach_schluessel($f['kuerzel'])] = $f['name'];
$start = $aktuell ? strtotime($aktuell['von']) : null;
$inWoche = $aktuell && $aktuell['von'] <= $heute;
$wahl = ($inWoche && (int)date('N') <= 5) ? (int)date('N') : 1;
$jetztZeit = date('H:i');
?>
<?php if ($aktuell): ?>
<section class="hallo klein-hallo">
    <small><?= $inWoche ? 'Diese Woche ist Schule' : 'Nächster Schulblock' ?> · KW <?= (int)$aktuell['kw'] ?></small>
    <h2><?= date('d.m.', strtotime($aktuell['von'])) ?> – <?= date('d.m.Y', strtotime($aktuell['bis'])) ?></h2>
    <?php if ($aktuell['hinweis']): ?><span class="marke"><?= e($aktuell['hinweis']) ?></span><?php endif ?>
</section>
<?php endif ?>

<div class="plan">
    <div class="tagwahl" role="tablist" aria-label="Tag wählen">
        <?php foreach ($tage as $nr => [$kurz, $lang]): $datum = $start ? strtotime('+' . ($nr - 1) . ' days', $start) : null; ?>
        <label class="tagchip<?= $datum && date('Y-m-d', $datum) === $heute ? ' heute' : '' ?>">
            <input type="radio" name="tag" value="<?= $nr ?>" <?= $nr === $wahl ? 'checked' : '' ?> aria-label="<?= $lang ?>">
            <span><?= $kurz ?></span>
            <?php if ($datum): ?><strong><?= date('j', $datum) ?></strong><?php endif ?>
        </label>
        <?php endforeach ?>
    </div>

    <div class="tage">
        <?php foreach ($tage as $nr => [$kurz, $lang]): $datum = $start ? strtotime('+' . ($nr - 1) . ' days', $start) : null; ?>
        <section class="tag" data-tag="<?= $nr ?>">
            <h3><?= $lang ?><?php if ($datum): ?> <small><?= date('d.m.', $datum) ?></small><?php endif ?></h3>
            <?php if (empty($proTag[$nr])): ?><div class="karte leer-hinweis"><p>Kein Unterricht.</p></div><?php endif ?>
            <?php foreach ($proTag[$nr] ?? [] as $s):
                $k = fach_schluessel($s['fach']);
                $laeuft = $datum && date('Y-m-d', $datum) === $heute && $s['von'] <= $jetztZeit && $jetztZeit < $s['bis']; ?>
            <div class="stunde<?= $laeuft ? ' laeuft' : '' ?>" style="<?= fach_stil($s['fach']) ?>">
                <div class="stunde-zeit"><strong><?= e($s['von']) ?></strong><small><?= e($s['bis']) ?></small></div>
                <div class="stunde-block">
                    <span class="fach-ico"><?= fach_symbol($s['fach']) ?></span>
                    <span class="text">
                        <strong><?= e($s['fach']) ?><?= isset($namen[$k]) && $namen[$k] !== $s['fach'] ? ' · ' . e($namen[$k]) : '' ?></strong>
                        <small><?= ui_symbol('person', 'ico mini') ?><?= e($s['lehrer']) ?><?php if ($s['raum']): ?> <?= ui_symbol('ort', 'ico mini') ?><?= e($s['raum']) ?><?php endif ?></small>
                    </span>
                    <?php if ($laeuft): ?><span class="jetzt-marke">jetzt</span><?php endif ?>
                </div>
            </div>
            <?php endforeach ?>
        </section>
        <?php endforeach ?>
    </div>
</div>

<h2 class="abschnitt">Schulwochen 2026/27 (Block A)</h2>
<ul class="liste wochen">
    <?php foreach ($wochen as $w): ?>
    <li class="<?= $w['bis'] < $heute ? 'vorbei' : '' ?><?= $aktuell && $w['id'] === $aktuell['id'] ? ' jetzt' : '' ?>">
        <span class="kw">KW <?= (int)$w['kw'] ?></span>
        <span class="text"><strong><?= date('d.m.', strtotime($w['von'])) ?> – <?= date('d.m.Y', strtotime($w['bis'])) ?></strong>
        <?php if ($w['hinweis']): ?><small><?= e($w['hinweis']) ?></small><?php endif ?></span>
        <?php if ($aktuell && $w['id'] === $aktuell['id']): ?><span class="status aktiv"><?= $inWoche ? 'jetzt' : 'als Nächstes' ?></span><?php elseif ($w['bis'] < $heute): ?><span class="status">vorbei</span><?php endif ?>
    </li>
    <?php endforeach ?>
</ul>
<p class="fussnote">Quelle: Blockplan EMT 2026/27 und Untis. Ferien: Herbst 05.–16.10., Weihnachten 21.12.–01.01., Fastnacht 08.–12.02., Ostern 30.03.–09.04., Sommer ab 28.06.</p>
