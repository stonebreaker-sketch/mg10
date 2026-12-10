<?php
// Upload in zwei Schritten:
// 1. Datei hochladen -> Entwurf im Eingang, KI liest das Blatt und schlägt Fach, Titel, leer/ausgefüllt vor.
// 2. Mitschüler prüft die Felder und speichert -> Status "eingereicht", wartet auf die Freigabe durch den Admin.
declare(strict_types=1);
require_once __DIR__ . '/app.php';
require_once __DIR__ . '/inhalt.php';

/** Datei gibt es schon: kein Fehler, wird beim Ordner-Upload still übersprungen. */
final class DoppeltException extends RuntimeException {}

function lauf_id(string $lauf): string { return preg_match('/^[a-z0-9]{8,40}$/', $lauf) ? $lauf : ''; }
function lauf_datei(string $lauf): string { return DATA_DIR . '/abbruch-' . $lauf; }
function lauf_abgebrochen(string $lauf): bool { return ($l = lauf_id($lauf)) !== '' && is_file(lauf_datei($l)); }

/** Ganzen Upload-Durchgang abbrechen: alles, was dieser Mitschüler darin hochgeladen hat und noch nicht freigegeben ist, löschen. */
function lauf_abbrechen(array $ich, string $lauf): int
{
    $lauf = lauf_id($lauf);
    if ($lauf === '') return 0;
    @touch(lauf_datei($lauf));   // Uploads, die gerade noch laufen, löschen sich am Ende selbst
    $st = db()->prepare("SELECT id FROM uploads WHERE lauf = ? AND benutzer_id = ? AND status IN ('entwurf', 'eingereicht')");
    $st->execute([$lauf, $ich['id']]);
    $ids = $st->fetchAll(PDO::FETCH_COLUMN);
    foreach ($ids as $id) upload_verwerfen($ich, (int)$id);
    return count($ids);
}

/** Alte, nie gespeicherte Entwürfe (älter als 1 Tag) wegräumen. */
function entwuerfe_aufraeumen(): void
{
    $st = db()->prepare("SELECT id, datei FROM uploads WHERE status = 'entwurf' AND erstellt < ?");
    $st->execute([date('Y-m-d H:i:s', time() - 86400)]);
    foreach ($st->fetchAll() as $u) {
        @unlink(EINGANG_DIR . '/' . $u['datei']);
        db()->prepare('DELETE FROM uploads WHERE id = ?')->execute([$u['id']]);
    }
    foreach (glob(DATA_DIR . '/abbruch-*') ?: [] as $d) if (filemtime($d) < time() - 86400) @unlink($d);
}

/** Welche der Prüfsummen gibt es schon (online, eingereicht oder als Entwurf)? Gibt [sha => Beschreibung] zurück. */
function abgleich(array $shas): array
{
    $shas = array_values(array_unique(array_filter($shas, fn($h) => is_string($h) && preg_match('/^[0-9a-f]{64}$/', $h))));
    $bekannt = [];
    foreach (array_chunk($shas, 200) as $teil) {
        $platz = implode(',', array_fill(0, count($teil), '?'));
        $st = db()->prepare("SELECT b.sha_leer, b.sha_loesung, b.titel, f.kuerzel FROM blaetter b JOIN faecher f ON f.id = b.fach_id WHERE b.sha_leer IN ($platz) OR b.sha_loesung IN ($platz)");
        $st->execute([...$teil, ...$teil]);
        foreach ($st->fetchAll() as $r) {
            foreach (['sha_leer' => 'leer', 'sha_loesung' => 'Lösung'] as $feld => $art) {
                if ($r[$feld] && in_array($r[$feld], $teil, true)) $bekannt[$r[$feld]] = $r['kuerzel'] . ' · ' . $r['titel'] . ' (' . $art . ')';
            }
        }
        $st = db()->prepare("SELECT u.sha, u.sha_roh, u.status, u.titel, u.original, f.kuerzel FROM uploads u LEFT JOIN faecher f ON f.id = u.fach_id WHERE (u.sha IN ($platz) OR u.sha_roh IN ($platz)) AND u.status != 'abgelehnt'");
        $st->execute([...$teil, ...$teil]);
        foreach ($st->fetchAll() as $r) {
            $text = match ($r['status']) { 'eingereicht' => 'wartet schon auf Freigabe', 'entwurf' => 'gerade hochgeladen', default => 'online' };
            $wer = trim(($r['kuerzel'] ? $r['kuerzel'] . ' · ' : '') . ($r['titel'] ?: $r['original']));
            foreach ([$r['sha'], $r['sha_roh']] as $h) if ($h && in_array($h, $teil, true) && !isset($bekannt[$h])) $bekannt[$h] = $wer . ' (' . $text . ')';
        }
    }
    return $bekannt;
}

