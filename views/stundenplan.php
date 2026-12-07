<?php
$heute = date('Y-m-d');
$aktuell = null;
foreach ($wochen as $w) if ($w['bis'] >= $heute) { $aktuell = $w; break; }
$tage = [1 => ['Mo', 'Montag'], 2 => ['Di', 'Dienstag'], 3 => ['Mi', 'Mittwoch'], 4 => ['Do', 'Donnerstag'], 5 => ['Fr', 'Freitag']];
$proTag = [];
foreach ($stunden as $s) $proTag[(int)$s['tag']][] = $s;
$start = $aktuell ? strtotime($aktuell['von']) : null;
$inWoche = $aktuell && $aktuell['von'] <= $heute;
$wahl = ($inWoche && (int)date('N') <= 5) ? (int)date('N') : 1;
$gewuenscht = (string)($_GET['tag'] ?? '');
if ($start && preg_match('/^\d{4}-\d{2}-\d{2}$/', $gewuenscht)) {
    $n = (int)round((strtotime($gewuenscht) - $start) / 86400) + 1;
    if ($n >= 1 && $n <= 5) $wahl = $n;
}
$jetztZeit = date('H:i');
$termineTag = [];
foreach ($alleTermine as $t) $termineTag[$t['datum']][] = $t;
$namen = [];
foreach (faecher() as $f) $namen[fach_schluessel($f['kuerzel'])] = $f['name'];
$faecherPlan = array_values(array_unique(array_column($stunden, 'fach')));
$zukunft = array_values(array_filter($wochen, fn($w) => $w['bis'] >= $heute));
$terminKarte = function (array $t) use ($ich): string {
    [$name, $farbe, $hell] = TERMIN_ARTEN[$t['art']] ?? TERMIN_ARTEN['info'];
    $loeschen = ((int)$t['benutzer_id'] === (int)$ich['id'] || $ich['rolle'] === 'admin')
        ? '<form method="post" data-frage="Termin löschen?">' . csrf_feld() . '<input type="hidden" name="aktion" value="termin_loeschen"><input type="hidden" name="id" value="' . (int)$t['id'] . '"><button class="knopf pille rund" aria-label="Löschen">✕</button></form>' : '';
    return '<div class="termin" style="--t:' . $farbe . ';--th:' . $hell . '"><span class="termin-art">' . e($name) . '</span><span class="text"><strong>'
        . e(trim($t['fach'] . ($t['fach'] && $t['text'] ? ': ' : '') . $t['text'])) . '</strong><small>eingetragen von ' . e($t['von_name'] ?? '–') . '</small></span>' . $loeschen . '</div>';
};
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
        <?php foreach ($tage as $nr => [$kurz, $lang]): $datum = $start ? date('Y-m-d', strtotime('+' . ($nr - 1) . ' days', $start)) : null;
            $tt = $datum ? ($termineTag[$datum] ?? []) : [];
            $ka = (bool)array_filter($tt, fn($t) => $t['art'] === 'klassenarbeit'); ?>
        <label class="tagchip<?= $datum === $heute ? ' heute' : '' ?>">
            <input type="radio" name="tag" value="<?= $nr ?>" <?= $nr === $wahl ? 'checked' : '' ?> aria-label="<?= $lang ?>">
            <span><?= $kurz ?></span>
            <?php if ($datum): ?><strong><?= date('j', strtotime($datum)) ?></strong><?php endif ?>
            <?php if ($tt): ?><i class="punkt<?= $ka ? ' rot' : '' ?>" title="<?= count($tt) ?> Termin(e)"></i><?php endif ?>
        </label>
        <?php endforeach ?>
    </div>

    <div class="tage">
        <?php foreach ($tage as $nr => [$kurz, $lang]): $datum = $start ? date('Y-m-d', strtotime('+' . ($nr - 1) . ' days', $start)) : null;
            $tt = $datum ? ($termineTag[$datum] ?? []) : []; ?>
        <section class="tag" data-tag="<?= $nr ?>">
            <h3><?= $lang ?><?php if ($datum): ?><small><?= date('d.m.', strtotime($datum)) ?></small><?php endif ?></h3>
            <?php foreach ($tt as $t) echo $terminKarte($t); ?>
            <?php if (empty($proTag[$nr])): ?><div class="karte leer-hinweis"><p>Kein Unterricht.</p></div><?php endif ?>
            <?php foreach ($proTag[$nr] ?? [] as $s):
                $laeuft = $datum === $heute && $s['von'] <= $jetztZeit && $jetztZeit < $s['bis'];
                $k = fach_schluessel($s['fach']);
                $faellt = $ka = false;
                foreach ($tt as $t) if ($t['fach'] !== '' && fach_schluessel($t['fach']) === $k) { if ($t['art'] === 'ausfall') $faellt = true; if ($t['art'] === 'klassenarbeit') $ka = true; } ?>
            <div class="stunde<?= $laeuft ? ' laeuft' : '' ?><?= $faellt ? ' faellt' : '' ?>" style="<?= fach_stil($s['fach']) ?>">
                <div class="stunde-zeit"><strong><?= e($s['von']) ?></strong><small><?= e($s['bis']) ?></small></div>
                <div class="stunde-block">
                    <span class="fach-ico"><?= fach_symbol($s['fach']) ?></span>
                    <span class="text">
                        <strong><?= e($s['fach']) ?></strong>
                        <?php if (str_starts_with($k, 'LF') && isset($namen[$k])): ?><small class="lf-name"><?= e($namen[$k]) ?></small><?php endif ?>
                        <span class="angaben"><span><?= ui_symbol('person', 'ico mini') ?><?= e($s['lehrer']) ?></span><?php if ($s['raum']): ?><span><?= ui_symbol('ort', 'ico mini') ?><?= e($s['raum']) ?></span><?php endif ?></span>
                    </span>
                    <?php if ($faellt): ?><span class="jetzt-marke grau">fällt aus</span>
                    <?php elseif ($ka): ?><span class="jetzt-marke rot">Arbeit</span>
                    <?php elseif ($laeuft): ?><span class="jetzt-marke">jetzt</span><?php endif ?>
                </div>
            </div>
            <?php endforeach ?>
        </section>
        <?php endforeach ?>
    </div>
