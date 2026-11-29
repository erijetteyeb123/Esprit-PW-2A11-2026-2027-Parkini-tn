<?php /** includes/sidebar_admin.php - Expects: $user (UserModel), $activePage */
$activePage = $activePage ?? 'dashboard'; ?>
<aside class="sidebar">
  <div class="brand">Parkini <span>TN</span> Admin</div>
  <nav>
    <a href="index.php?action=admin" class="<?= $activePage === 'dashboard' ? 'active' : '' ?>">Dashboard</a>
    <a href="index.php?action=admin" class="<?= $activePage === 'users' ? 'active' : '' ?>">Users</a>
    <a href="index.php?action=admin_abonnements" class="<?= $activePage === 'abonnements' ? 'active' : '' ?>">Abonnements</a>
    <a href="index.php?action=dashboard">Back to frontoffice</a>
  </nav>
  <div class="sidebar-footer">
    <div class="who"><?= htmlspecialchars($user->getUsername(), ENT_QUOTES, 'UTF-8') ?></div>
    <div class="role-tag">Administrator</div>
    <a class="logout" href="index.php?action=logout">Log out</a>
  </div>
</aside>
