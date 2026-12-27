<?php /** includes/header.php - Navbar du frontoffice */
require_once __DIR__ . '/avatar_helper.php'; ?>
<nav class="topnav">
  <a class="brand" href="index.php"><img src="assets/img/logo-mark.svg" alt="" width="36" height="36"><span class="brand-text">Parkini <span>TN</span></span></a>
  <button type="button" class="nav-toggle" id="nav-toggle" aria-label="Menu" aria-expanded="false" aria-controls="nav-links"><span></span><span></span><span></span></button>
  <div class="links" id="nav-links">
    <?php if (!empty($_SESSION['user_id'])): ?>
      <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
        <a href="index.php?action=admin">Admin panel</a>
      <?php else: ?>
        <a href="index.php?action=dashboard">My space</a>
      <?php endif; ?>
      <a href="index.php?action=parkings_front">Parkings</a>
      <a href="index.php?action=my_reservations">My bookings</a>
      <a href="index.php?action=mm">Bikes &amp; scooters</a>
      <a href="index.php?action=mm&amp;c=location">My rentals</a>
      <a href="index.php?action=profile" class="nav-avatar"><img src="<?= htmlspecialchars(avatar_url_for_user((int) $_SESSION['user_id']), ENT_QUOTES, 'UTF-8') ?>" alt="" width="28" height="28">My profile</a>
      <a href="index.php?action=logout" class="btn-primary">Log out</a>
    <?php else: ?>
      <a href="index.php?action=login">Log in</a>
      <a href="index.php?action=register" class="btn-primary">Sign up</a>
    <?php endif; ?>
  </div>
</nav>
