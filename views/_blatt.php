<?php /** @var array $b */
$art = fn(?string $typ) => $typ === 'application/pdf' ? 'PDF' : ($typ ? 'Bild' : 'Datei');
?>
<li class="blatt" id="b<?= (int)$b['id'] ?>"<?= !empty($b['fach_kuerzel']) ? ' style="' . fach_stil($b['fach_kuerzel']) . '"' : '' ?>>
    <div class="blatt-kopf">
        <div class="text">
            <strong><?= e($b['titel']) ?></strong>
            <?php if (!empty($zeigeFach)): ?><small><?= e($b['fach']) ?></small><?php endif ?>
            <?php if ($b['thema']): ?><small><?= e($b['thema']) ?></small><?php endif ?>
        </div>
        <?php if (ist_admin()): ?><a class="knopf pille rund" href="./?s=admin&amp;b=blatt&amp;id=<?= (int)$b['id'] ?>" aria-label="Bearbeiten"><?= ui_symbol('stift') ?></a><?php endif ?>
    </div>
    <div class="dateien">
        <?php if ($b['datei_leer']): ?>
        <a class="datei leer" href="datei.php?id=<?= (int)$b['id'] ?>&amp;art=leer" target="_blank" rel="noopener">
            <span class="datei-ico"><?= ui_symbol('leer') ?></span>
            <span class="datei-text"><strong>Leeres Blatt</strong><small>noch nicht ausgefüllt · <?= $art($b['typ_leer'] ?? null) ?> öffnen</small></span>
        </a>
        <?php else: ?>
        <a class="datei fehlt" href="./?s=upload&amp;art=leer&amp;blatt=<?= (int)$b['id'] ?>">
            <span class="datei-ico"><?= ui_symbol('fehlt') ?></span>
            <span class="datei-text"><strong>Leeres Blatt fehlt</strong><small>Hast du es? Jetzt hochladen</small></span>
        </a>
        <?php endif ?>
        <?php if ($b['datei_loesung']): ?>
        <a class="datei loesung" href="datei.php?id=<?= (int)$b['id'] ?>&amp;art=loesung" target="_blank" rel="noopener">
            <span class="datei-ico"><?= ui_symbol('loesung') ?></span>
            <span class="datei-text"><strong>Lösung</strong><small>ausgefüllt · <?= $art($b['typ_loesung'] ?? null) ?> öffnen</small></span>
        </a>
        <?php else: ?>
        <a class="datei fehlt" href="./?s=upload&amp;art=loesung&amp;blatt=<?= (int)$b['id'] ?>">
            <span class="datei-ico"><?= ui_symbol('fehlt') ?></span>
            <span class="datei-text"><strong>Lösung fehlt</strong><small>Hast du sie? Jetzt hochladen</small></span>
        </a>
        <?php endif ?>
    </div>
</li>
