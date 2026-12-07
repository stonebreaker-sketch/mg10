<?php
// Upload in zwei Schritten:
// 1. Datei hochladen -> Entwurf im Eingang, KI liest das Blatt und schlägt Fach, Titel, leer/ausgefüllt vor.
// 2. Mitschüler prüft die Felder und speichert -> Status "eingereicht", wartet auf die Freigabe durch den Admin.
declare(strict_types=1);
require_once __DIR__ . '/app.php';

/** Alte, nie gespeicherte Entwürfe (älter als 1 Tag) wegräumen. */
function entwuerfe_aufraeumen(): void
{
    $st = db()->prepare("SELECT id, datei FROM uploads WHERE status = 'entwurf' AND erstellt < ?");
    $st->execute([date('Y-m-d H:i:s', time() - 86400)]);
    foreach ($st->fetchAll() as $u) {
        @unlink(EINGANG_DIR . '/' . $u['datei']);
        db()->prepare('DELETE FROM uploads WHERE id = ?')->execute([$u['id']]);
    }
}

/** Schritt 1: Datei prüfen und als Entwurf ablegen. Gibt die Upload-ID zurück. */
function upload_datei(array $ich, ?array $f): int
{
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) throw new RuntimeException('Keine Datei angekommen.');
    if (in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $f['size'] > MAX_UPLOAD) {
        throw new RuntimeException('Größer als 6 MB. Bitte verkleinern (z. B. als PDF mit geringerer Qualität speichern).');
    }
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) throw new RuntimeException('Upload fehlgeschlagen. Bitte noch einmal versuchen.');
    $typ = dateityp($f['tmp_name']);
    if (!$typ) throw new RuntimeException('Erlaubt sind nur PDF, JPG und PNG.');

    metadaten_entfernen($f['tmp_name'], $typ); // Standort und Kameradaten aus Fotos entfernen
    clearstatcache(true, $f['tmp_name']); $f['size'] = filesize($f['tmp_name']);
    $sha = hash_file('sha256', $f['tmp_name']);
    if ($wo = dublette($sha)) throw new RuntimeException('Gibt es schon: ' . $wo . '.');
    $st = db()->prepare('SELECT COUNT(*) FROM uploads WHERE benutzer_id = ? AND erstellt >= ?');
    $st->execute([$ich['id'], date('Y-m-d H:i:s', time() - 3600)]);
    if ((int)$st->fetchColumn() >= 40) throw new RuntimeException('Mehr als 40 Dateien pro Stunde gehen nicht. Bitte später weitermachen.');

    $name = date('Ymd-His') . '-' . substr($sha, 0, 12) . '.' . ERLAUBTE_TYPEN[$typ];
    if (!move_uploaded_file($f['tmp_name'], EINGANG_DIR . '/' . $name)) throw new RuntimeException('Datei konnte nicht gespeichert werden.');
    $original = mb_substr(basename((string)$f['name']), 0, 150);
    $titel = mb_substr(trim(preg_replace('/[_-]+/', ' ', pathinfo($original, PATHINFO_FILENAME))), 0, 150);
    db()->prepare("INSERT INTO uploads (benutzer_id, original, datei, typ, groesse, sha, art, titel, status, erstellt) VALUES (?,?,?,?,?,?,?,?,'entwurf',?)")
        ->execute([$ich['id'], $original, $name, $typ, (int)$f['size'], $sha, 'neu', $titel, jetzt()]);
    return (int)db()->lastInsertId();
}

