<?php
// JSON-Schnittstelle für den Upload (mehrere Dateien, KI-Vorschlag, Speichern pro Blatt).
declare(strict_types=1);
require_once __DIR__ . '/lib/upload.php';
require_once __DIR__ . '/lib/ki.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function antwort(array $daten, int $code = 200): never
{
    http_response_code($code);
    echo json_encode($daten, JSON_UNESCAPED_UNICODE);
    exit;
}

set_exception_handler(function (Throwable $ex) {
    @file_put_contents(DATA_DIR . '/fehler.log', date('Y-m-d H:i:s') . ' api: ' . $ex->getMessage() . ' in ' . basename($ex->getFile()) . ':' . $ex->getLine() . "\n", FILE_APPEND);
    antwort(['fehler' => 'Serverfehler. Bitte noch einmal versuchen.'], 500);
});

$ich = benutzer() ?? antwort(['fehler' => 'Bitte neu anmelden.'], 401);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') antwort(['fehler' => 'Nur POST.'], 405);
if (!$_POST && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) antwort(['fehler' => 'Größer als 6 MB. Bitte verkleinern.'], 413);
if (!hash_equals(csrf_token(), (string)($_POST['csrf'] ?? ''))) antwort(['fehler' => 'Sitzung abgelaufen. Bitte die Seite neu laden.'], 400);

$aktion = (string)($_POST['aktion'] ?? '');
try {
    switch ($aktion) {
        case 'hochladen':
            entwuerfe_aufraeumen();
            $id = upload_datei($ich, $_FILES['datei'] ?? null);
            session_write_close();   // andere Dateien dürfen parallel laufen, während die KI liest
            if (ki_verfuegbar()) {
                set_time_limit(120);
                try { ki_vorschlag($id); } catch (Throwable) {}
            }
            antwort(['id' => $id, 'vorschlag' => upload_vorschlag($id)]);
        case 'speichern':
            upload_speichern($ich, (int)($_POST['id'] ?? 0), $_POST);
            antwort(['ok' => true]);
        case 'verwerfen':
            upload_verwerfen($ich, (int)($_POST['id'] ?? 0));
            antwort(['ok' => true]);
    }
    antwort(['fehler' => 'Unbekannte Aktion.'], 400);
} catch (RuntimeException $ex) {
    antwort(['fehler' => $ex->getMessage()], 422);
}
