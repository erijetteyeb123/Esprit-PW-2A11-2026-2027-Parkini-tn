<?php
/** views/profile.php - Expects: $user, $errors (profil), $pwdErrors (mot de passe), $old, $csrfToken */
require_once __DIR__ . '/../includes/form_helpers.php';
require_once __DIR__ . '/../includes/avatar_helper.php';
ob_start();
$errors    = $errors ?? [];
$pwdErrors = $pwdErrors ?? [];
$avatarErrors = $avatarErrors ?? [];
$old       = $old ?? [];
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<div class="container wide">
  <h1>My profile</h1>
  <p><span class="badge <?= $user->getRole() === 'admin' ? 'badge-admin' : 'badge-user' ?>">Role: <?= $h(ucfirst($user->getRole())) ?></span>
     <span class="muted-inline">Member since <?= $h($user->getCreatedAt()) ?></span></p>

  <?php if (!empty($_GET['updated'])): ?>
    <div class="alert alert-success">Your profile has been updated.</div>
  <?php endif; ?>
  <?php if (!empty($_GET['pwd_changed'])): ?>
    <div class="alert alert-success">Your password has been changed.</div>
  <?php endif; ?>
  <?php if (!empty($_GET['avatar_updated'])): ?>
    <div class="alert alert-success"><?= $_GET['avatar_updated'] === '2' ? 'Your photo has been removed.' : 'Your profile photo has been updated.' ?></div>
  <?php endif; ?>
  <?php if (!empty($errors['general'])): ?>
    <div class="alert alert-error"><?= $h($errors['general']) ?></div>
  <?php endif; ?>
  <?php if (!empty($avatarErrors['general'])): ?>
    <div class="alert alert-error"><?= $h($avatarErrors['general']) ?></div>
  <?php endif; ?>

  <div class="avatar-box">
    <img id="avatar-preview" class="avatar-img" src="<?= $h(avatar_url_for_user($user->getId())) ?>" alt="Profile photo" width="120" height="120">
    <div class="avatar-actions">
      <form method="POST" action="index.php?action=upload_avatar" enctype="multipart/form-data" novalidate>
        <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
        <label for="avatar">Profile photo</label>
        <input type="file" id="avatar" name="avatar" accept="image/*"<?= field_attrs($avatarErrors, 'avatar') ?>>
        <?= field_error($avatarErrors, 'avatar') ?>
        <div class="avatar-hint">JPG, PNG, WebP or GIF, <?= $h(avatar_max_mb()) ?> MB max.</div>
        <button type="submit">Upload photo</button>
      </form>
      <?php if (has_custom_avatar($user->getId())): ?>
        <form method="POST" action="index.php?action=remove_avatar" class="avatar-remove">
          <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
          <button type="submit" class="btn-secondary">Remove photo</button>
        </form>
      <?php endif; ?>
    </div>
  </div>

  <h2>Personal information</h2>
  <form method="POST" action="index.php?action=profile" novalidate>
    <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
    <label for="nom">Nom</label>
    <input type="text" id="nom" name="nom" maxlength="50" value="<?= $h($old['nom'] ?? $user->getNom()) ?>"<?= field_attrs($errors, 'nom') ?>>
    <?= field_error($errors, 'nom') ?>
    <label for="prenom">Prénom</label>
    <input type="text" id="prenom" name="prenom" maxlength="50" value="<?= $h($old['prenom'] ?? $user->getPrenom()) ?>"<?= field_attrs($errors, 'prenom') ?>>
    <?= field_error($errors, 'prenom') ?>
    <label for="tel">Téléphone</label>
    <input type="tel" id="tel" name="tel" inputmode="tel" maxlength="20" placeholder="22 123 456" value="<?= $h($old['tel'] ?? $user->getTel()) ?>"<?= field_attrs($errors, 'tel') ?>>
    <?= field_error($errors, 'tel') ?>
    <label for="username">Username</label>
    <input type="text" id="username" name="username" value="<?= $h($old['username'] ?? $user->getUsername()) ?>"<?= field_attrs($errors, 'username') ?>>
    <?= field_error($errors, 'username') ?>
    <label for="email">Email address</label>
    <input type="email" id="email" name="email" value="<?= $h($old['email'] ?? $user->getEmail()) ?>"<?= field_attrs($errors, 'email') ?>>
    <?= field_error($errors, 'email') ?>
    <button type="submit">Save changes</button>
  </form>

  <div class="form-section">
    <h2>Change password</h2>
    <?php if (!empty($pwdErrors['general'])): ?>
      <div class="alert alert-error"><?= $h($pwdErrors['general']) ?></div>
    <?php endif; ?>
    <form method="POST" action="index.php?action=change_password" novalidate>
      <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
      <label for="current_password">Current password</label>
      <input type="password" id="current_password" name="current_password" autocomplete="current-password"<?= field_attrs($pwdErrors, 'current_password') ?>>
      <?= field_error($pwdErrors, 'current_password') ?>
      <label for="new_password">New password (min. 8 characters)</label>
      <div class="field-wrap">
        <input type="password" id="new_password" name="new_password" autocomplete="new-password"<?= field_attrs($pwdErrors, 'new_password') ?>>
        <span id="pwd-icon" class="field-icon" aria-hidden="true"></span>
      </div>
      <?= field_error($pwdErrors, 'new_password') ?>
      <div class="pwd-meter" aria-hidden="true"><div id="pwd-bar" class="pwd-bar-fill"></div></div>
      <div id="pwd-label" class="pwd-label" aria-live="polite"></div>
      <div id="pwd-tips" class="pwd-tips"></div>
      <label for="new_password_confirm">Confirm new password</label>
      <div class="field-wrap">
        <input type="password" id="new_password_confirm" name="new_password_confirm" autocomplete="new-password"<?= field_attrs($pwdErrors, 'new_password_confirm') ?>>
        <span id="confirm-icon" class="field-icon" aria-hidden="true"></span>
      </div>
      <?= field_error($pwdErrors, 'new_password_confirm') ?>
      <div id="pwd-match" class="pwd-match" aria-live="polite"></div>
      <button type="submit">Change password</button>
    </form>
  </div>
</div>
<script src="assets/js/password-toggle.js"></script>
<script src="assets/js/password-strength.js"></script>
<script src="assets/js/avatar-preview.js"></script>
<script src="assets/js/form-errors.js"></script>
<?php
$content = ob_get_clean();
$title = 'My profile - Parkini TN';
require __DIR__ . '/layout.php';
