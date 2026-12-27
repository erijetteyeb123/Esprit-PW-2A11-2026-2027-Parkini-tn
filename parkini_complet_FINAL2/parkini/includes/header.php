<?php /** includes/header.php - Navbar du frontoffice */
require_once __DIR__ . '/avatar_helper.php'; ?>
<nav class="topnav" aria-label="Navigation principale">
  <a class="brand" href="index.php"><img src="assets/img/logo-mark.svg" alt="" width="36" height="36"><span class="brand-text">Parkini <span>TN</span></span></a>
  <button type="button" class="nav-toggle" id="nav-toggle" aria-label="Menu" aria-expanded="false" aria-controls="nav-links"><span></span><span></span><span></span></button>
  <div class="links" id="nav-links">
    <?php if (!empty($_SESSION['user_id'])): ?>
      <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
        <a href="index.php?action=admin">Administration</a>
      <?php else: ?>
        <a href="index.php?action=dashboard">Mon espace</a>
      <?php endif; ?>
      <a href="index.php?action=parkings_front">Parkings</a>
      <a href="index.php?action=my_reservations">Mes réservations</a>
      <a href="index.php?action=fc">Forum</a>
      <details class="nav-group">
        <summary>Mobilité</summary>
        <div class="nav-menu">
          <a href="index.php?action=mm">Vélos et trottinettes</a>
          <a href="index.php?action=mm&amp;c=location">Mes locations</a>
        </div>
      </details>
      <details class="nav-group">
        <summary>Services</summary>
        <div class="nav-menu">
          <a href="index.php?action=rc">Recharge</a>
          <a href="index.php?action=maintenance">Maintenance</a>
          <a href="index.php?action=subscriptions">Abonnements</a>
          <a href="index.php?action=my_subscriptions">Mes abonnements</a>
        </div>
      </details>
      <a href="index.php?action=profile" class="nav-avatar"><img src="<?= htmlspecialchars(avatar_url_for_user((int) $_SESSION['user_id']), ENT_QUOTES, 'UTF-8') ?>" alt="" width="28" height="28">Mon profil</a>
      <a href="index.php?action=logout" class="btn-primary">Déconnexion</a>
    <?php else: ?>
      <a href="index.php?action=login">Connexion</a>
      <a href="index.php?action=register" class="btn-primary">Inscription</a>
    <?php endif; ?>
  </div>
</nav>
