<?php
$bereiche = ['eingang' => 'Eingang', 'einladungen' => 'Einladungen', 'benutzer' => 'Konten', 'faecher' => 'Fächer', 'bestand' => 'Grundbestand', 'klassenarbeiten' => 'Klassenarbeiten'];
$bereichIco = ['eingang' => 'eingang', 'einladungen' => 'einladung', 'benutzer' => 'konten', 'faecher' => 'faecher', 'bestand' => 'bestand', 'klassenarbeiten' => 'klassenarbeit'];
require_once __DIR__ . '/../lib/noten.php';
$kaOffen = ka_offen_anzahl();
$artText = ['neu' => 'Neues Blatt', 'leer' => 'Leere Fassung', 'loesung' => 'Lösung'];
?>
<?php if ($bereich !== 'blatt'): ?>
<nav class="unternav">
    <?php foreach ($bereiche as $k => $n): ?><a href="./?s=admin&amp;b=<?= $k ?>" class="<?= $bereich === $k || ($k === 'eingang' && !isset($bereiche[$bereich])) ? 'aktiv' : '' ?>"><?= ui_symbol($bereichIco[$k], 'ico mini') ?><?= $n ?><?= $k === 'eingang' && !empty($daten['offen']) ? ' <b class="zaehler">' . count($daten['offen']) . '</b>' : '' ?><?= $k === 'klassenarbeiten' && $kaOffen ? ' <b class="zaehler">' . $kaOffen . '</b>' : '' ?></a><?php endforeach ?>
</nav>
<?php endif ?>

<?php switch ($bereich):
case 'klassenarbeiten':
    require __DIR__ . '/_admin_ka.php';
    break;
