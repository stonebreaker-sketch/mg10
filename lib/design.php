<?php
// Farben und Symbole je Fach. Eigene Zeichnungen (24er-Raster, Linienstil).
declare(strict_types=1);

const FARBEN = [
    'LF1' => ['#c2456f', '#f9d5e0'],  // Präsentation: Himbeere
    'LF2' => ['#2f72c0', '#cfe2f8'],  // Kamera und Ton: Blau
    'LF3' => ['#6d4fc4', '#e0d6f8'],  // Film und Formate: Violett
    'LF4' => ['#16866f', '#c6ede1'],  // Schnitt: Türkis
    'DE'  => ['#b86e12', '#f9e0bd'],  // Deutsch: Orange
    'WISO' => ['#3e8a3e', '#d5edcf'], // WiSo: Grün
    'SPORT' => ['#c0453a', '#f8d3ce'],
    'RELIGION' => ['#8a6436', '#eedfc8'],
];

const SYMBOLE = [
    // Präsentation: Tafel mit Zeiger
    'LF1' => '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M12 16v4M8 20h8M7 12l3-3 2 2 4-4"/>',
    // Kamera mit Mikrofon
    'LF2' => '<rect x="2.5" y="7" width="13" height="10" rx="2.5"/><path d="M15.5 10.5l5-3v9l-5-3"/><circle cx="9" cy="12" r="2.5"/>',
    // Filmklappe
    'LF3' => '<rect x="3.5" y="10" width="17" height="10.5" rx="2"/><path d="M3.5 10 3 6.6a1 1 0 0 1 .8-1.1l14.6-2.6a1 1 0 0 1 1.2.8l.5 3.2L3.5 10z"/><path d="M8 5l2.6 3.6M13 4.1l2.6 3.6"/>',
    // Schnitt: Tonspur mit Schere
    'LF4' => '<path d="M3 12h2l2-5 3 10 3-8 2 5 2-2h4"/>',
    // Deutsch: Füller
    'DE' => '<path d="M14.5 4.5l5 5L9 20H4v-5z"/><path d="M12.5 6.5l5 5"/>',
    // WiSo: Aktentasche
    'WISO' => '<rect x="3" y="7" width="18" height="13" rx="2.5"/><path d="M9 7V5.5A1.5 1.5 0 0 1 10.5 4h3A1.5 1.5 0 0 1 15 5.5V7M3 12.5h18"/>',
    'SPORT' => '<circle cx="12" cy="12" r="8.5"/><path d="M12 3.5v17M3.5 12h17"/>',
    'RELIGION' => '<path d="M12 3v18M7 8h10"/>',
    '_' => '<path d="M5 4.5A1.5 1.5 0 0 1 6.5 3H19v15H6.5A1.5 1.5 0 0 0 5 19.5z"/><path d="M5 19.5A1.5 1.5 0 0 0 6.5 21H19"/>',
];

function fach_schluessel(string $kuerzelOderName): string
{
    $k = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $kuerzelOderName));
    return match ($k) { 'DEUTSCH' => 'DE', 'WIRTSCHAFTSUNDSOZIALKUNDE', 'WSO' => 'WISO', 'SP' => 'SPORT', 'RE', 'REL' => 'RELIGION', default => $k };
}

/** [kräftig, hell] für ein Fach; unbekannte Fächer bekommen eine feste Farbe aus dem Kürzel. */
function fach_farbe(string $kuerzel): array
{
    $k = fach_schluessel($kuerzel);
    if (isset(FARBEN[$k])) return FARBEN[$k];
    $liste = array_values(FARBEN);
    return $liste[crc32($k) % count($liste)];
}

function fach_symbol(string $kuerzel, string $klasse = 'symbol'): string
{
    $k = fach_schluessel($kuerzel);
    return '<svg class="' . $klasse . '" viewBox="0 0 24 24" aria-hidden="true">' . (SYMBOLE[$k] ?? SYMBOLE['_']) . '</svg>';
}

function fach_stil(string $kuerzel): string
{
    [$stark, $hell] = fach_farbe($kuerzel);
    return '--f:' . $stark . ';--fh:' . $hell;
}

