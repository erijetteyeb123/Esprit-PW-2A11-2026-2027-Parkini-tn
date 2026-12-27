<?php
/** views/layout_admin.php - Backoffice. Expects: $title, $content, $activePage, $user */
$activePage = $activePage ?? 'dashboard';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<?php $css = 'admin'; include __DIR__ . '/../includes/head.php'; ?>
</head>
<body>
<a class="skip-link" href="#main">Aller au contenu</a>
<div class="admin-wrapper">
  <?php include __DIR__ . '/../includes/sidebar_admin.php'; ?>
  <div class="sidebar-overlay" id="sidebar-overlay"></div>
  <div class="main">
    <header class="topbar">
      <div class="topbar-left">
        <button type="button" class="menu-btn" id="menu-btn" aria-label="Menu" aria-expanded="false" aria-controls="sidebar"><span></span><span></span><span></span></button>
        <h1><?= htmlspecialchars($title ?? 'Administration', ENT_QUOTES, 'UTF-8') ?></h1>
      </div>
      <span class="env-tag">BACKOFFICE</span>
    </header>
    <main class="content" id="main">
<?= $content ?>
    </main>
  </div>
</div>
<?php include __DIR__ . '/../includes/chatbot.php'; ?>
<script src="assets/js/admin-ui.js"></script>
</body>
</html>