case 'einladungen':
    $basis = (empty($_SERVER['HTTPS']) ? 'http' : 'https') . '://' . ($_SERVER['HTTP_HOST'] ?? '') . app_pfad();
    $frei = array_filter($daten['einladungen'], fn($c) => !$c['benutzt_von']);
    $benutzt = array_filter($daten['einladungen'], fn($c) => $c['benutzt_von']); ?>
    <?php $kc = $daten['klassencode']; $groesse = klassengroesse(); ?>
    <section class="karte klassencode">
        <strong>Klassencode für alle</strong>
        <?php if ($kc !== ''):
            $link = $basis . '?s=registrieren&code=' . rawurlencode(klassencode_anzeige($kc));
            $text = 'Hi! Hier ist unsere MG10-App mit allen Arbeitsblättern und dem Stundenplan: ' . $link . ' – Klassencode ' . klassencode_anzeige($kc) . '. Bitte mit deinem echten Namen registrieren und nicht weitergeben.'; ?>
        <div class="code-gross"><?= e(klassencode_anzeige($kc)) ?></div>
        <p class="hinweis klein">Alle melden sich mit diesem Code und ihrem eigenen Namen an. Unter „Konten“ siehst du, wer sich angemeldet hat. Sind es mehr als <?= $groesse ?>, löschst du das Konto, das nicht dazugehört, und erzeugst einen neuen Code.</p>
        <div class="knoepfe">
            <a class="knopf pille whatsapp" href="https://wa.me/?text=<?= rawurlencode($text) ?>" target="_blank" rel="noopener">In WhatsApp teilen</a>
            <button type="button" class="knopf pille" data-kopieren="<?= e($text) ?>">Text kopieren</button>
        </div>
        <div class="zaehlwerk<?= $daten['konten'] > $groesse ? ' zu-viel' : '' ?>"><strong><?= (int)$daten['konten'] ?> von <?= $groesse ?></strong> Konten<?= $daten['konten'] > $groesse ? ' · ' . ($daten['konten'] - $groesse) . ' zu viel, <a href="./?s=admin&amp;b=benutzer">prüfen</a>' : '' ?></div>
        <div class="reihe">
            <form method="post" data-frage="Neuen Klassencode erzeugen? Der alte gilt dann nicht mehr."><?= csrf_feld() ?><input type="hidden" name="aktion" value="klassencode"><button class="knopf klein">Neuen Code erzeugen</button></form>
            <form method="post" data-frage="Klassencode ausschalten? Dann kann sich niemand mehr damit anmelden."><?= csrf_feld() ?><input type="hidden" name="aktion" value="klassencode_aus"><button class="knopf klein gefahr">Ausschalten</button></form>
        </div>
        <?php else: ?>
        <p class="hinweis klein">Ein Code für die ganze Klasse. Jeder meldet sich damit und mit seinem eigenen Namen an.</p>
        <form method="post"><?= csrf_feld() ?><input type="hidden" name="aktion" value="klassencode"><button class="knopf haupt">Klassencode erzeugen</button></form>
        <?php endif ?>
    </section>

    <details class="karte eintragen">
    <summary><?= ui_symbol('plus') ?> Einzelne Codes (optional)</summary>
    <form method="post" class="formular">
        <?= csrf_feld() ?><input type="hidden" name="aktion" value="einladungen_mehrere">
        <label>Namen, einer pro Zeile<textarea name="namen" rows="5" placeholder="Leon&#10;Anna&#10;…" required></textarea></label>
        <button class="knopf haupt">Codes erstellen</button>
        <p class="hinweis klein">Jeder bekommt einen eigenen Code, der einmal gilt. Namen, die schon einen Code oder ein Konto haben, werden übersprungen.</p>
    </form>

    <?php if ($frei): ?>
    <h3 class="unterabschnitt">Noch nicht angemeldet (<?= count($frei) ?>)</h3>
    <ul class="liste einladungen">
        <?php foreach ($frei as $c):
            $link = $basis . '?s=registrieren&code=' . rawurlencode($c['code']);
            $text = 'Hi' . ($c['notiz'] ? ' ' . $c['notiz'] : '') . ', hier ist dein Zugang zur MG10-App mit unseren Arbeitsblättern und dem Stundenplan: ' . $link . ' (Code ' . $c['code'] . ', gilt einmal)'; ?>
        <li class="einladung">
            <span class="text"><strong><?= e($c['notiz'] ?: 'ohne Namen') ?></strong><small class="code"><?= e($c['code']) ?></small></span>
            <span class="knoepfe">
                <a class="knopf pille whatsapp" href="https://wa.me/?text=<?= rawurlencode($text) ?>" target="_blank" rel="noopener">WhatsApp</a>
                <button type="button" class="knopf pille" data-kopieren="<?= e($text) ?>">Kopieren</button>
                <form method="post" data-frage="Code für <?= e($c['notiz'] ?: 'ohne Namen') ?> löschen?"><?= csrf_feld() ?><input type="hidden" name="aktion" value="einladung_loeschen"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><button class="knopf pille rund" aria-label="Löschen">✕</button></form>
            </span>
        </li>
        <?php endforeach ?>
    </ul>
    <?php endif ?>

    </details>

    <?php if ($benutzt): ?>
    <h2 class="abschnitt">Mit Einzelcode angemeldet (<?= count($benutzt) ?>)</h2>
    <ul class="liste">
        <?php foreach ($benutzt as $c): ?>
        <li class="zeile-einfach"><span class="text"><strong><?= e($c['benutzt_name']) ?></strong><small class="code"><?= e($c['code']) ?></small></span><span class="status freigegeben">angemeldet</span></li>
        <?php endforeach ?>
    </ul>
    <?php endif ?>
