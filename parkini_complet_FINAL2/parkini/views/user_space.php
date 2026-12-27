<?php
/** views/user_space.php - Expects: $user (UserModel) */
require_once __DIR__ . '/../includes/avatar_helper.php';
ob_start();
?>
<div class="container wide">
  <div class="welcome">
    <img class="avatar-img" src="<?= htmlspecialchars(avatar_url_for_user($user->getId()), ENT_QUOTES, 'UTF-8') ?>" alt="Profile photo" width="92" height="92">
    <div>
      <h1>Welcome, <?= htmlspecialchars($user->getUsername(), ENT_QUOTES, 'UTF-8') ?></h1>
      <span class="badge <?= $user->getRole() === 'admin' ? 'badge-admin' : 'badge-user' ?>">Role: <?= htmlspecialchars(ucfirst($user->getRole()), ENT_QUOTES, 'UTF-8') ?></span>
    </div>
  </div>
  <table>
    <tr><th scope="row">ID</th><td><?= $user->getId() ?></td></tr>
    <tr><th scope="row">Username</th><td><?= htmlspecialchars($user->getUsername(), ENT_QUOTES, 'UTF-8') ?></td></tr>
    <tr><th scope="row">Nom</th><td><?= htmlspecialchars($user->getNom(), ENT_QUOTES, 'UTF-8') ?: '-' ?></td></tr>
    <tr><th scope="row">Prénom</th><td><?= htmlspecialchars($user->getPrenom(), ENT_QUOTES, 'UTF-8') ?: '-' ?></td></tr>
    <tr><th scope="row">Téléphone</th><td><?= htmlspecialchars($user->getTel(), ENT_QUOTES, 'UTF-8') ?: '-' ?></td></tr>
    <tr><th scope="row">Email</th><td><?= htmlspecialchars($user->getEmail(), ENT_QUOTES, 'UTF-8') ?></td></tr>
    <tr><th scope="row">Member since</th><td><?= htmlspecialchars($user->getCreatedAt(), ENT_QUOTES, 'UTF-8') ?></td></tr>
  </table>
  <div class="quick-actions"><a href="index.php?action=profile" class="btn-cta">Edit my profile</a></div>
  <p style="margin-top:24px;color:#5d7189;font-size:14px;">
    This is your personal space (frontoffice). Only administrators can access the backoffice.
  </p>
</div>
<?php
$content = ob_get_clean();
$title = 'My space - Parkini TN';
require __DIR__ . '/layout.php';
