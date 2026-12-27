<?php /** includes/sidebar_admin.php - Expects: $activePage */
$activePage = $activePage ?? 'dashboard'; ?>
<aside class="sidebar" id="sidebar">
  <a class="brand" href="index.php?action=admin" style="text-decoration:none"><img src="<?= ASSETS ?>img/logo-mark.svg" alt="" width="34" height="34"><span style="color:#fff">Parkini <span>TN</span></span></a>
  <nav>
    <a href="index.php?action=admin" class="<?= $activePage === 'dashboard' ? 'active' : '' ?>"><svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="9" rx="1.500"/><rect x="14" y="3" width="7" height="5" rx="1.500"/><rect x="14" y="12" width="7" height="9" rx="1.500"/><rect x="3" y="16" width="7" height="5" rx="1.500"/></svg>Dashboard</a>
    <a href="index.php?action=borne_list" class="<?= $activePage === 'bornes' ? 'active' : '' ?>"><svg viewBox="0 0 24 24"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>Bornes</a>
    <a href="index.php?action=sessions" class="<?= $activePage === 'sessions' ? 'active' : '' ?>"><svg viewBox="0 0 24 24"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><circle cx="4" cy="6" r="1"/><circle cx="4" cy="12" r="1"/><circle cx="4" cy="18" r="1"/></svg>Sessions</a>
  </nav>
  <div class="sidebar-footer">
    <div class="me">
      <img src="<?= ASSETS ?>img/profilpicture.jpeg" alt="" width="42" height="42">
      <div><div class="who"><?= e($_SESSION['username'] ?? 'admin') ?></div><div class="role-tag">Administrator</div></div>
    </div>
    <a class="logout" href="index.php?action=logout"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5M21 12H9"/></svg>Log out</a>
  </div>
</aside>
