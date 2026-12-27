<?php
/** views/users_show.php - Expects: $user (admin connecté), $target (UserModel) */
require_once __DIR__ . '/../includes/avatar_helper.php';
ob_start();
$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<div class="card" style="max-width:560px">
  <div class="profile-head"><img src="<?= $e(avatar_url_for_user($target->getId())) ?>" alt="" width="72" height="72"><h2 style="margin:0">User #<?= $target->getId() ?></h2></div>
  <dl class="details">
    <dt>Username</dt><dd><?= $e($target->getUsername()) ?></dd>
    <dt>Nom</dt><dd><?= $e($target->getNom()) ?: '-' ?></dd>
    <dt>Prénom</dt><dd><?= $e($target->getPrenom()) ?: '-' ?></dd>
    <dt>Téléphone</dt><dd><?= $e($target->getTel()) ?: '-' ?></dd>
    <dt>Email</dt><dd><?= $e($target->getEmail()) ?></dd>
    <dt>Role</dt><dd><span class="badge <?= $target->getRole() === 'admin' ? 'badge-admin' : 'badge-user' ?>"><?= $e($target->getRole()) ?></span></dd>
    <dt>Created at</dt><dd><?= $e($target->getCreatedAt()) ?></dd>
  </dl>
  <div class="actions">
    <a class="btn btn-primary" href="index.php?action=user_edit&id=<?= $target->getId() ?>">Edit</a>
    <a class="btn btn-light" href="index.php?action=users">Back to list</a>
  </div>
</div>
<?php
$content = ob_get_clean();
$title = 'User details';
$activePage = 'users';
require __DIR__ . '/layout_admin.php';
