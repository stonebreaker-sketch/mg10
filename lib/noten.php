<?php
// Notenblatt (privat: jeder sieht nur seine eigenen Noten, auch der Admin nicht) und Klassenarbeiten
// (ohne Namen und ohne Note, nach Prüfung durch den Admin für die ganze Klasse sichtbar).
declare(strict_types=1);
require_once __DIR__ . '/app.php';

define('KA_DIR', DATA_DIR . '/klassenarbeiten');

/** Gewichtung der Notenarten. Fehlt eine Art, zählen die anderen anteilig. */
const NOTEN_ARTEN = [
    'GLN' => ['Großer Leistungsnachweis', 50],
    'KLN' => ['Kleiner Leistungsnachweis', 25],
    'SL'  => ['Sonstige Leistung (mündlich, Mitarbeit)', 25],
];

/** Tabellen anlegen, falls noch nicht da. Unabhängig von user_version, damit sich nichts mit anderen Änderungen überschneidet. */
function noten_db(): PDO
{
    static $fertig = false;
    $db = db();
    if ($fertig) return $db;
    $db->exec(<<<SQL
    CREATE TABLE IF NOT EXISTS klassenarbeiten (
        id INTEGER PRIMARY KEY,
        fach_id INTEGER NOT NULL REFERENCES faecher(id) ON DELETE CASCADE,
        titel TEXT NOT NULL DEFAULT '',
        datum TEXT NOT NULL DEFAULT '',
        datei TEXT NOT NULL,
        typ TEXT NOT NULL,
        groesse INTEGER NOT NULL,
        sha TEXT NOT NULL,
        benutzer_id INTEGER REFERENCES benutzer(id) ON DELETE SET NULL,
        status TEXT NOT NULL DEFAULT 'eingereicht',   -- eingereicht | freigegeben | abgelehnt
        ki TEXT,
        grund TEXT NOT NULL DEFAULT '',
        erstellt TEXT NOT NULL,
        erledigt TEXT
    );
    CREATE INDEX IF NOT EXISTS idx_ka_fach ON klassenarbeiten(fach_id, status);
    CREATE INDEX IF NOT EXISTS idx_ka_sha ON klassenarbeiten(sha);
    CREATE TABLE IF NOT EXISTS noten (
        id INTEGER PRIMARY KEY,
        benutzer_id INTEGER NOT NULL REFERENCES benutzer(id) ON DELETE CASCADE,
        fach_id INTEGER NOT NULL REFERENCES faecher(id) ON DELETE CASCADE,
        art TEXT NOT NULL,                             -- GLN | KLN | SL
        note REAL NOT NULL,
        titel TEXT NOT NULL DEFAULT '',
        datum TEXT NOT NULL DEFAULT '',
        ka_id INTEGER REFERENCES klassenarbeiten(id) ON DELETE SET NULL,
        erstellt TEXT NOT NULL
    );
    CREATE INDEX IF NOT EXISTS idx_noten_benutzer ON noten(benutzer_id, fach_id);
    SQL);
    // Fächer nur fürs Notenblatt (ohne Fachkarte auf der Startseite, ohne Uploads), z. B. Religion
    $spalten = array_column($db->query('PRAGMA table_info(faecher)')->fetchAll(), 'name');
    if (!in_array('nur_noten', $spalten, true)) {
        $db->exec('ALTER TABLE faecher ADD COLUMN nur_noten INTEGER NOT NULL DEFAULT 0');
        $db->exec("INSERT OR IGNORE INTO faecher (kuerzel, name, beschreibung, sort, nur_noten) VALUES ('REL', 'Religion', '', 70, 1)");
    }
    if (!is_dir(KA_DIR)) mkdir(KA_DIR, 0770, true);
    $fertig = true;
    return $db;
}

