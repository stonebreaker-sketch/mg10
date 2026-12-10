<section class="fachkopf" style="<?= fach_stil($fach['kuerzel']) ?>" data-fach-gesehen="<?= (int)$fach['id'] ?>" data-stand="<?= e(fach_staende()[(int)$fach['id']] ?? '') ?>">
    <span class="fach-ico gross"><?= fach_symbol($fach['kuerzel']) ?></span>
    <div>
        <?php if ($fach['beschreibung']): ?><p><?= e($fach['beschreibung']) ?></p><?php endif ?>
        <?php $zuletzt = $blaetter ? max(array_map(fn($b) => ($b['geaendert'] ?? '') ?: $b['erstellt'], $blaetter)) : null; ?>
        <small><?= count($blaetter) ?> <?= count($blaetter) === 1 ? 'Blatt' : 'Blätter' ?><?= $zuletzt ? ' · aktualisiert ' . e(wann($zuletzt)) : '' ?></small>
    </div>
</section>

<?php if ($blaetter):
    $mitLeer = count(array_filter($blaetter, fn($b) => $b['datei_leer']));
    $mitLoesung = count(array_filter($blaetter, fn($b) => $b['datei_loesung'])); ?>
<div class="paket karte">
    <a class="paket-haupt" href="paket.php?fach=<?= (int)$fach['id'] ?>" download>
        <span class="paket-ico"><?= ui_symbol('download') ?></span>
        <span class="paket-text"><strong>Ganzes Lernfeld laden</strong><small>ZIP mit <?= $mitLeer + $mitLoesung ?> Dateien</small></span>
    </a>
    <div class="paket-optionen">
        <?php if ($mitLeer): ?><a href="paket.php?fach=<?= (int)$fach['id'] ?>&amp;nur=leer" download>nur leere (<?= $mitLeer ?>)</a><?php endif ?>
        <?php if ($mitLoesung): ?><a href="paket.php?fach=<?= (int)$fach['id'] ?>&amp;nur=loesung" download>nur Lösungen (<?= $mitLoesung ?>)</a><?php endif ?>
    </div>
    <button type="button" class="knopf offline-knopf" data-offline-fach hidden><?= ui_symbol('offline') ?><span>Lernfeld offline speichern</span></button>
</div>

<div class="listen-werkzeug" data-listen-werkzeug>
    <label class="such-feld"><?= ui_symbol('suche') ?><input type="search" placeholder="Blatt suchen" aria-label="Blätter durchsuchen" autocomplete="off" enterkeyhint="search" data-listen-suche></label>
    <div class="sortierung" role="group" aria-label="Sortieren">
        <button type="button" data-sort="neu" aria-pressed="true">Neueste</button>
        <button type="button" data-sort="alt" aria-pressed="false">Älteste</button>
        <button type="button" data-sort="abc" aria-pressed="false">A–Z</button>
    </div>
</div>
<ul class="zeilen blattliste" style="<?= fach_stil($fach['kuerzel']) ?>" data-sortierbar>
    <?php foreach ($blaetter as $b): ?><?php require __DIR__ . '/_blatt.php'; ?><?php endforeach ?>
    <li class="zeilen-leer" hidden>Nichts gefunden.</li>
</ul>
<p class="zeilen-zahl" data-zeilen-zahl hidden></p>
<?php else: ?>
<div class="karte leer-hinweis">
    <?= ui_symbol('leer', 'ico gross') ?>
    <p>Hier gibt es noch keine Blätter.</p>
    <a class="knopf haupt" href="./?s=upload&amp;fach=<?= (int)$fach['id'] ?>"><?= ui_symbol('upload') ?> Blatt hochladen</a>
</div>
<?php endif ?>

<h2 class="abschnitt"><?= ui_symbol('klassenarbeit', 'ico mini') ?> Klassenarbeiten<?php if ($klassenarbeiten): ?> <span class="nb-zahl"><?= count($klassenarbeiten) ?></span><?php endif ?></h2>
<?php if ($klassenarbeiten): ?>
<ul class="zeilen ka-liste" style="<?= fach_stil($fach['kuerzel']) ?>" data-sortierbar>
    <?php foreach ($klassenarbeiten as $k): $kt = $k['titel'] ?: 'Klassenarbeit'; $kd = $k['datum'] ?: ''; ?>
    <li class="zeile" data-such="<?= e(mb_strtolower($kt)) ?>" data-titel="<?= e($kt) ?>" data-datum="<?= e($kd) ?>">
        <div class="zeile-text">
            <strong><?= e($kt) ?></strong>
            <small><?= $kd ? '<time datetime="' . e($kd) . '">' . e(date('d.m.y', strtotime($kd))) . '</time> · ' : '' ?><?= $k['typ'] === 'application/pdf' ? 'PDF' : 'Bild' ?></small>
        </div>
        <div class="zeile-knoepfe">
            <a class="datei mini ka" <?= ansehen_attr((int)$k['id'], 'ka', $kt) ?> aria-label="Klassenarbeit öffnen"><?= ui_symbol('klassenarbeit') ?><span>Öffnen</span></a>
        </div>
    </li>
    <?php endforeach ?>
    <li class="zeilen-leer" hidden>Nichts gefunden.</li>
</ul>
<?php else: ?>
<div class="karte ka-leer">
    <span class="ka-leer-ico"><?= ui_symbol('klassenarbeit') ?></span>
    <p>Noch keine Klassenarbeit. Lade deine im <a href="./?s=konto">Notenblatt</a> mit hoch, ohne Namen und Note.</p>
</div>
<?php endif ?>
