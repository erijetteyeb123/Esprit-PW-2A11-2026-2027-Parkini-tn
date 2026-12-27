<?php
/** views/audits_list.php - Expects: $user, $audits, $stats, $csrfToken, $flash, $q, $conformite */
require_once __DIR__ . '/../includes/audit_helpers.php';
ob_start();
?>
<div class="stats-grid">
  <div class="stat-card"><div class="label">Total audits</div><div class="value" data-count="<?= (int) $stats['total'] ?>"><?= (int) $stats['total'] ?></div></div>
  <div class="stat-card"><div class="label">Average score (/<?= AuditModel::NOTE_MAX ?>)</div><div class="value accent"><?= $stats['moyenne'] !== null ? h($stats['moyenne']) : '-' ?></div></div>
  <div class="stat-card"><div class="label">Non-compliant</div><div class="value red" data-count="<?= (int) $stats['non_conformes'] ?>"><?= (int) $stats['non_conformes'] ?></div></div>
</div>
<?php if (!empty($flash)): ?>
  <div class="alert alert-<?= h($flash['type']) ?>"><?= h($flash['message']) ?></div>
<?php endif; ?>
<div class="card">
  <div class="card-head">
    <h2>Maintenance audits (<?= count($audits) ?>)</h2>
    <a class="btn btn-primary" href="index.php?action=audit_create">+ Add audit</a>
  </div>
  <form method="GET" action="index.php" class="filters">
    <input type="hidden" name="action" value="audits">
    <input type="search" name="q" value="<?= h($q) ?>" placeholder="Search maintenance, zone or auditor" aria-label="Search">
    <select name="conformite" aria-label="Result">
      <option value="">All results</option>
      <?php foreach (AuditModel::CONFORMITES as $k => $label): ?>
        <option value="<?= h($k) ?>" <?= $conformite === $k ? 'selected' : '' ?>><?= h($label) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-light">Filter</button>
    <?php if ($q !== '' || $conformite !== ''): ?><a class="btn btn-light" href="index.php?action=audits">Reset</a><?php endif; ?>
  </form>
  <table>
    <thead><tr><th scope="col">ID</th><th scope="col">Maintenance</th><th scope="col">Audit date</th><th scope="col">Auditor</th><th scope="col">Score</th><th scope="col">Result</th><th scope="col">Actions</th></tr></thead>
    <tbody>
    <?php if (!$audits): ?><tr><td colspan="7" class="empty">No audit found.</td></tr><?php endif; ?>
    <?php foreach ($audits as $a): /** @var AuditModel $a */ ?>
      <tr>
        <td><?= $a->getId() ?></td>
        <td><a class="plain-link" href="index.php?action=entretien_show&id=<?= $a->getIdEntretien() ?>"><strong><?= h($a->getEntretienTitre()) ?></strong></a><br><span class="muted"><?= h($a->getEntretienZone()) ?></span></td>
        <td><?= h($a->getDateAudit()) ?></td>
        <td><?= h($a->getAuditeur()) ?></td>
        <td><strong><?= $a->getNote() ?></strong> / <?= AuditModel::NOTE_MAX ?></td>
        <td><span class="badge <?= conformite_badge_class($a->getConformite()) ?>"><?= h($a->getConformiteLabel()) ?></span></td>
        <td class="actions">
          <a class="btn btn-light" href="index.php?action=audit_show&id=<?= $a->getId() ?>">View</a>
          <a class="btn btn-light" href="index.php?action=audit_edit&id=<?= $a->getId() ?>">Edit</a>
          <form method="POST" action="index.php?action=audit_delete" class="inline" data-confirm="Delete this audit?">
            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
            <input type="hidden" name="id" value="<?= $a->getId() ?>">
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
$title = 'Audits';
$activePage = 'audits';
require __DIR__ . '/layout_admin.php';
