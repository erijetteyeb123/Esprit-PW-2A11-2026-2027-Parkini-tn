<?php
/** backoffice/layout_admin.php - Backoffice. Expects: $title, $content, $activePage */
$activePage = $activePage ?? 'dashboard';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<?php $css = 'admin'; $extraCss = ['recharge']; include __DIR__ . '/../../../includes/head.php'; ?>
</head>
<body>
<a class="skip-link" href="#main">Aller au contenu</a>
<div class="admin-wrapper">
  <?php $activePage = 'rc_' . $activePage; $user = (new AuthController())->findById((int) $_SESSION['user_id']); include __DIR__ . '/../../../includes/sidebar_admin.php'; ?>
  <div class="sidebar-overlay" id="sidebar-overlay"></div>
  <div class="main">
    <header class="topbar">
      <div class="topbar-left">
        <button type="button" class="menu-btn" id="menu-btn" aria-label="Menu" aria-expanded="false" aria-controls="sidebar"><span></span><span></span><span></span></button>
        <h1><?= htmlspecialchars($title ?? 'Administration', ENT_QUOTES, 'UTF-8') ?></h1>
      </div>
      <span class="env-tag">BACKOFFICE</span>
    </header>
    <main class="content" id="main">
<?= $content ?>
    </main>
  </div>
</div>

<!-- ============ Fenêtre de confirmation (suppression, clôture...) : remplie par admin-ui.js ============ -->
<div class="modal modal-confirm" id="confirm-modal" role="alertdialog" aria-modal="true" aria-labelledby="confirm-title" aria-describedby="confirm-text" aria-hidden="true">
  <div class="modal-box">
    <div class="confirm-icon"><svg aria-hidden="true" focusable="false" viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg></div>
    <h2 id="confirm-title">Confirmation</h2>
    <p id="confirm-text">Voulez-vous vraiment continuer ?</p>
    <div class="actions">
      <button type="button" class="btn btn-light" id="confirm-cancel">Annuler</button>
      <button type="button" class="btn btn-danger-solid" id="confirm-ok">Supprimer</button>
    </div>
  </div>
</div>
<script src="assets/js/rc/admin-ui.js"></script>
</body>
</html>
