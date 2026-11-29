<?php /** includes/header.php - Navbar du frontoffice */ ?>
<nav class="topnav">
  <div class="brand">Parkini <span>TN</span></div>
  <div class="links">
    <?php if (!empty($_SESSION['user_id'])): ?>
      <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
        <a href="index.php?action=admin">Admin panel</a>
      <?php else: ?>
        <a href="index.php?action=dashboard">My space</a>
        <a href="index.php?action=formules">Abonnements</a>
      <?php endif; ?>
      <a href="index.php?action=logout" class="btn-primary">Log out</a>
    <?php else: ?>
      <a href="index.php?action=login">Log in</a>
      <a href="index.php?action=register" class="btn-primary">Sign up</a>
    <?php endif; ?>
  </div>
</nav>
