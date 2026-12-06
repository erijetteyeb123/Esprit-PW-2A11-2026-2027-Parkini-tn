<<<<<<< HEAD
<?php /** includes/head.php - Expects: $title, $css ('front' ou 'admin'), optional $description */ ?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<meta name="theme-color" content="#0f2a4a">
<meta name="description" content="<?= htmlspecialchars($description ?? 'Parkini TN - Recharge électrique.', ENT_QUOTES, 'UTF-8') ?>">
<title><?= htmlspecialchars($title ?? 'Parkini TN', ENT_QUOTES, 'UTF-8') ?></title>
<link rel="icon" type="image/svg+xml" href="<?= ASSETS ?>img/favicon.svg">
<?php
// ?v=... : numéro de version = date de modification du fichier -> le navigateur recharge le CSS dès qu'il change
$cssName = preg_replace('/[^a-z]/', '', $css ?? 'front');
$cssVer  = @filemtime(__DIR__ . '/../assets/css/' . $cssName . '.css') ?: 1;
?>
<link rel="stylesheet" href="<?= ASSETS ?>css/<?= $cssName ?>.css?v=<?= $cssVer ?>">
<script src="<?= ASSETS ?>js/pre.js"></script>
<link rel="stylesheet" href="<?= ASSETS ?>css/sound.css">
<link rel="stylesheet" href="<?= ASSETS ?>css/recharge.css?v=<?= @filemtime(__DIR__ . '/../assets/css/recharge.css') ?: 1 ?>">
<script src="<?= ASSETS ?>js/click-sound.js" defer></script>
=======
<?php /** includes/head.php - Expects: $title, $css ('front' ou 'admin') */ ?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($title ?? 'Parkini TN', ENT_QUOTES, 'UTF-8') ?></title>
<link rel="stylesheet" href="assets/css/<?= htmlspecialchars($css ?? 'front', ENT_QUOTES, 'UTF-8') ?>.css">
>>>>>>> c881bb3754a67393672a83a1e6278c056e914dd5
