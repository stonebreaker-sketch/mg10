<?php
$vorname = explode(' ', trim($ich['name']))[0];
$tagName = ['Sonntag', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag'][(int)date('w')];
$heute = date('Y-m-d');
?>
<?php if ($suche === ''): ?>
<section class="hallo">
    <small><?= $tagName ?>, <?= date('d.m.Y') ?></small>
    <h2>Hallo <?= e($vorname) ?>!</h2>
    <?php if ($naechste): ?>
    <a class="hallo-block" href="./?s=stundenplan">
        <span class="hallo-ico"><?= ui_symbol('kalender') ?></span>
        <span class="text">
            <small><?= $naechste['von'] <= $heute ? 'Diese Woche ist Schule' : 'Nächster Schulblock' ?></small>
            <strong><?= date('d.m.', strtotime($naechste['von'])) ?> – <?= date('d.m.Y', strtotime($naechste['bis'])) ?></strong>
        </span>
        <?= ui_symbol('pfeil', 'ico pfeil') ?>
    </a>
    <?php endif ?>
    <?php foreach ($bald as $t): [$tn, $tf] = TERMIN_ARTEN[$t['art']] ?? TERMIN_ARTEN['info']; ?>
    <a class="hallo-termin" href="./?s=stundenplan&amp;tag=<?= e($t['datum']) ?>"><b style="background:<?= $tf ?>"><?= e($tn) ?></b> <?= ['', 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa', 'So'][(int)date('N', strtotime($t['datum']))] ?> <?= date('d.m.', strtotime($t['datum'])) ?>: <?= e(trim($t['fach'] . ($t['fach'] && $t['text'] ? ' – ' : '') . $t['text'])) ?></a>
    <?php endforeach ?>
</section>
<?php endif ?>

<form class="suche" method="get" action="./" role="search">
    <?= ui_symbol('suche') ?>
    <input type="search" name="q" value="<?= e($suche) ?>" placeholder="Blatt oder Thema suchen" aria-label="Suchen">
</form>

<?php if ($suche !== ''): ?>
    <h2 class="abschnitt"><?= count($treffer) ?> Treffer für „<?= e($suche) ?>“</h2>
    <?php if ($treffer): ?>
    <ul class="liste">
        <?php foreach ($treffer as $b): ?><?php $zeigeFach = true; require __DIR__ . '/_blatt.php'; ?><?php endforeach ?>
    </ul>
    <?php else: ?>
    <div class="karte leer-hinweis"><?= ui_symbol('suche', 'ico gross') ?><p>Nichts gefunden. Vielleicht anders schreiben?</p></div>
    <?php endif ?>
    <p class="mitte"><a class="knopf" href="./">Alle Lernfelder</a></p>
<?php else: ?>
    <h2 class="abschnitt">Deine Fächer</h2>
    <ul class="kacheln">
        <?php foreach ($faecherListe as $f): ?>
        <li>
            <a class="fachkachel" href="./?s=fach&amp;id=<?= (int)$f['id'] ?>" style="<?= fach_stil($f['kuerzel']) ?>">
                <span class="fach-ico"><?= fach_symbol($f['kuerzel']) ?></span>
                <span class="fach-kuerzel"><?= e($f['kuerzel']) ?></span>
                <strong><?= e($f['name']) ?></strong>
                <small><?= (int)$f['anzahl'] ?> <?= (int)$f['anzahl'] === 1 ? 'Blatt' : 'Blätter' ?></small>
            </a>
        </li>
        <?php endforeach ?>
    </ul>
    <?php if (ist_admin() && !array_sum(array_column($faecherListe, 'anzahl'))): ?>
        <div class="karte hinweis">Noch keine Blätter. <a href="./?s=admin&amp;b=bestand">Grundbestand einspielen</a></div>
    <?php endif ?>
<?php endif ?>
