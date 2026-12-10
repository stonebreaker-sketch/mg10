<?php
declare(strict_types=1);
require_once __DIR__ . '/app.php';

function admin_daten(string $bereich): array
{
    $db = db();
    switch ($bereich) {
        case 'klassenarbeiten':
            require_once __DIR__ . '/noten.php';
            return ka_admin_daten();
        case 'einladungen':
            return ['klassencode' => (string)einstellung('klassencode'), 'konten' => (int)$db->query('SELECT COUNT(*) FROM benutzer')->fetchColumn(), 'einladungen' => $db->query('SELECT e.*, b.name AS benutzt_name FROM einladungen e LEFT JOIN benutzer b ON b.id = e.benutzt_von ORDER BY e.id DESC')->fetchAll()];
        case 'benutzer':
            return ['benutzer' => $db->query('SELECT b.*, (SELECT COUNT(*) FROM uploads u WHERE u.benutzer_id = b.id) AS uploads FROM benutzer b ORDER BY b.erstellt, b.id')->fetchAll()];
        case 'faecher':
            return ['faecher' => faecher()];
        case 'blatt':
            $b = blatt((int)($_GET['id'] ?? 0));
            if (!$b) weiter('./?s=admin');
            return ['blatt' => $b, 'faecher' => faecher()];
        case 'bestand':
            require_once __DIR__ . '/bestand.php';
            $log = is_file(DATA_DIR . '/fehler.log') ? array_slice(file(DATA_DIR . '/fehler.log'), -20) : [];
            require_once __DIR__ . '/inhalt.php';
            return ['fehler' => $log, 'eingespielt' => einstellung('bestand_eingespielt'), 'anzahl' => count(BESTAND), 'blaetter' => (int)$db->query('SELECT COUNT(*) FROM blaetter')->fetchColumn(), 'text_offen' => bestand_offen()];
        default:
            $offen = $db->query("SELECT u.*, b.name AS von, f.name AS fach, bl.titel AS blatt_titel FROM uploads u
                                 LEFT JOIN benutzer b ON b.id = u.benutzer_id LEFT JOIN faecher f ON f.id = u.fach_id LEFT JOIN blaetter bl ON bl.id = u.blatt_id
                                 WHERE u.status = 'eingereicht' ORDER BY u.id")->fetchAll();
            $erledigt = $db->query("SELECT u.*, b.name AS von FROM uploads u LEFT JOIN benutzer b ON b.id = u.benutzer_id
                                    WHERE u.status IN ('freigegeben', 'abgelehnt') ORDER BY u.erledigt DESC LIMIT 15")->fetchAll();
            $blaetter = $db->query('SELECT b.id, b.titel, b.datei_leer IS NOT NULL AS hat_leer, b.datei_loesung IS NOT NULL AS hat_loesung, f.kuerzel
                                    FROM blaetter b JOIN faecher f ON f.id = b.fach_id ORDER BY f.sort, b.sort, b.titel')->fetchAll();
            return ['offen' => $offen, 'erledigt' => $erledigt, 'blaetter' => $blaetter, 'faecher' => faecher()];
    }
}

/** Führt eine Admin-Aktion aus und gibt die Adresse zurück, zu der es danach geht. */
function admin_aktion(string $aktion, array $ich): string
{
    $db = db();
    $id = (int)($_POST['id'] ?? 0);
    if (str_starts_with($aktion, 'ka_')) {
        require_once __DIR__ . '/noten.php';
        if ($ziel = ka_admin_aktion($aktion)) return $ziel;
    }
    switch ($aktion) {
        case 'freigeben':
            $st = $db->prepare("SELECT * FROM uploads WHERE id = ? AND status = 'eingereicht'");
            $st->execute([$id]);
            $u = $st->fetchAll()[0] ?? throw new RuntimeException('Upload nicht gefunden.');
            upload_freigeben($u, (string)($_POST['ziel'] ?? ''), $_POST);
            meldung('Freigegeben.');
            return './?s=admin';

        case 'alle_freigeben':
            // Alle Vorschläge so übernehmen, wie sie eingereicht wurden. Was nicht passt, bleibt im Eingang.
            $offen = $db->query("SELECT * FROM uploads WHERE status = 'eingereicht' ORDER BY id")->fetchAll();
            $ok = 0; $offenGeblieben = 0;
            foreach ($offen as $u) {
                $ki = $u['ki'] ? json_decode($u['ki'], true) : null;
                if (is_array($ki) && !empty($ki['klassenarbeit'])) { $offenGeblieben++; continue; }
                $p = ['fach_id' => $u['fach_id'], 'titel' => $u['titel'], 'thema' => $u['thema'], 'als' => $u['als'], 'blatt_id' => $u['blatt_id']];
                try {
                    $db->beginTransaction();
                    upload_freigeben($u, $u['art'] === 'neu' ? 'neu' : $u['art'], $p);
                    $db->commit();
                    $ok++;
                } catch (RuntimeException) {
                    if ($db->inTransaction()) $db->rollBack();
                    $offenGeblieben++;
                }
            }
            meldung($ok . ' freigegeben.' . ($offenGeblieben ? ' ' . $offenGeblieben . ' brauchen dich noch, sie stehen unten.' : ''), $ok || !$offenGeblieben ? 'ok' : 'fehler');
            return './?s=admin';

        case 'ablehnen':
            $st = $db->prepare("SELECT datei FROM uploads WHERE id = ? AND status = 'eingereicht'");
            $st->execute([$id]);
            $datei = $st->fetchColumn() ?: throw new RuntimeException('Upload nicht gefunden.');
            @unlink(EINGANG_DIR . '/' . $datei);
            // Prüfsumme freigeben, damit dieselbe Datei später noch einmal eingereicht werden kann
            $db->prepare("UPDATE uploads SET status = 'abgelehnt', sha = sha || ':x' || id, grund = ?, erledigt = ? WHERE id = ?")->execute([trim((string)($_POST['grund'] ?? '')), jetzt(), $id]);
            meldung('Abgelehnt und Datei gelöscht.');
            return './?s=admin';

        case 'ki':
            require_once __DIR__ . '/ki.php';
            if (!ki_verfuegbar()) throw new RuntimeException('Kein OpenAI-Schlüssel eingerichtet (Secret OPENAI_API_KEY).');
            set_time_limit(120);
            $v = ki_vorschlag($id);
            meldung(isset($v['fehler']) ? $v['fehler'] : 'KI-Vorschlag ist da.', isset($v['fehler']) ? 'fehler' : 'ok');
            return './?s=admin#u' . $id;

        case 'zip':
            if (!class_exists('ZipArchive')) throw new RuntimeException('Der Server kann keine ZIP-Dateien erstellen. Bitte einzeln herunterladen.');
            $offen = $db->query("SELECT u.*, f.kuerzel, b.name AS von FROM uploads u LEFT JOIN faecher f ON f.id = u.fach_id LEFT JOIN benutzer b ON b.id = u.benutzer_id WHERE status = 'eingereicht' ORDER BY u.id")->fetchAll();
            if (!$offen) throw new RuntimeException('Keine offenen Uploads.');
            $tmp = tempnam(sys_get_temp_dir(), 'mg10');
            $zip = new ZipArchive();
            $zip->open($tmp, ZipArchive::OVERWRITE);
            $liste = "ID;Art;Fach;Titel;Von;Datei;Notiz\n";
            foreach ($offen as $u) {
                $name = sprintf('%03d_%s_%s_%s', $u['id'], $u['kuerzel'] ?? 'ohne', $u['art'], preg_replace('/[^A-Za-z0-9._-]+/', '_', $u['original']));
                $zip->addFile(EINGANG_DIR . '/' . $u['datei'], $name);
                $liste .= implode(';', [$u['id'], $u['art'], $u['kuerzel'], str_replace(';', ',', $u['titel']), $u['von'], $name, str_replace([';', "\n"], [',', ' '], $u['notiz'])]) . "\n";
            }
            $zip->addFromString('liste.csv', "\xEF\xBB\xBF" . $liste);
            $zip->close();
            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="mg10-eingang-' . date('Y-m-d') . '.zip"');
            header('Content-Length: ' . filesize($tmp));
            readfile($tmp);
            unlink($tmp);
            exit;

        case 'einladung':
            $code = code_erzeugen();
            $db->prepare('INSERT INTO einladungen (code, notiz, erstellt_von, erstellt) VALUES (?,?,?,?)')
                ->execute([$code, mb_substr(trim((string)($_POST['notiz'] ?? '')), 0, 80), $ich['id'], jetzt()]);
            meldung('Neuer Code: ' . $code);
            return './?s=admin&b=einladungen';

        case 'einladungen_mehrere':
            $namen = array_unique(array_filter(array_map(fn($n) => mb_substr(trim($n), 0, 80), preg_split('/[\r\n,;]+/', (string)($_POST['namen'] ?? '')))));
            if (!$namen) throw new RuntimeException('Bitte mindestens einen Namen eintragen.');
            if (count($namen) > 40) throw new RuntimeException('Höchstens 40 Namen auf einmal.');
            $vorhanden = array_map('mb_strtolower', $db->query('SELECT notiz FROM einladungen WHERE benutzt_von IS NULL UNION SELECT name FROM benutzer')->fetchAll(PDO::FETCH_COLUMN));
            $st = $db->prepare('INSERT INTO einladungen (code, notiz, erstellt_von, erstellt) VALUES (?,?,?,?)');
            $neu = 0;
            foreach ($namen as $n) {
                if (in_array(mb_strtolower($n), $vorhanden, true)) continue;
                $st->execute([code_erzeugen(), $n, $ich['id'], jetzt()]);
                $neu++;
            }
            meldung($neu ? $neu . ' Einladungen erstellt. Schick jedem seinen Link.' : 'Für alle Namen gibt es schon einen Code oder ein Konto.');
            return './?s=admin&b=einladungen';

        case 'klassencode':
            $code = 'MG10' . substr(code_erzeugen(), 0, 6);
            einstellung('klassencode', $code);
            meldung('Neuer Klassencode: ' . klassencode_anzeige($code) . '. Der alte gilt nicht mehr.');
            return './?s=admin&b=einladungen';

        case 'klassencode_aus':
            einstellung('klassencode', '');
            meldung('Klassencode ausgeschaltet. Schon angemeldete Konten bleiben.');
            return './?s=admin&b=einladungen';

        case 'klassengroesse':
            einstellung('klassengroesse', (string)max(1, min(60, (int)($_POST['anzahl'] ?? 10))));
            meldung('Klassengröße gespeichert.');
            return $_SERVER['HTTP_REFERER'] ?? './?s=admin&b=benutzer';

        case 'einladung_loeschen':
            $db->prepare('DELETE FROM einladungen WHERE id = ? AND benutzt_von IS NULL')->execute([$id]);
            return './?s=admin&b=einladungen';

        case 'rolle':
            if ($id === (int)$ich['id']) throw new RuntimeException('Die eigene Rolle kannst du nicht ändern.');
            $rolle = ($_POST['rolle'] ?? '') === 'admin' ? 'admin' : 'schueler';
            $db->prepare('UPDATE benutzer SET rolle = ? WHERE id = ?')->execute([$rolle, $id]);
            return './?s=admin&b=benutzer';

        case 'benutzer_loeschen':
            if ($id === (int)$ich['id']) throw new RuntimeException('Dich selbst kannst du nicht löschen.');
            $db->prepare('DELETE FROM benutzer WHERE id = ?')->execute([$id]);
            meldung('Konto gelöscht. Hochgeladene Blätter bleiben erhalten.');
            return './?s=admin&b=benutzer';

        case 'fach':
            $kuerzel = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($_POST['kuerzel'] ?? '')));
            $name = trim((string)($_POST['name'] ?? ''));
            if ($kuerzel === '' || $name === '') throw new RuntimeException('Kürzel und Name sind nötig.');
            $werte = [$kuerzel, $name, trim((string)($_POST['beschreibung'] ?? '')), (int)($_POST['sort'] ?? 0)];
            try {
                if ($id) $db->prepare('UPDATE faecher SET kuerzel = ?, name = ?, beschreibung = ?, sort = ? WHERE id = ?')->execute([...$werte, $id]);
                else $db->prepare('INSERT INTO faecher (kuerzel, name, beschreibung, sort) VALUES (?,?,?,?)')->execute($werte);
            } catch (PDOException) {
                throw new RuntimeException('Das Kürzel gibt es schon.');
            }
            meldung('Gespeichert.');
            return './?s=admin&b=faecher';

        case 'fach_loeschen':
            $st = $db->prepare('SELECT COUNT(*) FROM blaetter WHERE fach_id = ?');
            $st->execute([$id]);
            if ((int)$st->fetchColumn()) throw new RuntimeException('Das Fach hat noch Blätter. Erst verschieben.');
            $db->prepare('DELETE FROM faecher WHERE id = ?')->execute([$id]);
            return './?s=admin&b=faecher';

        case 'blatt':
            $b = blatt($id) ?? throw new RuntimeException('Blatt nicht gefunden.');
            $fachId = (int)($_POST['fach_id'] ?? 0);
            $titel = trim((string)($_POST['titel'] ?? ''));
            if (!fach($fachId) || $titel === '') throw new RuntimeException('Fach und Titel sind nötig.');
            $db->prepare("UPDATE blaetter SET fach_id = ?, titel = ?, thema = ?, sort = ?, geaendert = " . $db->quote(jetzt()) . " WHERE id = ?")
                ->execute([$fachId, $titel, trim((string)($_POST['thema'] ?? '')), (int)($_POST['sort'] ?? 0), $id]);
            meldung('Gespeichert.');
            return './?s=fach&id=' . $fachId;

        case 'blatt_datei_weg':
            $b = blatt($id) ?? throw new RuntimeException('Blatt nicht gefunden.');
            $art = ($_POST['art'] ?? '') === 'loesung' ? 'loesung' : 'leer';
            if ($b['datei_' . $art]) @unlink(FILES_DIR . '/' . $b['datei_' . $art]);
            $db->prepare(" UPDATE blaetter SET datei_$art = NULL, sha_$art = NULL, typ_$art = NULL, text_$art = NULL" . ($art === 'loesung' ? ', loesung_von = NULL' : '') . ' WHERE id = ?')->execute([$id]);
            meldung($art === 'leer' ? 'Leere Fassung entfernt.' : 'Lösung entfernt.');
            return './?s=admin&b=blatt&id=' . $id;

        case 'blatt_loeschen':
            $b = blatt($id) ?? throw new RuntimeException('Blatt nicht gefunden.');
            foreach (['leer', 'loesung'] as $art) if ($b['datei_' . $art]) @unlink(FILES_DIR . '/' . $b['datei_' . $art]);
            $db->prepare('DELETE FROM blaetter WHERE id = ?')->execute([$id]);
            meldung('Blatt gelöscht.');
            return './?s=fach&id=' . $b['fach_id'];

        case 'bestand':
            require_once __DIR__ . '/bestand.php';
            set_time_limit(120);
            [$neu, $da, $fehlt] = bestand_einspielen((int)$ich['id']);
            meldung("Grundbestand: $neu Blätter eingespielt, $da waren schon da." . ($fehlt ? ' Fehlt: ' . implode(', ', $fehlt) : ''));
            return './?s=admin&b=bestand';
    }
    throw new RuntimeException('Unbekannte Aktion.');
}

/**
 * Gibt einen eingereichten Upload frei. $ziel: neu | leer | loesung. Bei „neu“ wird die Datei an ein vorhandenes Blatt
 * mit gleichem Fach und Titel gehängt, wenn dort genau diese Fassung fehlt (z. B. leer und Lösung aus demselben Ordner).
 */
function upload_freigeben(array $u, string $ziel, array $p): int
{
    $db = db();
    $quelle = EINGANG_DIR . '/' . $u['datei'];
    if (!is_file($quelle)) throw new RuntimeException('Die Datei fehlt im Eingang.');
    if ($ziel === 'neu') {
        $fachId = (int)($p['fach_id'] ?? 0);
        $titel = trim((string)($p['titel'] ?? ''));
        if (!fach($fachId) || $titel === '') throw new RuntimeException('Für ein neues Blatt bitte Fach und Titel angeben.');
        $als = ($p['als'] ?? 'leer') === 'loesung' ? 'loesung' : 'leer';
        $st = $db->prepare("SELECT id FROM blaetter WHERE fach_id = ? AND lower(trim(titel)) = lower(?) AND datei_$als IS NULL ORDER BY id LIMIT 1");
        $st->execute([$fachId, $titel]);
        if ($passend = (int)$st->fetchColumn()) return upload_freigeben($u, $als, ['blatt_id' => $passend]);
        $datei = ablegen($quelle, $u['sha'], ERLAUBTE_TYPEN[$u['typ']], true);
        $sort = (int)$db->query('SELECT COALESCE(MAX(sort), 0) + 10 FROM blaetter WHERE fach_id = ' . $fachId)->fetchColumn();
        $leer = $als === 'leer' ? [$datei, $u['sha'], $u['typ']] : [null, null, null];
        $loes = $als === 'loesung' ? [$datei, $u['sha'], $u['typ']] : [null, null, null];
        $db->prepare("INSERT INTO blaetter (fach_id, titel, thema, sort, datei_leer, sha_leer, typ_leer, datei_loesung, sha_loesung, typ_loesung, loesung_von, erstellt, geaendert, text_$als) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
            ->execute([$fachId, $titel, trim((string)($p['thema'] ?? '')), $sort, ...$leer, ...$loes, $als === 'loesung' ? $u['benutzer_id'] : null, jetzt(), jetzt(), $u['drucktext'] ?? null]);
        $blattId = (int)$db->lastInsertId();
    } elseif ($ziel === 'leer' || $ziel === 'loesung') {
        $b = blatt((int)($p['blatt_id'] ?? 0)) ?? throw new RuntimeException('Bitte das Blatt wählen.');
        if ($b['datei_' . $ziel]) throw new RuntimeException('Dieses Blatt hat schon eine ' . ($ziel === 'leer' ? 'leere Fassung' : 'Lösung') . '. Erst dort entfernen.');
        $datei = ablegen($quelle, $u['sha'], ERLAUBTE_TYPEN[$u['typ']], true);
        $sql = $ziel === 'leer'
            ? "UPDATE blaetter SET datei_leer = ?, sha_leer = ?, typ_leer = ?, geaendert = " . $db->quote(jetzt()) . " WHERE id = ?"
            : "UPDATE blaetter SET datei_loesung = ?, sha_loesung = ?, typ_loesung = ?, geaendert = " . $db->quote(jetzt()) . ", loesung_von = " . (int)$u['benutzer_id'] . ' WHERE id = ?';
        $db->prepare($sql)->execute([$datei, $u['sha'], $u['typ'], $b['id']]);
        $db->prepare("UPDATE blaetter SET text_$ziel = ? WHERE id = ?")->execute([$u['drucktext'] ?? null, $b['id']]);
        $blattId = (int)$b['id'];
    } else {
        throw new RuntimeException('Bitte wählen, wohin der Upload gehört.');
    }
    $db->prepare("UPDATE uploads SET status = 'freigegeben', blatt_id = ?, erledigt = ? WHERE id = ?")->execute([$blattId, jetzt(), $u['id']]);
    return $blattId;
}
