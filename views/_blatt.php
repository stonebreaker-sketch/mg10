<?php /** @var array $b  Eine Zeile der Blattliste: Titel links, kleine Datei-Knöpfe rechts. */
$art = fn(?string $typ) => $typ === 'application/pdf' ? 'PDF' : ($typ ? 'Bild' : 'Datei');
$datum = ($b['geaendert'] ?? '') ?: $b['erstellt'];
?>
<li class="zeile" id="b<?= (int)$b['id'] ?>" data-such="<?= e(mb_strtolower($b['titel'] . ' ' . $b['thema'])) ?>" data-titel="<?= e($b['titel']) ?>" data-datum="<?= e($datum) ?>">
    <div class="zeile-text">
        <strong><?= e($b['titel']) ?></strong>
        <small><?php if ($b['thema']): ?><?= e($b['thema']) ?> · <?php endif ?><time datetime="<?= e(substr($datum, 0, 10)) ?>"><?= e(date('d.m.y', strtotime($datum))) ?></time></small>
    </div>
    <div class="zeile-knoepfe">
        <?php if ($b['datei_leer']): ?>
        <a class="datei mini leer" <?= ansehen_attr((int)$b['id'], 'leer', $b['titel']) ?> aria-label="Leeres Blatt öffnen (<?= $art($b['typ_leer'] ?? null) ?>)"><?= ui_symbol('leer') ?><span>Leer</span></a>
        <?php else: ?>
        <a class="datei mini fehlt" href="./?s=upload&amp;art=leer&amp;blatt=<?= (int)$b['id'] ?>" aria-label="Leeres Blatt fehlt, jetzt hochladen"><?= ui_symbol('fehlt') ?><span>Leer</span></a>
        <?php endif ?>
        <?php if ($b['datei_loesung']): ?>
        <a class="datei mini loesung" <?= ansehen_attr((int)$b['id'], 'loesung', $b['titel']) ?> aria-label="Lösung öffnen (<?= $art($b['typ_loesung'] ?? null) ?>)"><?= ui_symbol('loesung') ?><span>Lösung</span></a>
        <?php else: ?>
        <a class="datei mini fehlt" href="./?s=upload&amp;art=loesung&amp;blatt=<?= (int)$b['id'] ?>" aria-label="Lösung fehlt, jetzt hochladen"><?= ui_symbol('fehlt') ?><span>Lösung</span></a>
        <?php endif ?>
        <?php if (ist_admin()): ?><a class="zeile-stift" href="./?s=admin&amp;b=blatt&amp;id=<?= (int)$b['id'] ?>" aria-label="Bearbeiten"><?= ui_symbol('stift') ?></a><?php endif ?>
    </div>
</li>
