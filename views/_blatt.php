<?php /** @var array $b */ ?>
<li class="blatt" id="b<?= (int)$b['id'] ?>"<?= !empty($b['fach_kuerzel']) ? ' style="' . fach_stil($b['fach_kuerzel']) . '"' : '' ?>>
    <span class="blatt-ico"><?= ui_symbol($b['datei_loesung'] ? 'loesung' : 'leer') ?></span>
    <div class="text">
        <strong><?= e($b['titel']) ?></strong>
        <?php if (!empty($zeigeFach)): ?><small><?= e($b['fach']) ?></small><?php endif ?>
        <?php if ($b['thema']): ?><small><?= e($b['thema']) ?></small><?php endif ?>
    </div>
    <div class="knoepfe">
        <?php if ($b['datei_leer']): ?>
            <a class="knopf pille" href="datei.php?id=<?= (int)$b['id'] ?>&amp;art=leer" target="_blank" rel="noopener"><?= ui_symbol('leer') ?>Leer</a>
        <?php else: ?>
            <a class="knopf pille fehlt" href="./?s=upload&amp;art=leer&amp;blatt=<?= (int)$b['id'] ?>" title="Leere Fassung fehlt: hochladen"><?= ui_symbol('fehlt') ?>Leer fehlt</a>
        <?php endif ?>
        <?php if ($b['datei_loesung']): ?>
            <a class="knopf pille loesung" href="datei.php?id=<?= (int)$b['id'] ?>&amp;art=loesung" target="_blank" rel="noopener"><?= ui_symbol('loesung') ?>Lösung</a>
        <?php else: ?>
            <a class="knopf pille fehlt" href="./?s=upload&amp;art=loesung&amp;blatt=<?= (int)$b['id'] ?>" title="Lösung fehlt: hochladen"><?= ui_symbol('fehlt') ?>Lösung fehlt</a>
        <?php endif ?>
        <?php if (ist_admin()): ?><a class="knopf pille rund" href="./?s=admin&amp;b=blatt&amp;id=<?= (int)$b['id'] ?>" aria-label="Bearbeiten"><?= ui_symbol('stift') ?></a><?php endif ?>
    </div>
</li>
