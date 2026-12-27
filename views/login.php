<?php
/** views/login.php - Expects: $errors (par champ), $old, $csrfToken */
require_once __DIR__ . '/../includes/form_helpers.php';
ob_start();
$errors = $errors ?? [];
$old = $old ?? [];
?>
<div class="container">
  <h1>Se connecter</h1>
  <p class="tagline">Trouvez votre place, gagnez du temps.</p>
  <?php if (!empty($errors['general'])): ?>
    <div class="alert alert-error"><?= htmlspecialchars($errors['general'], ENT_QUOTES, 'UTF-8') ?></div>
  <?php endif; ?>
  <?php if (!empty($_GET['registered'])): ?>
    <div class="alert alert-success">Compte créé, vous pouvez vous connecter.</div>
  <?php endif; ?>
  <?php if (!empty($_GET['reset'])): ?>
    <div class="alert alert-success">Mot de passe réinitialisé. Vous pouvez vous connecter.</div>
  <?php endif; ?>
  <form method="POST" action="index.php?action=login" novalidate>
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
    <label for="email">Adresse e-mail</label>
    <input type="email" id="email" name="email" autocomplete="email" value="<?= htmlspecialchars($old['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"<?= field_attrs($errors, 'email') ?>>
    <?= field_error($errors, 'email') ?>
    <label for="password">Mot de passe</label>
    <input type="password" id="password" name="password" autocomplete="current-password"<?= field_attrs($errors, 'password') ?>>
    <?= field_error($errors, 'password') ?>
    <div class="helper-link"><a href="index.php?action=forgot_password">Mot de passe oublié ?</a></div>
    <button type="submit">Se connecter</button>
  </form>
  <div class="switch-link">Pas encore de compte ? <a href="index.php?action=register">S'inscrire</a></div>
</div>
<script src="assets/js/password-toggle.js"></script>
<script src="assets/js/form-errors.js"></script>
<?php
$content = ob_get_clean();
$title = 'Connexion - Parkini TN';
require __DIR__ . '/layout.php';