/** Hinweise aus Ordner- und Dateinamen: Fach (WiSo, Deutsch, Lernfeld-Nummer) und leer/Lösung. */
function pfad_hinweis(string $pfad): array
{
    $p = mb_strtolower(strtr($pfad, ['_' => ' ', '-' => ' ', '.' => ' ']));
    $h = ['fach' => '', 'als' => '', 'wiso' => false];
    if (preg_match('/\b(wiso|viso|wi so|wirtschaft|sozialkunde|wsk|wirtschafts und sozialkunde)\b/u', $p)) { $h['fach'] = 'WISO'; $h['wiso'] = true; }
    elseif (preg_match('/\b(deutsch|din ?5008)\b/u', $p)) $h['fach'] = 'DE';
    elseif (preg_match('/\b(?:lernfeld|lf) ?([1-9])\b/u', $p, $m)) $h['fach'] = 'LF' . $m[1];
    if (preg_match('/l(ö|oe|o)sung|ausgef(ü|ue)llt|\blernen\b|markiert|rechenweg|bearbeitet/u', $p)) $h['als'] = 'loesung';
    elseif (preg_match('/\b(leer|blanko|vorlage|unausgef(ü|ue)llt)\b/u', $p)) $h['als'] = 'leer';
    return $h;
}

/** Schritt 1: Datei prüfen und als Entwurf ablegen. Gibt die Upload-ID zurück. */
function upload_datei(array $ich, ?array $f, string $pfad = '', string $lauf = ''): int
{
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) throw new RuntimeException('Keine Datei angekommen.');
    if (in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $f['size'] > MAX_UPLOAD) {
        throw new RuntimeException('Größer als 6 MB. Bitte verkleinern (z. B. als PDF mit geringerer Qualität speichern).');
    }
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) throw new RuntimeException('Upload fehlgeschlagen. Bitte noch einmal versuchen.');
    $typ = dateityp($f['tmp_name']);
    if (!$typ) throw new RuntimeException('Erlaubt sind nur PDF, JPG und PNG.');

    $roh = hash_file('sha256', $f['tmp_name']);   // Prüfsumme wie auf dem Gerät, für den Abgleich vor dem Hochladen
    if ($wo = dublette($roh)) throw new DoppeltException('Gibt es schon: ' . $wo . '.');
    metadaten_entfernen($f['tmp_name'], $typ); // Standort und Kameradaten aus Fotos entfernen
    clearstatcache(true, $f['tmp_name']); $f['size'] = filesize($f['tmp_name']);
    $sha = hash_file('sha256', $f['tmp_name']);
    if ($wo = dublette($sha)) throw new DoppeltException('Gibt es schon: ' . $wo . '.');
    $st = db()->prepare('SELECT COUNT(*) FROM uploads WHERE benutzer_id = ? AND erstellt >= ?');
    $st->execute([$ich['id'], date('Y-m-d H:i:s', time() - 3600)]);
    if ((int)$st->fetchColumn() >= 250) throw new RuntimeException('Mehr als 250 Dateien pro Stunde gehen nicht. Bitte später weitermachen.');

    $name = date('Ymd-His') . '-' . substr($sha, 0, 12) . '.' . ERLAUBTE_TYPEN[$typ];
    if (!move_uploaded_file($f['tmp_name'], EINGANG_DIR . '/' . $name)) throw new RuntimeException('Datei konnte nicht gespeichert werden.');
    $original = mb_substr(basename((string)$f['name']), 0, 150);
    $titel = mb_substr(trim(preg_replace('/[_-]+/', ' ', pathinfo($original, PATHINFO_FILENAME))), 0, 150);
    $pfad = mb_substr(trim(str_replace('\\', '/', $pfad), '/'), 0, 300);
    db()->prepare("INSERT INTO uploads (benutzer_id, original, datei, typ, groesse, sha, sha_roh, pfad, lauf, art, titel, status, erstellt) VALUES (?,?,?,?,?,?,?,?,?,?,?,'entwurf',?)")
        ->execute([$ich['id'], $original, $name, $typ, (int)$f['size'], $sha, $roh === $sha ? null : $roh, $pfad, lauf_id($lauf) ?: null, 'neu', $titel, jetzt()]);
    return (int)db()->lastInsertId();
}

