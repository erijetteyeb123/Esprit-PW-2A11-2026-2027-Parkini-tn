<?php /** includes/sidebar_admin.php - Expects: $user (UserModel), $activePage */
require_once __DIR__ . '/avatar_helper.php';
$activePage = $activePage ?? 'dashboard'; ?>
<aside class="sidebar" id="sidebar">
  <a class="brand" href="index.php?action=admin" style="text-decoration:none"><img src="assets/img/logo-mark.svg" alt="" width="34" height="34"><span style="color:#fff">Parkini <span>TN</span></span></a>
  <nav>
    <a href="index.php?action=admin" class="<?= $activePage === 'dashboard' ? 'active' : '' ?>"><svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="9" rx="1.500"/><rect x="14" y="3" width="7" height="5" rx="1.500"/><rect x="14" y="12" width="7" height="9" rx="1.500"/><rect x="3" y="16" width="7" height="5" rx="1.500"/></svg>Dashboard</a>
    <a href="index.php?action=users" class="<?= $activePage === 'users' ? 'active' : '' ?>"><svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2"/><circle cx="10" cy="7" r="4"/><path d="M21 21v-2a4 4 0 0 0-3-3.870M16 3.130a4 4 0 0 1 0 7.750"/></svg>Users</a>
    <a href="index.php?action=parkings" class="<?= $activePage === 'parkings' ? 'active' : '' ?>"><svg viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="3"/><path d="M9 17V7h4a3 3 0 0 1 0 6H9"/></svg>Parkings</a>
    <a href="index.php?action=reservations" class="<?= $activePage === 'reservations' ? 'active' : '' ?>"><svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>Bookings</a>
    <a href="index.php?action=mm_admin&amp;c=dashboard" class="<?= $activePage === 'mm_dashboard' ? 'active' : '' ?>"><svg viewBox="0 0 24 24"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/></svg>Mobility</a>
    <a href="index.php?action=mm_admin&amp;c=engin" class="<?= $activePage === 'mm_engin' ? 'active' : '' ?>"><svg viewBox="0 0 24 24"><circle cx="5.500" cy="17.500" r="3.500"/><circle cx="18.500" cy="17.500" r="3.500"/><path d="M15 6h-3l-3.500 11.500M12 6l3.500 11.500"/></svg>Vehicles</a>
    <a href="index.php?action=mm_admin&amp;c=maintenance" class="<?= $activePage === 'mm_maintenance' ? 'active' : '' ?>"><svg viewBox="0 0 24 24"><path d="M14.700 6.300a4 4 0 0 0-5.400 5.400L3 18v3h3l6.300-6.300a4 4 0 0 0 5.400-5.400l-2.600 2.600-2.400-.600-.600-2.400z"/></svg>Maintenance</a>
    <a href="index.php?action=mm_admin&amp;c=suivi" class="<?= $activePage === 'mm_suivi' ? 'active' : '' ?>"><svg viewBox="0 0 24 24"><path d="M12 21s-7-6.200-7-11a7 7 0 0 1 14 0c0 4.800-7 11-7 11z"/><circle cx="12" cy="10" r="2.500"/></svg>GPS tracking</a>
    <a href="index.php?action=mm_admin&amp;c=location" class="<?= $activePage === 'mm_location' ? 'active' : '' ?>"><svg viewBox="0 0 24 24"><rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 11h6M9 15h6"/></svg>Rentals</a>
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
