<?php
/** views/users_form.php - Ajout + modification
 *  Expects: $user, $target (UserModel|null), $errors, $old, $csrfToken */
require_once __DIR__ . '/../includes/form_helpers.php';
ob_start();
$errors = $errors ?? [];
$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$isEdit   = $target !== null;
$old      = $old ?? [];
$nom      = $old['nom']      ?? ($isEdit ? $target->getNom() : '');
$prenom   = $old['prenom']   ?? ($isEdit ? $target->getPrenom() : '');
$tel      = $old['tel']      ?? ($isEdit ? $target->getTel() : '');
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
    <?php require __DIR__ . '/partials/user_fields.php'; ?>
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
