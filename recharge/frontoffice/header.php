<?php /** includes/header.php - Navbar du frontoffice */ ?>
<nav class="topnav">
  <a class="brand" href="index.php"><img src="<?= ASSETS ?>img/logo-mark.svg" alt="" width="36" height="36"><span class="brand-text">Parkini <span>TN</span></span></a>
  <button type="button" class="nav-toggle" id="nav-toggle" aria-label="Menu" aria-expanded="false" aria-controls="nav-links"><span></span><span></span><span></span></button>
  <div class="links" id="nav-links">
    <a href="index.php?action=bornes">Bornes de recharge</a>
    <a href="index.php?action=simulate">Simulateur</a>
    <a href="index.php?action=history">Mon historique</a>
  </div>
</nav>
