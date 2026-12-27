<?php
/** views/users_list.php - Expects: $user, $users, $csrfToken, $flash */
require_once __DIR__ . '/../includes/avatar_helper.php';
require_once __DIR__ . '/../includes/form_helpers.php';
ob_start();
$errors    = $errors ?? [];
$old       = $old ?? [];
$modalOpen = !empty($modalOpen);
$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<?php if (!empty($flash)): ?>
  <div class="alert alert-<?= $e($flash['type']) ?>"><?= $e($flash['message']) ?></div>
<?php endif; ?>
<div class="card">
  <div class="card-head">
    <h2>Users (<?= count($users) ?>)</h2>
    <a class="btn btn-primary" href="index.php?action=user_create" data-modal-open="user-modal">+ Add user</a>
  </div>
  <table>
    <thead><tr><th scope="col">ID</th><th scope="col">Username</th><th scope="col">Nom</th><th scope="col">Prénom</th><th scope="col">Téléphone</th><th scope="col">Email</th><th scope="col">Role</th><th scope="col">Created at</th><th scope="col">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($users as $u): /** @var UserModel $u */ ?>
      <tr>
        <td><?= $u->getId() ?></td>
        <td><div class="user-cell"><img src="<?= $e(avatar_url_for_user($u->getId())) ?>" alt="" width="34" height="34"><?= $e($u->getUsername()) ?></div></td>
        <td><?= $e($u->getNom()) ?: '-' ?></td>
        <td><?= $e($u->getPrenom()) ?: '-' ?></td>
        <td><?= $e($u->getTel()) ?: '-' ?></td>
        <td><?= $e($u->getEmail()) ?></td>
        <td><span class="badge <?= $u->getRole() === 'admin' ? 'badge-admin' : 'badge-user' ?>"><?= $e($u->getRole()) ?></span></td>
        <td><?= $e($u->getCreatedAt()) ?></td>
        <td class="actions">
          <a class="btn btn-light" href="index.php?action=user_show&id=<?= $u->getId() ?>">View</a>
          <a class="btn btn-light" href="index.php?action=user_edit&id=<?= $u->getId() ?>">Edit</a>
          <?php if ($u->getId() !== (int) $_SESSION['user_id']): ?>
          <form method="POST" action="index.php?action=user_delete" class="inline"
                data-confirm="Delete this user?">
            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
            <input type="hidden" name="id" value="<?= $u->getId() ?>">
            <button type="submit" class="btn btn-danger">Delete</button>
          </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<!-- Formulaire d'ajout : s'ouvre dans la même fenêtre (modale) -->
<?php
  $isEdit   = false;
  $nom      = $old['nom']      ?? '';
  $prenom   = $old['prenom']   ?? '';
  $tel      = $old['tel']      ?? '';
  $username = $old['username'] ?? '';
  $email    = $old['email']    ?? '';
  $role     = $old['role']     ?? 'user';
?>
<div class="modal" id="user-modal" role="dialog" aria-modal="true" aria-labelledby="user-modal-title" hidden<?= $modalOpen ? ' data-open="1"' : '' ?>>
  <div class="modal-box">
    <button type="button" class="modal-close" data-modal-close aria-label="Close">&times;</button>
    <h2 id="user-modal-title">Add a user</h2>
    <?php if (!empty($errors['general'])): ?>
      <div class="alert alert-error"><?= $e($errors['general']) ?></div>
    <?php endif; ?>
    <form method="POST" action="index.php?action=user_create" class="form" novalidate>
      <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
      <?php require __DIR__ . '/partials/user_fields.php'; ?>
      <div class="actions">
        <button type="submit" class="btn btn-primary">Create user</button>
        <button type="button" class="btn btn-light" data-modal-close>Cancel</button>
      </div>
    </form>
  </div>
</div>
<script src="assets/js/form-errors.js"></script>
<script src="assets/js/modal.js"></script>
<?php
$content = ob_get_clean();
$title = 'Users';
$activePage = 'users';
require __DIR__ . '/layout_admin.php';
