<?php /** @var array $notenblatt */ ?>
<h2 class="abschnitt nb-titel"><?= ui_symbol('noten', 'ico mini') ?> Notenblatt <span class="nb-privat"><?= ui_symbol('schloss', 'ico') ?>Nur du siehst deine Noten</span></h2>
<div id="notenblatt" class="notenblatt" data-csrf="<?= e(csrf_token()) ?>">
    <div class="karte leer-hinweis"><p>Notenblatt wird geladen …</p></div>
</div>
<p class="nb-tipp">Tipp auf „+“ trägt eine weitere Note ein, beliebig viele pro Spalte. Tipp auf eine Note ändert oder löscht sie. Ein Punkt an der Note heißt: Klassenarbeit hochgeladen.</p>
<p class="fussnote nb-regel">Fachnote: GLN zählt 50 %, KLN 25 %, SL 25 %. Fehlt eine Art, zählen die anderen anteilig. Gesamtnote = Schnitt aller Fachnoten. „2+“ = 1,7 und „2−“ = 2,3.</p>
<script type="application/json" id="notenDaten"><?= json_encode($notenblatt, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>

<dialog class="sheet nb-sheet" id="notenDialog">
    <form class="formular" novalidate>
        <div class="sheet-kopf"><div><strong data-titel>Note eintragen</strong><small class="sheet-info" data-info></small></div><button type="button" class="knopf pille rund" data-schliessen aria-label="Schließen">✕</button></div>
        <div class="nb-wahl" role="radiogroup" aria-label="Art der Note">
            <label><input type="radio" name="art" value="GLN" checked><span><b>GLN</b><small>Großer LN</small></span></label>
            <label><input type="radio" name="art" value="KLN"><span><b>KLN</b><small>Kleiner LN</small></span></label>
            <label><input type="radio" name="art" value="SL"><span><b>SL</b><small>Mündlich</small></span></label>
        </div>
        <div class="nb-tasten" role="group" aria-label="Note">
            <?php for ($i = 1; $i <= 6; $i++): ?><button type="button" class="nb-taste n<?= $i ?>" data-wert="<?= $i ?>" aria-pressed="false"><?= $i ?></button><?php endfor ?>
        </div>
        <div class="nb-tendenz" role="group" aria-label="Tendenz">
            <button type="button" data-tendenz="-0.3" aria-pressed="false">+ <small>besser</small></button>
            <button type="button" data-tendenz="0" aria-pressed="true">glatt</button>
            <button type="button" data-tendenz="0.3" aria-pressed="false">− <small>schlechter</small></button>
        </div>
        <div class="nb-felder">
            <input name="titel" maxlength="80" placeholder="Wofür? z. B. Kameratechnik (optional)" aria-label="Wofür">
            <input type="date" name="datum" aria-label="Datum">
        </div>
        <div data-ka-feld>
            <div class="nb-ka-stand" data-ka-stand hidden><span></span><a href="#">Ansehen</a></div>
            <div data-ka-waehlen>
                <label class="knopf pille datei-waehlen"><?= ui_symbol('upload') ?><span data-dateiname>Klassenarbeit anhängen (optional)</span><input type="file" name="datei" accept="application/pdf,image/jpeg,image/png"></label>
                <p class="nb-ka-hinweis">Vorher Namen und Note abdecken. Jonas prüft die Arbeit, dann sehen sie alle im Fach, ohne Namen und ohne deine Note.</p>
            </div>
        </div>
        <p class="nb-vorschau" data-vorschau aria-live="polite"></p>
        <p class="meldung fehler" data-fehler hidden></p>
        <div class="nb-knoepfe">
            <button type="button" class="knopf gefahr" data-loeschen hidden>Löschen</button>
            <button class="knopf haupt gross" data-speichern disabled>Speichern</button>
        </div>
    </form>
</dialog>
