<?php
/** frontoffice/layout.php - Frontoffice. Expects: $title, $content, optional $bodyClass */
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<?php $css = 'front'; include __DIR__ . '/../includes/head.php'; ?>
</head>
<body class="<?= htmlspecialchars($bodyClass ?? '', ENT_QUOTES, 'UTF-8') ?>">
<div class="bg-video" aria-hidden="true">
  <video id="bgvideo" autoplay muted loop playsinline preload="metadata" poster="<?= ASSETS ?>img/parking-poster.jpg">
    <source src="<?= ASSETS ?>video/parking.mp4" type="video/mp4">
    <source src="<?= ASSETS ?>video/parking.webm" type="video/webm">
  </video>
  <div class="bg-overlay"></div>
</div>
<a class="skip-link" href="#main">Skip to content</a>
<?php include __DIR__ . '/header.php'; ?>
<main id="main">
<?= $content ?>
</main>
<?php include __DIR__ . '/footer.php'; ?>
<script src="<?= ASSETS ?>js/ui.js"></script>
</body>
</html>
