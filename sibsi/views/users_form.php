<?php
/** views/users_form.php - Ajout + modification
 *  Expects: $user, $target (UserModel|null), $errors, $old, $csrfToken */
require_once __DIR__ . '/../includes/form_helpers.php';
ob_start();
$errors = $errors ?? [];
$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$isEdit   = $target !== null;
$old      = $old ?? [];
$username = $old['username'] ?? ($isEdit ? $target->getUsername() : '');
$email    = $old['email']    ?? ($isEdit ? $target->getEmail() : '');
$role     = $old['role']     ?? ($isEdit ? $target->getRole() : 'user');
$action   = $isEdit ? 'index.php?action=user_edit&id=' . $target->getId() : 'index.php?action=user_create';
?>
<div class="card" style="max-width:560px">
  <h2><?= $isEdit ? 'Edit user #' . $target->getId() : 'Add a user' ?></h2>
  <?php if (!empty($errors['general'])): ?>
    <div class="alert alert-error"><?= $e($errors['general']) ?></div>
  <?php endif; ?>
  <form method="POST" action="<?= $e($action) ?>" class="form" novalidate>
    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
    <label for="username">Username</label>
    <input type="text" id="username" name="username" value="<?= $e($username) ?>"<?= field_attrs($errors, 'username') ?>>
    <?= field_error($errors, 'username') ?>
    <label for="email">Email address</label>
    <input type="email" id="email" name="email" value="<?= $e($email) ?>"<?= field_attrs($errors, 'email') ?>>
    <?= field_error($errors, 'email') ?>
    <label for="role">Role</label>
    <select id="role" name="role"<?= field_attrs($errors, 'role') ?>>
      <option value="user"  <?= $role === 'user'  ? 'selected' : '' ?>>user</option>
      <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>admin</option>
    </select>
    <?= field_error($errors, 'role') ?>
    <label for="password">Password<?= $isEdit ? ' (leave empty to keep the current one)' : ' (min. 8 characters)' ?></label>
    <input type="password" id="password" name="password" autocomplete="new-password"<?= field_attrs($errors, 'password') ?>>
    <?= field_error($errors, 'password') ?>
    <label for="password_confirm">Confirm password</label>
    <input type="password" id="password_confirm" name="password_confirm" autocomplete="new-password"<?= field_attrs($errors, 'password_confirm') ?>>
    <?= field_error($errors, 'password_confirm') ?>
    <div class="actions">
      <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Save changes' : 'Create user' ?></button>
      <a class="btn btn-light" href="index.php?action=users">Cancel</a>
    </div>
  </form>
</div>
<script src="assets/js/form-errors.js"></script>
<?php
$content = ob_get_clean();
$title = $isEdit ? 'Edit user' : 'Add user';
$activePage = 'users';
require __DIR__ . '/layout_admin.php';
