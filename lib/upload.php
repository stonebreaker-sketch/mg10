<?php
declare(strict_types=1);
require_once __DIR__ . '/app.php';

/** Nimmt einen Upload an, prüft ihn und legt ihn in den Eingang. Gibt die Upload-ID zurück. */
function upload_annehmen(array $ich): int
{
    $f = $_FILES['datei'] ?? null;
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) throw new RuntimeException('Bitte eine Datei auswählen.');
    if (in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $f['size'] > MAX_UPLOAD) {
        throw new RuntimeException('Die Datei ist größer als 6 MB. Bitte verkleinern (z. B. als PDF mit geringerer Qualität speichern).');
    }
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) throw new RuntimeException('Upload fehlgeschlagen. Bitte noch einmal versuchen.');
    $typ = dateityp($f['tmp_name']);
    if (!$typ) throw new RuntimeException('Erlaubt sind nur PDF, JPG und PNG.');

    $art = (string)($_POST['art'] ?? '');
    if (!in_array($art, ['neu', 'leer', 'loesung'], true)) throw new RuntimeException('Bitte angeben, was du hochlädst.');
    $fachId = (int)($_POST['fach_id'] ?? 0);
    $blattId = (int)($_POST['blatt_id'] ?? 0);
    $titel = trim((string)($_POST['titel'] ?? ''));
    $notiz = trim((string)($_POST['notiz'] ?? ''));

    if ($art === 'neu') {
        if (!fach($fachId)) throw new RuntimeException('Bitte das Lernfeld oder Fach wählen.');
        if ($titel === '') throw new RuntimeException('Bitte einen Titel oder das Thema angeben.');
        $blattId = 0;
    } else {
        $b = blatt($blattId);
        if (!$b) throw new RuntimeException('Bitte das passende Blatt auswählen.');
        if ($art === 'loesung' && $b['datei_loesung']) throw new RuntimeException('Für dieses Blatt gibt es schon eine Lösung.');
        if ($art === 'leer' && $b['datei_leer']) throw new RuntimeException('Für dieses Blatt gibt es schon eine leere Fassung.');
        if ($art === 'loesung' && empty($_POST['lesbar'])) throw new RuntimeException('Bitte bestätigen, dass die Lösung gut lesbar ist.');
        $fachId = (int)$b['fach_id'];
        $titel = $titel ?: $b['titel'];
    }

    $sha = hash_file('sha256', $f['tmp_name']);
    if ($wo = dublette($sha)) throw new RuntimeException('Diese Datei gibt es schon: ' . $wo . '. Danke trotzdem!');
    $st = db()->prepare("SELECT COUNT(*) FROM uploads WHERE benutzer_id = ? AND erstellt >= ?");
    $st->execute([$ich['id'], date('Y-m-d H:i:s', time() - 3600)]);
    if ((int)$st->fetchColumn() >= 30) throw new RuntimeException('Mehr als 30 Uploads pro Stunde gehen nicht. Bitte später weitermachen.');

    $name = date('Ymd-His') . '-' . substr($sha, 0, 12) . '.' . ERLAUBTE_TYPEN[$typ];
    if (!move_uploaded_file($f['tmp_name'], EINGANG_DIR . '/' . $name)) throw new RuntimeException('Datei konnte nicht gespeichert werden.');
    $original = mb_substr(basename((string)$f['name']), 0, 150);
    db()->prepare('INSERT INTO uploads (benutzer_id, original, datei, typ, groesse, sha, art, fach_id, blatt_id, titel, notiz, erstellt) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([$ich['id'], $original, $name, $typ, (int)$f['size'], $sha, $art, $fachId ?: null, $blattId ?: null, mb_substr($titel, 0, 150), mb_substr($notiz, 0, 500), jetzt()]);
    return (int)db()->lastInsertId();
}
