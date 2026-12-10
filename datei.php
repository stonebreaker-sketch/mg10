<?php
// Liefert Blätter nur an angemeldete Mitschüler aus. Eingang-Dateien nur an den Admin.
declare(strict_types=1);
require_once __DIR__ . '/lib/app.php';

$ich = benutzer();
if (!$ich) { http_response_code(403); exit('Bitte anmelden.'); }

$id = (int)($_GET['id'] ?? 0);
$art = (string)($_GET['art'] ?? 'leer');

if ($art === 'eingang') {
    if (!ist_admin()) { http_response_code(403); exit('Nur für den Admin.'); }
    $st = db()->prepare('SELECT datei, typ, original FROM uploads WHERE id = ?');
    $st->execute([$id]);
    $r = $st->fetch();
    $pfad = $r ? EINGANG_DIR . '/' . $r['datei'] : '';
    $name = $r['original'] ?? 'datei';
} elseif ($art === 'ka') {
    // Klassenarbeit: freigegeben für alle, sonst nur für wer sie hochgeladen hat und den Admin
    require_once __DIR__ . '/lib/noten.php';
    $k = ka($id);
    $r = $k && $k['status'] !== 'abgelehnt' && ka_sichtbar($k, $ich) ? ['typ' => $k['typ']] : null;
    $pfad = $r ? KA_DIR . '/' . basename($k['datei']) : '';
    $name = $k ? (preg_replace('/[^A-Za-z0-9ÄÖÜäöüß .,()_-]+/u', '', $k['titel'] ?: 'Klassenarbeit') ?: 'Klassenarbeit') . '.' . (ERLAUBTE_TYPEN[$k['typ']] ?? 'pdf') : 'datei';
} elseif ($art === 'termin') {
    $st = db()->prepare('SELECT datei, typ, original FROM termin_dateien WHERE id = ?');
    $st->execute([$id]);
    $r = $st->fetch();
    $pfad = $r ? TERMIN_DIR . '/' . basename($r['datei']) : '';
    $name = $r['original'] ?? 'datei';
} else {
    $art = $art === 'loesung' ? 'loesung' : 'leer';
    $b = blatt($id);
    $r = $b && $b['datei_' . $art] ? ['typ' => $b['typ_' . $art]] : null;
    $pfad = $r ? FILES_DIR . '/' . $b['datei_' . $art] : '';
    $name = $b ? preg_replace('/[^A-Za-z0-9ÄÖÜäöüß .,()_-]+/u', '', $b['titel']) . ($art === 'loesung' ? ' (Lösung)' : '') . '.' . (ERLAUBTE_TYPEN[$b['typ_' . $art] ?? ''] ?? 'pdf') : 'datei';
}
if (!$r || !is_file($pfad)) { http_response_code(404); exit('Datei nicht gefunden.'); }

session_write_close();
header('Content-Type: ' . $r['typ']);
header('Content-Length: ' . filesize($pfad));
header("Content-Disposition: inline; filename*=UTF-8''" . rawurlencode($name));
header('Cache-Control: private, max-age=86400');
header('X-Content-Type-Options: nosniff');
readfile($pfad);
