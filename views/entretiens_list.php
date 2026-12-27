<?php
/** views/entretiens_list.php - Expects: $user, $entretiens, $csrfToken, $flash, $q, $statut */
require_once __DIR__ . '/../includes/audit_helpers.php';
ob_start();
?>
<?php if (!empty($flash)): ?>
  <div class="alert alert-<?= h($flash['type']) ?>"><?= h($flash['message']) ?></div>
<?php endif; ?>
<div class="card">
  <div class="card-head">
    <h2>Maintenance operations (<?= count($entretiens) ?>)</h2>
    <a class="btn btn-primary" href="index.php?action=entretien_create">+ Add maintenance</a>
  </div>
  <form method="GET" action="index.php" class="filters">
    <input type="hidden" name="action" value="entretiens">
    <input type="search" name="q" value="<?= h($q) ?>" placeholder="Search title, zone or technician" aria-label="Search">
    <select name="statut" aria-label="Status">
      <option value="">All statuses</option>
      <?php foreach (EntretienModel::STATUTS as $k => $label): ?>
        <option value="<?= h($k) ?>" <?= $statut === $k ? 'selected' : '' ?>><?= h($label) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-light">Filter</button>
    <?php if ($q !== '' || $statut !== ''): ?><a class="btn btn-light" href="index.php?action=entretiens">Reset</a><?php endif; ?>
  </form>
  <table>
    <thead><tr><th scope="col">ID</th><th scope="col">Title</th><th scope="col">Type</th><th scope="col">Zone</th><th scope="col">Date</th><th scope="col">Technician</th><th scope="col">Status</th><th scope="col">Audits</th><th scope="col">Actions</th></tr></thead>
    <tbody>
    <?php if (!$entretiens): ?>
      <tr><td colspan="9" class="empty">No maintenance found.</td></tr>
    <?php endif; ?>
    <?php foreach ($entretiens as $e): /** @var EntretienModel $e */ ?>
      <tr>
        <td><?= $e->getId() ?></td>
        <td><strong><?= h($e->getTitre()) ?></strong></td>
        <td><?= h($e->getTypeLabel()) ?></td>
        <td><?= h($e->getZone()) ?></td>
        <td><?= h($e->getDateEntretien()) ?></td>
        <td><?= h($e->getTechnicien()) ?></td>
        <td><span class="badge <?= statut_badge_class($e->getStatut()) ?>"><?= h($e->getStatutLabel()) ?></span></td>
        <td><?= $e->getNbAudits() ?><?= $e->getMoyenneNotes() !== null ? ' <span class="muted">(avg ' . h($e->getMoyenneNotes()) . '/' . AuditModel::NOTE_MAX . ')</span>' : '' ?></td>
        <td class="actions">
          <a class="btn btn-light" href="index.php?action=entretien_show&id=<?= $e->getId() ?>">View</a>
          <a class="btn btn-light" href="index.php?action=entretien_edit&id=<?= $e->getId() ?>">Edit</a>
          <form method="POST" action="index.php?action=entretien_delete" class="inline"
                data-confirm="Delete this maintenance and all its audits?">
            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
            <input type="hidden" name="id" value="<?= $e->getId() ?>">
            <button type="submit" class="btn btn-danger">Delete</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php
$content = ob_get_clean();
$title = 'Maintenance';
$activePage = 'entretiens';
require __DIR__ . '/layout_admin.php';
