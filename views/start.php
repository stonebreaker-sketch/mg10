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
    <p class="mitte"><a class="knopf" href="./">Alle Fächer</a></p>
<?php else: ?>
    <ul class="fachliste">
        <?php foreach ($faecherListe as $f): $n = (int)$f['anzahl']; ?>
        <li>
            <a class="fachzeile-gross" href="./?s=fach&amp;id=<?= (int)$f['id'] ?>" style="<?= fach_stil($f['kuerzel']) ?>">
                <span class="fach-ico"><?= fach_symbol($f['kuerzel']) ?></span>
                <span class="text">
                    <span class="fach-oben"><span class="fach-kuerzel"><?= e($f['kuerzel']) ?></span><span class="fach-zahl"><?= $n ?> <?= $n === 1 ? 'Blatt' : 'Blätter' ?></span></span>
                    <strong><?= e($f['name']) ?></strong>
                    <small><?= $f['aktualisiert'] ? 'Aktualisiert ' . e(wann($f['aktualisiert'])) : 'Noch leer' ?></small>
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