<?php break; case 'benutzer': $groesse = klassengroesse(); $anzahl = count($daten['benutzer']); ?>
    <div class="karte zaehlwerk-karte<?= $anzahl > $groesse ? ' zu-viel' : '' ?>">
        <div><strong><?= $anzahl ?> von <?= $groesse ?></strong> Konten<?php if ($anzahl > $groesse): ?><br><small><?= $anzahl - $groesse ?> zu viel. Die neuesten stehen unten.</small><?php endif ?></div>
        <form method="post" class="reihe"><?= csrf_feld() ?><input type="hidden" name="aktion" value="klassengroesse"><label class="schmal">Klassengröße<input type="number" name="anzahl" min="1" max="60" value="<?= $groesse ?>"></label><button class="knopf klein">OK</button></form>
    </div>
    <ul class="liste konten">
        <?php foreach ($daten['benutzer'] as $b): ?>
        <li class="zeile-einfach">
            <span class="text"><strong><?= e($b['name']) ?></strong><small><?= e($b['email']) ?> · <?= (int)$b['uploads'] ?> Uploads</small><small>Seit <?= date('d.m.Y, H:i', strtotime($b['erstellt'])) ?> Uhr<?= ['klasse' => ' · Klassencode', 'einladung' => ' · Einzelcode', 'start' => ' · Start-Code'][$b['ueber'] ?? ''] ?? '' ?></small></span>
            <?php if ((int)$b['id'] !== (int)$ich['id']): ?>
            <form method="post" class="inline"><?= csrf_feld() ?><input type="hidden" name="aktion" value="rolle"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                <select name="rolle" data-auto><option value="schueler">Mitschüler</option><option value="admin" <?= $b['rolle'] === 'admin' ? 'selected' : '' ?>>Admin</option></select>
            </form>
            <form method="post" data-frage="Konto von <?= e($b['name']) ?> löschen?"><?= csrf_feld() ?><input type="hidden" name="aktion" value="benutzer_loeschen"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>"><button class="knopf klein">Löschen</button></form>
            <?php else: ?><span class="status">Admin (du)</span><?php endif ?>
        </li>
        <?php endforeach ?>
    </ul>
<?php break; case 'faecher': ?>
    <p class="hinweis klein">Hier stellst du ein, welches Lernfeld wie heißt. Blätter verschiebst du über ✎ am Blatt.</p>
    <?php foreach ([...$daten['faecher'], ['id' => 0, 'kuerzel' => '', 'name' => '', 'beschreibung' => '', 'sort' => 100, 'anzahl' => 0]] as $f): ?>
    <form method="post" class="karte formular">
        <?= csrf_feld() ?><input type="hidden" name="aktion" value="fach"><input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
        <?php if (!$f['id']): ?><strong>Neues Fach</strong><?php else: ?><div class="fachzeile" style="<?= fach_stil($f['kuerzel']) ?>"><span class="fach-ico"><?= fach_symbol($f['kuerzel']) ?></span><strong><?= e($f['name']) ?></strong></div><?php endif ?>
        <div class="reihe">
            <label class="schmal">Kürzel<input name="kuerzel" value="<?= e($f['kuerzel']) ?>" maxlength="10" required></label>
            <label>Name<input name="name" value="<?= e($f['name']) ?>" required></label>
            <label class="schmal">Reihenfolge<input name="sort" type="number" value="<?= (int)$f['sort'] ?>"></label>
        </div>
        <label>Beschreibung<input name="beschreibung" value="<?= e($f['beschreibung']) ?>"></label>
        <div class="reihe">
            <button class="knopf"><?= $f['id'] ? 'Speichern' : 'Anlegen' ?></button>
            <?php if ($f['id']): ?><small><?= (int)$f['anzahl'] ?> Blätter</small><?php endif ?>
        </div>
    </form>
    <?php if ($f['id'] && !$f['anzahl']): ?>
    <form method="post" data-frage="Fach <?= e($f['name']) ?> löschen?" class="rechts"><?= csrf_feld() ?><input type="hidden" name="aktion" value="fach_loeschen"><input type="hidden" name="id" value="<?= (int)$f['id'] ?>"><button class="knopf klein">Fach löschen</button></form>
    <?php endif ?>
    <?php endforeach ?>
