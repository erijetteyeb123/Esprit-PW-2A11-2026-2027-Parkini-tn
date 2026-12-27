<?php
/** views/reset_password.php - Expects: $errors, $csrfToken, $token, $tokenValid */
require_once __DIR__ . '/../includes/form_helpers.php';
ob_start();
$errors = $errors ?? [];
?>
<div class="container">
  <h1>Réinitialiser le mot de passe</h1>
  <?php if (!$tokenValid): ?>
    <div class="alert alert-error"><?= htmlspecialchars($errors['general'] ?? 'Ce lien est invalide ou expiré. Demandez-en un nouveau.', ENT_QUOTES, 'UTF-8') ?></div>
    <div class="switch-link"><a href="index.php?action=forgot_password">Demander un nouveau lien</a></div>
  <?php else: ?>
    <p class="tagline">Choisissez un nouveau mot de passe.</p>
    <?php if (!empty($errors['general'])): ?>
      <div class="alert alert-error"><?= htmlspecialchars($errors['general'], ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>
    <form method="POST" action="index.php?action=reset_password" novalidate>
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
      <label for="password">Nouveau mot de passe (8 caractères min.)</label>
      <div class="field-wrap">
        <input type="password" id="password" name="password" autocomplete="new-password"<?= field_attrs($errors, 'password') ?>>
        <span id="pwd-icon" class="field-icon" aria-hidden="true"></span>
      </div>
      <?= field_error($errors, 'password') ?>
      <div class="pwd-meter" aria-hidden="true"><div id="pwd-bar" class="pwd-bar-fill"></div></div>
      <div id="pwd-label" class="pwd-label" aria-live="polite"></div>
      <div id="pwd-tips" class="pwd-tips"></div>
      <label for="password_confirm">Confirmer le nouveau mot de passe</label>
      <div class="field-wrap">
        <input type="password" id="password_confirm" name="password_confirm" autocomplete="new-password"<?= field_attrs($errors, 'password_confirm') ?>>
        <span id="confirm-icon" class="field-icon" aria-hidden="true"></span>
      </div>
      <?= field_error($errors, 'password_confirm') ?>
      <div id="pwd-match" class="pwd-match" aria-live="polite"></div>
      <button type="submit">Réinitialiser</button>
    </form>
    <script src="assets/js/password-toggle.js"></script>
    <script src="assets/js/password-strength.js"></script>
    <script src="assets/js/form-errors.js"></script>
  <?php endif; ?>
</div>
<?php
$content = ob_get_clean();
$title = 'Réinitialisation - Parkini TN';
require __DIR__ . '/layout.php';