/** Vorschlag für die Felder: aus der KI, sonst leer. */
function upload_vorschlag(int $id): array
{
    $st = db()->prepare('SELECT * FROM uploads WHERE id = ?');
    $st->execute([$id]);
    $u = $st->fetchAll()[0] ?? null;
    $ki = $u['ki'] ? json_decode($u['ki'], true) : null;
    $v = ['art' => 'neu', 'als' => 'leer', 'fach_id' => 0, 'blatt_id' => 0, 'titel' => $u['titel'], 'thema' => '', 'hinweis' => '', 'ki' => false, 'warnung' => '', 'pruefen' => false, 'lesbar' => true];
    $fachIds = db()->query('SELECT kuerzel, id FROM faecher')->fetchAll(PDO::FETCH_KEY_PAIR);
    $ph = pfad_hinweis(($u['pfad'] ?? '') . '/' . $u['original']);
    if (!is_array($ki) || isset($ki['fehler'])) {
        // ohne KI: nur aus Ordner- und Dateinamen
        $v['fach_id'] = (int)($fachIds[$ph['fach']] ?? 0);
        if ($ph['als']) $v['als'] = $ph['als'];
        $v['hinweis'] = $v['fach_id'] ? 'Aus dem Ordnernamen zugeordnet.' : (is_array($ki) && isset($ki['fehler']) ? 'Automatische Erkennung hat nicht geklappt. Bitte selbst ausfüllen.' : 'Bitte selbst ausfüllen.');
        $v['pruefen'] = !$v['fach_id'];
        return $v;
    }
    $v['ki'] = true;
    $v['fach_id'] = (int)($fachIds[strtoupper((string)($ki['fach'] ?? ''))] ?? 0);
    if ($ph['wiso'] && isset($fachIds['WISO'])) $v['fach_id'] = (int)$fachIds['WISO'];   // Ordner „WiSo“ gilt immer
    elseif (!$v['fach_id']) $v['fach_id'] = (int)($fachIds[$ph['fach']] ?? 0);
    $v['titel'] = trim((string)($ki['titel'] ?? '')) ?: $u['titel'];
    $v['thema'] = trim((string)($ki['thema'] ?? ''));
    $ausgefuellt = !empty($ki['ausgefuellt']);
    $v['als'] = $ausgefuellt ? 'loesung' : 'leer';
    $v['lesbar'] = !empty($ki['lesbar']);
    $seite = $ausgefuellt ? 'loesung' : 'leer';
    $seiteText = $ausgefuellt ? 'Lösung' : 'leer';
    // 1. Inhaltsvergleich am gedruckten Text (sicherer als der Titel, klappt auch bei Scan gegen PDF)
    $treffer = inhalt_treffer($u['drucktext'] ?? '', (int)$u['id']);
    $gleich = $treffer ? null : blatt((int)($ki['gleiches_blatt'] ?? 0));
    if ($treffer) {
        $v['fach_id'] = $treffer['fach_id'] ?: $v['fach_id'];
        if ($treffer['hat_' . $seite]) {
            $v['doppelt'] = 'Gleicher Inhalt wie „' . $treffer['titel'] . '“ (' . trim($treffer['kuerzel'] . ', ' . $seiteText, ', ') . ')' . ($treffer['quelle'] === 'upload' ? ', wartet schon auf Freigabe' : '');
        } elseif ($treffer['quelle'] === 'blatt') {
            $v['art'] = $seite; $v['blatt_id'] = $treffer['id']; $v['titel'] = $treffer['titel'];
        } elseif (!empty($treffer['blatt_id'])) {
            $v['art'] = $seite; $v['blatt_id'] = $treffer['blatt_id']; $v['titel'] = $treffer['titel'];
        } else {
            $v['titel'] = $treffer['titel'];   // gleicher Titel: bei der Freigabe landen beide Fassungen am selben Blatt
        }
    }
    // 2. Sonst die Einschätzung der KI nach Titel und Thema
    if ($gleich) {
        $v['fach_id'] = (int)$gleich['fach_id'];
        if ($ausgefuellt && !$gleich['datei_loesung']) { $v['art'] = 'loesung'; $v['blatt_id'] = (int)$gleich['id']; }
        elseif (!$ausgefuellt && !$gleich['datei_leer']) { $v['art'] = 'leer'; $v['blatt_id'] = (int)$gleich['id']; }
        else { $v['warnung'] = 'Vermutlich schon da: „' . $gleich['titel'] . '“ hat schon eine ' . ($ausgefuellt ? 'Lösung' : 'leere Fassung') . '.'; $v['schon_da'] = true; }
    }
    if (!empty($ki['klassenarbeit'])) $v['warnung'] = 'Sieht nach einer Klassenarbeit aus. Die bitte nicht hochladen.';
    elseif ($ausgefuellt && empty($ki['lesbar'])) $v['warnung'] = 'Schwer lesbar. Lösungen bitte nur gut lesbar hochladen.';
    $v['hinweis'] = trim((string)($ki['begruendung'] ?? ''));
    $v['pruefen'] = $v['warnung'] !== '' || ($v['art'] === 'neu' && (!$v['fach_id'] || trim((string)$v['titel']) === ''));
    return $v;
}