/** Symbole für Bedienelemente (Tabs, Knöpfe), gleicher Linienstil wie die Fächer. */
const UI_SYMBOLE = [
    'ordner' => '<path d="M3.5 7.5a2 2 0 0 1 2-2h4l2 2.5h7a2 2 0 0 1 2 2v7.5a2 2 0 0 1-2 2h-13a2 2 0 0 1-2-2z"/>',
    'lernfelder' => '<path d="M4 6.5A2.5 2.5 0 0 1 6.5 4H11v16H6.5A2.5 2.5 0 0 1 4 17.5z"/><path d="M20 6.5A2.5 2.5 0 0 0 17.5 4H13v16h4.5a2.5 2.5 0 0 0 2.5-2.5z"/>',
    'stundenplan' => '<rect x="3.5" y="5" width="17" height="15.5" rx="3.5"/><path d="M3.5 10h17M8.5 3v4M15.5 3v4"/><path d="M8 14h2M12 14h2M8 17h2"/>',
    'upload' => '<path d="M7 18.5h-.5a4 4 0 0 1-.6-7.96A5.5 5.5 0 0 1 16.6 9a4.25 4.25 0 0 1 .9 8.4"/><path d="M12 20v-8M8.8 14.8 12 11.6l3.2 3.2"/>',
    'admin' => '<path d="M12 3l7.5 3v5.5c0 4.6-3.2 8.3-7.5 9.5-4.3-1.2-7.5-4.9-7.5-9.5V6z"/><path d="M9 12l2 2 4-4"/>',
    'plus' => '<path d="M12 5v14M5 12h14"/>',
    'leer' => '<path d="M7 3.5h7l4 4V20a.5.5 0 0 1-.5.5h-10A1.5 1.5 0 0 1 6 19V5a1.5 1.5 0 0 1 1-1.5z"/><path d="M14 3.5V8h4"/>',
    'loesung' => '<path d="M7 3.5h7l4 4V20a.5.5 0 0 1-.5.5h-10A1.5 1.5 0 0 1 6 19V5a1.5 1.5 0 0 1 1-1.5z"/><path d="M9 13.5l2 2 4-4.5"/>',
    'fehlt' => '<path d="M12 5v14M5 12h14"/>',
    'stift' => '<path d="M14.5 5.5l4 4L9 19H5v-4z"/>',
    'suche' => '<circle cx="11" cy="11" r="6.5"/><path d="M20 20l-4.2-4.2"/>',
    'uhr' => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
    'ort' => '<path d="M12 21s-6.5-5.6-6.5-11a6.5 6.5 0 0 1 13 0c0 5.4-6.5 11-6.5 11z"/><circle cx="12" cy="10" r="2.3"/>',
    'person' => '<circle cx="12" cy="8.5" r="3.7"/><path d="M4.5 20a7.5 7.5 0 0 1 15 0"/>',
    'kalender' => '<rect x="3.5" y="5" width="17" height="15.5" rx="3.5"/><path d="M3.5 10h17M8.5 3v4M15.5 3v4"/>',
    'eingang' => '<path d="M4 13.5l2.2-7A2 2 0 0 1 8.1 5h7.8a2 2 0 0 1 1.9 1.5l2.2 7V18a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2z"/><path d="M4 13.5h4.5l1 2h5l1-2H20"/>',
    'einladung' => '<rect x="3.5" y="6" width="17" height="12.5" rx="3"/><path d="M4 7.5l8 6 8-6"/>',
    'konten' => '<circle cx="9" cy="9" r="3.3"/><path d="M3 19.5a6 6 0 0 1 12 0"/><path d="M15.5 5.8a3.3 3.3 0 0 1 0 6.4M18 19.5a6 6 0 0 0-2.5-4.9"/>',
    'faecher' => '<rect x="4" y="4" width="7" height="7" rx="2"/><rect x="13" y="4" width="7" height="7" rx="2"/><rect x="4" y="13" width="7" height="7" rx="2"/><rect x="13" y="13" width="7" height="7" rx="2"/>',
    'bestand' => '<ellipse cx="12" cy="6" rx="7.5" ry="2.8"/><path d="M4.5 6v6c0 1.5 3.4 2.8 7.5 2.8s7.5-1.3 7.5-2.8V6M4.5 12v6c0 1.5 3.4 2.8 7.5 2.8s7.5-1.3 7.5-2.8v-6"/>',
    'abmelden' => '<path d="M14 4.5h3.5A1.5 1.5 0 0 1 19 6v12a1.5 1.5 0 0 1-1.5 1.5H14"/><path d="M10 16.5 5.5 12 10 7.5M5.5 12H15"/>',
    'schloss' => '<rect x="5" y="10.5" width="14" height="10" rx="3"/><path d="M8.5 10.5V8a3.5 3.5 0 0 1 7 0v2.5"/>',
    'ki' => '<path d="M12 3.5l1.6 4.4 4.4 1.6-4.4 1.6L12 15.5l-1.6-4.4L6 9.5l4.4-1.6zM18 15l.8 2.2L21 18l-2.2.8L18 21l-.8-2.2L15 18l2.2-.8z"/>',
    'noten' => '<rect x="4.5" y="3.5" width="15" height="17" rx="2.5"/><path d="M8 8.5h8M8 12h5"/><path d="M13.5 16.5l1.5 1.5 3-3.5"/>',
    'klassenarbeit' => '<path d="M7 3.5h7l4 4V20a.5.5 0 0 1-.5.5h-10A1.5 1.5 0 0 1 6 19V5a1.5 1.5 0 0 1 1-1.5z"/><path d="M14 3.5V8h4"/><path d="M9 13h6M9 16.5h4"/>',
    'sonne' => '<circle cx="12" cy="12" r="4"/><path d="M12 2.5v2.2M12 19.3v2.2M4.6 4.6l1.6 1.6M17.8 17.8l1.6 1.6M2.5 12h2.2M19.3 12h2.2M4.6 19.4l1.6-1.6M17.8 6.2l1.6-1.6"/>',
    'mond' => '<path d="M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5z"/>',
    'geraet' => '<rect x="6.5" y="2.5" width="11" height="19" rx="2.5"/><path d="M10.5 18.5h3"/>',
    'offline' => '<path d="M7 18.5h10a4 4 0 0 0 .6-7.95A5.5 5.5 0 0 0 7 9.6 4.5 4.5 0 0 0 7 18.5z"/><path d="M9.5 13.8l2 2 3.5-3.8"/>',
    'download' => '<path d="M12 4v11M7.5 10.5 12 15l4.5-4.5"/><path d="M4.5 16.5v1.5a2 2 0 0 0 2 2h11a2 2 0 0 0 2-2v-1.5"/>',
    'pfeil' => '<path d="M9.5 5.5 16 12l-6.5 6.5"/>',
    'zurueck' => '<path d="M14.5 5.5 8 12l6.5 6.5"/>',
];

function ui_symbol(string $name, string $klasse = 'ico'): string
{
    return '<svg class="' . $klasse . '" viewBox="0 0 24 24" aria-hidden="true">' . (UI_SYMBOLE[$name] ?? '') . '</svg>';
}
