<?php
/** views/maintenance_front_show.php - Expects: $user, $entretien, $audits, $csrfToken, $flash */
require_once __DIR__ . '/../includes/audit_helpers.php';
ob_start();
?>
<div class="container xwide">
  <h1><?= h($entretien->getTitre()) ?></h1>
  <span class="badge <?= statut_badge_class($entretien->getStatut()) ?>"><?= h($entretien->getStatutLabel()) ?></span>
  <table>
    <tr><th>Type</th><td><?= h($entretien->getTypeLabel()) ?></td></tr>
    <tr><th>Zone</th><td><?= h($entretien->getZone()) ?></td></tr>
    <tr><th>Date</th><td><?= h($entretien->getDateEntretien()) ?></td></tr>
    <tr><th>Technician</th><td><?= h($entretien->getTechnicien()) ?></td></tr>
    <?php if ($entretien->getDescription() !== ''): ?><tr><th>Description</th><td><?= nl2br(h($entretien->getDescription())) ?></td></tr><?php endif; ?>
    <tr><th>Average score</th><td><?= $entretien->getMoyenneNotes() !== null ? h($entretien->getMoyenneNotes()) . ' / ' . AuditModel::NOTE_MAX : 'No audit yet' ?></td></tr>
  </table>
  <?php if (!empty($flash)): ?>
    <div class="alert alert-<?= h($flash['type']) ?>" style="margin-top:20px"><?= h($flash['message']) ?></div>
  <?php endif; ?>
  <h2 class="form-section">Audits (<?= count($audits) ?>)</h2>
  <div class="quick-actions"><a href="index.php?action=audit_my_create&id_entretien=<?= $entretien->getId() ?>" class="btn-cta green">+ Add my audit</a></div>
  <?php if (!$audits): ?><p class="tagline">This maintenance has not been audited yet.</p><?php endif; ?>
  <?php foreach ($audits as $a): /** @var AuditModel $a */ ?>
    <div class="audit-item">
      <div class="audit-head">
        <strong><?= h($a->getDateAudit()) ?></strong> &middot; <?= h($a->getAuditeur()) ?>
        <span class="badge <?= conformite_badge_class($a->getConformite()) ?>"><?= h($a->getConformiteLabel()) ?></span>
        <span class="audit-score"><?= $a->getNote() ?> / <?= AuditModel::NOTE_MAX ?></span>
      </div>
      <p><?= nl2br(h($a->getObservations())) ?></p>
      <?php if ($a->getActionsCorrectives() !== ''): ?><p class="muted-inline" style="margin-left:0"><strong>Corrective actions:</strong> <?= nl2br(h($a->getActionsCorrectives())) ?></p><?php endif; ?>
      <?php if ($a->getIdUser() !== null && $a->getIdUser() === $user->getId()): ?>
        <div class="audit-actions">
          <a class="link-button" href="index.php?action=audit_my_edit&id=<?= $a->getId() ?>">Edit</a>
          <form method="POST" action="index.php?action=audit_my_delete" data-confirm="Delete your audit?">
            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
            <input type="hidden" name="id" value="<?= $a->getId() ?>">
            <input type="hidden" name="id_entretien" value="<?= $entretien->getId() ?>">
            <button type="submit" class="btn-secondary link-danger">Delete</button>
          </form>
        </div>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
  <script src="assets/js/audit-front.js" defer></script>
  <div class="quick-actions"><a href="index.php?action=maintenance" class="btn-cta ghost">Back to the list</a></div>
</div>
<?php
$content = ob_get_clean();
$title = h($entretien->getTitre()) . ' - Parkini TN';
require __DIR__ . '/layout.php';