<?php break; case 'bestand': ?>
    <div class="karte">
        <p>Der Grundbestand enthält <?= (int)$daten['anzahl'] ?> bereinigte Blätter (Stand 07.12.2026): je Blatt eine leere Fassung und höchstens eine Lösung. Doppelte werden übersprungen.</p>
        <p><?= $daten['eingespielt'] ? 'Zuletzt eingespielt: ' . date('d.m.Y H:i', strtotime($daten['eingespielt'])) . '.' : 'Noch nicht eingespielt.' ?> Aktuell online: <?= (int)$daten['blaetter'] ?> Blätter.</p>
        <form method="post"><?= csrf_feld() ?><input type="hidden" name="aktion" value="bestand"><button class="knopf haupt">Grundbestand einspielen</button></form>
    </div>
    <div class="karte erfassen" id="erfassen">
        <strong>Inhalte für die Dublettenprüfung</strong>
        <p class="hinweis klein">Die App liest den gedruckten Text jeder Datei (ohne Handschrift und Namen). So erkennt sie dasselbe Blatt auch als Scan, Foto oder anderes PDF. Neue Uploads werden automatisch erfasst.</p>
        <?php if ($daten['text_offen']): ?>
        <p><b id="erfassenZahl"><?= (int)$daten['text_offen'] ?></b> Dateien noch nicht erfasst.</p>
        <div class="fortschritt"><span id="erfassenBalken"></span></div>
        <button type="button" class="knopf haupt" id="erfassenKnopf"<?= OPENAI_API_KEY === '' ? ' disabled' : '' ?>>Jetzt erfassen</button>
        <p class="fehlertext" id="erfassenFehler" hidden></p>
        <script>
        (() => {
          const knopf = document.getElementById('erfassenKnopf'), zahl = document.getElementById('erfassenZahl'), balken = document.getElementById('erfassenBalken'), fehler = document.getElementById('erfassenFehler');
          const start = <?= (int)$daten['text_offen'] ?>;
          knopf.addEventListener('click', async () => {
            knopf.disabled = true; knopf.textContent = 'Wird erfasst …';
            let offen = start;
            while (offen > 0) {
              const d = new FormData(); d.append('aktion', 'erfassen'); d.append('csrf', <?= json_encode(csrf_token()) ?>);
              let j;
              try { j = await (await fetch('api.php', { method: 'POST', body: d, credentials: 'same-origin' })).json(); } catch (e) { j = { fehler: 'Verbindung unterbrochen. Einfach nochmal tippen.' }; }
              if (j.fehler) { fehler.textContent = j.fehler; fehler.hidden = false; break; }
              offen = j.offen; zahl.textContent = offen;
              balken.style.width = Math.round((1 - offen / Math.max(start, 1)) * 100) + '%';
              if (!j.erledigt) break;
            }
            knopf.textContent = offen ? 'Weiter erfassen' : 'Fertig ✓';
            knopf.disabled = !offen;
          });
        })();
        </script>
        <?php else: ?>
        <p class="klein">✓ Alle Dateien sind erfasst.</p>
        <?php endif ?>
    </div>
    <h2 class="abschnitt">Fehlerprotokoll</h2>
    <div class="karte"><?php if ($daten['fehler']): ?><pre class="klein" style="white-space:pre-wrap;margin:0"><?= e(implode('', $daten['fehler'])) ?></pre><?php else: ?><small>Keine Fehler.</small><?php endif ?></div>
<?php break; case 'blatt': $b = $daten['blatt']; ?>
    <form method="post" class="karte formular">
        <?= csrf_feld() ?><input type="hidden" name="aktion" value="blatt"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
        <label>Titel<input name="titel" value="<?= e($b['titel']) ?>" required></label>
        <label>Thema<input name="thema" value="<?= e($b['thema']) ?>"></label>
        <div class="reihe">
            <label>Lernfeld / Fach<select name="fach_id"><?php foreach ($daten['faecher'] as $f): ?><option value="<?= (int)$f['id'] ?>" <?= (int)$f['id'] === (int)$b['fach_id'] ? 'selected' : '' ?>><?= e($f['kuerzel'] . ' · ' . $f['name']) ?></option><?php endforeach ?></select></label>
            <label class="schmal">Reihenfolge<input name="sort" type="number" value="<?= (int)$b['sort'] ?>"></label>
        </div>
        <button class="knopf haupt">Speichern</button>
    </form>
    <?php foreach (['leer' => 'Leere Fassung', 'loesung' => 'Lösung'] as $art => $name): ?>
    <div class="karte zeile-einfach">
        <span class="text"><strong><?= $name ?></strong><small><?= $b['datei_' . $art] ? '<a ' . ansehen_attr((int)$b['id'], $art, $b['titel']) . '>ansehen</a>' : 'fehlt' ?></small></span>
        <?php if ($b['datei_' . $art]): ?>
        <form method="post" data-frage="<?= $name ?> entfernen?"><?= csrf_feld() ?><input type="hidden" name="aktion" value="blatt_datei_weg"><input type="hidden" name="art" value="<?= $art ?>"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>"><button class="knopf klein">Entfernen</button></form>
        <?php endif ?>
    </div>
    <?php endforeach ?>
    <form method="post" data-frage="Blatt mit allen Dateien löschen?"><?= csrf_feld() ?><input type="hidden" name="aktion" value="blatt_loeschen"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>"><button class="knopf breit gefahr">Blatt löschen</button></form>
