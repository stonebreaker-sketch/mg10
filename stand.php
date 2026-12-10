<?php
// Frischer Stand je Fach für das „Neu“-Abzeichen. Kommt immer vom Server, auch wenn die Seite aus dem Cache stammt.
// Liefert nur Zeitpunkte von Freigaben, speichert nichts über die anfragende Person.
declare(strict_types=1);
require_once __DIR__ . '/lib/app.php';
require_once __DIR__ . '/lib/noten.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if (!benutzer()) { http_response_code(401); echo '{}'; exit; }
session_write_close();
echo json_encode(['staende' => (object)fach_staende()]);
