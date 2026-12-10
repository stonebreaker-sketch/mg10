<?php
$statusText = ['eingereicht' => 'wartet auf Prüfung', 'freigegeben' => 'online', 'abgelehnt' => 'abgelehnt'];
$daten = [
    'csrf' => csrf_token(),
    'ki' => OPENAI_API_KEY !== '',
    'faecher' => array_map(fn($f) => ['id' => (int)$f['id'], 'kuerzel' => $f['kuerzel'], 'name' => $f['name'], 'farbe' => fach_farbe($f['kuerzel'])], $faecherListe),
    'blaetter' => array_map(fn($b) => ['id' => (int)$b['id'], 'titel' => $b['titel'], 'kuerzel' => $b['kuerzel'], 'leer' => (bool)$b['hat_leer'], 'loesung' => (bool)$b['hat_loesung']], $blaetterListe),
];
?>
<script>window.MG10 = <?= json_encode($daten, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>

<div class="upload-flaeche">
<section class="upload-regeln" aria-label="Bitte beachten">
    <div class="regel"><span class="regel-ico"><?= ui_symbol('schloss') ?></span><span><strong>Jonas prüft alles</strong><small>Erst danach geht es online.</small></span></div>
    <div class="regel stopp"><span class="regel-ico">!</span><span><strong>Klassenarbeiten nicht hier</strong><small>Die lädst du in deinem Notenblatt unter „Mein Konto“ hoch.</small></span></div>
</section>

<section class="karte abgleich" id="abgleich" hidden aria-live="polite">
    <div class="abgleich-kopf">
        <span class="abgleich-ico"><?= ui_symbol('suche') ?></span>
        <span class="text"><strong id="abgleichTitel">Wird geprüft …</strong><small id="abgleichText"></small></span>
    </div>
    <div class="fortschritt" role="progressbar" aria-label="Fortschritt"><span id="balken"></span></div>
    <ul class="zahlen">
        <li><b data-z="gefunden">0</b><small>gefunden</small></li>
        <li><b data-z="da">0</b><small>schon da</small></li>
        <li><b data-z="neu">0</b><small>neu</small></li>
        <li class="gut"><b data-z="eingeordnet">0</b><small>eingeordnet</small></li>
    </ul>
    <details class="uebersprungen" id="uebersprungen" hidden>
        <summary><span id="uebersprungenText">Übersprungen</span></summary>
        <ul id="uebersprungenListe"></ul>
    </details>
</section>

<ul class="karte dateiliste" id="liste" hidden></ul>

<div class="abschluss" id="abschluss" hidden>
    <span id="abschlussText"></span>
    <span class="abschluss-knoepfe">
        <button type="button" class="knopf klein" id="abbrechenKnopf">Abbrechen</button>
        <button type="button" class="knopf haupt" id="abschlussKnopf" hidden>Fertig</button>
    </span>
</div>

<div class="ablage karte" id="ablage">
    <span class="ablage-ico"><?= ui_symbol('upload') ?></span>
    <strong>Blätter oder ganze Ordner</strong>
    <small>Hierher ziehen oder auswählen, sonst nichts tun. Was es schon gibt, auch als Scan oder Foto, fliegt automatisch raus. Der Rest wird von selbst einsortiert. PDF, JPG, PNG bis 6 MB.</small>
    <div class="ablage-knoepfe">
        <label class="knopf haupt" id="ordnerKnopf"><input type="file" id="ordner" webkitdirectory multiple hidden><?= ui_symbol('ordner', 'ico mini') ?> Ordner wählen</label>
        <label class="knopf"><input type="file" id="dateien" multiple accept="application/pdf,image/jpeg,image/png" hidden><?= ui_symbol('plus', 'ico mini') ?> Dateien wählen</label>
    </div>
    <small class="ios-hinweis" id="iosHinweis" hidden>Ganzer Ordner am iPhone: „Dateien wählen“, dann „Durchsuchen“, Ordner öffnen, oben „Auswählen“ und alle antippen.</small>
</div>
</div>

<?php if ($meine): ?>
<h2 class="abschnitt">Meine Uploads</h2>
<ul class="liste" id="meine">
    <?php foreach ($meine as $u): ?>
    <li class="zeile-einfach">
        <span class="blatt-ico"><?= ui_symbol($u['status'] === 'freigegeben' ? 'loesung' : 'leer') ?></span>
        <span class="text"><strong><?= e($u['titel'] ?: $u['original']) ?></strong><small><?= e($u['fach'] ?? '') ?> · <?= date('d.m.Y', strtotime($u['erstellt'])) ?></small></span>
        <span class="status <?= e($u['status']) ?>"><?= $statusText[$u['status']] ?? e($u['status']) ?></span>
    </li>
    <?php endforeach ?>
</ul>
<?php endif ?>
