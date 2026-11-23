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
<div class="admin-wrapper">
  <?php include __DIR__ . '/../includes/sidebar_admin.php'; ?>
  <div class="main">
    <div class="topbar">
      <h1><?= htmlspecialchars($title ?? 'Admin Panel', ENT_QUOTES, 'UTF-8') ?></h1>
      <span class="env-tag">BACKOFFICE</span>
    </div>
    <div class="content">
<?= $content ?>
    </div>
  </div>
</div>
</body>
</html>
