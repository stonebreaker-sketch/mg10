<?php
// Grundbestand: die bereinigten Unterlagen vom 07.12.2026 (je Blatt eine leere Fassung, höchstens eine Lösung).
// Der Admin spielt ihn einmal ein (Admin > Grundbestand). Doppelte werden über die Prüfsumme übersprungen.
declare(strict_types=1);
require_once __DIR__ . '/app.php';

const BESTAND = [
    // [Fach, Titel, Thema, leere Datei, Lösung]
    ['LF1', 'Medienproduktion: Fragenkatalog', 'Duales Rundfunksystem, Medienstaatsvertrag, KEK', 'lf1-medienproduktion-leer.pdf', 'lf1-medienproduktion-loesung.pdf'],
    ['LF1', 'Info zum GLN', 'Präsentation und schriftliche Ausarbeitung', 'lf1-info-gln.pdf', null],
    ['LF1', 'Bewertungsbogen Präsentation', 'Bewertungskriterien für den GLN', 'lf1-bewertungskriterien.pdf', null],
    ['LF2', 'Kameratechnik 1 (Skript)', 'Bildaufnahmesysteme, Kamerazug, Bildstabilisierung, Formate', 'lf2-kameratechnik1-leer.pdf', 'lf2-kameratechnik1-loesung.pdf'],
    ['LF2', 'Optik: Abbildungsmaßstab und Aufnahmeentfernung', 'Rechenwege B/G = f/a', null, 'lf2-optik-loesung.pdf'],
    ['LF2', 'AB1 Schallwahrnehmung: horizontale Ebene', 'Gruppe 1, Laufzeit- und Pegeldifferenzen, Gesetz der ersten Wellenfront', 'lf2-ab1-horizontal-leer.pdf', 'lf2-ab1-horizontal-loesung.pdf'],
    ['LF2', 'AB2 Schallwahrnehmung: vertikale Ebene', 'Gruppe 2, Medianebene', null, 'lf2-ab2-vertikal-loesung.pdf'],
    ['LF2', 'AB3 Schallwahrnehmung: Entfernung', 'Gruppe 3, Entfernungswahrnehmung', null, 'lf2-ab3-entfernung-loesung.pdf'],
    ['LF2', 'Gehör, Lautstärke, Klang (Infoblätter)', 'Aufbau des Ohrs, Kurven gleicher Lautstärke, Formanten', null, 'lf2-gehoer-infoblaetter-loesung.pdf'],
    ['LF2', 'Schallreflexion und Schallbeugung (Teams 1–3)', 'Reflexion an ebenen und gekrümmten Flächen', null, 'lf2-schallreflexion-loesung.pdf'],
    ['LF2', 'Übersicht Schallreflexion / Schallbeugung', 'Tabelle zum Ausfüllen', 'lf2-uebersicht-reflexion-beugung-leer.pdf', null],
    ['LF2', 'Skript Reflexion, Absorption, Beugung (S. 7–8)', 'Schallabsorption, Höhen-, Mitten-, Tiefenabsorber', 'lf2-skript-reflexion-s7-8.pdf', null],
    ['LF2', 'Equalizer und Filter', 'Kurven: Hochpass, Shelving, parametrischer EQ, Güte Q', 'lf2-equalizer-filter-kurven.pdf', 'lf2-equalizer-filter-loesung.pdf'],
    ['LF2', 'Mischer Sound Devices 302: Blockschaltbild', 'Signalweg ergänzen', 'lf2-sd302-schematic-leer.pdf', null],
    ['LF3', 'AB Genre', 'Genres und ihre Merkmale', 'lf3-ab-genre-leer.pdf', null],
    ['LF3', 'Tabelle Genre und Formate', 'Fiktionale und nichtfiktionale Produktion', 'lf3-tabelle-genre-formate-leer.pdf', 'lf3-tabelle-genre-formate-loesung.pdf'],
    ['LF3', 'Merkmale Actionfilm / Krankenhausserie', 'Charaktere, Figurenkonstellation, Schauplätze, Themen', null, 'lf3-merkmale-action-krankenhaus-loesung.pdf'],
    ['LF3', 'TV-Programme im Vergleich', 'Öffentlich-rechtliche und private Sender', null, 'lf3-tv-programmanalyse-loesung.pdf'],
    ['LF3', 'TV-Sendungen und ihre Kategorien', 'Sendungen je Sender zugeordnet', null, 'lf3-tv-kategorien-loesung.pdf'],
    ['DE', 'Präsentation: Vorbereitung', 'Thema, Ziel, Zielgruppe, Inhalt', 'de-praesentation-vorbereitung-leer.pdf', 'de-praesentation-vorbereitung-loesung.pdf'],
    ['DE', 'Präsentation: Vortrag', 'Eröffnung, Hauptteil, Schluss', 'de-praesentation-vortrag.pdf', null],
    ['DE', 'Info Visualisierung', 'Regeln für Folien und Plakate', 'de-info-visualisierung.pdf', null],
    ['DE', 'DIN 5008: Aufbau des Geschäftsbriefs', 'Layout-Vorlage', 'de-din5008-aufbau.pdf', null],
    ['DE', 'DIN 5008: Sprachübung', 'Betreffzeilen formulieren', 'de-din5008-sprachuebung.pdf', null],
];

/** Spielt den Grundbestand ein. Gibt [eingespielt, übersprungen, fehlend] zurück. */
function bestand_einspielen(int $adminId): array
{
    $db = db();
    $fachIds = $db->query('SELECT kuerzel, id FROM faecher')->fetchAll(PDO::FETCH_KEY_PAIR);
    $neu = 0; $da = 0; $fehlt = [];
    $sort = 0;
    foreach (BESTAND as [$kuerzel, $titel, $thema, $leer, $loesung]) {
        $sort += 10;
        $fachId = $fachIds[$kuerzel] ?? null;
        if (!$fachId) { $fehlt[] = $titel . ' (Fach ' . $kuerzel . ' fehlt)'; continue; }
        $teile = [];
        foreach (['leer' => $leer, 'loesung' => $loesung] as $art => $datei) {
            if (!$datei) continue;
            $pfad = BESTAND_DIR . '/' . $datei;
            if (!is_file($pfad)) { $fehlt[] = $datei; continue; }
            $teile[$art] = [$pfad, hash_file('sha256', $pfad), dateityp($pfad) ?? 'application/pdf'];
        }
        if (!$teile) continue;
        $schonDa = false;
        foreach ($teile as [, $sha]) if (dublette($sha)) $schonDa = true;
        if ($schonDa) { $da++; continue; }
        $werte = ['leer' => [null, null, null], 'loesung' => [null, null, null]];
        foreach ($teile as $art => [$pfad, $sha, $typ]) {
            $werte[$art] = [ablegen($pfad, $sha, ERLAUBTE_TYPEN[$typ], false), $sha, $typ];
        }
        $db->prepare('INSERT INTO blaetter (fach_id, titel, thema, sort, datei_leer, sha_leer, typ_leer, datei_loesung, sha_loesung, typ_loesung, loesung_von, erstellt)
                      VALUES (?,?,?,?,?,?,?,?,?,?,?,?)')
            ->execute([$fachId, $titel, $thema, $sort, ...$werte['leer'], ...$werte['loesung'], $werte['loesung'][0] ? $adminId : null, jetzt()]);
        $neu++;
    }
    einstellung('bestand_eingespielt', jetzt());
    return [$neu, $da, $fehlt];
}
