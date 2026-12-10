<?php
/** @var string $view @var string $titel */
$tab = $tab ?? '';
$v = is_file(__DIR__ . '/../lib/build.php') ? (string)(include __DIR__ . '/../lib/build.php') : 'dev'; // beim Upload automatisch je Version neu
$m = meldung();
$tabs = [
    'start' => ['Lernfelder', './', 'lernfelder'],
    'stundenplan' => ['Stundenplan', './?s=stundenplan', 'stundenplan'],
    'upload' => ['Upload', './?s=upload', 'upload'],
];
if (!empty($ich) && $ich['rolle'] === 'admin') $tabs['admin'] = ['Admin', './?s=admin', 'admin'];
$zurueck = null;
if ($view === 'fach') $zurueck = './';
elseif ($view === 'admin' && ($bereich ?? '') === 'blatt') $zurueck = './?s=fach&id=' . (int)$daten['blatt']['fach_id'];
elseif ($view === 'konto') $zurueck = './';
$kopfStil = $view === 'fach' ? fach_stil($fach['kuerzel']) : '';
?><!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($titel) ?> · <?= APP_NAME ?></title>
<meta name="theme-color" content="<?= in_array($view, ['login'], true) ? '#000000' : '#f7f6fb' ?>">
<script>(()=>{try{const w=localStorage.getItem('mg10-thema')||'hell';const d=w==='dunkel'||(w==='auto'&&matchMedia('(prefers-color-scheme: dark)').matches);document.documentElement.dataset.thema=d?'dunkel':'hell';}catch(e){}})();</script>
<?php if ($view === 'login'): ?><script>document.documentElement.dataset.thema='dunkel';</script><?php endif ?>
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="apple-mobile-web-app-title" content="<?= APP_NAME ?>">
<link rel="manifest" href="manifest.webmanifest">
<link rel="icon" href="assets/icons/icon-192.png?v=2">
<link rel="apple-touch-icon" href="assets/icons/apple-touch-icon.png?v=2">
<link rel="stylesheet" href="assets/app.css?v=<?= $v ?>">
<script src="assets/app.js?v=<?= $v ?>" defer></script>
<link rel="stylesheet" href="assets/noten.css?v=<?= $v ?>">
<?php if ($view === 'konto'): ?><script src="assets/noten.js?v=<?= $v ?>" defer></script><?php endif ?>
<?php if ($view === 'upload'): ?><script src="assets/upload.js?v=<?= $v ?>" defer></script><?php endif ?>
</head>
<body class="<?= empty($ich) ? 'ohne-nav' : 'mit-nav' ?> seite-<?= e($view) ?>">
<?php if ($view !== 'login'): ?>
<header class="kopf"<?= $kopfStil ? ' style="' . $kopfStil . '"' : '' ?>>
    <?php if ($zurueck): ?><a class="zurueck" href="<?= e($zurueck) ?>" aria-label="Zurück"><?= ui_symbol('zurueck') ?></a>
    <?php else: ?><img class="kopf-logo" src="<?= e(trim((string)file_get_contents(__DIR__ . '/../lib/logo_klein.txt'))) ?>" alt="" width="36" height="36"><?php endif ?>
    <h1><?= e($titel) ?></h1>
    <?php if (!empty($ich)): ?>
        <a class="konto<?= $view === 'konto' ? ' aktiv' : '' ?>" href="./?s=konto" aria-label="Mein Konto" title="Mein Konto"><?= e(mb_strtoupper(mb_substr($ich['name'], 0, 1))) ?></a>
    <?php endif ?>
</header>
<?php endif ?>

<main class="inhalt">
    <?php if ($m): ?><div class="meldung <?= e($m[0]) ?>" role="status"><?= e($m[1]) ?></div><?php endif ?>
    <?php require __DIR__ . '/' . $view . '.php'; ?>
</main>

<?php if (!empty($ich) && in_array($view, ['start', 'fach'], true)): ?>
<a class="fab" href="./?s=upload<?= $view === 'fach' ? '&amp;fach=' . (int)$fach['id'] : '' ?>" aria-label="Blatt hochladen"><?= ui_symbol('plus') ?></a>
<?php endif ?>

<?php if (!empty($ich)): ?>
<nav class="tabs" aria-label="Bereiche">
    <?php foreach ($tabs as $key => [$name, $href, $icon]): ?>
    <a href="<?= $href ?>" class="<?= $tab === $key ? 'aktiv' : '' ?>"<?= $tab === $key ? ' aria-current="page"' : '' ?>>
        <span class="tab-ico"><?= ui_symbol($icon) ?></span>
        <span><?= $name ?></span>
    </a>
    <?php endforeach ?>
</nav>
<?php endif ?>
</body>
</html>
