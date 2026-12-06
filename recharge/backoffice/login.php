<?php
/** backoffice/login.php - Connexion administrateur. Expects: $errors (par champ), $old, $csrfToken */
require_once __DIR__ . '/../includes/form_helpers.php';
ob_start();
$errors = $errors ?? [];
$old = $old ?? [];
?>
<div class="card">
  <div class="login-brand">
    <img src="<?= ASSETS ?>img/logo-mark.svg" alt="" width="44" height="44">
    <span>Parkini <span>TN</span> · Administration</span>
  </div>
  <p class="login-hint">Connectez-vous pour gérer les bornes et suivre les revenus.</p>
  <?php if (!empty($errors['general'])): ?>
    <div class="alert alert-error"><?= htmlspecialchars($errors['general'], ENT_QUOTES, 'UTF-8') ?></div>
  <?php endif; ?>
  <form method="POST" action="index.php?action=login" class="form" novalidate>
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
    <label for="email">Adresse email</label>
    <input type="email" id="email" name="email" autocomplete="email" value="<?= htmlspecialchars($old['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"<?= field_attrs($errors, 'email') ?>>
    <?= field_error($errors, 'email') ?>
    <label for="password">Mot de passe</label>
    <input type="password" id="password" name="password" autocomplete="current-password"<?= field_attrs($errors, 'password') ?>>
    <?= field_error($errors, 'password') ?>
    <div class="actions">
      <button type="submit" class="btn btn-primary">Se connecter</button>
    </div>
  </form>
</div>
<script src="<?= ASSETS ?>js/form-errors.js"></script>
<?php
$content = ob_get_clean();
$title = 'Administration - Parkini TN';
require __DIR__ . '/layout_login.php';
