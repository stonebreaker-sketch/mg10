<?php
// KI-Vorschlag für einen Upload (OpenAI Responses API). Nur ein Hinweis für den Admin, entscheidet nichts.
declare(strict_types=1);
require_once __DIR__ . '/app.php';

function ki_verfuegbar(): bool { return OPENAI_API_KEY !== '' && function_exists('curl_init'); }

/** Holt einen Vorschlag und speichert ihn am Upload. Gibt den Vorschlag oder null zurück. */
function ki_vorschlag(int $uploadId): ?array
{
    if (!ki_verfuegbar()) return null;
    $db = db();
    $st = $db->prepare('SELECT * FROM uploads WHERE id = ?');
    $st->execute([$uploadId]);
    $u = $st->fetch();
    $st->closeCursor();   // sonst bleibt die Lesesperre während der KI-Anfrage offen und das Speichern scheitert
    if (!$u) return null;
    $pfad = EINGANG_DIR . '/' . $u['datei'];
    if (!is_file($pfad)) return null;

    $faecher = array_map(fn($f) => $f['kuerzel'] . ' = ' . $f['name'] . ($f['beschreibung'] ? ' (' . $f['beschreibung'] . ')' : ''), faecher());
    $liste = $db->query('SELECT b.id, f.kuerzel, b.titel, b.thema, b.datei_leer IS NOT NULL AS leer, b.datei_loesung IS NOT NULL AS loesung FROM blaetter b JOIN faecher f ON f.id = b.fach_id ORDER BY f.sort, b.titel')->fetchAll();
    $blaetter = array_map(fn($b) => '#' . $b['id'] . ' [' . $b['kuerzel'] . '] ' . $b['titel'] . ($b['thema'] ? ' – ' . $b['thema'] : '') . ' (leer: ' . ($b['leer'] ? 'ja' : 'fehlt') . ', Lösung: ' . ($b['loesung'] ? 'ja' : 'fehlt') . ')', $liste);
    $wartend = $db->query("SELECT DISTINCT f.kuerzel, u.titel FROM uploads u JOIN faecher f ON f.id = u.fach_id WHERE u.status = 'eingereicht' AND u.art = 'neu' AND u.titel != '' ORDER BY u.id DESC LIMIT 80")->fetchAll();
    $wartend = array_map(fn($w) => '[' . $w['kuerzel'] . '] ' . $w['titel'], $wartend);
    $ordner = trim((string)($u['pfad'] ?? ''));

    $anweisung = "Du sortierst Unterrichtsmaterial einer Berufsschulklasse (Mediengestalter Bild und Ton, 1. Ausbildungsjahr).\n"
        . "Schau dir die Datei an und antworte nur mit dem JSON-Schema.\n\n"
        . "Fächer:\n" . implode("\n", $faecher) . "\n\n"
        . "Vorhandene Blätter:\n" . ($blaetter ? implode("\n", $blaetter) : '(noch keine)') . "\n\n"
        . ($wartend ? "Schon eingereicht, noch nicht freigegeben (gleiche Titel wiederverwenden, wenn es dasselbe Blatt ist):\n" . implode("\n", $wartend) . "\n\n" : '')
        . "Dateiname: \"{$u['original']}\"" . ($ordner !== '' ? ", Ordner: \"{$ordner}\"" : '') . ".\n\n"
        . "Regeln: Fotos oder Scans von Seiten aus dem gedruckten WiSo-Arbeitsheft (Wirtschafts- und Sozialkunde: Ausbildung, Berufsbildungsgesetz, Ausbildungsvertrag, Jugendarbeitsschutz, "
        . "Arbeitsvertrag, Tarifvertrag, Mitbestimmung, Sozialversicherung, Steuern, Wirtschaft, Verbraucherschutz) gehören zu WISO. Steht WiSo oder Viso im Ordner- oder Dateinamen, ist es WISO. "
        . "Titel für WiSo-Heftseiten: \"WiSo-Heft S. <Seitenzahl>: <Thema>\", wenn eine Seitenzahl zu sehen ist. "
        . "Kamera, Optik, Akustik, Gehör, Mikrofone, Mischer und Equalizer gehören zu LF2, auch wenn ein Ordner eine andere Lernfeld-Nummer trägt. "
        . "Ist dasselbe Blatt schon vorhanden oder eingereicht, nimm genau denselben Titel.\n\n"
        . "Bestimme: fach (Kürzel), titel (kurz und eindeutig, z. B. \"AB2 Schallwahrnehmung: vertikale Ebene\"), thema (wenige Stichworte zum Inhalt), ausgefuellt (true, wenn Antworten eingetragen sind), "
        . "lesbar (false, wenn Handschrift oder Scan schwer lesbar ist), gleiches_blatt (ID eines vorhandenen Blatts, das dasselbe Arbeitsblatt ist, sonst 0), "
        . "klassenarbeit (true, wenn es eine benotete Klassenarbeit oder Prüfung mit Namen ist), begruendung (ein Satz auf Deutsch).";

    $daten = base64_encode((string)file_get_contents($pfad));
    $teil = $u['typ'] === 'application/pdf'
        ? ['type' => 'input_file', 'filename' => 'upload.pdf', 'file_data' => 'data:application/pdf;base64,' . $daten]
        : ['type' => 'input_image', 'image_url' => 'data:' . $u['typ'] . ';base64,' . $daten];

    $schema = [
        'type' => 'object',
        'additionalProperties' => false,
        'required' => ['fach', 'titel', 'thema', 'ausgefuellt', 'lesbar', 'gleiches_blatt', 'klassenarbeit', 'begruendung'],
        'properties' => [
            'fach' => ['type' => 'string'],
            'titel' => ['type' => 'string'],
            'thema' => ['type' => 'string'],
            'ausgefuellt' => ['type' => 'boolean'],
            'lesbar' => ['type' => 'boolean'],
            'gleiches_blatt' => ['type' => 'integer'],
            'klassenarbeit' => ['type' => 'boolean'],
            'begruendung' => ['type' => 'string'],
        ],
    ];
    $anfrage = [
        'model' => OPENAI_MODEL,
        'reasoning' => ['effort' => 'low'],
        'store' => false, // OpenAI soll den Inhalt nicht aufbewahren
        'input' => [['role' => 'user', 'content' => [['type' => 'input_text', 'text' => $anweisung], $teil]]],
        'text' => ['format' => ['type' => 'json_schema', 'name' => 'vorschlag', 'strict' => true, 'schema' => $schema]],
    ];

    $ch = curl_init(OPENAI_URL);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 90,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . OPENAI_API_KEY],
        CURLOPT_POSTFIELDS => json_encode($anfrage, JSON_UNESCAPED_UNICODE),
    ]);
    $antwort = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $json = is_string($antwort) ? json_decode($antwort, true) : null;
    if ($code !== 200 || !is_array($json)) {
        $fehler = ['fehler' => 'KI nicht erreichbar (HTTP ' . $code . ')' . (is_array($json) && isset($json['error']['message']) ? ': ' . $json['error']['message'] : '')];
        $db->prepare('UPDATE uploads SET ki = ? WHERE id = ?')->execute([json_encode($fehler, JSON_UNESCAPED_UNICODE), $uploadId]);
        return $fehler;
    }
    $text = '';
    foreach ($json['output'] ?? [] as $o) {
        foreach ($o['content'] ?? [] as $c) if (($c['type'] ?? '') === 'output_text') $text .= $c['text'];
    }
    $v = json_decode($text, true);
    if (!is_array($v)) $v = ['fehler' => 'Antwort der KI nicht lesbar.'];
    $db->prepare('UPDATE uploads SET ki = ? WHERE id = ?')->execute([json_encode($v, JSON_UNESCAPED_UNICODE), $uploadId]);
    return $v;
}
