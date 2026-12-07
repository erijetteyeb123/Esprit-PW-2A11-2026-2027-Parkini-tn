<?php
/** views/users_list.php - Expects: $user, $users, $csrfToken, $flash */
require_once __DIR__ . '/../includes/avatar_helper.php';
ob_start();
$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<?php if (!empty($flash)): ?>
  <div class="alert alert-<?= $e($flash['type']) ?>"><?= $e($flash['message']) ?></div>
<?php endif; ?>
<div class="card">
  <div class="card-head">
    <h2>Users (<?= count($users) ?>)</h2>
    <a class="btn btn-primary" href="index.php?action=user_create">+ Add user</a>
  </div>
  <table>
    <thead><tr><th>ID</th><th>Username</th><th>Email</th><th>Role</th><th>Created at</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($users as $u): /** @var UserModel $u */ ?>
      <tr>
        <td><?= $u->getId() ?></td>
        <td><div class="user-cell"><img src="<?= $e(avatar_url_for_user($u->getId())) ?>" alt="" width="34" height="34"><?= $e($u->getUsername()) ?></div></td>
        <td><?= $e($u->getEmail()) ?></td>
        <td><span class="badge <?= $u->getRole() === 'admin' ? 'badge-admin' : 'badge-user' ?>"><?= $e($u->getRole()) ?></span></td>
        <td><?= $e($u->getCreatedAt()) ?></td>
        <td class="actions">
          <a class="btn btn-light" href="index.php?action=user_show&id=<?= $u->getId() ?>">View</a>
          <a class="btn btn-light" href="index.php?action=user_edit&id=<?= $u->getId() ?>">Edit</a>
          <?php if ($u->getId() !== (int) $_SESSION['user_id']): ?>
          <form method="POST" action="index.php?action=user_delete" class="inline"
                data-confirm="Delete this user?">
            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
            <input type="hidden" name="id" value="<?= $u->getId() ?>">
            <button type="submit" class="btn btn-danger">Delete</button>
          </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php
$content = ob_get_clean();
$title = 'Users';
$activePage = 'users';
require __DIR__ . '/layout_admin.php';
