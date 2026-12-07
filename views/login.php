<div class="login">
    <div class="logo3d" aria-hidden="true"><div class="logo3d-karte"><img src="assets/icons/logo.jpg?v=2" alt="" width="600" height="600"><span class="glanz"></span></div><div class="logo3d-schatten"></div></div>
    <p class="untertitel">Unterlagen der Klasse MG10, nur für Mitschüler.</p>
    <?php if ($fehler): ?><div class="meldung fehler" role="alert"><?= e($fehler) ?></div><?php endif ?>

    <?php if ($modus === 'registrieren'): ?>
    <form method="post" class="karte formular" action="./?s=registrieren">
        <?= csrf_feld() ?>
        <input type="hidden" name="aktion" value="registrieren">
        <?php if ($erstes): ?><p class="hinweis">Erstes Konto: Mit dem Start-Code wirst du Admin.</p><?php endif ?>
        <label>Einladungscode<input name="code" required autocomplete="off" autocapitalize="characters" value="<?= e($_POST['code'] ?? $_GET['code'] ?? '') ?>"></label>
        <label>Dein Name<input name="name" required autocomplete="name" value="<?= e($_POST['name'] ?? '') ?>"></label>
        <label>E-Mail<input name="email" type="email" required autocomplete="email" value="<?= e($_POST['email'] ?? '') ?>"></label>
        <label>Passwort (mind. 8 Zeichen)<input name="passwort" type="password" required minlength="8" autocomplete="new-password"></label>
        <button class="knopf haupt">Konto anlegen</button>
    </form>
    <?php if (!$erstes): ?><p class="mitte"><a href="./">Schon ein Konto? Anmelden</a></p><?php endif ?>
    <?php else: ?>
    <form method="post" class="karte formular" action="./">
        <?= csrf_feld() ?>
        <input type="hidden" name="aktion" value="anmelden">
        <label>E-Mail<input name="email" type="email" required autocomplete="email" value="<?= e($_POST['email'] ?? '') ?>"></label>
        <label>Passwort<input name="passwort" type="password" required autocomplete="current-password"></label>
        <button class="knopf haupt">Anmelden</button>
    </form>
    <p class="mitte"><a href="./?s=registrieren">Neu hier? Mit Einladungscode registrieren</a></p>
    <?php endif ?>
</div>
