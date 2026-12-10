<section class="profil">
    <span class="avatar"><?= e(mb_strtoupper(mb_substr($ich['name'], 0, 1))) ?></span>
    <h2><?= e($ich['name']) ?></h2>
    <small><?= e($ich['email']) ?></small>
    <span class="status aktiv"><?= $ich['rolle'] === 'admin' ? 'Admin' : 'Mitschüler' ?></span>
</section>

<?php require __DIR__ . '/_notenblatt.php'; ?>

<h2 class="abschnitt">Darstellung</h2>
<div class="karte">
    <div class="themawahl" role="group" aria-label="Darstellung">
        <button type="button" data-thema="hell" aria-pressed="false"><?= ui_symbol('sonne') ?>Hell</button>
        <button type="button" data-thema="dunkel" aria-pressed="false"><?= ui_symbol('mond') ?>Dunkel</button>
        <button type="button" data-thema="auto" aria-pressed="false"><?= ui_symbol('geraet') ?>Wie Gerät</button>
    </div>
</div>

<h2 class="abschnitt"><?= ui_symbol('schloss', 'ico mini') ?> Passwort ändern</h2>
<form method="post" class="karte formular">
    <?= csrf_feld() ?>
    <input type="hidden" name="aktion" value="passwort">
    <label>Altes Passwort<input type="password" name="alt" required autocomplete="current-password"></label>
    <label>Neues Passwort (mind. 8 Zeichen)<input type="password" name="neu" required minlength="8" autocomplete="new-password"></label>
    <button class="knopf haupt">Speichern</button>
</form>

<form method="post">
    <?= csrf_feld() ?>
    <input type="hidden" name="aktion" value="abmelden" data-cache-leeren>
    <button class="knopf breit gefahr"><?= ui_symbol('abmelden') ?> Abmelden</button>
</form>
<p class="fussnote">Auf dem iPhone: Teilen → „Zum Home-Bildschirm“, dann startet MG10 wie eine App.</p>
