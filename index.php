<?php
declare(strict_types=1);
require_once __DIR__ . '/lib/app.php';

$seite = preg_replace('/[^a-z]/', '', (string)($_GET['s'] ?? 'start'));
$ich = benutzer();

// ---------------------------------------------------------------- ohne Anmeldung
if (!$ich) {
    $fehler = null;
    $erstes = !(int)db()->query('SELECT COUNT(*) FROM benutzer')->fetchColumn();
    $modus = $erstes ? 'registrieren' : ($seite === 'registrieren' ? 'registrieren' : 'anmelden');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_pruefen();
        try {
            if (($_POST['aktion'] ?? '') === 'registrieren') {
                registrieren((string)($_POST['name'] ?? ''), (string)($_POST['email'] ?? ''), (string)($_POST['passwort'] ?? ''), (string)($_POST['code'] ?? ''));
                meldung($erstes ? 'Willkommen! Du bist Admin. Unter „Admin“ spielst du den Grundbestand ein.' : 'Willkommen in der Klasse!');
            } else {
                anmelden((string)($_POST['email'] ?? ''), (string)($_POST['passwort'] ?? ''));
            }
            weiter('./');
        } catch (RuntimeException $ex) {
            $fehler = $ex->getMessage();
            $modus = ($_POST['aktion'] ?? '') === 'registrieren' ? 'registrieren' : 'anmelden';
        }
    }
    $titel = $modus === 'registrieren' ? 'Registrieren' : 'Anmelden';
    $view = 'login';
    require __DIR__ . '/views/layout.php';
    exit;
}

// ---------------------------------------------------------------- Aktionen (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$_POST && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    // Der Server hat die Anfrage verworfen, weil sie zu groß war
    meldung('Die Datei ist größer als 6 MB. Bitte verkleinern (z. B. als PDF mit geringerer Qualität speichern).', 'fehler');
    weiter('./?s=upload');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_pruefen();
    $aktion = (string)($_POST['aktion'] ?? '');
    try {
        switch ($aktion) {
            case 'abmelden':
                $_SESSION = [];
                session_destroy();
                weiter('./');
            case 'passwort':
                $st = db()->prepare('SELECT pass_hash FROM benutzer WHERE id = ?');
                $st->execute([$ich['id']]);
                if (!password_verify((string)($_POST['alt'] ?? ''), (string)$st->fetchColumn())) throw new RuntimeException('Das alte Passwort stimmt nicht.');
                if (mb_strlen((string)($_POST['neu'] ?? '')) < 8) throw new RuntimeException('Das neue Passwort braucht mindestens 8 Zeichen.');
                db()->prepare('UPDATE benutzer SET pass_hash = ? WHERE id = ?')->execute([password_hash((string)$_POST['neu'], PASSWORD_DEFAULT), $ich['id']]);
                meldung('Passwort geändert.');
                weiter('./?s=konto');
            case 'termin':
                $tid = termin_speichern($ich, $_POST);
                meldung('Termin eingetragen.');
                weiter('./?s=stundenplan&tag=' . rawurlencode((string)$_POST['datum']) . '#termin-' . $tid);
            case 'themen':
                termin_themen_speichern($ich, (int)($_POST['termin'] ?? 0), (string)($_POST['themen'] ?? ''));
                meldung('Gespeichert. Danke!');
                weiter('./?s=stundenplan#termin-' . (int)($_POST['termin'] ?? 0));
            case 'termin_datei':
                $dateien = hochgeladene_dateien('dateien');
                if (!$dateien) throw new RuntimeException('Keine Datei angekommen.');
                foreach ($dateien as $f) termin_datei_hochladen($ich, (int)($_POST['termin'] ?? 0), $f);
                meldung(count($dateien) === 1 ? 'Datei hochgeladen.' : count($dateien) . ' Dateien hochgeladen.');
                weiter('./?s=stundenplan#termin-' . (int)($_POST['termin'] ?? 0));
            case 'termin_datei_loeschen':
                $tid = termin_datei_loeschen($ich, (int)($_POST['id'] ?? 0));
                meldung('Datei gelöscht.');
                weiter('./?s=stundenplan#termin-' . $tid);
            case 'beitrag_loeschen':
                $tid = beitrag_loeschen($ich, (int)($_POST['id'] ?? 0));
                meldung('Eintrag entfernt.');
                weiter('./?s=stundenplan#termin-' . $tid);
            case 'willkommen':
                db()->prepare('UPDATE benutzer SET willkommen = 1 WHERE id = ?')->execute([$ich['id']]);
                weiter('./');
            case 'beitrag':
                beitrag_speichern($ich, (int)($_POST['termin'] ?? 0), (string)($_POST['text'] ?? ''));
                meldung(trim((string)($_POST['text'] ?? '')) === '' ? 'Dein Eintrag ist entfernt.' : 'Eingetragen. Danke!');
                weiter('./?s=stundenplan#termin-' . (int)($_POST['termin'] ?? 0));
            case 'termin_loeschen':
                termin_loeschen($ich, (int)($_POST['id'] ?? 0));
                meldung('Termin gelöscht.');
                weiter($_SERVER['HTTP_REFERER'] ?? './?s=stundenplan');
            default:
                if (!ist_admin()) { http_response_code(403); exit('Nur für den Admin.'); }
                require __DIR__ . '/lib/admin.php';
                weiter(admin_aktion($aktion, $ich));
        }
    } catch (RuntimeException $ex) {
        meldung($ex->getMessage(), 'fehler');
        weiter($_SERVER['HTTP_REFERER'] ?? './');
    }
}

