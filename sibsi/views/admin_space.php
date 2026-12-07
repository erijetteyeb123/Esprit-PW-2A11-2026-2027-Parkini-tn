<?php
/** views/admin_space.php - Expects: $user, $allUsers, $totalUsers, $totalAdmins, $totalRegular */
require_once __DIR__ . '/../includes/avatar_helper.php';
ob_start();
?>
<div class="stats-grid">
  <div class="stat-card"><div class="label">Total accounts</div><div class="value" data-count="<?= (int) $totalUsers ?>"><?= (int) $totalUsers ?></div></div>
  <div class="stat-card"><div class="label">Regular users</div><div class="value accent" data-count="<?= (int) $totalRegular ?>"><?= (int) $totalRegular ?></div></div>
  <div class="stat-card"><div class="label">Administrators</div><div class="value red" data-count="<?= (int) $totalAdmins ?>"><?= (int) $totalAdmins ?></div></div>
</div>
<div class="card">
  <h2>All users</h2>
  <table>
    <thead><tr><th>ID</th><th>Username</th><th>Email</th><th>Role</th><th>Created at</th></tr></thead>
    <tbody>
    <?php foreach ($allUsers as $u): /** @var UserModel $u */ ?>
      <tr>
        <td><?= $u->getId() ?></td>
        <td><div class="user-cell"><img src="<?= htmlspecialchars(avatar_url_for_user($u->getId()), ENT_QUOTES, 'UTF-8') ?>" alt="" width="34" height="34"><?= htmlspecialchars($u->getUsername(), ENT_QUOTES, 'UTF-8') ?></div></td>
        <td><?= htmlspecialchars($u->getEmail(), ENT_QUOTES, 'UTF-8') ?></td>
        <td><span class="badge <?= $u->getRole() === 'admin' ? 'badge-admin' : 'badge-user' ?>"><?= htmlspecialchars($u->getRole(), ENT_QUOTES, 'UTF-8') ?></span></td>
        <td><?= htmlspecialchars($u->getCreatedAt(), ENT_QUOTES, 'UTF-8') ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php
$content = ob_get_clean();
$title = 'Dashboard';
$activePage = 'dashboard';
require __DIR__ . '/layout_admin.php';
