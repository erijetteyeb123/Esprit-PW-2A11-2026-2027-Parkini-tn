<?php
/** views/register.php - Expects: $errors (par champ), $old, $csrfToken */
require_once __DIR__ . '/../includes/form_helpers.php';
ob_start();
$errors = $errors ?? [];
$old = $old ?? [];
?>
<div class="container">
  <h1>Create an account</h1>
  <p class="tagline">Find your place, save your time.</p>
  <?php if (!empty($errors['general'])): ?>
    <div class="alert alert-error"><?= htmlspecialchars($errors['general'], ENT_QUOTES, 'UTF-8') ?></div>
  <?php endif; ?>
  <form method="POST" action="index.php?action=register" novalidate>
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
    <label for="nom">Nom</label>
    <input type="text" id="nom" name="nom" maxlength="50" autocomplete="family-name" value="<?= htmlspecialchars($old['nom'] ?? '', ENT_QUOTES, 'UTF-8') ?>"<?= field_attrs($errors, 'nom') ?>>
    <?= field_error($errors, 'nom') ?>
    <label for="prenom">Prénom</label>
    <input type="text" id="prenom" name="prenom" maxlength="50" autocomplete="given-name" value="<?= htmlspecialchars($old['prenom'] ?? '', ENT_QUOTES, 'UTF-8') ?>"<?= field_attrs($errors, 'prenom') ?>>
    <?= field_error($errors, 'prenom') ?>
    <label for="tel">Téléphone</label>
    <input type="tel" id="tel" name="tel" inputmode="tel" maxlength="20" autocomplete="tel" placeholder="22 123 456" value="<?= htmlspecialchars($old['tel'] ?? '', ENT_QUOTES, 'UTF-8') ?>"<?= field_attrs($errors, 'tel') ?>>
    <?= field_error($errors, 'tel') ?>
    <label for="username">Username</label>
    <input type="text" id="username" name="username" value="<?= htmlspecialchars($old['username'] ?? '', ENT_QUOTES, 'UTF-8') ?>"<?= field_attrs($errors, 'username') ?>>
    <?= field_error($errors, 'username') ?>
    <label for="email">Email address</label>
    <input type="email" id="email" name="email" value="<?= htmlspecialchars($old['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"<?= field_attrs($errors, 'email') ?>>
    <?= field_error($errors, 'email') ?>
    <label for="password">Password (min. 8 characters)</label>
    <div class="field-wrap">
      <input type="password" id="password" name="password" autocomplete="new-password"<?= field_attrs($errors, 'password') ?>>
      <span id="pwd-icon" class="field-icon" aria-hidden="true"></span>
    </div>
    <?= field_error($errors, 'password') ?>
    <div class="pwd-meter" aria-hidden="true"><div id="pwd-bar" class="pwd-bar-fill"></div></div>
    <div id="pwd-label" class="pwd-label" aria-live="polite"></div>
    <div id="pwd-tips" class="pwd-tips"></div>
    <label for="password_confirm">Confirm password</label>
    <div class="field-wrap">
      <input type="password" id="password_confirm" name="password_confirm" autocomplete="new-password"<?= field_attrs($errors, 'password_confirm') ?>>
      <span id="confirm-icon" class="field-icon" aria-hidden="true"></span>
    </div>
    <?= field_error($errors, 'password_confirm') ?>
    <div id="pwd-match" class="pwd-match" aria-live="polite"></div>
    <button type="submit">Create my account</button>
  </form>
  <div class="switch-link">Already have an account? <a href="index.php?action=login">Log in</a></div>
</div>
<script src="assets/js/password-toggle.js"></script>
<script src="assets/js/password-strength.js"></script>
<script src="assets/js/form-errors.js"></script>
<?php
$content = ob_get_clean();
$title = 'Sign up - Parkini TN';
require __DIR__ . '/layout.php';
