<?php
/** views/audits_show.php - Expects: $user, $target (AuditModel) */
require_once __DIR__ . '/../includes/audit_helpers.php';
ob_start();
?>
<div class="card" style="max-width:720px">
  <h2>Audit #<?= $target->getId() ?></h2>
  <dl class="details">
    <dt>Maintenance</dt><dd><a class="plain-link" href="index.php?action=entretien_show&id=<?= $target->getIdEntretien() ?>"><?= h($target->getEntretienTitre()) ?></a> <span class="muted">(<?= h($target->getEntretienZone()) ?>, <?= h($target->getEntretienDate()) ?>)</span></dd>
    <dt>Audit date</dt><dd><?= h($target->getDateAudit()) ?></dd>
    <dt>Auditor</dt><dd><?= h($target->getAuditeur()) ?></dd>
    <dt>Score</dt><dd><strong><?= $target->getNote() ?></strong> / <?= AuditModel::NOTE_MAX ?></dd>
    <dt>Result</dt><dd><span class="badge <?= conformite_badge_class($target->getConformite()) ?>"><?= h($target->getConformiteLabel()) ?></span></dd>
    <dt>Observations</dt><dd><?= nl2br(h($target->getObservations())) ?></dd>
    <dt>Corrective actions</dt><dd><?= $target->getActionsCorrectives() !== '' ? nl2br(h($target->getActionsCorrectives())) : '<span class="muted">-</span>' ?></dd>
    <dt>Created at</dt><dd><?= h($target->getCreatedAt()) ?></dd>
  </dl>
  <div class="actions">
    <a class="btn btn-primary" href="index.php?action=audit_edit&id=<?= $target->getId() ?>">Edit</a>
    <a class="btn btn-light" href="index.php?action=audits">Back to list</a>
  </div>
</div>
<?php
$content = ob_get_clean();
$title = 'Audit details';
$activePage = 'audits';
require __DIR__ . '/layout_admin.php';
