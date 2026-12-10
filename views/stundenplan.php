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

<?php
// Raster: Zeilen sind Zeitfenster, damit alle Tage bündig stehen. Zoom in drei Stufen (Knöpfe oder zwei Finger).
$slots = array_values(array_unique(array_column($stunden, 'von')));
sort($slots);
$hatTermine = false;
if ($start) foreach ($tage as $nr => $_) if (!empty($termineTag[date('Y-m-d', strtotime('+' . ($nr - 1) . ' days', $start))])) $hatTermine = true;
$ersteZeile = $hatTermine ? 3 : 2;
?>
<div class="zoomleiste">
    <div class="woche-titel">
        <strong><?= $aktuell ? date('j.', strtotime($aktuell['von'])) . '–' . date('j.', strtotime($aktuell['bis'])) . ' ' . ['', 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'][(int)date('n', strtotime($aktuell['bis']))] : 'Wochenplan' ?></strong>
        <?php if ($aktuell): ?><small><?= $inWoche ? 'Diese Woche' : 'Nächster Block' ?> · KW <?= (int)$aktuell['kw'] ?><?= $aktuell['hinweis'] ? ' · ' . e($aktuell['hinweis']) : '' ?></small><?php endif ?>
    </div>
    <div class="zoomknoepfe" role="group" aria-label="Zoom">
        <button type="button" class="knopf pille rund" data-zoom="-1" aria-label="Verkleinern">−</button>
        <button type="button" class="knopf pille rund" data-zoom="1" aria-label="Vergrößern">+</button>
    </div>
</div>
<div class="raster-huelle" data-stufe="3">
<div class="raster">
    <div class="raster-ecke" style="grid-row:1;grid-column:1"></div>
    <?php foreach ($tage as $nr => [$kurz, $lang]): $datum = $start ? date('Y-m-d', strtotime('+' . ($nr - 1) . ' days', $start)) : null; ?>
    <div class="raster-kopf<?= $datum === $heute ? ' heute' : '' ?>" style="grid-row:1;grid-column:<?= $nr + 1 ?>"<?= $datum ? ' data-termin data-datum="' . $datum . '" data-fach="" data-titel="' . $lang . ', ' . date('d.m.', strtotime($datum)) . '" data-info="' . (empty($proTag[$nr]) ? 'kein Unterricht' : e(min(array_column($proTag[$nr], 'von')) . '–' . max(array_column($proTag[$nr], 'bis')) . ' Uhr · ganzer Tag')) . '" role="button" tabindex="0"' : '' ?>><strong><span class="lang"><?= $lang ?></span><span class="kurz"><?= $kurz ?></span></strong><?php if ($datum): ?><small><span class="lang"><?= date('d.m.', strtotime($datum)) ?></span><span class="kurz"><?= date('j.', strtotime($datum)) ?></span></small><?php endif ?></div>
    <?php if ($hatTermine): ?><div class="raster-termine" style="grid-row:2;grid-column:<?= $nr + 1 ?>"><?php foreach ($termineTag[$datum] ?? [] as $t): [$tn, $tf, $th] = TERMIN_ARTEN[$t['art']] ?? TERMIN_ARTEN['info']; ?><span class="termin-mini" style="--t:<?= $tf ?>;--th:<?= $th ?>"><?= e($t['art'] === 'klassenarbeit' ? 'Arbeit' : $tn) ?></span><?php echo $terminKarte($t); endforeach ?></div><?php endif ?>
    <?php endforeach ?>
    <?php
    $slotBis = [];
    foreach ($slots as $von) { $b = array_count_values(array_column(array_filter($stunden, fn($x) => $x['von'] === $von), 'bis')); arsort($b); $slotBis[$von] = array_key_first($b); }
    foreach ($slots as $i => $von): ?>
    <div class="raster-zeit" style="grid-row:<?= $ersteZeile + $i ?>;grid-column:1"><strong><?= e($von) ?></strong><small><?= e($slotBis[$von]) ?></small></div>
    <?php endforeach ?>
    <?php $schlussZeile = $ersteZeile + count($slots); ?>
    <div class="raster-zeit schluss-label" style="grid-row:<?= $schlussZeile ?>;grid-column:1"><small>Schluss</small></div>
    <?php foreach ($tage as $nr => $_): $ende = max(array_column($proTag[$nr] ?? [['bis' => '']], 'bis')); ?>
    <div class="schluss" style="grid-row:<?= $schlussZeile ?>;grid-column:<?= $nr + 1 ?>"><?= $ende ? '<span class="lang">Schluss </span>' . e($ende) : '–' ?></div>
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
    <div class="zelle<?= $laeuft ? ' laeuft' : '' ?><?= $faellt ? ' faellt' : '' ?>"<?= $datum ? ' data-termin data-datum="' . $datum . '" data-fach="' . e($s['fach']) . '" data-titel="' . e($s['fach']) . ' · ' . $tage[$nr][0] . ' ' . date('d.m.', strtotime($datum)) . '" data-info="' . e($s['von'] . '–' . $s['bis'] . ' Uhr · ' . $s['lehrer'] . ($s['raum'] ? ' · Raum ' . $s['raum'] : '')) . '" role="button" tabindex="0"' : '' ?> style="grid-row:<?= $ersteZeile + $i ?> / span <?= max(1, $spanne) ?>;grid-column:<?= $nr + 1 ?>;<?= fach_stil($s['fach']) ?>">
        <div class="zelle-kopf">
            <span class="fach-ico klein"><?= fach_symbol($s['fach']) ?></span>
            <span class="zelle-zeit"><?= e($s['von']) ?>–<?= e($s['bis']) ?></span>
        </div>
        <strong><?= e($s['fach']) ?><?php if ($faellt): ?> <em class="marke-mini grau">fällt aus</em><?php elseif ($ka): ?> <em class="marke-mini rot">Arbeit</em><?php elseif ($laeuft): ?> <em class="marke-mini">jetzt</em><?php endif ?></strong>
        <?php if (str_starts_with($k, 'LF') && isset($namen[$k])): ?><small class="lf-name"><?= e($namen[$k]) ?></small><?php endif ?>
        <span class="angaben"><span><?= ui_symbol('person', 'ico mini') ?><?= e($s['lehrer']) ?></span><?php if ($s['raum']): ?><span><?= ui_symbol('ort', 'ico mini') ?><?= e($s['raum']) ?></span><?php endif ?></span>
        <small class="lehrer-kurz"><?= e($s['lehrer']) ?></small>
    </div>
    <?php endforeach ?>
</div>
</div>
<p class="fussnote mitte">Tippe auf eine Stunde, um eine Klassenarbeit, einen Ausfall, eine Info oder ein Event einzutragen.</p>

<?php if ($alleTermine): $beitraege = beitraege(array_column(array_filter($alleTermine, fn($t) => $t['art'] === 'event'), 'id'));
    $tDateien = termin_dateien(array_column(array_filter($alleTermine, fn($t) => $t['art'] === 'klassenarbeit'), 'id')); ?>
<h2 class="abschnitt">Termine</h2>
<div class="terminliste">
    <?php foreach ($alleTermine as $t): ?>
    <?php if ($t['art'] === 'klassenarbeit'):
        $dl = $tDateien[(int)$t['id']] ?? [];
        $darf = (int)$t['benutzer_id'] === (int)$ich['id'] || $ich['rolle'] === 'admin'; ?>
    <section class="arbeit karte" id="termin-<?= (int)$t['id'] ?>">
        <div class="event-kopf">
            <span class="termin-datum"><strong><?= date('d.', strtotime($t['datum'])) ?></strong><small><?= ['', 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa', 'So'][(int)date('N', strtotime($t['datum']))] ?></small></span>
            <div class="text"><span class="termin-art arbeit-art">Klassenarbeit</span><strong><?= e(trim($t['fach'] . ($t['fach'] && $t['text'] ? ': ' : '') . $t['text'])) ?></strong><small>von <?= e($t['von_name'] ?? '–') ?></small></div>
            <?php if ($darf): ?><form method="post" data-frage="Klassenarbeit mit allen Dateien löschen?"><?= csrf_feld() ?><input type="hidden" name="aktion" value="termin_loeschen"><input type="hidden" name="id" value="<?= (int)$t['id'] ?>"><button class="knopf pille rund" aria-label="Löschen">✕</button></form><?php endif ?>
        </div>
        <h3 class="arbeit-titel">Was kommt dran?</h3>
        <?php if (trim($t['themen']) !== ''): ?><div class="themen"><?= nl2br(e($t['themen'])) ?></div>
        <?php else: ?><p class="hinweis klein">Noch nichts eingetragen. Weißt du es? Trag es unten ein.</p><?php endif ?>
        <?php if ($dl): ?>
        <div class="dateien arbeit-dateien">
            <?php foreach ($dl as $d): $darfD = (int)$d['benutzer_id'] === (int)$ich['id'] || $ich['rolle'] === 'admin'; ?>
            <div class="datei-zeile">
                <a class="datei leer" <?= ansehen_attr((int)$d['id'], 'termin', pathinfo($d['original'], PATHINFO_FILENAME)) ?>>
                    <span class="datei-ico"><?= ui_symbol('leer') ?></span>
                    <span class="datei-text"><strong><?= e(pathinfo($d['original'], PATHINFO_FILENAME)) ?></strong><small><?= $d['typ'] === 'application/pdf' ? 'PDF' : 'Bild' ?> · von <?= e($d['name'] ?? '–') ?> · öffnen</small></span>
                </a>
                <?php if ($darfD): ?><form method="post" data-frage="Datei löschen?"><?= csrf_feld() ?><input type="hidden" name="aktion" value="termin_datei_loeschen"><input type="hidden" name="id" value="<?= (int)$d['id'] ?>"><button class="knopf pille rund" aria-label="Datei löschen">✕</button></form><?php endif ?>
            </div>
            <?php endforeach ?>
        </div>
        <?php endif ?>
        <details class="arbeit-bearbeiten">
            <summary><?= ui_symbol('stift') ?> <?= trim($t['themen']) !== '' ? 'Themen ändern' : 'Themen eintragen' ?></summary>
            <form method="post" class="formular">
                <?= csrf_feld() ?><input type="hidden" name="aktion" value="themen"><input type="hidden" name="termin" value="<?= (int)$t['id'] ?>">
                <textarea name="themen" rows="4" maxlength="2000" placeholder="z. B. Blende und Schärfentiefe, AB1 bis AB3, Formel B/G = f/a" aria-label="Was kommt dran?"><?= e($t['themen']) ?></textarea>
                <button class="knopf haupt">Speichern</button>
            </form>
        </details>
        <form method="post" enctype="multipart/form-data" class="arbeit-upload">
            <?= csrf_feld() ?><input type="hidden" name="aktion" value="termin_datei"><input type="hidden" name="termin" value="<?= (int)$t['id'] ?>">
            <label class="knopf pille datei-waehlen"><?= ui_symbol('upload') ?><span>Themenzettel oder Foto hochladen</span><input type="file" name="dateien[]" accept="application/pdf,image/jpeg,image/png" multiple data-autosenden></label>
        </form>
    </section>
    <?php continue; endif ?>
    <?php if ($t['art'] === 'event'):
        $liste = $beitraege[(int)$t['id']] ?? [];
        $meins = ''; foreach ($liste as $x) if ((int)$x['benutzer_id'] === (int)$ich['id']) $meins = $x['text'];
        $darf = (int)$t['benutzer_id'] === (int)$ich['id'] || $ich['rolle'] === 'admin'; ?>
    <section class="event karte" id="termin-<?= (int)$t['id'] ?>">
        <div class="event-kopf">
            <span class="termin-datum"><strong><?= date('d.', strtotime($t['datum'])) ?></strong><small><?= ['', 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa', 'So'][(int)date('N', strtotime($t['datum']))] ?></small></span>
            <div class="text"><span class="termin-art event-art">Event</span><strong><?= e(trim($t['fach'] . ($t['fach'] && $t['text'] ? ': ' : '') . $t['text'])) ?></strong><small>von <?= e($t['von_name'] ?? '–') ?> · <?= count($liste) ?> <?= count($liste) === 1 ? 'Eintrag' : 'Einträge' ?></small></div>
            <?php if ($darf): ?><form method="post" data-frage="Event mit allen Einträgen löschen?"><?= csrf_feld() ?><input type="hidden" name="aktion" value="termin_loeschen"><input type="hidden" name="id" value="<?= (int)$t['id'] ?>"><button class="knopf pille rund" aria-label="Löschen">✕</button></form><?php endif ?>
        </div>
        <?php if ($liste): ?>
        <ul class="mitbring">
            <?php foreach ($liste as $x): ?><li<?= (int)$x['benutzer_id'] === (int)$ich['id'] ? ' class="ich"' : '' ?>><span class="avatar-mini"><?= e(mb_strtoupper(mb_substr($x['name'], 0, 1))) ?></span><strong><?= e($x['name']) ?></strong><span><?= e($x['text']) ?></span><?php if ($ich['rolle'] === 'admin' && (int)$x['benutzer_id'] !== (int)$ich['id']): ?><form method="post" class="mitbring-weg" data-frage="Eintrag von <?= e($x['name']) ?> entfernen?"><?= csrf_feld() ?><input type="hidden" name="aktion" value="beitrag_loeschen"><input type="hidden" name="id" value="<?= (int)$x['id'] ?>"><button class="knopf pille rund klein" aria-label="Eintrag entfernen">✕</button></form><?php endif ?></li><?php endforeach ?>
        </ul>
        <?php else: ?><p class="hinweis klein">Noch hat sich niemand eingetragen.</p><?php endif ?>
        <form method="post" class="mitbring-form">
            <?= csrf_feld() ?><input type="hidden" name="aktion" value="beitrag"><input type="hidden" name="termin" value="<?= (int)$t['id'] ?>">
            <input name="text" maxlength="120" value="<?= e($meins) ?>" placeholder="Ich bringe mit …" aria-label="Was bringst du mit?">
            <button class="knopf haupt"><?= $meins ? 'Ändern' : 'Eintragen' ?></button>
        </form>
        <?php if ($meins): ?><form method="post" class="rechts"><?= csrf_feld() ?><input type="hidden" name="aktion" value="beitrag"><input type="hidden" name="termin" value="<?= (int)$t['id'] ?>"><input type="hidden" name="text" value=""><button class="link-knopf">Meinen Eintrag entfernen</button></form><?php endif ?>
    </section>
    <?php continue; endif ?>
    <div class="termin-zeile"><span class="termin-datum"><strong><?= date('d.', strtotime($t['datum'])) ?></strong><small><?= ['', 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa', 'So'][(int)date('N', strtotime($t['datum']))] ?></small></span><?= $terminKarte($t) ?></div>
    <?php endforeach ?>
</div>
<?php endif ?>

<?php if ($zukunft): ?>
<details class="wochen-klapp">
    <summary>Nächste Schulwochen</summary>
    <ul class="liste wochen">
        <?php foreach ($zukunft as $w): ?>
        <li class="<?= $aktuell && $w['id'] === $aktuell['id'] ? 'jetzt' : '' ?>">
            <span class="kw">KW <?= (int)$w['kw'] ?></span>
            <span class="text"><strong><?= date('d.m.', strtotime($w['von'])) ?> – <?= date('d.m.Y', strtotime($w['bis'])) ?></strong>
            <?php if ($w['hinweis']): ?><small><?= e($w['hinweis']) ?></small><?php endif ?></span>
        </li>
        <?php endforeach ?>
    </ul>
</details>
<?php endif ?>

<dialog class="sheet" id="terminDialog">
    <form method="post" class="formular" enctype="multipart/form-data">
        <?= csrf_feld() ?><input type="hidden" name="aktion" value="termin"><input type="hidden" name="datum"><input type="hidden" name="fach">
        <div class="sheet-kopf"><div><strong data-titel>Termin</strong><small class="sheet-info" data-info></small></div><button type="button" class="knopf pille rund" data-schliessen aria-label="Schließen">✕</button></div>
        <div class="artwahl">
            <?php foreach (TERMIN_ARTEN as $k => [$n, $farbe, $hell]): ?>
            <label style="--t:<?= $farbe ?>;--th:<?= $hell ?>"><input type="radio" name="art" value="<?= $k ?>" <?= $k === 'klassenarbeit' ? 'checked' : '' ?>><span><?= $n ?></span></label>
            <?php endforeach ?>
        </div>
        <input name="text" maxlength="200" placeholder="Notiz, z. B. Thema, Raum oder „Filmtag mit Frühstück“" aria-label="Notiz">
        <div class="arbeit-felder">
            <textarea name="themen" rows="3" maxlength="2000" placeholder="Was kommt dran? (geht auch später)" aria-label="Was kommt dran?"></textarea>
            <label class="knopf pille datei-waehlen"><?= ui_symbol('upload') ?><span data-dateiname>Themenzettel anhängen (PDF/Foto)</span><input type="file" name="dateien[]" accept="application/pdf,image/jpeg,image/png" multiple></label>
        </div>
        <p class="hinweis klein event-tipp">Bei „Event“ kann sich jeder mit einer Mitbringliste eintragen.</p>
        <button class="knopf haupt gross">Eintragen</button>
    </form>
</dialog>
