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
    <a class="knopf haupt gross breit-voll" href="paket.php?fach=<?= (int)$fach['id'] ?>" download><?= ui_symbol('download') ?> Ganzes Lernfeld herunterladen</a>
    <div class="paket-optionen">
        <span>ZIP mit <?= $mitLeer + $mitLoesung ?> Dateien</span>
        <?php if ($mitLeer): ?><a href="paket.php?fach=<?= (int)$fach['id'] ?>&amp;nur=leer" download>nur leere (<?= $mitLeer ?>)</a><?php endif ?>
        <?php if ($mitLoesung): ?><a href="paket.php?fach=<?= (int)$fach['id'] ?>&amp;nur=loesung" download>nur Lösungen (<?= $mitLoesung ?>)</a><?php endif ?>
    </div>
    <button type="button" class="knopf breit-voll offline-knopf" data-offline-fach hidden><?= ui_symbol('offline') ?><span>Lernfeld offline speichern</span></button>
</div>
<ul class="liste blattliste" style="<?= fach_stil($fach['kuerzel']) ?>">
    <?php foreach ($blaetter as $b): ?><?php $zeigeFach = false; require __DIR__ . '/_blatt.php'; ?><?php endforeach ?>
</ul>
<?php else: ?>
<div class="karte leer-hinweis">
    <?= ui_symbol('leer', 'ico gross') ?>
    <p>Hier gibt es noch keine Blätter.</p>
    <a class="knopf haupt" href="./?s=upload&amp;fach=<?= (int)$fach['id'] ?>"><?= ui_symbol('upload') ?> Blatt hochladen</a>
</div>
<?php endif ?>

<h2 class="abschnitt"><?= ui_symbol('klassenarbeit', 'ico mini') ?> Klassenarbeiten<?php if ($klassenarbeiten): ?> <span class="nb-zahl"><?= count($klassenarbeiten) ?></span><?php endif ?></h2>
<?php if ($klassenarbeiten): ?>
<ul class="liste ka-liste" style="<?= fach_stil($fach['kuerzel']) ?>">
    <?php foreach ($klassenarbeiten as $k): $kt = $k['titel'] ?: 'Klassenarbeit'; ?>
    <li>
        <a class="datei ka" <?= ansehen_attr((int)$k['id'], 'ka', $kt) ?>>
            <span class="datei-ico"><?= ui_symbol('klassenarbeit') ?></span>
            <span class="datei-text"><strong><?= e($kt) ?></strong><small><?= $k['datum'] ? e(date('d.m.Y', strtotime($k['datum']))) . ' · ' : '' ?><?= $k['typ'] === 'application/pdf' ? 'PDF' : 'Bild' ?> öffnen</small></span>
        </a>
    </li>
    <?php endforeach ?>
</ul>
<?php else: ?>
<div class="karte ka-leer">
    <span class="ka-leer-ico"><?= ui_symbol('klassenarbeit') ?></span>
    <p>Noch keine Klassenarbeit. Lade deine im <a href="./?s=konto">Notenblatt</a> mit hoch, ohne Namen und Note.</p>
</div>
<?php endif ?>
