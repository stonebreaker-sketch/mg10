<?php
// Inhaltsvergleich: Blätter am gedruckten Text erkennen, egal ob Scan, Foto oder PDF.
// Verglichen werden Dreiergruppen von Wörtern. Anteil gemeinsamer Gruppen am kürzeren Text >= 60 % heißt: dasselbe Blatt.
declare(strict_types=1);
require_once __DIR__ . '/app.php';

const INHALT_MIN_GRUPPEN = 8;     // weniger gedruckter Text: kein sicherer Vergleich möglich
const INHALT_SCHWELLE = 0.6;

/** Text in eine Menge von Wort-Dreiergruppen zerlegen (Kleinbuchstaben, Umlaute aufgelöst, Satzzeichen weg). */
function text_gruppen(?string $text): array
{
    $t = mb_strtolower((string)$text);
    $t = strtr($t, ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss', '-' => '']);
    $w = array_values(array_filter(preg_split('/[^a-z0-9]+/', $t) ?: [], fn($x) => strlen($x) >= 2));
    $g = [];
    for ($i = 0; $i + 2 < count($w); $i++) $g[$w[$i] . ' ' . $w[$i + 1] . ' ' . $w[$i + 2]] = true;
    return $g;
}

function text_aehnlich(array $a, array $b): float
{
    $min = min(count($a), count($b));
    if ($min < INHALT_MIN_GRUPPEN) return 0.0;
    $gemeinsam = count(array_intersect_key($a, $b));
    return $gemeinsam < INHALT_MIN_GRUPPEN ? 0.0 : $gemeinsam / $min;
}

/**
 * Sucht das Blatt mit gleichem Inhalt: erst unter den Blättern online, dann im Eingang.
 * Gibt null oder ['quelle' => 'blatt'|'upload', 'id', 'titel', 'fach_id', 'kuerzel', 'hat_leer', 'hat_loesung', 'wert'] zurück.
 */
function inhalt_treffer(?string $drucktext, int $ohneUpload = 0): ?array
{
    $neu = text_gruppen($drucktext);
    if (count($neu) < INHALT_MIN_GRUPPEN) return null;
    $bester = null;
    $blaetter = db()->query("SELECT b.id, b.titel, b.fach_id, f.kuerzel, b.text_leer, b.text_loesung, b.datei_leer IS NOT NULL AS hat_leer, b.datei_loesung IS NOT NULL AS hat_loesung
                             FROM blaetter b JOIN faecher f ON f.id = b.fach_id WHERE b.text_leer != '' OR b.text_loesung != ''")->fetchAll();
    foreach ($blaetter as $b) {
        $wert = max(text_aehnlich($neu, text_gruppen($b['text_leer'])), text_aehnlich($neu, text_gruppen($b['text_loesung'])));
        if ($wert >= INHALT_SCHWELLE && (!$bester || $wert > $bester['wert'])) {
            $bester = ['quelle' => 'blatt', 'id' => (int)$b['id'], 'titel' => $b['titel'], 'fach_id' => (int)$b['fach_id'], 'kuerzel' => $b['kuerzel'], 'hat_leer' => (bool)$b['hat_leer'], 'hat_loesung' => (bool)$b['hat_loesung'], 'wert' => $wert];
        }
    }
    // Eingang: noch nicht freigegebene Uploads. Gleiches Blatt, das schon wartet, zählt auch.
    $st = db()->prepare("SELECT u.id, u.titel, u.fach_id, u.art, u.als, u.blatt_id, u.drucktext, f.kuerzel FROM uploads u LEFT JOIN faecher f ON f.id = u.fach_id
                         WHERE u.status = 'eingereicht' AND u.id != ? AND u.drucktext != ''");
    $st->execute([$ohneUpload]);
    $wartend = [];
    foreach ($st->fetchAll() as $u) {
        $wert = text_aehnlich($neu, text_gruppen($u['drucktext']));
        if ($wert < INHALT_SCHWELLE) continue;
        $seite = $u['art'] === 'neu' ? $u['als'] : $u['art'];
        $wartend[] = $seite;
        if (!$bester) $bester = ['quelle' => 'upload', 'id' => (int)$u['id'], 'titel' => $u['titel'], 'fach_id' => (int)$u['fach_id'], 'kuerzel' => (string)$u['kuerzel'], 'blatt_id' => (int)$u['blatt_id'], 'hat_leer' => false, 'hat_loesung' => false, 'wert' => $wert];
    }
    if ($bester) {
        // Fassungen, die schon im Eingang warten, gelten auch als vorhanden
        if (in_array('leer', $wartend, true)) $bester['hat_leer'] = true;
        if (in_array('loesung', $wartend, true)) $bester['hat_loesung'] = true;
    }
    return $bester;
}

/** Zahl der Dateien (online und im Eingang), deren gedruckter Text noch nicht erfasst ist. */
function bestand_offen(): int
{
    $db = db();
    return (int)$db->query('SELECT (SELECT COUNT(*) FROM blaetter WHERE datei_leer IS NOT NULL AND text_leer IS NULL)
        + (SELECT COUNT(*) FROM blaetter WHERE datei_loesung IS NOT NULL AND text_loesung IS NULL)
        + (SELECT COUNT(*) FROM uploads WHERE status = \'eingereicht\' AND drucktext IS NULL)')->fetchColumn();
}

/** Liest für bis zu $n Dateien den gedruckten Text (KI). Gibt ['erledigt', 'fehler', 'offen'] zurück. */
function bestand_erfassen(int $n): array
{
    require_once __DIR__ . '/ki.php';
    if (!ki_verfuegbar()) return ['fehler' => 'Kein OpenAI-Schlüssel eingerichtet (Secret OPENAI_API_KEY).'];
    $db = db();
    $arbeit = [];
    foreach (['leer', 'loesung'] as $art) {
        foreach ($db->query("SELECT id, datei_$art AS datei, typ_$art AS typ FROM blaetter WHERE datei_$art IS NOT NULL AND text_$art IS NULL LIMIT $n")->fetchAll() as $b) {
            $arbeit[] = [FILES_DIR . '/' . $b['datei'], $b['typ'] ?: 'application/pdf', "UPDATE blaetter SET text_$art = ? WHERE id = ?", (int)$b['id']];
        }
    }
    foreach ($db->query("SELECT id, datei, typ FROM uploads WHERE status = 'eingereicht' AND drucktext IS NULL LIMIT $n")->fetchAll() as $u) {
        $arbeit[] = [EINGANG_DIR . '/' . $u['datei'], $u['typ'], 'UPDATE uploads SET drucktext = ? WHERE id = ?', (int)$u['id']];
    }
    $erledigt = 0; $fehler = 0;
    foreach (array_slice($arbeit, 0, $n) as [$pfad, $typ, $sql, $id]) {
        $text = ki_drucktext($pfad, $typ);
        if ($text === null) $fehler++;
        $db->prepare($sql)->execute([(string)$text, $id]);   // auch bei Fehler leer markieren, sonst hängt die Schleife
        $erledigt++;
    }
    return ['erledigt' => $erledigt, 'nicht_gelesen' => $fehler, 'offen' => bestand_offen()];
}
