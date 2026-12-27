<?php /** includes/head.php - Expects: $title, $css ('front' ou 'admin'), optional $description */ ?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<meta name="theme-color" content="#0f2a4a">
<meta name="description" content="<?= htmlspecialchars($description ?? 'Parkini TN - Trouvez votre place, gagnez du temps.', ENT_QUOTES, 'UTF-8') ?>">
<title><?= htmlspecialchars($title ?? 'Parkini TN', ENT_QUOTES, 'UTF-8') ?></title>
<link rel="icon" type="image/svg+xml" href="assets/img/favicon.svg">
<link rel="stylesheet" href="assets/css/<?= htmlspecialchars($css ?? 'front', ENT_QUOTES, 'UTF-8') ?>.css">
<script src="assets/js/pre.js"></script>
<link rel="stylesheet" href="assets/css/sound.css">
<link rel="stylesheet" href="assets/css/rgb-border.css">
<link rel="stylesheet" href="assets/css/module3.css">
<?php foreach ($extraCss ?? [] as $f): ?>
<link rel="stylesheet" href="assets/css/<?= htmlspecialchars($f, ENT_QUOTES, 'UTF-8') ?>.css">
<?php endforeach; ?>
<link rel="stylesheet" href="assets/css/audit.css">
<link rel="stylesheet" href="assets/css/subscriptions.css">
<link rel="stylesheet" href="assets/css/anim3d.css">
<link rel="stylesheet" href="assets/css/car3d.css">
<link rel="stylesheet" href="assets/css/theme.css">
<script src="assets/js/theme.js"></script>
<script src="assets/js/a11y.js" defer></script>
<script src="assets/js/anim3d.js" defer></script>
<script src="assets/js/subscriptions.js" defer></script>
<script src="assets/js/click-sound.js" defer></script>
<script src="assets/js/flash.js" defer></script>
<script src="assets/js/confirm.js" defer></script>
