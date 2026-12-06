<?php
/** backoffice/layout_login.php - Page de connexion de l'administration (indépendante du frontoffice). Expects: $title, $content */
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<?php $css = 'admin'; include __DIR__ . '/../includes/head.php'; ?>
</head>
<body class="login-page">
<div class="bg-video" aria-hidden="true">
  <video id="bgvideo" autoplay muted loop playsinline preload="metadata" poster="<?= ASSETS ?>img/parking-poster.jpg">
    <source src="<?= ASSETS ?>video/parking.mp4" type="video/mp4">
    <source src="<?= ASSETS ?>video/parking.webm" type="video/webm">
  </video>
  <div class="bg-overlay"></div>
</div>
<main class="login-card">
<?= $content ?>
</main>
<script src="<?= ASSETS ?>js/admin-ui.js?v=<?= @filemtime(__DIR__ . '/../assets/js/admin-ui.js') ?: 1 ?>"></script>
</body>
</html>
