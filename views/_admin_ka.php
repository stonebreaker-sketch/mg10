<?php /** @var array $daten */ ?>
<p class="untertitel">Klassenarbeiten aus den Notenblättern. Wer sie hochgeladen hat und welche Note dazu gehört, bleibt privat. Gib nur frei, was keinen Namen und keine Note zeigt.</p>

<h2 class="abschnitt">Zu prüfen<?php if ($daten['ka_offen']): ?> <span class="nb-zahl"><?= count($daten['ka_offen']) ?></span><?php endif ?></h2>
<?php if (!$daten['ka_offen']): ?>
<div class="karte leer-hinweis"><?= ui_symbol('klassenarbeit', 'ico gross') ?><p>Nichts zu prüfen.</p></div>
<?php endif ?>
<?php foreach ($daten['ka_offen'] as $k):
    $ki = $k['ki'] ? json_decode($k['ki'], true) : null;
    $warnung = is_array($ki) && (!empty($ki['name_sichtbar']) || !empty($ki['note_sichtbar']));
    $kt = $k['titel'] ?: (is_array($ki) ? (string)($ki['titel'] ?? '') : ''); ?>
<section class="karte ka-pruefen" style="<?= fach_stil($k['kuerzel']) ?>">
    <a class="datei ka" <?= ansehen_attr((int)$k['id'], 'ka', $kt ?: 'Klassenarbeit') ?>>
        <span class="datei-ico"><?= ui_symbol('klassenarbeit') ?></span>
        <span class="datei-text"><strong><?= e($kt ?: 'Klassenarbeit') ?></strong><small><?= e($k['kuerzel']) ?> · <?= $k['datum'] ? e(date('d.m.Y', strtotime($k['datum']))) . ' · ' : '' ?><?= e(groesse((int)$k['groesse'])) ?> · ansehen</small></span>
    </a>
    <?php if (is_array($ki) && !isset($ki['fehler'])): ?>
    <p class="ka-ki <?= $warnung ? 'warnung' : 'ok' ?>"><?= ui_symbol('ki', 'ico mini') ?>
        <?= $warnung ? 'KI: ' . (!empty($ki['name_sichtbar']) ? 'Name sichtbar' : '') . (!empty($ki['name_sichtbar']) && !empty($ki['note_sichtbar']) ? ' und ' : '') . (!empty($ki['note_sichtbar']) ? 'Note sichtbar' : '') . '. ' . e((string)($ki['hinweis'] ?? '')) : 'KI: kein Name und keine Note gefunden. Trotzdem kurz ansehen.' ?>
    </p>
    <?php elseif (!$ki): ?>
    <p class="ka-ki"><?= ui_symbol('ki', 'ico mini') ?> Keine KI-Prüfung. Bitte selbst auf Namen und Note achten.</p>
    <?php endif ?>
    <form method="post" class="formular ka-formular">
        <?= csrf_feld() ?><input type="hidden" name="aktion" value="ka_freigeben"><input type="hidden" name="id" value="<?= (int)$k['id'] ?>">
        <div class="ka-felder">
            <label>Fach<select name="fach_id"><?php foreach ($daten['faecher'] as $f): ?><option value="<?= (int)$f['id'] ?>"<?= (int)$f['id'] === (int)$k['fach_id'] ? ' selected' : '' ?>><?= e($f['kuerzel'] . ' · ' . $f['name']) ?></option><?php endforeach ?></select></label>
            <label>Titel<input name="titel" maxlength="80" required value="<?= e($kt) ?>" placeholder="z. B. GLN Kameratechnik"></label>
        </div>
        <button class="knopf haupt"><?= ui_symbol('loesung') ?> Freigeben</button>
    </form>
    <form method="post" class="ka-ablehnen" data-frage="Ablehnen und Datei löschen?">
        <?= csrf_feld() ?><input type="hidden" name="aktion" value="ka_ablehnen"><input type="hidden" name="id" value="<?= (int)$k['id'] ?>">
        <input name="grund" maxlength="200" placeholder="Grund (optional), z. B. Name zu sehen" aria-label="Grund">
        <button class="knopf gefahr klein">Ablehnen</button>
    </form>
</section>
<?php endforeach ?>

<?php if ($daten['ka_frei']): ?>
<h2 class="abschnitt">Freigegeben</h2>
<ul class="liste ka-liste">
    <?php foreach ($daten['ka_frei'] as $k): $kt = $k['titel'] ?: 'Klassenarbeit'; ?>
    <li class="ka-zeile" style="<?= fach_stil($k['kuerzel']) ?>">
        <a class="datei ka" <?= ansehen_attr((int)$k['id'], 'ka', $kt) ?>>
            <span class="datei-ico"><?= ui_symbol('klassenarbeit') ?></span>
            <span class="datei-text"><strong><?= e($kt) ?></strong><small><?= e($k['kuerzel']) ?><?= $k['datum'] ? ' · ' . e(date('d.m.Y', strtotime($k['datum']))) : '' ?></small></span>
        </a>
        <form method="post" data-frage="„<?= e($kt) ?>“ für alle löschen?"><?= csrf_feld() ?><input type="hidden" name="aktion" value="ka_loeschen"><input type="hidden" name="id" value="<?= (int)$k['id'] ?>"><button class="knopf pille rund" aria-label="Löschen">✕</button></form>
    </li>
    <?php endforeach ?>
</ul>
<?php endif ?>
