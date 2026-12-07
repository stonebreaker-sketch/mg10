<?php
$statusText = ['eingereicht' => 'wartet auf Prüfung', 'freigegeben' => 'online', 'abgelehnt' => 'abgelehnt'];
$daten = [
    'csrf' => csrf_token(),
    'ki' => OPENAI_API_KEY !== '',
    'faecher' => array_map(fn($f) => ['id' => (int)$f['id'], 'kuerzel' => $f['kuerzel'], 'name' => $f['name']], $faecherListe),
    'blaetter' => array_map(fn($b) => ['id' => (int)$b['id'], 'titel' => $b['titel'], 'kuerzel' => $b['kuerzel'], 'leer' => (bool)$b['hat_leer'], 'loesung' => (bool)$b['hat_loesung']], $blaetterListe),
];
?>
<script>window.MG10 = <?= json_encode($daten, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>



<div class="upload-flaeche">
<p class="hinweis klein mitte upload-oben">Alles wird erst von Jonas geprüft und dann freigegeben. Klassenarbeiten bitte nicht hochladen.</p>
<div class="leiste" id="leiste" hidden></div>
<div id="karten"></div>

<div class="abschluss" id="abschluss" hidden>
    <span id="abschlussText"></span>
    <button type="button" class="knopf haupt" id="alleSpeichern">Beenden und speichern</button>
</div>
<label class="ablage karte" id="ablage">
    <input type="file" id="dateien" multiple accept="application/pdf,image/jpeg,image/png" hidden>
    <span class="ablage-ico"><?= ui_symbol('upload') ?></span>
    <strong>Blätter auswählen</strong>
    <small>PDF, JPG oder PNG, je höchstens 6 MB. Mehrere auf einmal gehen.<?= OPENAI_API_KEY !== '' ? ' Die App erkennt Lernfeld, Titel und ob das Blatt ausgefüllt ist.' : '' ?></small>
</label>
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
