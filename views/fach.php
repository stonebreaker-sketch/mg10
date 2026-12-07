<?php if ($fach['beschreibung']): ?><p class="untertitel"><?= e($fach['beschreibung']) ?></p><?php endif ?>

<?php if ($blaetter): ?>
<ul class="liste">
    <?php foreach ($blaetter as $b): ?><?php $zeigeFach = false; require __DIR__ . '/_blatt.php'; ?><?php endforeach ?>
</ul>
<?php else: ?>
<div class="karte leer-hinweis">
    <p>Hier gibt es noch keine Blätter.</p>
    <a class="knopf haupt" href="./?s=upload&amp;fach=<?= (int)$fach['id'] ?>">Blatt hochladen</a>
</div>
<?php endif ?>