</div>

<?php
// Raster für große Bildschirme: Zeilen sind Zeitfenster, damit alle Tage bündig stehen
$slots = array_values(array_unique(array_column($stunden, 'von')));
sort($slots);
$hatTermine = false;
if ($start) foreach ($tage as $nr => $_) if (!empty($termineTag[date('Y-m-d', strtotime('+' . ($nr - 1) . ' days', $start))])) $hatTermine = true;
$ersteZeile = $hatTermine ? 3 : 2;
?>
<div class="raster" aria-hidden="true">
    <div class="raster-ecke" style="grid-row:1;grid-column:1"></div>
    <?php foreach ($tage as $nr => [$kurz, $lang]): $datum = $start ? date('Y-m-d', strtotime('+' . ($nr - 1) . ' days', $start)) : null; ?>
    <div class="raster-kopf<?= $datum === $heute ? ' heute' : '' ?>" style="grid-row:1;grid-column:<?= $nr + 1 ?>"><strong><?= $lang ?></strong><?php if ($datum): ?><small><?= date('d.m.', strtotime($datum)) ?></small><?php endif ?></div>
    <?php if ($hatTermine): ?><div class="raster-termine" style="grid-row:2;grid-column:<?= $nr + 1 ?>"><?php foreach ($termineTag[$datum] ?? [] as $t) echo $terminKarte($t); ?></div><?php endif ?>
    <?php endforeach ?>
    <?php foreach ($slots as $i => $von): ?>
    <div class="raster-zeit" style="grid-row:<?= $ersteZeile + $i ?>;grid-column:1"><strong><?= e($von) ?></strong></div>
    <?php endforeach ?>
    <?php foreach ($stunden as $s):
        $nr = (int)$s['tag']; if ($nr < 1 || $nr > 5) continue;
        $datum = $start ? date('Y-m-d', strtotime('+' . ($nr - 1) . ' days', $start)) : null;
        $i = array_search($s['von'], $slots, true);
        $spanne = count(array_filter($slots, fn($x) => $x >= $s['von'] && $x < $s['bis']));
        $k = fach_schluessel($s['fach']);
        $laeuft = $datum === $heute && $s['von'] <= $jetztZeit && $jetztZeit < $s['bis'];
        $faellt = $ka = false;
        foreach ($datum ? ($termineTag[$datum] ?? []) : [] as $t) if ($t['fach'] !== '' && fach_schluessel($t['fach']) === $k) { if ($t['art'] === 'ausfall') $faellt = true; if ($t['art'] === 'klassenarbeit') $ka = true; } ?>
    <div class="zelle<?= $laeuft ? ' laeuft' : '' ?><?= $faellt ? ' faellt' : '' ?>" style="grid-row:<?= $ersteZeile + $i ?> / span <?= max(1, $spanne) ?>;grid-column:<?= $nr + 1 ?>;<?= fach_stil($s['fach']) ?>">
        <div class="zelle-kopf">
            <span class="fach-ico klein"><?= fach_symbol($s['fach']) ?></span>
            <span class="zelle-zeit"><?= e($s['von']) ?>–<?= e($s['bis']) ?></span>
        </div>
        <strong><?= e($s['fach']) ?><?php if ($faellt): ?> <em class="marke-mini grau">fällt aus</em><?php elseif ($ka): ?> <em class="marke-mini rot">Arbeit</em><?php elseif ($laeuft): ?> <em class="marke-mini">jetzt</em><?php endif ?></strong>
        <?php if (str_starts_with($k, 'LF') && isset($namen[$k])): ?><small class="lf-name"><?= e($namen[$k]) ?></small><?php endif ?>
        <span class="angaben"><span><?= ui_symbol('person', 'ico mini') ?><?= e($s['lehrer']) ?></span><?php if ($s['raum']): ?><span><?= ui_symbol('ort', 'ico mini') ?><?= e($s['raum']) ?></span><?php endif ?></span>
    </div>
    <?php endforeach ?>
