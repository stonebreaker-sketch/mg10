<?php /** @var array $b */ ?>
<li class="blatt" id="b<?= (int)$b['id'] ?>">
    <div class="text">
        <strong><?= e($b['titel']) ?></strong>
        <?php if (!empty($zeigeFach)): ?><small><?= e($b['fach']) ?></small><?php endif ?>
        <?php if ($b['thema']): ?><small><?= e($b['thema']) ?></small><?php endif ?>
    </div>
    <div class="knoepfe">
        <?php if ($b['datei_leer']): ?>
            <a class="knopf" href="datei.php?id=<?= (int)$b['id'] ?>&amp;art=leer" target="_blank" rel="noopener">Leer</a>
        <?php else: ?>
            <a class="knopf fehlt" href="./?s=upload&amp;art=leer&amp;blatt=<?= (int)$b['id'] ?>" title="Leere Fassung fehlt: hochladen">Leer fehlt</a>
        <?php endif ?>
        <?php if ($b['datei_loesung']): ?>
            <a class="knopf loesung" href="datei.php?id=<?= (int)$b['id'] ?>&amp;art=loesung" target="_blank" rel="noopener">Lösung</a>
        <?php else: ?>
            <a class="knopf fehlt" href="./?s=upload&amp;art=loesung&amp;blatt=<?= (int)$b['id'] ?>" title="Lösung fehlt: hochladen">Lösung fehlt</a>
        <?php endif ?>
        <?php if (ist_admin()): ?><a class="knopf klein" href="./?s=admin&amp;b=blatt&amp;id=<?= (int)$b['id'] ?>" aria-label="Bearbeiten">✎</a><?php endif ?>
    </div>
</li>