/** Vorschlag für die Felder: aus der KI, sonst leer. */
function upload_vorschlag(int $id): array
{
    $st = db()->prepare('SELECT * FROM uploads WHERE id = ?');
    $st->execute([$id]);
    $u = $st->fetch();
    $ki = $u['ki'] ? json_decode($u['ki'], true) : null;
    $v = ['art' => 'neu', 'als' => 'leer', 'fach_id' => 0, 'blatt_id' => 0, 'titel' => $u['titel'], 'thema' => '', 'hinweis' => '', 'ki' => false, 'warnung' => ''];
    if (!is_array($ki) || isset($ki['fehler'])) {
        $v['hinweis'] = is_array($ki) && isset($ki['fehler']) ? 'Automatische Erkennung hat nicht geklappt. Bitte selbst ausfüllen.' : 'Bitte selbst ausfüllen.';
        return $v;
    }
    $v['ki'] = true;
    $fachIds = db()->query('SELECT kuerzel, id FROM faecher')->fetchAll(PDO::FETCH_KEY_PAIR);
    $v['fach_id'] = (int)($fachIds[strtoupper((string)($ki['fach'] ?? ''))] ?? 0);
    $v['titel'] = trim((string)($ki['titel'] ?? '')) ?: $u['titel'];
    $v['thema'] = trim((string)($ki['thema'] ?? ''));
    $ausgefuellt = !empty($ki['ausgefuellt']);
    $v['als'] = $ausgefuellt ? 'loesung' : 'leer';
    $gleich = blatt((int)($ki['gleiches_blatt'] ?? 0));
    if ($gleich) {
        $v['fach_id'] = (int)$gleich['fach_id'];
        if ($ausgefuellt && !$gleich['datei_loesung']) { $v['art'] = 'loesung'; $v['blatt_id'] = (int)$gleich['id']; }
        elseif (!$ausgefuellt && !$gleich['datei_leer']) { $v['art'] = 'leer'; $v['blatt_id'] = (int)$gleich['id']; }
        else $v['warnung'] = '„' . $gleich['titel'] . '“ hat schon eine ' . ($ausgefuellt ? 'Lösung' : 'leere Fassung') . '. Brauchen wir die Datei wirklich?';
    }
    if (!empty($ki['klassenarbeit'])) $v['warnung'] = 'Sieht nach einer Klassenarbeit aus. Die bitte nicht hochladen.';
    elseif ($ausgefuellt && empty($ki['lesbar'])) $v['warnung'] = 'Schwer lesbar. Lösungen bitte nur gut lesbar hochladen.';
    $v['hinweis'] = trim((string)($ki['begruendung'] ?? ''));
    return $v;
}

/** Schritt 2: Felder prüfen und den Entwurf einreichen. */
function upload_speichern(array $ich, int $id, array $p): void
{
    $st = db()->prepare("SELECT * FROM uploads WHERE id = ? AND benutzer_id = ? AND status = 'entwurf'");
    $st->execute([$id, $ich['id']]);
    $u = $st->fetch() ?: throw new RuntimeException('Diese Datei ist schon gespeichert oder nicht mehr da.');

    $art = (string)($p['art'] ?? '');
    if (!in_array($art, ['neu', 'leer', 'loesung'], true)) throw new RuntimeException('Bitte angeben, was es ist.');
    $als = ($p['als'] ?? '') === 'loesung' ? 'loesung' : 'leer';
    $fachId = (int)($p['fach_id'] ?? 0);
    $blattId = (int)($p['blatt_id'] ?? 0);
    $titel = mb_substr(trim((string)($p['titel'] ?? '')), 0, 150);
    $thema = mb_substr(trim((string)($p['thema'] ?? '')), 0, 200);

    if ($art === 'neu') {
        if (!fach($fachId)) throw new RuntimeException('Bitte das Lernfeld wählen.');
        if ($titel === '') throw new RuntimeException('Bitte einen Titel angeben.');
        $blattId = 0;
    } else {
        $b = blatt($blattId) ?? throw new RuntimeException('Bitte das passende Blatt wählen.');
        if ($art === 'loesung' && $b['datei_loesung']) throw new RuntimeException('Für dieses Blatt gibt es schon eine Lösung.');
        if ($art === 'leer' && $b['datei_leer']) throw new RuntimeException('Für dieses Blatt gibt es schon eine leere Fassung.');
        $fachId = (int)$b['fach_id'];
        $titel = $b['titel'];
        $als = $art === 'loesung' ? 'loesung' : 'leer';
    }
    if ($als === 'loesung' && empty($p['lesbar'])) throw new RuntimeException('Bitte bestätigen, dass die Lösung gut lesbar ist.');

    db()->prepare("UPDATE uploads SET art = ?, als = ?, fach_id = ?, blatt_id = ?, titel = ?, thema = ?, notiz = ?, status = 'eingereicht', erstellt = ? WHERE id = ?")
        ->execute([$art, $als, $fachId, $blattId ?: null, $titel, $thema, mb_substr(trim((string)($p['notiz'] ?? '')), 0, 500), jetzt(), $id]);
}

function upload_verwerfen(array $ich, int $id): void
{
    $st = db()->prepare("SELECT datei FROM uploads WHERE id = ? AND benutzer_id = ? AND status = 'entwurf'");
    $st->execute([$id, $ich['id']]);
    if ($d = $st->fetchColumn()) {
        @unlink(EINGANG_DIR . '/' . $d);
        db()->prepare('DELETE FROM uploads WHERE id = ?')->execute([$id]);
    }
}
