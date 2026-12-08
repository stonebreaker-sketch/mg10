<section class="fachkopf" style="<?= fach_stil($fach['kuerzel']) ?>">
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
