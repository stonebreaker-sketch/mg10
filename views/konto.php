<div class="karte">
    <strong><?= e($ich['name']) ?></strong><br>
    <small><?= e($ich['email']) ?> · <?= $ich['rolle'] === 'admin' ? 'Admin' : 'Mitschüler' ?></small>
</div>

<h2 class="abschnitt">Passwort ändern</h2>
<form method="post" class="karte formular">
    <?= csrf_feld() ?>
    <input type="hidden" name="aktion" value="passwort">
    <label>Altes Passwort<input type="password" name="alt" required autocomplete="current-password"></label>
    <label>Neues Passwort (mind. 8 Zeichen)<input type="password" name="neu" required minlength="8" autocomplete="new-password"></label>
    <button class="knopf">Speichern</button>
</form>

<form method="post">
    <?= csrf_feld() ?>
    <input type="hidden" name="aktion" value="abmelden">
    <button class="knopf breit">Abmelden</button>
</form>
<p class="fussnote">Auf dem iPhone: Teilen → „Zum Home-Bildschirm“, dann startet MG10 wie eine App.</p>
