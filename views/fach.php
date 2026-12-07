<section class="fachkopf" style="<?= fach_stil($fach['kuerzel']) ?>">
    <span class="fach-ico gross"><?= fach_symbol($fach['kuerzel']) ?></span>
    <div>
        <span class="fach-kuerzel"><?= e($fach['kuerzel']) ?></span>
        <?php if ($fach['beschreibung']): ?><p><?= e($fach['beschreibung']) ?></p><?php endif ?>
        <?php $zuletzt = $blaetter ? max(array_map(fn($b) => ($b['geaendert'] ?? '') ?: $b['erstellt'], $blaetter)) : null; ?>
        <small><?= count($blaetter) ?> <?= count($blaetter) === 1 ? 'Blatt' : 'Blätter' ?><?= $zuletzt ? ' · aktualisiert ' . e(wann($zuletzt)) : '' ?></small>
    </div>
</section>

<?php if ($blaetter): ?>
<ul class="liste" style="<?= fach_stil($fach['kuerzel']) ?>">
    <?php foreach ($blaetter as $b): ?><?php $zeigeFach = false; require __DIR__ . '/_blatt.php'; ?><?php endforeach ?>
</ul>
<?php else: ?>
<div class="karte leer-hinweis">
    <?= ui_symbol('leer', 'ico gross') ?>
    <p>Hier gibt es noch keine Blätter.</p>
    <a class="knopf haupt" href="./?s=upload&amp;fach=<?= (int)$fach['id'] ?>"><?= ui_symbol('upload') ?> Blatt hochladen</a>
</div>
<?php endif ?>
