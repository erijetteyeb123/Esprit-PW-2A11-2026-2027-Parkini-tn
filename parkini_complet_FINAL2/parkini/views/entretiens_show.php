<?php
/** views/entretiens_show.php - Expects: $user, $target (EntretienModel), $audits (AuditModel[]), $csrfToken */
require_once __DIR__ . '/../includes/audit_helpers.php';
ob_start();
?>
<div class="card" style="max-width:720px">
  <h2>Maintenance #<?= $target->getId() ?> - <?= h($target->getTitre()) ?></h2>
  <dl class="details">
    <dt>Type</dt><dd><?= h($target->getTypeLabel()) ?></dd>
    <dt>Zone</dt><dd><?= h($target->getZone()) ?></dd>
    <dt>Date</dt><dd><?= h($target->getDateEntretien()) ?></dd>
    <dt>Technician</dt><dd><?= h($target->getTechnicien()) ?></dd>
    <dt>Cost</dt><dd><?= h(format_cout($target->getCout())) ?></dd>
    <dt>Status</dt><dd><span class="badge <?= statut_badge_class($target->getStatut()) ?>"><?= h($target->getStatutLabel()) ?></span></dd>
    <dt>Description</dt><dd><?= $target->getDescription() !== '' ? nl2br(h($target->getDescription())) : '<span class="muted">-</span>' ?></dd>
    <dt>Average score</dt><dd><?= $target->getMoyenneNotes() !== null ? h($target->getMoyenneNotes()) . ' / ' . AuditModel::NOTE_MAX : '<span class="muted">No audit yet</span>' ?></dd>
  </dl>
  <div class="actions">
    <a class="btn btn-primary" href="index.php?action=entretien_edit&id=<?= $target->getId() ?>">Edit</a>
    <a class="btn btn-light" href="index.php?action=audit_create&id_entretien=<?= $target->getId() ?>">+ Add an audit</a>
    <a class="btn btn-light" href="index.php?action=entretiens">Back to list</a>
  </div>
</div>
<div class="card" style="margin-top:20px">
  <h2>Audits of this maintenance (<?= count($audits) ?>)</h2>
  <table>
    <thead><tr><th scope="col">ID</th><th scope="col">Date</th><th scope="col">Auditor</th><th scope="col">Score</th><th scope="col">Result</th><th scope="col">Actions</th></tr></thead>
    <tbody>
    <?php if (!$audits): ?><tr><td colspan="6" class="empty">No audit yet.</td></tr><?php endif; ?>
    <?php foreach ($audits as $a): /** @var AuditModel $a */ ?>
      <tr>
        <td><?= $a->getId() ?></td>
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
$title = 'Maintenance details';
$activePage = 'entretiens';
require __DIR__ . '/layout_admin.php';