// ---------------------------------------------------------------- Seiten
switch ($seite) {
    case 'fach':
        $fach = fach((int)($_GET['id'] ?? 0)) ?? weiter('./');
        $st = db()->prepare('SELECT * FROM blaetter WHERE fach_id = ? ORDER BY sort, titel');
        $st->execute([$fach['id']]);
        $blaetter = $st->fetchAll();
        require_once __DIR__ . '/lib/noten.php';
        $klassenarbeiten = ka_liste((int)$fach['id']);
        $titel = $fach['name'];
        $view = 'fach';
        $tab = 'start';
        break;
    case 'stundenplan':
        $wochen = db()->query('SELECT * FROM blockwochen ORDER BY von')->fetchAll();
        $stunden = db()->query('SELECT * FROM stunden ORDER BY tag, von')->fetchAll();
        $alleTermine = termine(date('Y-m-d'));
        $titel = 'Stundenplan';
        $view = 'stundenplan';
        $tab = 'stundenplan';
        break;
    case 'upload':
        $faecherListe = faecher();
        $blaetterListe = db()->query('SELECT b.id, b.titel, b.fach_id, b.datei_leer IS NOT NULL AS hat_leer, b.datei_loesung IS NOT NULL AS hat_loesung, f.kuerzel
                                      FROM blaetter b JOIN faecher f ON f.id = b.fach_id ORDER BY f.sort, b.sort, b.titel')->fetchAll();
        $st = db()->prepare("SELECT u.*, f.name AS fach FROM uploads u LEFT JOIN faecher f ON f.id = u.fach_id WHERE benutzer_id = ? AND status != 'entwurf' ORDER BY u.id DESC LIMIT 20");
        $st->execute([$ich['id']]);
        $meine = $st->fetchAll();
        $titel = 'Upload';
        $view = 'upload';
        $tab = 'upload';
        break;
    case 'konto':
        require_once __DIR__ . '/lib/noten.php';
        $notenblatt = notenblatt($ich);
        $titel = 'Mein Konto';
        $view = 'konto';
        $tab = '';
        break;
    case 'admin':
        if (!ist_admin()) weiter('./');
        require __DIR__ . '/lib/admin.php';
        $bereich = preg_replace('/[^a-z]/', '', (string)($_GET['b'] ?? 'eingang'));
        $daten = admin_daten($bereich);
        $titel = 'Admin';
        $view = 'admin';
        $tab = 'admin';
        break;
    default:
        $suche = trim((string)($_GET['q'] ?? ''));
        $treffer = [];
        if ($suche !== '') {
            $st = db()->prepare("SELECT b.*, f.name AS fach, f.kuerzel AS fach_kuerzel FROM blaetter b JOIN faecher f ON f.id = b.fach_id
                                 WHERE b.titel LIKE ? OR b.thema LIKE ? ORDER BY f.sort, b.sort LIMIT 50");
            $muster = '%' . str_replace(['%', '_'], ['\%', '\_'], $suche) . '%';
            $st->execute([$muster, $muster]);
            $treffer = $st->fetchAll();
        }
        $faecherListe = faecher();
        require_once __DIR__ . '/lib/noten.php';
        $kaAnzahl = ka_anzahl();
        $staende = fach_staende();
        $events = array_values(array_filter(termine(date('Y-m-d'), date('Y-m-d', strtotime('+21 days')), 20), fn($t) => $t['art'] === 'event'));
        $eventBeitraege = beitraege(array_column($events, 'id'));
        $titel = 'Lernfelder';
        $view = 'start';
        $tab = 'start';
}
require __DIR__ . '/views/layout.php';
