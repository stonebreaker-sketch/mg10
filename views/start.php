<form class="suche" method="get" action="./" role="search">
    <input type="search" name="q" value="<?= e($suche) ?>" placeholder="Blatt oder Thema suchen" aria-label="Suchen">
</form>

<?php if ($suche !== ''): ?>
    <h2 class="abschnitt"><?= count($treffer) ?> Treffer für „<?= e($suche) ?>“</h2>
    <?php if ($treffer): ?>
    <ul class="liste">
        <?php foreach ($treffer as $b): ?><?php $zeigeFach = true; require __DIR__ . '/_blatt.php'; ?><?php endforeach ?>
    </ul>
    <?php endif ?>
    <p><a href="./">Alle Lernfelder</a></p>
<?php else: ?>
    <ul class="liste faecher">
        <?php foreach ($faecherListe as $f): ?>
        <li>
            <a class="zeile" href="./?s=fach&id=<?= (int)$f['id'] ?>">
                <span class="kuerzel"><?= e($f['kuerzel']) ?></span>
                <span class="text">
                    <strong><?= e($f['name']) ?></strong>
                    <?php if ($f['beschreibung']): ?><small><?= e($f['beschreibung']) ?></small><?php endif ?>
                </span>
                <span class="zahl"><?= (int)$f['anzahl'] ?></span>
            </a>
        </li>
        <?php endforeach ?>
    </ul>
    <?php if (ist_admin() && !array_sum(array_column($faecherListe, 'anzahl'))): ?>
        <div class="karte hinweis">Noch keine Blätter. <a href="./?s=admin&b=bestand">Grundbestand einspielen</a></div>
    <?php endif ?>
<?php endif ?>