/** Schritt 2: Felder prüfen und den Entwurf einreichen. */
function upload_speichern(array $ich, int $id, array $p): void
{
    $st = db()->prepare("SELECT * FROM uploads WHERE id = ? AND benutzer_id = ? AND status IN ('entwurf', 'eingereicht')");
    $st->execute([$id, $ich['id']]);
    $u = $st->fetchAll()[0] ?? throw new RuntimeException('Diese Datei ist schon freigegeben oder nicht mehr da.');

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

/** Vorschlag ohne Rückfrage einreichen, wenn er vollständig und unauffällig ist. Gibt true zurück, wenn eingereicht. */
function upload_automatisch(array $ich, int $id, array $v): bool
{
    if (empty($v['pruefen'])) {
        try {
            upload_speichern($ich, $id, ['art' => $v['art'], 'als' => $v['als'], 'fach_id' => $v['fach_id'], 'blatt_id' => $v['blatt_id'], 'titel' => $v['titel'], 'thema' => $v['thema'], 'lesbar' => '1']);
            return true;
        } catch (RuntimeException) {
            // unten trotzdem einreichen, Jonas entscheidet
        }
    }
    // Unklar (kein Fach, Warnung der KI): so weit wie erkannt einreichen, der Admin ordnet im Eingang zu
    $notiz = trim((string)($v['warnung'] ?? ''));
    db()->prepare("UPDATE uploads SET art = 'neu', als = ?, fach_id = ?, blatt_id = NULL, titel = ?, thema = ?, notiz = ?, status = 'eingereicht', erstellt = ? WHERE id = ? AND benutzer_id = ? AND status = 'entwurf'")
        ->execute([$v['als'] === 'loesung' ? 'loesung' : 'leer', $v['fach_id'] ?: null, mb_substr((string)$v['titel'], 0, 150), mb_substr((string)$v['thema'], 0, 200), $notiz, jetzt(), $id, $ich['id']]);
    return false;
}

function upload_verwerfen(array $ich, int $id): void
{
    $st = db()->prepare("SELECT datei FROM uploads WHERE id = ? AND benutzer_id = ? AND status IN ('entwurf', 'eingereicht')");
    $st->execute([$id, $ich['id']]);
    if ($d = $st->fetchColumn()) {
        @unlink(EINGANG_DIR . '/' . $d);
        db()->prepare('DELETE FROM uploads WHERE id = ?')->execute([$id]);
    }
}
