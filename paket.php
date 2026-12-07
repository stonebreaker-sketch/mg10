<?php
// Ganzes Lernfeld als ZIP: alle Blätter, leer und mit Lösung. Nur für angemeldete Mitschüler.
declare(strict_types=1);
require_once __DIR__ . '/lib/app.php';

$ich = benutzer();
if (!$ich) { http_response_code(403); exit('Bitte anmelden.'); }
$fach = fach((int)($_GET['fach'] ?? 0));
if (!$fach) { http_response_code(404); exit('Fach nicht gefunden.'); }
$nur = in_array($_GET['nur'] ?? '', ['leer', 'loesung'], true) ? $_GET['nur'] : '';
if (!class_exists('ZipArchive')) { http_response_code(500); exit('Der Server kann keine ZIP-Dateien erstellen.'); }

$st = db()->prepare('SELECT * FROM blaetter WHERE fach_id = ? ORDER BY sort, titel');
$st->execute([$fach['id']]);
$blaetter = $st->fetchAll();

$sauber = fn(string $s) => trim(preg_replace('/\s+/', ' ', preg_replace('/[^\p{L}\p{N} .,()&+_-]+/u', ' ', $s)));
$ordner = $sauber($fach['kuerzel'] . ' ' . $fach['name']);
$tmp = tempnam(sys_get_temp_dir(), 'mg10');
$zip = new ZipArchive();
$zip->open($tmp, ZipArchive::OVERWRITE);
$anzahl = 0;
$liste = "Nr;Titel;Thema;Leer;Lösung\n";
foreach ($blaetter as $i => $b) {
    $nr = sprintf('%02d', $i + 1);
    $titel = mb_substr($sauber($b['titel']), 0, 80);
    $hat = [];
    foreach (['leer' => 'leer', 'loesung' => 'Lösung'] as $art => $wort) {
        if ($nur && $nur !== $art) continue;
        $datei = $b['datei_' . $art] ?? null;
        $pfad = $datei ? FILES_DIR . '/' . $datei : '';
        if (!$datei || !is_file($pfad)) continue;
        $endung = ERLAUBTE_TYPEN[$b['typ_' . $art] ?? ''] ?? 'pdf';
        $name = $ordner . '/' . $nr . ' ' . $titel . ' - ' . $wort . '.' . $endung;
        $zip->addFile($pfad, $name);
        $zip->setCompressionName($name, ZipArchive::CM_STORE);
        $hat[$art] = true;
        $anzahl++;
    }
    $liste .= implode(';', [$nr, str_replace(';', ',', $b['titel']), str_replace(';', ',', $b['thema']), empty($hat['leer']) ? '–' : 'ja', empty($hat['loesung']) ? '–' : 'ja']) . "\n";
}
$zip->addFromString($ordner . '/Übersicht.csv', "\xEF\xBB\xBF" . $liste);
$zip->close();
if (!$anzahl) { unlink($tmp); http_response_code(404); exit('In diesem Fach gibt es noch keine Dateien.'); }

session_write_close();
$dateiname = 'MG10 ' . $ordner . ($nur === 'leer' ? ' (nur leer)' : ($nur === 'loesung' ? ' (nur Lösungen)' : '')) . '.zip';
header('Content-Type: application/zip');
header("Content-Disposition: attachment; filename*=UTF-8''" . rawurlencode($dateiname));
header('Content-Length: ' . filesize($tmp));
header('Cache-Control: private, no-store');
readfile($tmp);
unlink($tmp);
