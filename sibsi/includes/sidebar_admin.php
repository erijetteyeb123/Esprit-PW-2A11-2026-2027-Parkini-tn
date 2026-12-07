<?php /** includes/sidebar_admin.php - Expects: $user (UserModel), $activePage */
require_once __DIR__ . '/avatar_helper.php';
$activePage = $activePage ?? 'dashboard'; ?>
<aside class="sidebar" id="sidebar">
  <a class="brand" href="index.php?action=admin" style="text-decoration:none"><img src="assets/img/logo-mark.svg" alt="" width="34" height="34"><span style="color:#fff">Parkini <span>TN</span></span></a>
  <nav>
    <a href="index.php?action=admin" class="<?= $activePage === 'dashboard' ? 'active' : '' ?>"><svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="9" rx="1.500"/><rect x="14" y="3" width="7" height="5" rx="1.500"/><rect x="14" y="12" width="7" height="9" rx="1.500"/><rect x="3" y="16" width="7" height="5" rx="1.500"/></svg>Dashboard</a>
    <a href="index.php?action=users" class="<?= $activePage === 'users' ? 'active' : '' ?>"><svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2"/><circle cx="10" cy="7" r="4"/><path d="M21 21v-2a4 4 0 0 0-3-3.870M16 3.130a4 4 0 0 1 0 7.750"/></svg>Users</a>
    <a href="index.php?action=entretiens" class="<?= $activePage === 'entretiens' ? 'active' : '' ?>"><svg viewBox="0 0 24 24"><path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.6 2.6-2.4-.6-.6-2.4z"/></svg>Maintenance</a>
    <a href="index.php?action=audits" class="<?= $activePage === 'audits' ? 'active' : '' ?>"><svg viewBox="0 0 24 24"><path d="M9 11l3 3 8-8"/><path d="M20 12v7a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h9"/></svg>Audits</a>
    <a href="index.php?action=dashboard"><svg viewBox="0 0 24 24"><path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/></svg>Back to frontoffice</a>
  </nav>
  <div class="sidebar-footer">
    <div class="me">
      <img src="<?= htmlspecialchars(avatar_url_for_user($user->getId()), ENT_QUOTES, 'UTF-8') ?>" alt="" width="42" height="42">
      <div><div class="who"><?= htmlspecialchars($user->getUsername(), ENT_QUOTES, 'UTF-8') ?></div><div class="role-tag">Administrator</div></div>
    </div>
    <a class="logout" href="index.php?action=logout"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5M21 12H9"/></svg>Log out</a>
  </div>
</aside>
