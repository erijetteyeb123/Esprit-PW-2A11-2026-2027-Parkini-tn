<?php /** includes/head.php - Expects: $title, $css ('front' ou 'admin') */ ?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($title ?? 'Parkini TN', ENT_QUOTES, 'UTF-8') ?></title>
<link rel="stylesheet" href="assets/css/<?= htmlspecialchars($css ?? 'front', ENT_QUOTES, 'UTF-8') ?>.css">
<script src="assets/js/abonnements.js" defer></script>
