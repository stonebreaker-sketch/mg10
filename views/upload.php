<?php
$vorArt = in_array($_GET['art'] ?? '', ['neu', 'leer', 'loesung'], true) ? $_GET['art'] : 'neu';
$vorBlatt = (int)($_GET['blatt'] ?? 0);
$vorFach = (int)($_GET['fach'] ?? 0);
$statusText = ['eingereicht' => 'wartet auf Prüfung', 'freigegeben' => 'online', 'abgelehnt' => 'abgelehnt'];
?>
<form method="post" enctype="multipart/form-data" class="karte formular" id="uploadForm">
    <?= csrf_feld() ?>
    <input type="hidden" name="aktion" value="upload">
    <input type="hidden" name="MAX_FILE_SIZE" value="<?= MAX_UPLOAD ?>">

    <fieldset class="wahl">
        <legend>Was lädst du hoch?</legend>
        <label><input type="radio" name="art" value="neu" <?= $vorArt === 'neu' ? 'checked' : '' ?>> Neues Arbeitsblatt (leer)</label>
        <label><input type="radio" name="art" value="loesung" <?= $vorArt === 'loesung' ? 'checked' : '' ?>> Lösung zu einem Blatt</label>
        <label><input type="radio" name="art" value="leer" <?= $vorArt === 'leer' ? 'checked' : '' ?>> Fehlende leere Fassung</label>
    </fieldset>

    <div data-fuer="neu">
        <label>Lernfeld / Fach
            <select name="fach_id">
                <option value="">Bitte wählen</option>
                <?php foreach ($faecherListe as $f): ?><option value="<?= (int)$f['id'] ?>" <?= $vorFach === (int)$f['id'] ? 'selected' : '' ?>><?= e($f['kuerzel'] . ' · ' . $f['name']) ?></option><?php endforeach ?>
            </select>
        </label>
        <label>Titel oder Thema<input name="titel" maxlength="150" placeholder="z. B. AB4 Mikrofone"></label>
    </div>

    <div data-fuer="loesung leer">
        <label>Zu welchem Blatt?
            <select name="blatt_id">
                <option value="">Bitte wählen</option>
                <?php foreach ($blaetterListe as $b): ?>
                <option value="<?= (int)$b['id'] ?>" data-leer="<?= (int)$b['hat_leer'] ?>" data-loesung="<?= (int)$b['hat_loesung'] ?>" <?= $vorBlatt === (int)$b['id'] ? 'selected' : '' ?>><?= e($b['kuerzel'] . ' · ' . $b['titel']) ?></option>
                <?php endforeach ?>
            </select>
        </label>
        <p class="hinweis klein">Es werden nur Blätter angezeigt, bei denen das noch fehlt.</p>
    </div>

    <label>Datei (PDF, JPG oder PNG, höchstens 6 MB)
        <input type="file" name="datei" accept="application/pdf,image/jpeg,image/png" required>
    </label>
    <label data-fuer="loesung" class="check"><input type="checkbox" name="lesbar" value="1"> Die Lösung ist gut lesbar (keine Klassenarbeit, kein Name)</label>
    <label>Notiz (optional)<input name="notiz" maxlength="500" placeholder="z. B. Datum oder Lehrer"></label>
    <button class="knopf haupt">Hochladen</button>
    <p class="hinweis klein">Alles wird erst geprüft und dann freigegeben. Klassenarbeiten bitte nicht hochladen.</p>
</form>

<?php if ($meine): ?>
<h2 class="abschnitt">Meine Uploads</h2>
<ul class="liste">
    <?php foreach ($meine as $u): ?>
    <li class="zeile-einfach">
        <span class="text"><strong><?= e($u['titel'] ?: $u['original']) ?></strong><small><?= e($u['fach'] ?? '') ?> · <?= date('d.m.Y', strtotime($u['erstellt'])) ?></small></span>
        <span class="status <?= e($u['status']) ?>"><?= $statusText[$u['status']] ?? e($u['status']) ?></span>
    </li>
    <?php endforeach ?>
</ul>
<?php endif ?>
