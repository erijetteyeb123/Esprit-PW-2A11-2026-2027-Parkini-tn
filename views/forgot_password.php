<?php
/** views/forgot_password.php - Expects: $errors, $old, $csrfToken, $sent, $debugLink */
require_once __DIR__ . '/../includes/form_helpers.php';
ob_start();
$errors = $errors ?? [];
$old = $old ?? [];
$sent = $sent ?? false;
?>
<div class="container">
  <h1>Forgot your password?</h1>
  <p class="tagline">Enter your email and we will send you a link to reset it.</p>
  <?php if (!empty($errors['general'])): ?>
    <div class="alert alert-error"><?= htmlspecialchars($errors['general'], ENT_QUOTES, 'UTF-8') ?></div>
  <?php endif; ?>
  <?php if ($sent): ?>
    <div class="alert alert-success">If an account exists for this email, a reset link has been sent. The link is valid for <?= (int) (RESET_TOKEN_TTL / 60) ?> minutes.</div>
    <?php if (!empty($debugLink)): ?>
      <div class="debug-box">
        <strong>Dev mode</strong> (<code>MAIL_DEBUG</code> is on): no email is sent locally. Use this link:<br>
        <a href="<?= htmlspecialchars($debugLink, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($debugLink, ENT_QUOTES, 'UTF-8') ?></a>
      </div>
    <?php endif; ?>
  <?php endif; ?>
  <form method="POST" action="index.php?action=forgot_password" novalidate>
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
    <label for="email">Email address</label>
    <input type="email" id="email" name="email" autocomplete="email" value="<?= htmlspecialchars($old['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"<?= field_attrs($errors, 'email') ?>>
    <?= field_error($errors, 'email') ?>
    <button type="submit">Send reset link</button>
  </form>
  <div class="switch-link"><a href="index.php?action=login">Back to log in</a></div>
</div>
<script src="assets/js/form-errors.js"></script>
<?php
$content = ob_get_clean();
$title = 'Forgot password - Parkini TN';
require __DIR__ . '/layout.php';
