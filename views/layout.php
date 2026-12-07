<?php
/** @var string $view @var string $titel */
$tab = $tab ?? '';
$v = '3';
$m = meldung();
$tabs = [
    'start' => ['Lernfelder', './', '<path d="M4 5a2 2 0 0 1 2-2h12v16H6a2 2 0 0 0-2 2z"/><path d="M4 21a2 2 0 0 1 2-2h12v2"/>'],
    'stundenplan' => ['Stundenplan', './?s=stundenplan', '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>'],
    'upload' => ['Upload', './?s=upload', '<path d="M12 16V4M7 9l5-5 5 5M4 20h16"/>'],
];
if (!empty($ich) && $ich['rolle'] === 'admin') $tabs['admin'] = ['Admin', './?s=admin', '<path d="M12 3l8 4v5c0 5-3.5 8-8 9-4.5-1-8-4-8-9V7z"/>'];
?><!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($titel) ?> · <?= APP_NAME ?></title>
<meta name="theme-color" content="#0b0b0c">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="apple-mobile-web-app-title" content="<?= APP_NAME ?>">
<link rel="manifest" href="manifest.webmanifest">
<link rel="icon" href="assets/icons/icon-192.png?v=2">
<link rel="apple-touch-icon" href="assets/icons/apple-touch-icon.png?v=2">
<link rel="stylesheet" href="assets/app.css?v=<?= $v ?>">
<script src="assets/app.js?v=<?= $v ?>" defer></script>
<?php if ($view === 'upload'): ?><script src="assets/upload.js?v=<?= $v ?>" defer></script><?php endif ?>
</head>
<body class="<?= empty($ich) ? 'ohne-nav' : 'mit-nav' ?>">
<header class="kopf">
    <?php if ($view === 'fach' || ($view === 'admin' && ($bereich ?? '') === 'blatt')): ?>
        <a class="zurueck" href="<?= $view === 'fach' ? './' : './?s=fach&id=' . (int)$daten['blatt']['fach_id'] ?>" aria-label="Zurück">‹</a>
    <?php endif ?>
    <?php if ($view !== 'login'): ?><img class="kopf-logo" src="assets/icons/icon-192.png?v=2" alt="" width="30" height="30"><?php endif ?>
    <h1><?= e($titel) ?></h1>
    <?php if (!empty($ich)): ?>
        <a class="konto" href="./?s=konto" aria-label="Mein Konto" title="Mein Konto"><?= e(mb_strtoupper(mb_substr($ich['name'], 0, 1))) ?></a>
    <?php endif ?>
</header>

<main class="inhalt">
    <?php if ($m): ?><div class="meldung <?= e($m[0]) ?>" role="status"><?= e($m[1]) ?></div><?php endif ?>
    <?php require __DIR__ . '/' . $view . '.php'; ?>
</main>

<?php if (!empty($ich)): ?>
<nav class="tabs" aria-label="Bereiche">
    <?php foreach ($tabs as $key => [$name, $href, $icon]): ?>
    <a href="<?= $href ?>" class="<?= $tab === $key ? 'aktiv' : '' ?>"<?= $tab === $key ? ' aria-current="page"' : '' ?>>
        <svg viewBox="0 0 24 24" aria-hidden="true"><?= $icon ?></svg>
        <span><?= $name ?></span>
    </a>
    <?php endforeach ?>
</nav>
<?php endif ?>
</body>
</html>
