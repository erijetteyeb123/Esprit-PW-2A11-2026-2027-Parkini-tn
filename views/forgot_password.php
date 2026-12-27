<?php
/** views/forgot_password.php - Expects: $errors, $old, $csrfToken, $sent, $debugLink */
require_once __DIR__ . '/../includes/form_helpers.php';
ob_start();
$errors = $errors ?? [];
$old = $old ?? [];
$sent = $sent ?? false;
?>
<div class="container">
  <h1>Mot de passe oublié ?</h1>
  <p class="tagline">Saisissez votre e-mail pour recevoir un lien de réinitialisation.</p>
  <?php if (!empty($errors['general'])): ?>
    <div class="alert alert-error"><?= htmlspecialchars($errors['general'], ENT_QUOTES, 'UTF-8') ?></div>
  <?php endif; ?>
  <?php if ($sent): ?>
    <div class="alert alert-success">Si un compte existe, un lien a été envoyé. Il est valable <?= (int) (RESET_TOKEN_TTL / 60) ?> minutes.</div>
    <?php if (!empty($debugLink)): ?>
      <div class="debug-box">
        <strong>Mode développement</strong> (<code>MAIL_DEBUG</code> activé) : aucun e-mail n'est envoyé en local. Utilisez ce lien :<br>
        <a href="<?= htmlspecialchars($debugLink, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($debugLink, ENT_QUOTES, 'UTF-8') ?></a>
      </div>
    <?php endif; ?>
  <?php endif; ?>
  <form method="POST" action="index.php?action=forgot_password" novalidate>
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
    <label for="email">Adresse e-mail</label>
    <input type="email" id="email" name="email" autocomplete="email" value="<?= htmlspecialchars($old['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"<?= field_attrs($errors, 'email') ?>>
    <?= field_error($errors, 'email') ?>
    <button type="submit">Envoyer le lien</button>
  </form>
  <div class="switch-link"><a href="index.php?action=login">Retour à la connexion</a></div>
</div>
<script src="assets/js/form-errors.js"></script>
<?php
$content = ob_get_clean();
$title = 'Mot de passe oublié - Parkini TN';
require __DIR__ . '/layout.php';