</div>

<h2 class="abschnitt">Termine und Änderungen</h2>
<?php if ($alleTermine): ?>
<div class="terminliste">
    <?php foreach ($alleTermine as $t): ?>
    <div class="termin-zeile"><span class="termin-datum"><strong><?= date('d.', strtotime($t['datum'])) ?></strong><small><?= ['', 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa', 'So'][(int)date('N', strtotime($t['datum']))] ?></small></span><?= $terminKarte($t) ?></div>
    <?php endforeach ?>
</div>
<?php else: ?>
<p class="hinweis klein">Noch nichts eingetragen.</p>
<?php endif ?>
<details class="karte eintragen">
    <summary><?= ui_symbol('plus') ?> Termin eintragen</summary>
    <form method="post" class="formular">
        <?= csrf_feld() ?><input type="hidden" name="aktion" value="termin">
        <div class="reihe">
            <label>Datum<input type="date" name="datum" required value="<?= e($start ? date('Y-m-d', strtotime('+' . ($wahl - 1) . ' days', $start)) : $heute) ?>" min="<?= $heute ?>"></label>
            <label>Was?<select name="art"><?php foreach (TERMIN_ARTEN as $k => [$n]): ?><option value="<?= $k ?>"><?= $n ?></option><?php endforeach ?></select></label>
        </div>
        <label>Fach<select name="fach"><option value="">allgemein</option><?php foreach ($faecherPlan as $f): ?><option><?= e($f) ?></option><?php endforeach ?></select></label>
        <label>Notiz<input name="text" maxlength="200" placeholder="z. B. Thema: Kameratechnik, Raum 3AU10, Herr Hack krank"></label>
        <button class="knopf haupt">Eintragen</button>
    </form>
    <p class="hinweis klein">Alle in der Klasse sehen den Eintrag. Löschen kann, wer ihn eingetragen hat, und Jonas.</p>
</details>

<?php if ($zukunft): ?>
<h2 class="abschnitt">Nächste Schulwochen (Block A)</h2>
<ul class="liste wochen">
    <?php foreach ($zukunft as $w): ?>
    <li class="<?= $aktuell && $w['id'] === $aktuell['id'] ? 'jetzt' : '' ?>">
        <span class="kw">KW <?= (int)$w['kw'] ?></span>
        <span class="text"><strong><?= date('d.m.', strtotime($w['von'])) ?> – <?= date('d.m.Y', strtotime($w['bis'])) ?></strong>
        <?php if ($w['hinweis']): ?><small><?= e($w['hinweis']) ?></small><?php endif ?></span>
        <?php if ($aktuell && $w['id'] === $aktuell['id']): ?><span class="status aktiv"><?= $inWoche ? 'jetzt' : 'als Nächstes' ?></span><?php endif ?>
    </li>
    <?php endforeach ?>
</ul>
<?php endif ?>
<p class="fussnote">Quelle: Blockplan EMT 2026/27 und Untis. Ferien: Weihnachten 21.12.–01.01., Fastnacht 08.–12.02., Ostern 30.03.–09.04., Sommer ab 28.06.</p>
