<?php
// JSON-Schnittstelle fürs eigene Notenblatt. Jede Abfrage kennt nur die Noten der angemeldeten Person.
declare(strict_types=1);
require_once __DIR__ . '/lib/noten.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function noten_antwort(array $daten, int $code = 200): never
{
    http_response_code($code);
    echo json_encode($daten, JSON_UNESCAPED_UNICODE);
    exit;
}

set_exception_handler(function (Throwable $ex) {
    @file_put_contents(DATA_DIR . '/fehler.log', date('Y-m-d H:i:s') . ' noten: ' . $ex->getMessage() . ' in ' . basename($ex->getFile()) . ':' . $ex->getLine() . "\n", FILE_APPEND);
    noten_antwort(['fehler' => 'Serverfehler. Bitte noch einmal versuchen.'], 500);
});

$ich = benutzer() ?? noten_antwort(['fehler' => 'Bitte neu anmelden.'], 401);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') noten_antwort(['fehler' => 'Nur POST.'], 405);
if (!$_POST && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) noten_antwort(['fehler' => 'Die Datei ist größer als 6 MB. Bitte verkleinern.'], 413);
if (!hash_equals(csrf_token(), (string)($_POST['csrf'] ?? ''))) noten_antwort(['fehler' => 'Sitzung abgelaufen. Bitte die Seite neu laden.'], 400);

try {
    $ka = null;
    switch ((string)($_POST['aktion'] ?? '')) {
        case 'eintragen':
            $ka = note_eintragen($ich, $_POST, $_FILES['datei'] ?? null)['ka'];
            break;
        case 'aendern':
            note_aendern($ich, (int)($_POST['id'] ?? 0), $_POST);
            if (($_FILES['datei']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) $ka = note_ka_anhaengen($ich, (int)($_POST['id'] ?? 0), $_FILES['datei']);
            break;
        case 'loeschen':
            note_loeschen($ich, (int)($_POST['id'] ?? 0));
            break;
        case 'anhaengen':
            $ka = note_ka_anhaengen($ich, (int)($_POST['id'] ?? 0), $_FILES['datei'] ?? null);
            break;
        case 'ki':
            // läuft nach dem Hochladen im Hintergrund: KI sucht Namen und Noten auf der Arbeit (Hinweis für den Admin)
            $k = ka((int)($_POST['ka'] ?? 0));
            if ($k && (int)$k['benutzer_id'] === (int)$ich['id'] && $k['status'] === 'eingereicht') {
                session_write_close();
                set_time_limit(120);
                try { ka_ki_pruefen((int)$k['id']); } catch (Throwable) {}
            }
            noten_antwort(['ok' => true]);
        default:
            noten_antwort(['fehler' => 'Unbekannte Aktion.'], 400);
    }
    noten_antwort(['ok' => true, 'ka' => $ka, 'blatt' => notenblatt($ich)]);
} catch (RuntimeException $ex) {
    noten_antwort(['fehler' => $ex->getMessage()], 422);
}
