<section class="start-buehne" aria-hidden="true">
    <span class="strahlen"></span><span class="nebel n1"></span><span class="nebel n2"></span><span class="funken"></span>
    <div class="logo-mystisch klein"><span class="aura"></span><img src="assets/icons/logo.jpg?v=2" alt="" width="600" height="600"><span class="lichtschweif"></span></div>
</section>
<form class="suche" method="get" action="./" role="search">
    <?= ui_symbol('suche') ?>
    <input type="search" name="q" value="<?= e($suche) ?>" placeholder="Blatt oder Thema suchen" aria-label="Suchen">
</form>

<?php if ($suche !== ''): ?>
    <h2 class="abschnitt"><?= count($treffer) ?> Treffer für „<?= e($suche) ?>“</h2>
    <?php if ($treffer): ?>
    <ul class="liste blattliste">
        <?php foreach ($treffer as $b): ?><?php $zeigeFach = true; require __DIR__ . '/_blatt.php'; ?><?php endforeach ?>
    </ul>
    <?php else: ?>
    <div class="karte leer-hinweis"><?= ui_symbol('suche', 'ico gross') ?><p>Nichts gefunden. Vielleicht anders schreiben?</p></div>
    <?php endif ?>
    <p class="mitte"><a class="knopf" href="./">Alle Fächer</a></p>
<?php else: ?>
    <?php if (empty($ich['willkommen'])): $vorname = explode(' ', trim($ich['name']))[0]; ?>
    <section class="willkommen karte">
        <h2>Hi <?= e($vorname) ?>! 👋</h2>
        <p>Schön, dass du da bist. Hier sammeln wir alles für die MG10.</p>
        <ul>
            <li style="--w:#2f72c0;--wh:#cfe2f8"><span class="w-ico"><?= ui_symbol('lernfelder') ?></span><span><strong>Lernfelder</strong>Alle Arbeitsblätter, leer und mit Lösung.</span></li>
            <li style="--w:#6d4fc4;--wh:#e0d6f8"><span class="w-ico"><?= ui_symbol('stundenplan') ?></span><span><strong>Stundenplan</strong>Tipp auf eine Stunde und trag Klassenarbeiten, Ausfälle oder Events ein.</span></li>
            <li style="--w:#16866f;--wh:#c6ede1"><span class="w-ico"><?= ui_symbol('upload') ?></span><span><strong>Upload</strong>Neue Blätter hochladen. Sie werden kurz geprüft und dann für alle freigeschaltet.</span></li>
        </ul>
        <form method="post"><?= csrf_feld() ?><input type="hidden" name="aktion" value="willkommen"><button class="knopf haupt gross">Viel Spaß! Los geht's</button></form>
    </section>
    <?php endif ?>
    <?php foreach ($events as $t): $n = count($eventBeitraege[(int)$t['id']] ?? []); ?>
    <a class="event-hinweis" href="./?s=stundenplan#termin-<?= (int)$t['id'] ?>">
        <span class="event-ico"><?= ui_symbol('kalender') ?></span>
        <span class="text"><small>Event · <?= ['', 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa', 'So'][(int)date('N', strtotime($t['datum']))] ?> <?= date('d.m.', strtotime($t['datum'])) ?></small><strong><?= e(trim($t['fach'] . ($t['fach'] && $t['text'] ? ': ' : '') . $t['text']) ?: 'Event') ?></strong><small><?= $n ? $n . ' bringen etwas mit · du auch?' : 'Trag ein, was du mitbringst' ?></small></span>
        <?= ui_symbol('pfeil', 'ico pfeil') ?>
    </a>
    <?php endforeach ?>
    <ul class="fachliste">
        <?php foreach ($faecherListe as $f): $n = (int)$f['anzahl']; ?>
        <li>
            <a class="fachzeile-gross" href="./?s=fach&amp;id=<?= (int)$f['id'] ?>" style="<?= fach_stil($f['kuerzel']) ?>" data-fach="<?= (int)$f['id'] ?>" data-stand="<?= e($staende[(int)$f['id']] ?? '') ?>">
                <span class="fach-ico"><?= fach_symbol($f['kuerzel']) ?></span>
                <span class="text">
                    <span class="fach-oben"><span class="fach-kuerzel"><?= e($f['kuerzel']) ?></span><span class="neu-abzeichen" hidden>Neu</span><span class="fach-zahl"><?= $n ?> <?= $n === 1 ? 'Blatt' : 'Blätter' ?><?php $ka = $kaAnzahl[(int)$f['id']] ?? 0; if ($ka): ?> · <?= $ka ?> <?= $ka === 1 ? 'Klassenarbeit' : 'Klassenarbeiten' ?><?php endif ?></span></span>
                    <strong><?= e($f['name']) ?></strong>
                </span>
                <?= ui_symbol('pfeil', 'ico pfeil') ?>
            </a>
        </li>
        <?php endforeach ?>
    </ul>
    <?php if (ist_admin() && !array_sum(array_column($faecherListe, 'anzahl'))): ?>
        <div class="karte hinweis">Noch keine Blätter. <a href="./?s=admin&amp;b=bestand">Grundbestand einspielen</a></div>
    <?php endif ?>
<?php endif ?>