<?php break; default: ?>
    <?php if ($daten['offen']): $n = count($daten['offen']); ?>
    <section class="karte alle-uebernehmen">
        <span class="alle-ico"><?= ui_symbol('ki', 'ico') ?></span>
        <div class="text"><strong><?= $n ?> <?= $n === 1 ? 'Upload wartet' : 'Uploads warten' ?></strong><small>Fach, Titel und leer/Lösung sind schon zugeordnet. Mit einem Tipp gehen alle online. Was nicht passt, bleibt hier stehen.</small></div>
        <form method="post" data-frage="Alle <?= $n ?> Vorschläge übernehmen und freigeben?"><?= csrf_feld() ?><input type="hidden" name="aktion" value="alle_freigeben"><button class="knopf haupt" data-warten="Wird freigegeben …">Alle Vorschläge übernehmen</button></form>
    </section>
    <form method="post" class="rechts"><?= csrf_feld() ?><input type="hidden" name="aktion" value="zip"><button class="knopf klein">Alle als ZIP laden</button></form>
    <?php else: ?>
    <div class="karte leer-hinweis"><?= ui_symbol('eingang', 'ico gross') ?><p>Keine offenen Uploads. Alles erledigt!</p></div>
    <?php endif ?>
    <?php foreach ($daten['offen'] as $u): $ki = $u['ki'] ? json_decode($u['ki'], true) : null; ?>
    <div class="karte upload" id="u<?= (int)$u['id'] ?>">
        <div class="zeile-einfach">
            <span class="text">
                <strong><?= e($u['titel'] ?: $u['original']) ?></strong>
                <small><?= $artText[$u['art']] ?? e($u['art']) ?><?= $u['art'] === 'neu' ? ' (' . (($u['als'] ?? '') === 'loesung' ? 'mit Lösung' : 'leer') . ')' : '' ?> · <?= e($u['fach'] ?? 'ohne Fach') ?><?= $u['blatt_titel'] ? ' · zu „' . e($u['blatt_titel']) . '“' : '' ?></small>
                <small>von <?= e($u['von'] ?? 'gelöscht') ?> · <?= date('d.m.Y H:i', strtotime($u['erstellt'])) ?> · <?= groesse((int)$u['groesse']) ?></small>
                <?php if (!empty($u['pfad'])): ?><small class="pfad">Ordner: <?= e($u['pfad']) ?></small><?php endif ?>
                <?php if ($u['notiz']): ?><small>Notiz: <?= e($u['notiz']) ?></small><?php endif ?>
            </span>
            <a class="knopf klein" <?= ansehen_attr((int)$u['id'], 'eingang', $u['titel'] ?: $u['original']) ?>>Ansehen</a>
        </div>
        <?php if ($ki): ?>
        <div class="ki <?= isset($ki['fehler']) ? 'fehler' : '' ?>">
            <?php if (isset($ki['fehler'])): ?><?= e($ki['fehler']) ?>
            <?php else: ?>
                <?= ui_symbol('ki', 'ico mini') ?> <strong>KI:</strong> <?= e($ki['fach'] ?? '') ?> · „<?= e($ki['titel'] ?? '') ?>“ · <?= !empty($ki['ausgefuellt']) ? 'ausgefüllt' : 'leer' ?><?= empty($ki['lesbar']) ? ' · <b>schwer lesbar</b>' : '' ?><?= !empty($ki['klassenarbeit']) ? ' · <b>Klassenarbeit?</b>' : '' ?><?= !empty($ki['gleiches_blatt']) ? ' · gleiches Blatt wie #' . (int)$ki['gleiches_blatt'] : '' ?>
                <br><small><?= e($ki['begruendung'] ?? '') ?></small>
            <?php endif ?>
        </div>
        <?php endif ?>
        <?php
        $vorZiel = $u['art'] === 'neu' ? 'neu' : $u['art'];
        $vorBlatt = (int)($u['blatt_id'] ?: ($ki['gleiches_blatt'] ?? 0));
        ?>
        <form method="post" class="formular freigabe">
            <?= csrf_feld() ?><input type="hidden" name="aktion" value="freigeben"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
            <label>Freigeben als
                <select name="ziel" data-ziel>
                    <option value="neu" <?= $vorZiel === 'neu' ? 'selected' : '' ?>>neues Blatt</option>
                    <option value="leer" <?= $vorZiel === 'leer' ? 'selected' : '' ?>>leere Fassung zu Blatt …</option>
                    <option value="loesung" <?= $vorZiel === 'loesung' ? 'selected' : '' ?>>Lösung zu Blatt …</option>
                </select>
            </label>
            <div data-ziel-fuer="neu">
                <div class="reihe">
                    <label>Fach<select name="fach_id"><?php foreach ($daten['faecher'] as $f): ?><option value="<?= (int)$f['id'] ?>" <?= (int)$f['id'] === (int)$u['fach_id'] || (!$u['fach_id'] && ($ki['fach'] ?? '') === $f['kuerzel']) ? 'selected' : '' ?>><?= e($f['kuerzel']) ?></option><?php endforeach ?></select></label>
                    <label class="schmal">Datei ist<select name="als"><option value="leer">leer</option><option value="loesung" <?= ($u['als'] ?? '') === 'loesung' ? 'selected' : '' ?>>Lösung</option></select></label>
                </div>
                <label>Titel<input name="titel" value="<?= e($u['titel'] ?: ($ki['titel'] ?? '')) ?>"></label>
                <label>Thema<input name="thema" value="<?= e($u['thema'] ?? '') ?>"></label>
            </div>
            <div data-ziel-fuer="leer loesung">
                <label>Blatt<select name="blatt_id"><option value="">Bitte wählen</option><?php foreach ($daten['blaetter'] as $b): ?><option value="<?= (int)$b['id'] ?>" <?= (int)$b['id'] === $vorBlatt ? 'selected' : '' ?>>#<?= (int)$b['id'] ?> <?= e($b['kuerzel'] . ' · ' . $b['titel']) ?><?= $b['hat_leer'] ? '' : ' (leer fehlt)' ?><?= $b['hat_loesung'] ? '' : ' (Lösung fehlt)' ?></option><?php endforeach ?></select></label>
            </div>
            <button class="knopf haupt">Freigeben</button>
        </form>
        <div class="reihe">
            <form method="post" class="ablehnen reihe">
                <?= csrf_feld() ?><input type="hidden" name="aktion" value="ablehnen"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                <input name="grund" placeholder="Grund (optional)" aria-label="Grund">
                <button class="knopf klein gefahr">Ablehnen</button>
            </form>
            <?php if (OPENAI_API_KEY !== ''): ?>
            <form method="post"><?= csrf_feld() ?><input type="hidden" name="aktion" value="ki"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><button class="knopf klein" data-warten="KI prüft …"><?= $ki ? 'KI neu fragen' : 'KI-Vorschlag' ?></button></form>
            <?php endif ?>
        </div>
    </div>
    <?php endforeach ?>

    <?php if ($daten['erledigt']): ?>
    <h2 class="abschnitt">Zuletzt erledigt</h2>
    <ul class="liste">
        <?php foreach ($daten['erledigt'] as $u): ?>
        <li class="zeile-einfach"><span class="text"><strong><?= e($u['titel'] ?: $u['original']) ?></strong><small><?= e($u['von'] ?? '') ?><?= $u['grund'] ? ' · ' . e($u['grund']) : '' ?></small></span><span class="status <?= e($u['status']) ?>"><?= e($u['status']) ?></span></li>
        <?php endforeach ?>
    </ul>
    <?php endif ?>
<?php endswitch ?>
