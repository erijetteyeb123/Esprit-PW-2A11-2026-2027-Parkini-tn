<?php
/** backoffice/layout_admin.php - Backoffice. Expects: $title, $content, $activePage */
$activePage = $activePage ?? 'dashboard';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<?php $css = 'admin'; include __DIR__ . '/../includes/head.php'; ?>
<style>
  /* Fenêtres Modifier / Supprimer : pas de barres de défilement (curseur) */
  .modal-box{overflow:visible!important;max-height:none!important;margin:auto!important}
  .modal-box::before{inset:0!important}
  .modal{overflow-y:auto!important;overflow-x:hidden!important;scrollbar-width:none!important}
  .modal::-webkit-scrollbar,.modal-box::-webkit-scrollbar{display:none!important;width:0!important;height:0!important}
</style>
</head>
<body>
<div class="bg-video" aria-hidden="true">
  <video id="bgvideo" autoplay muted loop playsinline preload="metadata" poster="<?= ASSETS ?>img/parking-poster.jpg">
    <source src="<?= ASSETS ?>video/parking.mp4" type="video/mp4">
    <source src="<?= ASSETS ?>video/parking.webm" type="video/webm">
  </video>
  <div class="bg-overlay"></div>
</div>
<div class="admin-wrapper">
  <?php include __DIR__ . '/sidebar_admin.php'; ?>
  <div class="sidebar-overlay" id="sidebar-overlay"></div>
  <div class="main">
    <div class="topbar">
      <div class="topbar-left">
        <button type="button" class="menu-btn" id="menu-btn" aria-label="Menu" aria-expanded="false" aria-controls="sidebar"><span></span><span></span><span></span></button>
        <h1><?= htmlspecialchars($title ?? 'Admin Panel', ENT_QUOTES, 'UTF-8') ?></h1>
      </div>
      <span class="env-tag">BACKOFFICE</span>
    </div>
    <div class="content">
<?= $content ?>
    </div>
  </div>
</div>

<!-- ============ Fenêtre de confirmation (suppression, clôture...) : remplie par admin-ui.js ============ -->
<div class="modal modal-confirm" id="confirm-modal" role="alertdialog" aria-modal="true" aria-labelledby="confirm-title" aria-describedby="confirm-text" aria-hidden="true">
  <div class="modal-box">
    <div class="confirm-icon"><svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg></div>
    <h2 id="confirm-title">Confirmation</h2>
    <p id="confirm-text">Voulez-vous vraiment continuer ?</p>
    <div class="actions">
      <button type="button" class="btn btn-light" id="confirm-cancel">Annuler</button>
      <button type="button" class="btn btn-danger-solid" id="confirm-ok">Supprimer</button>
    </div>
  </div>
</div>
<script src="<?= ASSETS ?>js/admin-ui.js?v=<?= @filemtime(__DIR__ . '/../assets/js/admin-ui.js') ?: 1 ?>"></script>
</body>
</html>
