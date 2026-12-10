<?php
// Grundlage: Konfiguration, Datenbank, Sitzung, Hilfsfunktionen.
declare(strict_types=1);

date_default_timezone_set('Europe/Berlin');

// Fehler sichtbar machen: Admins sehen die genaue Meldung, alle anderen einen Hinweis. Alles landet im Fehlerprotokoll.
register_shutdown_function(function () {
    $f = error_get_last();
    if ($f && in_array($f['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true) && defined('DATA_DIR') && is_dir(DATA_DIR)) {
        @file_put_contents(DATA_DIR . '/fehler.log', date('Y-m-d H:i:s') . ' Fatal: ' . $f['message'] . ' in ' . basename($f['file']) . ':' . $f['line'] . ' (' . ($_SERVER['REQUEST_URI'] ?? '') . ")\n", FILE_APPEND);
    }
});
set_exception_handler(function (Throwable $ex) {
    $text = date('Y-m-d H:i:s') . ' ' . get_class($ex) . ': ' . $ex->getMessage() . ' in ' . basename($ex->getFile()) . ':' . $ex->getLine() . ' (' . ($_SERVER['REQUEST_URI'] ?? '') . ")\n";
    if (defined('DATA_DIR') && is_dir(DATA_DIR)) @file_put_contents(DATA_DIR . '/fehler.log', $text, FILE_APPEND);
    if (!headers_sent()) http_response_code(500);
    $admin = session_status() === PHP_SESSION_ACTIVE && function_exists('ist_admin') && (static function () { try { return ist_admin(); } catch (Throwable) { return false; } })();
    echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><body style="font:16px -apple-system,sans-serif;padding:24px">'
        . '<h2>Da ist etwas schiefgelaufen.</h2><p>Bitte einen Screenshot an Jonas schicken.</p>'
        . ($admin ? '<pre style="white-space:pre-wrap;background:#f4f4f4;padding:12px;border-radius:8px">' . htmlspecialchars($text) . '</pre>' : '')
        . '<p><a href="./">Zur Startseite</a></p></body>';
});

require_once __DIR__ . '/design.php';

$cfgDatei = __DIR__ . '/../config.php';
$CFG = is_file($cfgDatei) ? (require $cfgDatei) : [];
if (!is_array($CFG)) $CFG = [];

define('APP_NAME', 'MG10');
define('EINLADUNGSCODE', (string)($CFG['einladungscode'] ?? (getenv('EINLADUNGSCODE') ?: '')));
define('OPENAI_API_KEY', (string)($CFG['openai_api_key'] ?? (getenv('OPENAI_API_KEY') ?: '')));
define('OPENAI_URL', (string)($CFG['openai_url'] ?? 'https://api.openai.com/v1/responses'));
define('OPENAI_MODEL', (string)($CFG['openai_model'] ?? 'gpt-5-mini'));
define('DATA_DIR', (string)($CFG['data_dir'] ?? (__DIR__ . '/../api/data')));
define('DB_FILE', DATA_DIR . '/mg10.sqlite');
define('FILES_DIR', DATA_DIR . '/dateien');     // freigegebene Blätter
define('EINGANG_DIR', DATA_DIR . '/eingang');   // eingereichte Uploads, noch nicht geprüft
define('TERMIN_DIR', DATA_DIR . '/termine');    // Themenzettel zu Klassenarbeiten
define('BESTAND_DIR', __DIR__ . '/../bestand'); // Grundbestand aus dem Repo
define('MAX_UPLOAD', 6 * 1024 * 1024);
define('ERLAUBTE_TYPEN', ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png']);

// ---------------------------------------------------------------- Datenbank

function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;
    foreach ([DATA_DIR, FILES_DIR, EINGANG_DIR, TERMIN_DIR] as $d) if (!is_dir($d)) mkdir($d, 0770, true);
    // Schutz des Datenordners, auch wenn er beim Deploy ausgelassen wurde
    if (!is_file(DATA_DIR . '/.htaccess')) @file_put_contents(DATA_DIR . '/.htaccess', "Require all denied\nDeny from all\n");
    $pdo = new PDO('sqlite:' . DB_FILE);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON; PRAGMA journal_mode = WAL; PRAGMA busy_timeout = 5000;');
    migrieren($pdo);
    return $pdo;
}

function migrieren(PDO $db): void
{
    $v = (int)$db->query('PRAGMA user_version')->fetchColumn();
    if ($v < 1) {
        $db->exec(<<<SQL
        CREATE TABLE benutzer (
            id INTEGER PRIMARY KEY,
            name TEXT NOT NULL,
            email TEXT NOT NULL UNIQUE,
            pass_hash TEXT NOT NULL,
            rolle TEXT NOT NULL DEFAULT 'schueler',      -- 'admin' | 'schueler'
            erstellt TEXT NOT NULL,
            letzter_login TEXT
        );
        CREATE TABLE einladungen (
            id INTEGER PRIMARY KEY,
            code TEXT NOT NULL UNIQUE,
            notiz TEXT NOT NULL DEFAULT '',
            erstellt_von INTEGER REFERENCES benutzer(id) ON DELETE SET NULL,
            erstellt TEXT NOT NULL,
            benutzt_von INTEGER REFERENCES benutzer(id) ON DELETE SET NULL,
            benutzt_am TEXT
        );
        CREATE TABLE login_versuche (
            id INTEGER PRIMARY KEY,
            schluessel TEXT NOT NULL,
            zeit INTEGER NOT NULL
        );
        CREATE INDEX idx_login_versuche ON login_versuche(schluessel, zeit);
        CREATE TABLE faecher (
            id INTEGER PRIMARY KEY,
            kuerzel TEXT NOT NULL UNIQUE,               -- LF1, DE, WISO …
            name TEXT NOT NULL,
            beschreibung TEXT NOT NULL DEFAULT '',
            jahr INTEGER NOT NULL DEFAULT 1,
            sort INTEGER NOT NULL DEFAULT 0
        );
        CREATE TABLE blaetter (
            id INTEGER PRIMARY KEY,
            fach_id INTEGER NOT NULL REFERENCES faecher(id) ON DELETE RESTRICT,
            titel TEXT NOT NULL,
            thema TEXT NOT NULL DEFAULT '',
            sort INTEGER NOT NULL DEFAULT 0,
            datei_leer TEXT, sha_leer TEXT, typ_leer TEXT,
            datei_loesung TEXT, sha_loesung TEXT, typ_loesung TEXT,
            loesung_von INTEGER REFERENCES benutzer(id) ON DELETE SET NULL,
            erstellt TEXT NOT NULL
        );
        CREATE INDEX idx_blaetter_fach ON blaetter(fach_id, sort, titel);
        CREATE TABLE uploads (
            id INTEGER PRIMARY KEY,
            benutzer_id INTEGER REFERENCES benutzer(id) ON DELETE SET NULL,
            original TEXT NOT NULL,
            datei TEXT NOT NULL,
            typ TEXT NOT NULL,
            groesse INTEGER NOT NULL,
            sha TEXT NOT NULL UNIQUE,
            art TEXT NOT NULL,                            -- 'neu' | 'leer' | 'loesung'
            fach_id INTEGER REFERENCES faecher(id) ON DELETE SET NULL,
            blatt_id INTEGER REFERENCES blaetter(id) ON DELETE SET NULL,
            titel TEXT NOT NULL DEFAULT '',
            notiz TEXT NOT NULL DEFAULT '',
            status TEXT NOT NULL DEFAULT 'eingereicht',   -- eingereicht | freigegeben | abgelehnt
            ki TEXT,                                      -- JSON-Vorschlag der KI
            grund TEXT NOT NULL DEFAULT '',
            erstellt TEXT NOT NULL,
            erledigt TEXT
        );
        CREATE TABLE blockwochen (
            id INTEGER PRIMARY KEY,
            kw INTEGER NOT NULL,
            von TEXT NOT NULL,
            bis TEXT NOT NULL,
            hinweis TEXT NOT NULL DEFAULT ''
        );
        CREATE TABLE stunden (
            id INTEGER PRIMARY KEY,
            tag INTEGER NOT NULL,          -- 1 = Montag … 5 = Freitag
            von TEXT NOT NULL,
            bis TEXT NOT NULL,
            fach TEXT NOT NULL,
            lehrer TEXT NOT NULL DEFAULT '',
            raum TEXT NOT NULL DEFAULT ''
        );
        CREATE TABLE einstellungen (schluessel TEXT PRIMARY KEY, wert TEXT NOT NULL);
        PRAGMA user_version = 1;
        SQL);
        grunddaten($db);
    }
    if ($v < 2) {
        // v2: Upload in zwei Schritten (Entwurf mit KI-Vorschlag, dann Speichern); neues Blatt kann leer oder Lösung sein
        $db->exec(<<<SQL
        ALTER TABLE uploads ADD COLUMN als TEXT NOT NULL DEFAULT 'leer';
        ALTER TABLE uploads ADD COLUMN thema TEXT NOT NULL DEFAULT '';
        PRAGMA user_version = 2;
        SQL);
    }
    if ($v < 3) {
        // v3: Termine (Klassenarbeit, Ausfall, Änderung, Info) für bestimmte Tage
        $db->exec(<<<SQL
        CREATE TABLE termine (
            id INTEGER PRIMARY KEY,
            datum TEXT NOT NULL,
            art TEXT NOT NULL DEFAULT 'info',
            fach TEXT NOT NULL DEFAULT '',
            text TEXT NOT NULL,
            benutzer_id INTEGER,
            erstellt TEXT NOT NULL
        );
        CREATE INDEX termine_datum ON termine(datum);
        PRAGMA user_version = 3;
        SQL);
    }
    if ($v < 4) {
        // v4: offizielle Lernfeld-Namen (Rahmenlehrplan), nur wo noch der Platzhalter steht
        $st = $db->prepare("UPDATE faecher SET name = ? WHERE kuerzel = ? AND name = ?");
        foreach (['1' => 'Beruf und Betrieb präsentieren', '2' => 'Bild- und Tonaufnahmegeräte einrichten', '3' => 'Bild- und Tonaufnahmen durchführen', '4' => 'Bild- und Tonmaterial auswählen, bearbeiten und bereitstellen'] as $n => $name) {
            $st->execute([$name, 'LF' . $n, 'Lernfeld ' . $n]);
        }
        $db->exec('PRAGMA user_version = 4');
    }
    if ($v < 5) {
        // v5: gemeinsamer Klassencode; merken, wie sich jemand angemeldet hat
        $db->exec("ALTER TABLE benutzer ADD COLUMN ueber TEXT NOT NULL DEFAULT ''");
        $db->exec('PRAGMA user_version = 5');
    }
    if ($v < 6) {
        // v6: Zeitpunkt der letzten Änderung je Blatt (für „aktualisiert“ in der Fächerübersicht)
        $db->exec("ALTER TABLE blaetter ADD COLUMN geaendert TEXT NOT NULL DEFAULT ''");
        $db->exec('UPDATE blaetter SET geaendert = erstellt');
        $db->exec('PRAGMA user_version = 6');
    }
    if ($v < 7) {
        // v7: Events mit Mitbringliste
        $db->exec(<<<SQL
        CREATE TABLE beitraege (
            id INTEGER PRIMARY KEY,
            termin_id INTEGER NOT NULL REFERENCES termine(id) ON DELETE CASCADE,
            benutzer_id INTEGER NOT NULL REFERENCES benutzer(id) ON DELETE CASCADE,
            text TEXT NOT NULL,
            erstellt TEXT NOT NULL,
            UNIQUE (termin_id, benutzer_id)
        );
        PRAGMA user_version = 7;
        SQL);
    }
    if ($v < 8) {
        // v8: Klassenarbeit mit "Was kommt dran" und Dateien
        $db->exec(<<<SQL
        ALTER TABLE termine ADD COLUMN themen TEXT NOT NULL DEFAULT '';
        ALTER TABLE termine ADD COLUMN themen_von INTEGER;
        CREATE TABLE termin_dateien (
            id INTEGER PRIMARY KEY,
            termin_id INTEGER NOT NULL REFERENCES termine(id) ON DELETE CASCADE,
            benutzer_id INTEGER REFERENCES benutzer(id) ON DELETE SET NULL,
            datei TEXT NOT NULL,
            typ TEXT NOT NULL,
            original TEXT NOT NULL,
            groesse INTEGER NOT NULL,
            erstellt TEXT NOT NULL
        );
        PRAGMA user_version = 8;
        SQL);
    }
    if ($v < 9) {
        // v9: kurze Einführung nach der ersten Anmeldung (bestehender Admin hat sie schon gesehen)
        $db->exec("ALTER TABLE benutzer ADD COLUMN willkommen INTEGER NOT NULL DEFAULT 0; UPDATE benutzer SET willkommen = 1 WHERE rolle = 'admin'; PRAGMA user_version = 9;");
    }
    if ($v < 10) {
        // v10: Datensparsamkeit. Keine IP-Adressen, kein "zuletzt da", Fotos ohne Standort und Kameradaten.
        $db->exec("DELETE FROM login_versuche; UPDATE benutzer SET letzter_login = NULL; PRAGMA user_version = 10;");
        foreach ([FILES_DIR, EINGANG_DIR, TERMIN_DIR] as $ordner) {
            foreach (array_merge(glob($ordner . '/*.jpg') ?: [], glob($ordner . '/*.png') ?: []) as $datei) metadaten_entfernen($datei, str_ends_with($datei, '.png') ? 'image/png' : 'image/jpeg');
        }
    }
    if ($v < 11) {
        // v11: Ordner-Upload. Prüfsumme der Originaldatei (vor dem Entfernen der Foto-Metadaten) für den Abgleich,
        // Ordnerpfad als Hinweis für die Zuordnung; WiSo-Heft beschreiben, damit es erkannt wird.
        $db->exec("ALTER TABLE uploads ADD COLUMN sha_roh TEXT; ALTER TABLE uploads ADD COLUMN pfad TEXT NOT NULL DEFAULT ''; CREATE INDEX idx_uploads_sha_roh ON uploads(sha_roh);");
        $db->exec("INSERT OR IGNORE INTO faecher (kuerzel, name, beschreibung, sort) VALUES ('WISO', 'Wirtschafts- und Sozialkunde', '', 60)");
        $db->exec("UPDATE faecher SET beschreibung = 'WiSo-Heft (Fotos und Scans der Heftseiten), Ausbildung, Arbeitsrecht, Sozialversicherung, Wirtschaft' WHERE kuerzel = 'WISO' AND beschreibung = ''");
        $db->exec('PRAGMA user_version = 11');
    }
    if ($v < 12) {
        // v12: gedruckter Text je Fassung, damit gleiche Blätter auch als Scan, Foto oder anderes PDF erkannt werden
        $db->exec("ALTER TABLE blaetter ADD COLUMN text_leer TEXT; ALTER TABLE blaetter ADD COLUMN text_loesung TEXT; ALTER TABLE uploads ADD COLUMN drucktext TEXT; ALTER TABLE uploads ADD COLUMN lauf TEXT; PRAGMA user_version = 12;");
    }
}

const TERMIN_ARTEN = [
    'klassenarbeit' => ['Klassenarbeit', '#c8505a', '#fbe6e8'],
    'ausfall' => ['Fällt aus', '#7c7f92', '#eff0f4'],
    'aenderung' => ['Änderung', '#c4893a', '#fcf1d9'],
    'info' => ['Info', '#6c64c4', '#eceafa'],
    'event' => ['Event', '#1f8a80', '#d3efeb'],
];

/** Termine ab heute (oder in einem Zeitraum), mit Namen der Eintragenden. */
function termine(string $von, ?string $bis = null, int $limit = 100): array
{
    $sql = 'SELECT t.*, b.name AS von_name FROM termine t LEFT JOIN benutzer b ON b.id = t.benutzer_id WHERE t.datum >= ?'
         . ($bis ? ' AND t.datum <= ?' : '') . ' ORDER BY t.datum, t.id LIMIT ' . $limit;
    $st = db()->prepare($sql);
    $st->execute($bis ? [$von, $bis] : [$von]);
    return $st->fetchAll();
}

function termin_speichern(array $ich, array $p): int
{
    $datum = (string)($p['datum'] ?? '');
    $d = DateTime::createFromFormat('!Y-m-d', $datum);
    if (!$d || $d->format('Y-m-d') !== $datum) throw new RuntimeException('Bitte ein gültiges Datum wählen.');
    $art = (string)($p['art'] ?? 'info');
    if (!isset(TERMIN_ARTEN[$art])) $art = 'info';
    $text = trim(mb_substr((string)($p['text'] ?? ''), 0, 200));
    $fach = trim(mb_substr((string)($p['fach'] ?? ''), 0, 40));
    if ($text === '' && $fach === '') throw new RuntimeException('Bitte kurz schreiben, worum es geht.');
    db()->prepare('INSERT INTO termine (datum, art, fach, text, benutzer_id, erstellt) VALUES (?,?,?,?,?,?)')
        ->execute([$datum, $art, $fach, $text, $ich['id'], jetzt()]);
    $id = (int)db()->lastInsertId();
    if ($art === 'klassenarbeit') {
        if (trim((string)($p['themen'] ?? '')) !== '') termin_themen_speichern($ich, $id, (string)$p['themen']);
        foreach (hochgeladene_dateien('dateien') as $f) termin_datei_hochladen($ich, $id, $f);
    }
    return $id;
}

/** $_FILES[feld] mit mehreren Dateien als Liste */
function hochgeladene_dateien(string $feld): array
{
    $f = $_FILES[$feld] ?? null;
    if (!$f || !is_array($f['name'] ?? null)) return $f && ($f['error'] ?? 4) !== UPLOAD_ERR_NO_FILE ? [$f] : [];
    $aus = [];
    foreach ($f['name'] as $i => $_) {
        if (($f['error'][$i] ?? 4) === UPLOAD_ERR_NO_FILE) continue;
        $aus[] = ['name' => $f['name'][$i], 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
    }
    return array_slice($aus, 0, 10);
}

function klassenarbeit(int $id): array
{
    $st = db()->prepare("SELECT * FROM termine WHERE id = ? AND art = 'klassenarbeit'");
    $st->execute([$id]);
    $t = $st->fetch();
    if (!$t) throw new RuntimeException('Diese Klassenarbeit gibt es nicht mehr.');
    return $t;
}

/** Was kommt dran: darf jeder aus der Klasse ergänzen */
function termin_themen_speichern(array $ich, int $id, string $text): void
{
    klassenarbeit($id);
    $text = trim(mb_substr(str_replace("\r", '', $text), 0, 2000));
    db()->prepare('UPDATE termine SET themen = ?, themen_von = ? WHERE id = ?')->execute([$text, $text === '' ? null : $ich['id'], $id]);
}

function termin_datei_hochladen(array $ich, int $id, array $f): void
{
    klassenarbeit($id);
    if (in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $f['size'] > MAX_UPLOAD) throw new RuntimeException('Größer als 6 MB. Bitte verkleinern.');
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) throw new RuntimeException('Upload fehlgeschlagen. Bitte noch einmal versuchen.');
    $typ = dateityp($f['tmp_name']);
    if (!$typ) throw new RuntimeException('Erlaubt sind nur PDF, JPG und PNG.');
    metadaten_entfernen($f['tmp_name'], $typ);
    clearstatcache(true, $f['tmp_name']); $f['size'] = filesize($f['tmp_name']);
    $st = db()->prepare('SELECT COUNT(*) FROM termin_dateien WHERE termin_id = ?');
    $st->execute([$id]);
    if ((int)$st->fetchColumn() >= 15) throw new RuntimeException('Mehr als 15 Dateien pro Klassenarbeit gehen nicht.');
    $name = $id . '-' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.' . ERLAUBTE_TYPEN[$typ];
    if (!move_uploaded_file($f['tmp_name'], TERMIN_DIR . '/' . $name)) throw new RuntimeException('Datei konnte nicht gespeichert werden.');
    $original = mb_substr(basename((string)$f['name']), 0, 150) ?: 'Datei';
    db()->prepare('INSERT INTO termin_dateien (termin_id, benutzer_id, datei, typ, original, groesse, erstellt) VALUES (?,?,?,?,?,?,?)')
        ->execute([$id, $ich['id'], $name, $typ, $original, (int)$f['size'], jetzt()]);
}

/** [termin_id => [datei, …]] */
function termin_dateien(array $terminIds): array
{
    $terminIds = array_values(array_filter(array_map('intval', $terminIds)));
    if (!$terminIds) return [];
    $st = db()->prepare('SELECT d.*, b.name FROM termin_dateien d LEFT JOIN benutzer b ON b.id = d.benutzer_id WHERE d.termin_id IN (' . implode(',', array_fill(0, count($terminIds), '?')) . ') ORDER BY d.erstellt, d.id');
    $st->execute($terminIds);
    $aus = [];
    foreach ($st->fetchAll() as $r) $aus[(int)$r['termin_id']][] = $r;
    return $aus;
}

function termin_datei_loeschen(array $ich, int $dateiId): int
{
    $st = db()->prepare('SELECT * FROM termin_dateien WHERE id = ?');
    $st->execute([$dateiId]);
    $d = $st->fetch();
    if (!$d) return 0;
    if ((int)$d['benutzer_id'] !== (int)$ich['id'] && $ich['rolle'] !== 'admin') throw new RuntimeException('Nur wer die Datei hochgeladen hat oder der Admin kann sie löschen.');
    db()->prepare('DELETE FROM termin_dateien WHERE id = ?')->execute([$dateiId]);
    @unlink(TERMIN_DIR . '/' . basename($d['datei']));
    return (int)$d['termin_id'];
}

/** Mitbringliste: [termin_id => [[name, text, benutzer_id], …]] */
function beitraege(array $terminIds): array
{
    $terminIds = array_values(array_filter(array_map('intval', $terminIds)));
    if (!$terminIds) return [];
    $st = db()->prepare('SELECT x.*, b.name FROM beitraege x JOIN benutzer b ON b.id = x.benutzer_id WHERE x.termin_id IN (' . implode(',', array_fill(0, count($terminIds), '?')) . ') ORDER BY x.erstellt');
    $st->execute($terminIds);
    $aus = [];
    foreach ($st->fetchAll() as $r) $aus[(int)$r['termin_id']][] = $r;
    return $aus;
}

function beitrag_speichern(array $ich, int $terminId, string $text): void
{
    $text = trim(mb_substr($text, 0, 120));
    $st = db()->prepare("SELECT 1 FROM termine WHERE id = ? AND art = 'event'");
    $st->execute([$terminId]);
    if (!$st->fetchColumn()) throw new RuntimeException('Dieses Event gibt es nicht mehr.');
    if ($text === '') {
        db()->prepare('DELETE FROM beitraege WHERE termin_id = ? AND benutzer_id = ?')->execute([$terminId, $ich['id']]);
        return;
    }
    db()->prepare('INSERT INTO beitraege (termin_id, benutzer_id, text, erstellt) VALUES (?,?,?,?) ON CONFLICT(termin_id, benutzer_id) DO UPDATE SET text = excluded.text')
        ->execute([$terminId, $ich['id'], $text, jetzt()]);
}

/** Admin darf jeden Eintrag der Mitbringliste entfernen, sonst nur den eigenen */
function beitrag_loeschen(array $ich, int $id): int
{
    $st = db()->prepare('SELECT termin_id, benutzer_id FROM beitraege WHERE id = ?');
    $st->execute([$id]);
    $b = $st->fetch();
    if (!$b) return 0;
    if ((int)$b['benutzer_id'] !== (int)$ich['id'] && $ich['rolle'] !== 'admin') throw new RuntimeException('Du kannst nur deinen eigenen Eintrag entfernen.');
    db()->prepare('DELETE FROM beitraege WHERE id = ?')->execute([$id]);
    return (int)$b['termin_id'];
}

function termin_loeschen(array $ich, int $id): void
{
    $st = db()->prepare('SELECT benutzer_id FROM termine WHERE id = ?');
    $st->execute([$id]);
    $von = $st->fetchColumn();
    if ($von === false) return;
    if ((int)$von !== (int)$ich['id'] && $ich['rolle'] !== 'admin') throw new RuntimeException('Nur wer den Termin eingetragen hat oder der Admin kann ihn löschen.');
    foreach (termin_dateien([$id])[$id] ?? [] as $d) @unlink(TERMIN_DIR . '/' . basename($d['datei']));
    db()->prepare('DELETE FROM termine WHERE id = ?')->execute([$id]);
}

/** Fächer und Stundenplan 2026/27 (Block A, Grundstufe). Später im Admin-Bereich änderbar. */
function grunddaten(PDO $db): void
{
    $faecher = [
        ['LF1', 'Beruf und Betrieb präsentieren', 'Beruf und Betrieb präsentieren: Duales Rundfunksystem, Medienstaatsvertrag, GLN-Präsentation', 10],
        ['LF2', 'Bild- und Tonaufnahmegeräte einrichten', 'Bild- und Tonaufnahmen einrichten: Kameratechnik, Optik, Akustik, Equalizer, Mischer', 20],
        ['LF3', 'Bild- und Tonaufnahmen durchführen', 'Genre und Formate, TV-Programmanalyse, Bildgestaltung', 30],
        ['LF4', 'Bild- und Tonmaterial auswählen, bearbeiten und bereitstellen', '', 40],
        ['DE', 'Deutsch', 'Präsentation, DIN 5008', 50],
        ['WISO', 'Wirtschafts- und Sozialkunde', '', 60],
    ];
    $st = $db->prepare('INSERT INTO faecher (kuerzel, name, beschreibung, sort) VALUES (?,?,?,?)');
    foreach ($faecher as $f) $st->execute($f);

    // Blockplan EMT 2026/27, Kennzeichen A (Grundstufe, Mediengestalter Bild und Ton)
    $wochen = [
        [33, '2026-08-10', '2026-08-14', ''], [36, '2026-08-31', '2026-09-04', ''], [39, '2026-09-21', '2026-09-25', ''],
        [44, '2026-10-26', '2026-10-30', ''], [47, '2026-11-16', '2026-11-20', ''], [50, '2026-12-07', '2026-12-11', ''],
        [2, '2027-01-11', '2027-01-15', ''], [5, '2027-02-01', '2027-02-05', ''], [9, '2027-03-01', '2027-03-05', ''],
        [12, '2027-03-22', '2027-03-26', 'Freitag frei'], [17, '2027-04-26', '2027-04-30', ''],
        [20, '2027-05-17', '2027-05-21', 'Montag frei'], [23, '2027-06-07', '2027-06-11', ''],
    ];
    $st = $db->prepare('INSERT INTO blockwochen (kw, von, bis, hinweis) VALUES (?,?,?,?)');
    foreach ($wochen as $w) $st->execute($w);

    // Wochenplan laut Untis (Woche 01.–05.02.2027)
    $stunden = [
        [1, '07:45', '09:15', 'LF4', 'HaCh', '3AU06'], [1, '09:30', '11:00', 'LF3', 'DrSa', '3AU06'], [1, '11:20', '13:45', 'Deutsch', 'DrSa', '3AU06'],
        [2, '07:45', '09:15', 'LF2', 'HaCh', '3AU06'], [2, '09:30', '11:00', 'LF3', 'HaCh', '3AU06'], [2, '11:20', '12:50', 'Sport', 'WeUt', 'SH2'], [2, '13:00', '14:30', 'WiSo', 'ReSt', '3AU06'],
        [3, '07:45', '09:15', 'LF1', 'DrSa', '3AU06'], [3, '09:30', '11:00', 'LF3', 'DrSa', '3AU06'], [3, '11:20', '12:50', 'Religion', 'BaDi', '3AU06'], [3, '13:00', '14:30', 'WiSo', 'ReSt', '3AU06'],
        [4, '07:45', '09:15', 'LF2', 'AnBe', '3AU06'], [4, '09:30', '11:00', 'LF2', 'HaCh', '3AU06'], [4, '11:20', '12:50', 'LF4', 'HaCh', '3AU06'],
        [5, '07:45', '09:15', 'LF2', 'HaCh', '3AU06'], [5, '09:30', '11:00', 'LF1', 'AnBe', '3AU06'], [5, '11:20', '12:50', 'LF1', 'AnBe', '3AU06'],
    ];
    $st = $db->prepare('INSERT INTO stunden (tag, von, bis, fach, lehrer, raum) VALUES (?,?,?,?,?,?)');
    foreach ($stunden as $s) $st->execute($s);
}

function jetzt(): string { return date('Y-m-d H:i:s'); }

function einstellung(string $k, ?string $neu = null): ?string
{
    if ($neu !== null) {
        db()->prepare('INSERT INTO einstellungen (schluessel, wert) VALUES (?,?) ON CONFLICT(schluessel) DO UPDATE SET wert = excluded.wert')->execute([$k, $neu]);
        return $neu;
    }
    $st = db()->prepare('SELECT wert FROM einstellungen WHERE schluessel = ?');
    $st->execute([$k]);
    $w = $st->fetchColumn();
    return $w === false ? null : (string)$w;
}

// ---------------------------------------------------------------- Sitzung, Anmeldung

function app_pfad(): string
{
    $p = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    return $p === '' ? '/' : $p . '/';
}

function session_starten(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $tage = 60 * 60 * 24 * 60;
    session_set_cookie_params([
        'lifetime' => $tage,
        'path' => app_pfad(),
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    ini_set('session.gc_maxlifetime', (string)$tage);
    $sessDir = DATA_DIR . '/sessions';
    if (!is_dir($sessDir)) @mkdir($sessDir, 0770, true);
    if (is_dir($sessDir) && is_writable($sessDir)) session_save_path($sessDir);
    session_name('mg10');
    session_start();
}

function benutzer(): ?array
{
    static $u = false;
    if ($u !== false) return $u;
    session_starten();
    $id = (int)($_SESSION['benutzer'] ?? 0);
    if (!$id) return $u = null;
    $st = db()->prepare('SELECT id, name, email, rolle, willkommen FROM benutzer WHERE id = ?');
    $st->execute([$id]);
    return $u = ($st->fetch() ?: null);
}

function ist_admin(): bool { return (benutzer()['rolle'] ?? '') === 'admin'; }

function csrf_token(): string
{
    session_starten();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}

function csrf_feld(): string { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }

function csrf_pruefen(): void
{
    if (!hash_equals(csrf_token(), (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Sitzung abgelaufen. Bitte die Seite neu laden.');
    }
}

/** Schutz vor Passwort-Raten ohne IP-Adresse: nur ein Hash der eingegebenen Mail, nach 75 Minuten gelöscht */
function versuch_schluessel(string $email): string { return 'mail:' . hash('sha256', mb_strtolower(trim($email))); }

function zu_viele_versuche(string $email): bool
{
    $grenze = time() - 15 * 60;
    db()->prepare('DELETE FROM login_versuche WHERE zeit < ?')->execute([$grenze - 3600]);
    $st = db()->prepare('SELECT COUNT(*) FROM login_versuche WHERE schluessel = ? AND zeit >= ?');
    $st->execute([versuch_schluessel($email), $grenze]);
    return (int)$st->fetchColumn() >= 8;
}

function fehlversuch(string $email): void
{
    $st = db()->prepare('INSERT INTO login_versuche (schluessel, zeit) VALUES (?, ?)');
    $st->execute([versuch_schluessel($email), time()]);
}

function anmelden(string $email, string $passwort): void
{
    $email = mb_strtolower(trim($email));
    if (zu_viele_versuche($email)) throw new RuntimeException('Zu viele Versuche. Bitte in 15 Minuten noch einmal.');
    $st = db()->prepare('SELECT id, pass_hash FROM benutzer WHERE email = ?');
    $st->execute([$email]);
    $u = $st->fetch();
    if (!$u || !password_verify($passwort, $u['pass_hash'])) {
        fehlversuch($email);
        usleep(500000);
        throw new RuntimeException('E-Mail oder Passwort stimmt nicht.');
    }
    if (password_needs_rehash($u['pass_hash'], PASSWORD_DEFAULT)) {
        db()->prepare('UPDATE benutzer SET pass_hash = ? WHERE id = ?')->execute([password_hash($passwort, PASSWORD_DEFAULT), $u['id']]);
    }
    session_starten();
    session_regenerate_id(true);
    $_SESSION['benutzer'] = (int)$u['id'];
}

function registrieren(string $name, string $email, string $passwort, string $code): void
{
    $db = db();
    $email = mb_strtolower(trim($email));
    $name = trim($name);
    if (zu_viele_versuche($email)) throw new RuntimeException('Zu viele Versuche. Bitte in 15 Minuten noch einmal.');
    $erstes = !(int)$db->query('SELECT COUNT(*) FROM benutzer')->fetchColumn();
    $einladung = null;
    if ($erstes) {
        // Das allererste Konto braucht den Start-Code aus dem Secret EINLADUNGSCODE und wird Admin.
        if (EINLADUNGSCODE === '') throw new RuntimeException('Es ist noch kein Start-Code eingerichtet (Secret EINLADUNGSCODE).');
        if (!hash_equals(code_normal(EINLADUNGSCODE), code_normal($code))) { fehlversuch($email); throw new RuntimeException('Einladungscode stimmt nicht.'); }
    } else {
        $klasse = (string)einstellung('klassencode');
        if ($klasse !== '' && hash_equals($klasse, code_normal($code))) {
            $einladung = 'klasse';
        } else {
            $st = $db->prepare('SELECT id FROM einladungen WHERE code = ? AND benutzt_von IS NULL');
            $st->execute([code_normal($code)]);
            $einladung = $st->fetchColumn();
            if (!$einladung) { fehlversuch($email); throw new RuntimeException('Einladungscode ungültig oder schon benutzt.'); }
        }
    }
    if ($name === '') throw new RuntimeException('Bitte deinen Namen eingeben.');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Bitte eine gültige E-Mail-Adresse eingeben.');
    if (mb_strlen($passwort) < 8) throw new RuntimeException('Das Passwort braucht mindestens 8 Zeichen.');
    $st = $db->prepare('SELECT 1 FROM benutzer WHERE email = ?');
    $st->execute([$email]);
    if ($st->fetchColumn()) throw new RuntimeException('Für diese E-Mail gibt es schon ein Konto.');

    $db->beginTransaction();
    $db->prepare('INSERT INTO benutzer (name, email, pass_hash, rolle, erstellt, letzter_login, ueber) VALUES (?,?,?,?,?,?,?)')
        ->execute([$name, $email, password_hash($passwort, PASSWORD_DEFAULT), $erstes ? 'admin' : 'schueler', jetzt(), null, $erstes ? 'start' : ($einladung === 'klasse' ? 'klasse' : 'einladung')]);
    $id = (int)$db->lastInsertId();
    if ($einladung && $einladung !== 'klasse') {
        $st = $db->prepare('UPDATE einladungen SET benutzt_von = ?, benutzt_am = ? WHERE id = ? AND benutzt_von IS NULL');
        $st->execute([$id, jetzt(), $einladung]);
        if ($st->rowCount() !== 1) { $db->rollBack(); throw new RuntimeException('Der Code wurde gerade benutzt.'); }
    }
    $db->commit();
    session_starten();
    session_regenerate_id(true);
    $_SESSION['benutzer'] = $id;
}

function klassencode_anzeige(string $c): string { return $c === '' ? '' : substr($c, 0, 4) . '-' . substr($c, 4); }
/** „heute“, „gestern“, „vor 3 Tagen“ oder Datum */
function wann(?string $zeit): string
{
    if (!$zeit) return '';
    $t = strtotime(substr($zeit, 0, 10));
    $tage = (int)round((strtotime(date('Y-m-d')) - $t) / 86400);
    return match (true) { $tage <= 0 => 'heute', $tage === 1 => 'gestern', $tage < 7 => 'vor ' . $tage . ' Tagen', default => date('d.m.Y', $t) };
}

function klassengroesse(): int { return max(1, (int)(einstellung('klassengroesse') ?? 10)); }

function code_normal(string $code): string { return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code)); }

/** Neuer Code ohne verwechselbare Zeichen, z. B. K7QM4XPA. */
function code_erzeugen(): string
{
    $z = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $c = '';
    for ($i = 0; $i < 8; $i++) $c .= $z[random_int(0, strlen($z) - 1)];
    return $c;
}

// ---------------------------------------------------------------- Hilfen

/** Link zur Datei-Ansicht mit Zurück-Knopf (statt die Datei direkt zu öffnen). data-datei nennt die Datei selbst, fürs Offline-Speichern. */
function ansehen_attr(int $id, string $art, string $titel): string
{
    return 'href="ansehen.html#id=' . $id . '&amp;art=' . $art . '&amp;t=' . e(rawurlencode($titel)) . '" data-datei="datei.php?id=' . $id . '&amp;art=' . $art . '"';
}

function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function weiter(string $ziel): never
{
    header('Location: ' . $ziel, true, 303);
    exit;
}

function meldung(?string $text = null, string $art = 'ok'): ?array
{
    session_starten();
    if ($text !== null) { $_SESSION['meldung'] = [$art, $text]; return null; }
    $m = $_SESSION['meldung'] ?? null;
    unset($_SESSION['meldung']);
    return $m;
}

function datum_kurz(string $d): string
{
    $t = strtotime($d);
    return $t ? date('d.m.', $t) : $d;
}

function groesse(int $b): string
{
    return $b >= 1048576 ? number_format($b / 1048576, 1, ',', '') . ' MB' : max(1, (int)round($b / 1024)) . ' KB';
}

function faecher(): array
{
    require_once __DIR__ . '/noten.php';
    noten_db();   // legt die Spalte nur_noten an; solche Fächer (z. B. Religion) gibt es nur im Notenblatt
    return db()->query("SELECT f.*, (SELECT COUNT(*) FROM blaetter b WHERE b.fach_id = f.id) AS anzahl, (SELECT MAX(COALESCE(NULLIF(b.geaendert, ''), b.erstellt)) FROM blaetter b WHERE b.fach_id = f.id) AS aktualisiert FROM faecher f WHERE f.nur_noten = 0 ORDER BY sort, name")->fetchAll();
}

function fach(int $id): ?array
{
    $st = db()->prepare('SELECT * FROM faecher WHERE id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

function blatt(int $id): ?array
{
    $st = db()->prepare('SELECT * FROM blaetter WHERE id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

/** Prüfsumme schon vorhanden? Gibt eine Beschreibung zurück oder null. */
function dublette(string $sha): ?string
{
    $st = db()->prepare('SELECT b.titel, f.name FROM blaetter b JOIN faecher f ON f.id = b.fach_id WHERE b.sha_leer = ? OR b.sha_loesung = ?');
    $st->execute([$sha, $sha]);
    if ($r = $st->fetch()) return '„' . $r['titel'] . '“ (' . $r['name'] . ')';
    $st = db()->prepare("SELECT original, status FROM uploads WHERE (sha = ? OR sha_roh = ?) AND status != 'abgelehnt'");
    $st->execute([$sha, $sha]);
    if ($r = $st->fetch()) return match ($r['status']) {
        'entwurf' => 'deinem Upload, der noch nicht gespeichert ist',
        'eingereicht' => 'einem Upload, der schon auf Prüfung wartet',
        default => 'einem Upload, der schon freigegeben ist',
    };
    return null;
}

/** Datei in den Ablageordner legen; Name aus Prüfsumme, damit nichts doppelt liegt. */
function ablegen(string $quelle, string $sha, string $endung, bool $verschieben): string
{
    $name = substr($sha, 0, 24) . '.' . $endung;
    $ziel = FILES_DIR . '/' . $name;
    if (!is_file($ziel)) {
        $ok = $verschieben ? rename($quelle, $ziel) : copy($quelle, $ziel);
        if (!$ok) throw new RuntimeException('Datei konnte nicht gespeichert werden.');
    } elseif ($verschieben) {
        @unlink($quelle);
    }
    return $name;
}

/**
 * Entfernt Metadaten aus Fotos (z. B. GPS-Standort, Kamera, Aufnahmezeit). JPEG: APP1–APP15 und Kommentare
 * fallen weg, die Drehung vom Handy wird vorher ins Bild übernommen. PNG: nur die nötigen Bildblöcke bleiben.
 */
function metadaten_entfernen(string $pfad, string $typ): void
{
    $daten = @file_get_contents($pfad);
    if ($daten === false) return;
    if ($typ === 'image/jpeg') {
        $dreh = 1;
        if (function_exists('exif_read_data')) $dreh = (int)(@exif_read_data($pfad)['Orientation'] ?? 1);
        if ($dreh > 1 && function_exists('imagecreatefromjpeg') && ($bild = @imagecreatefromjpeg($pfad))) {
            $bild = match ($dreh) { 3 => imagerotate($bild, 180, 0), 6 => imagerotate($bild, -90, 0), 8 => imagerotate($bild, 90, 0), default => $bild };
            if ($bild && @imagejpeg($bild, $pfad, 90)) return; // neu gespeichert, ohne jede Metadaten
            $daten = (string)file_get_contents($pfad);
        }
        $neu = jpeg_ohne_metadaten($daten);
        if ($neu !== null) file_put_contents($pfad, $neu);
    } elseif ($typ === 'image/png' && str_starts_with($daten, "\x89PNG\r\n\x1a\n")) {
        $behalten = ['IHDR', 'PLTE', 'IDAT', 'IEND', 'tRNS', 'gAMA', 'cHRM', 'sRGB', 'iCCP', 'sBIT', 'pHYs'];
        $aus = substr($daten, 0, 8); $i = 8; $n = strlen($daten);
        while ($i + 12 <= $n) {
            $len = unpack('N', substr($daten, $i, 4))[1];
            $chunk = substr($daten, $i, 12 + $len);
            if (in_array(substr($daten, $i + 4, 4), $behalten, true)) $aus .= $chunk;
            $i += 12 + $len;
        }
        if (str_ends_with($aus, "IEND\xAE\x42\x60\x82")) file_put_contents($pfad, $aus);
    }
}

function jpeg_ohne_metadaten(string $d): ?string
{
    if (substr($d, 0, 2) !== "\xFF\xD8") return null;
    $aus = "\xFF\xD8"; $i = 2; $n = strlen($d);
    while ($i + 4 <= $n) {
        if ($d[$i] !== "\xFF") return null;
        $m = ord($d[$i + 1]);
        if ($m === 0xDA) return $aus . substr($d, $i); // ab Bilddaten unverändert
        $len = unpack('n', substr($d, $i + 2, 2))[1];
        $weg = ($m >= 0xE1 && $m <= 0xEF) || $m === 0xFE; // APP1–APP15 (EXIF, XMP, GPS …) und Kommentare
        if (!$weg) $aus .= substr($d, $i, 2 + $len);
        $i += 2 + $len;
    }
    return null;
}

function dateityp(string $pfad): ?string
{
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($pfad) ?: '';
    return isset(ERLAUBTE_TYPEN[$mime]) ? $mime : null;
}