/** Alles fürs eigene Notenblatt: Fächer und die eigenen Noten (mit Stand der angehängten Klassenarbeit). */
function notenblatt(array $ich): array
{
    $db = noten_db();
    $faecher = array_map(fn($f) => ['id' => (int)$f['id'], 'kuerzel' => $f['kuerzel'], 'name' => $f['name'], 'nurNoten' => !empty($f['nur_noten']), 'farbe' => fach_farbe($f['kuerzel']), 'symbol' => fach_symbol($f['kuerzel'])],
        $db->query('SELECT * FROM faecher ORDER BY sort, name')->fetchAll());
    $st = $db->prepare('SELECT n.id, n.fach_id, n.art, n.note, n.titel, n.datum, n.ka_id, k.status AS ka_status, k.titel AS ka_titel
                        FROM noten n LEFT JOIN klassenarbeiten k ON k.id = n.ka_id WHERE n.benutzer_id = ? ORDER BY n.datum, n.id');
    $st->execute([$ich['id']]);
    $noten = array_map(fn($n) => ['id' => (int)$n['id'], 'fach' => (int)$n['fach_id'], 'art' => $n['art'], 'note' => (float)$n['note'], 'titel' => $n['titel'], 'datum' => $n['datum'],
        'ka' => $n['ka_id'] ? ['id' => (int)$n['ka_id'], 'status' => $n['ka_status'], 'titel' => $n['ka_titel']] : null], $st->fetchAll());
    $gewichte = array_map(fn($a) => $a[1], NOTEN_ARTEN);
    return ['faecher' => $faecher, 'noten' => $noten, 'gewichte' => $gewichte];
}

function note_pruefen(mixed $wert): float
{
    $n = is_numeric($wert) ? round((float)$wert, 2) : 0.0;
    if ($n < 1 || $n > 6) throw new RuntimeException('Die Note muss zwischen 1 und 6 liegen.');
    return $n;
}

/** Neue Note eintragen, optional mit Klassenarbeit. Gibt die neue Zeile zurück. */
function note_eintragen(array $ich, array $p, ?array $datei): array
{
    $db = noten_db();
    $fachId = (int)($p['fach'] ?? 0);
    if (!fach($fachId)) throw new RuntimeException('Dieses Fach gibt es nicht.');
    $art = strtoupper((string)($p['art'] ?? ''));
    if (!isset(NOTEN_ARTEN[$art])) throw new RuntimeException('Bitte GLN, KLN oder SL wählen.');
    $note = note_pruefen($p['note'] ?? null);
    $titel = trim(mb_substr((string)($p['titel'] ?? ''), 0, 80));
    $datum = (string)($p['datum'] ?? '');
    if ($datum !== '' && (!($d = DateTime::createFromFormat('!Y-m-d', $datum)) || $d->format('Y-m-d') !== $datum)) $datum = '';
    if ($datum === '') $datum = date('Y-m-d');

    $kaId = null;
    if ($datei && ($datei['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        if (!empty(fach($fachId)['nur_noten'])) throw new RuntimeException('Zu diesem Fach gibt es keine Klassenarbeiten in der App.');
        if ($art === 'SL') throw new RuntimeException('Zu SL gibt es keine Klassenarbeit.');
        $kaId = ka_hochladen($ich, $fachId, $titel, $datum, $datei);
    }
    $db->prepare('INSERT INTO noten (benutzer_id, fach_id, art, note, titel, datum, ka_id, erstellt) VALUES (?,?,?,?,?,?,?,?)')
        ->execute([$ich['id'], $fachId, $art, $note, $titel, $datum, $kaId, jetzt()]);
    return ['id' => (int)$db->lastInsertId(), 'ka' => $kaId];
}

function note_aendern(array $ich, int $id, array $p): void
{
    $db = noten_db();
    $note = note_pruefen($p['note'] ?? null);
    $art = strtoupper((string)($p['art'] ?? ''));
    if (!isset(NOTEN_ARTEN[$art])) throw new RuntimeException('Bitte GLN, KLN oder SL wählen.');
    $titel = trim(mb_substr((string)($p['titel'] ?? ''), 0, 80));
    $st = $db->prepare('UPDATE noten SET note = ?, art = ?, titel = ? WHERE id = ? AND benutzer_id = ?');
    $st->execute([$note, $art, $titel, $id, $ich['id']]);
    if (!$st->rowCount()) throw new RuntimeException('Diese Note gibt es nicht mehr.');
}

/** Eigene Note löschen. Eine noch nicht geprüfte Klassenarbeit dazu fällt mit weg; eine freigegebene bleibt für die Klasse. */
function note_loeschen(array $ich, int $id): void
{
    $db = noten_db();
    $st = $db->prepare('SELECT ka_id FROM noten WHERE id = ? AND benutzer_id = ?');
    $st->execute([$id, $ich['id']]);
    $ka = $st->fetchColumn();
    if ($ka === false) return;
    $db->prepare('DELETE FROM noten WHERE id = ? AND benutzer_id = ?')->execute([$id, $ich['id']]);
    if ($ka) {
        // nur löschen, wenn sonst niemand dieselbe Arbeit an seiner Note hat
        $st = $db->prepare("SELECT * FROM klassenarbeiten WHERE id = ? AND status != 'freigegeben' AND NOT EXISTS (SELECT 1 FROM noten WHERE ka_id = klassenarbeiten.id)");
        $st->execute([(int)$ka]);
        if ($k = $st->fetch()) ka_entfernen($k);
    }
}

/** Klassenarbeit zu einer vorhandenen eigenen Note nachreichen */
function note_ka_anhaengen(array $ich, int $id, ?array $datei): int
{
    $db = noten_db();
    $st = $db->prepare('SELECT * FROM noten WHERE id = ? AND benutzer_id = ?');
    $st->execute([$id, $ich['id']]);
    $n = $st->fetch() ?: throw new RuntimeException('Diese Note gibt es nicht mehr.');
    if ($n['art'] === 'SL') throw new RuntimeException('Zu SL gibt es keine Klassenarbeit.');
    if (!$datei || ($datei['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) throw new RuntimeException('Keine Datei angekommen.');
    $kaId = ka_hochladen($ich, (int)$n['fach_id'], (string)$n['titel'], (string)$n['datum'], $datei);
    $db->prepare('UPDATE noten SET ka_id = ? WHERE id = ?')->execute([$kaId, $id]);
    return $kaId;
}

/** Datei prüfen, Fotodaten entfernen und als eingereichte Klassenarbeit ablegen. Gleiche Datei: vorhandene wiederverwenden. */
function ka_hochladen(array $ich, int $fachId, string $titel, string $datum, array $f): int
{
    $db = noten_db();
    if (in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $f['size'] > MAX_UPLOAD) throw new RuntimeException('Die Datei ist größer als 6 MB. Bitte verkleinern.');
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) throw new RuntimeException('Upload fehlgeschlagen. Bitte noch einmal versuchen.');
    $typ = dateityp($f['tmp_name']) ?? throw new RuntimeException('Erlaubt sind nur PDF, JPG und PNG.');
    $shaRoh = hash_file('sha256', $f['tmp_name']);
    metadaten_entfernen($f['tmp_name'], $typ);
    clearstatcache(true, $f['tmp_name']);
    $sha = hash_file('sha256', $f['tmp_name']);
    $st = $db->prepare("SELECT id FROM klassenarbeiten WHERE sha IN (?, ?) AND status != 'abgelehnt' AND fach_id = ? LIMIT 1");
    $st->execute([$sha, $shaRoh, $fachId]);
    if ($vorhanden = $st->fetchColumn()) { @unlink($f['tmp_name']); return (int)$vorhanden; }
    $name = date('Ymd-His') . '-' . bin2hex(random_bytes(6)) . '.' . ERLAUBTE_TYPEN[$typ];
    if (!move_uploaded_file($f['tmp_name'], KA_DIR . '/' . $name)) throw new RuntimeException('Datei konnte nicht gespeichert werden.');
    $db->prepare('INSERT INTO klassenarbeiten (fach_id, titel, datum, datei, typ, groesse, sha, benutzer_id, erstellt) VALUES (?,?,?,?,?,?,?,?,?)')
        ->execute([$fachId, $titel, $datum, $name, $typ, (int)filesize(KA_DIR . '/' . $name), $sha, $ich['id'], jetzt()]);
    return (int)$db->lastInsertId();
}

function ka_entfernen(array $k): void
{
    @unlink(KA_DIR . '/' . basename($k['datei']));
    noten_db()->prepare('DELETE FROM klassenarbeiten WHERE id = ?')->execute([(int)$k['id']]);
}

function ka(int $id): ?array
{
    $st = noten_db()->prepare('SELECT * FROM klassenarbeiten WHERE id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

/** Darf diese Person die Datei sehen? Freigegeben: alle. Sonst: wer sie hochgeladen hat und der Admin. */
function ka_sichtbar(array $k, array $ich): bool
{
    return $k['status'] === 'freigegeben' || $ich['rolle'] === 'admin' || (int)$k['benutzer_id'] === (int)$ich['id'];
}

/** Freigegebene Klassenarbeiten eines Fachs (ohne Namen der Hochladenden) */
function ka_liste(int $fachId): array
{
    $st = noten_db()->prepare("SELECT id, titel, datum, typ, groesse FROM klassenarbeiten WHERE fach_id = ? AND status = 'freigegeben' ORDER BY datum DESC, id DESC");
    $st->execute([$fachId]);
    return $st->fetchAll();
}

/** [fach_id => Anzahl freigegebener Klassenarbeiten] */
function ka_anzahl(): array
{
    $aus = [];
    foreach (noten_db()->query("SELECT fach_id, COUNT(*) AS n FROM klassenarbeiten WHERE status = 'freigegeben' GROUP BY fach_id") as $r) $aus[(int)$r['fach_id']] = (int)$r['n'];
    return $aus;
}

function ka_offen_anzahl(): int
{
    return (int)noten_db()->query("SELECT COUNT(*) FROM klassenarbeiten WHERE status = 'eingereicht'")->fetchColumn();
}

/** KI schaut nach Namen und Noten auf der Klassenarbeit. Nur ein Hinweis für den Admin. */
function ka_ki_pruefen(int $id): ?array
{
    require_once __DIR__ . '/ki.php';
    $k = ka($id);
    if (!$k || !ki_verfuegbar() || $k['ki']) return null;
    $pfad = KA_DIR . '/' . basename($k['datei']);
    if (!is_file($pfad)) return null;
    $schema = ['type' => 'object', 'additionalProperties' => false, 'required' => ['name_sichtbar', 'note_sichtbar', 'titel', 'hinweis'], 'properties' => [
        'name_sichtbar' => ['type' => 'boolean'], 'note_sichtbar' => ['type' => 'boolean'], 'titel' => ['type' => 'string'], 'hinweis' => ['type' => 'string'],
    ]];
    $anweisung = 'Das ist eine korrigierte Klassenarbeit einer Berufsschulklasse. Sie soll ohne persönliche Angaben mit der Klasse geteilt werden. '
        . 'Prüfe: name_sichtbar (true, wenn ein Schülername oder eine Unterschrift lesbar ist), note_sichtbar (true, wenn eine Note, Punktzahl oder Bewertung lesbar ist), '
        . 'titel (kurzer Titel aus dem gedruckten Kopf, z. B. "GLN Kameratechnik", sonst leer), hinweis (ein kurzer Satz auf Deutsch, wo genau Name oder Note stehen, sonst leer). '
        . 'Schreib den Namen oder die Note selbst NICHT in die Antwort. Antworte nur mit dem JSON-Schema.';
    $v = ki_anfrage($anweisung, ki_dateiteil($pfad, $k['typ']), $schema, 'klassenarbeit');
    noten_db()->prepare('UPDATE klassenarbeiten SET ki = ? WHERE id = ?')->execute([json_encode($v, JSON_UNESCAPED_UNICODE), $id]);
    return $v;
}

// ---------------------------------------------------------------- Admin

function ka_admin_daten(): array
{
    $db = noten_db();
    return [
        'ka_offen' => $db->query("SELECT k.*, f.name AS fach, f.kuerzel FROM klassenarbeiten k JOIN faecher f ON f.id = k.fach_id WHERE k.status = 'eingereicht' ORDER BY k.id")->fetchAll(),
        'ka_frei' => $db->query("SELECT k.*, f.name AS fach, f.kuerzel FROM klassenarbeiten k JOIN faecher f ON f.id = k.fach_id WHERE k.status = 'freigegeben' ORDER BY f.sort, k.datum DESC LIMIT 100")->fetchAll(),
        'faecher' => faecher(),
    ];
}

/** Admin-Aktionen rund um Klassenarbeiten. Gibt die Zieladresse zurück oder null, wenn die Aktion nicht hierher gehört. */
function ka_admin_aktion(string $aktion): ?string
{
    $id = (int)($_POST['id'] ?? 0);
    $zurueck = './?s=admin&b=klassenarbeiten';
    switch ($aktion) {
        case 'ka_freigeben':
            $k = ka($id) ?? throw new RuntimeException('Klassenarbeit nicht gefunden.');
            $fachId = (int)($_POST['fach_id'] ?? $k['fach_id']);
            if (!fach($fachId)) throw new RuntimeException('Bitte ein Fach wählen.');
            $titel = trim(mb_substr((string)($_POST['titel'] ?? ''), 0, 80));
            if ($titel === '') throw new RuntimeException('Bitte einen Titel eintragen.');
            noten_db()->prepare("UPDATE klassenarbeiten SET status = 'freigegeben', fach_id = ?, titel = ?, erledigt = ? WHERE id = ?")->execute([$fachId, $titel, jetzt(), $id]);
            meldung('Klassenarbeit freigegeben. Sie steht jetzt im Fach.');
            return $zurueck;
        case 'ka_ablehnen':
            $k = ka($id) ?? throw new RuntimeException('Klassenarbeit nicht gefunden.');
            @unlink(KA_DIR . '/' . basename($k['datei']));
            noten_db()->prepare("UPDATE klassenarbeiten SET status = 'abgelehnt', grund = ?, sha = sha || ':x' || id, erledigt = ? WHERE id = ?")
                ->execute([trim(mb_substr((string)($_POST['grund'] ?? ''), 0, 200)), jetzt(), $id]);
            meldung('Abgelehnt und Datei gelöscht.');
            return $zurueck;
        case 'ka_loeschen':
            $k = ka($id) ?? throw new RuntimeException('Klassenarbeit nicht gefunden.');
            ka_entfernen($k);
            meldung('Klassenarbeit gelöscht.');
            return $zurueck;
    }
    return null;
}

/** Note für die Anzeige: 2, 2+, 2−, 2,5 */
function note_text(float $n): string
{
    $g = (int)round($n);
    if (abs($n - $g) < 0.01) return (string)$g;
    if (abs($n - ($g - 0.3)) < 0.01) return $g . '+';
    if (abs($n - ($g + 0.3)) < 0.01) return $g . '−';
    return str_replace('.', ',', rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.'));
}

/**
 * [fach_id => Zeitpunkt der letzten Freigabe] für das „Neu“-Abzeichen auf der Startseite:
 * neuestes Blatt (neu, leere Fassung oder Lösung dazu) oder neueste freigegebene Klassenarbeit.
 * Was jemand schon gesehen hat, merkt sich nur das Gerät (localStorage), der Server speichert keine Besuche.
 */
function fach_staende(): array
{
    $aus = [];
    foreach (db()->query("SELECT fach_id, MAX(MAX(erstellt), MAX(COALESCE(NULLIF(geaendert, ''), erstellt))) AS t FROM blaetter GROUP BY fach_id") as $r) $aus[(int)$r['fach_id']] = (string)$r['t'];
    foreach (noten_db()->query("SELECT fach_id, MAX(COALESCE(erledigt, erstellt)) AS t FROM klassenarbeiten WHERE status = 'freigegeben' GROUP BY fach_id") as $r) {
        $id = (int)$r['fach_id'];
        if ((string)$r['t'] > ($aus[$id] ?? '')) $aus[$id] = (string)$r['t'];
    }
    return $aus;
}
