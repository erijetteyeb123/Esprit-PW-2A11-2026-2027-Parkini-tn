<?php
/** views/maintenance_front.php - Frontoffice (lecture seule)
 *  Expects: $user, $entretiens, $q, $statut */
require_once __DIR__ . '/../includes/audit_helpers.php';
ob_start();
?>
<div class="container xwide">
  <h1>Maintenance &amp; audits</h1>
  <p class="tagline">Follow the maintenance work done on our parkings and the quality audits that checked it.</p>
  <form method="GET" action="index.php" class="filters-front">
    <input type="hidden" name="action" value="maintenance">
    <input type="search" name="q" value="<?= h($q) ?>" placeholder="Search title, zone or technician" aria-label="Search">
    <select name="statut" aria-label="Status">
      <option value="">All statuses</option>
      <?php foreach (EntretienModel::STATUTS as $k => $label): ?>
        <option value="<?= h($k) ?>" <?= $statut === $k ? 'selected' : '' ?>><?= h($label) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn-cta">Filter</button>
  </form>
  <div class="table-scroll">
  <table class="data-table">
    <thead><tr><th scope="col">Maintenance</th><th scope="col">Zone</th><th scope="col">Date</th><th scope="col">Status</th><th scope="col">Audits</th><th scope="col"></th></tr></thead>
    <tbody>
    <?php if (!$entretiens): ?><tr><td colspan="6" class="empty">No maintenance found.</td></tr><?php endif; ?>
    <?php foreach ($entretiens as $e): /** @var EntretienModel $e */ ?>
      <tr>
        <td><strong><?= h($e->getTitre()) ?></strong><br><span class="muted-inline" style="margin-left:0"><?= h($e->getTypeLabel()) ?></span></td>
        <td><?= h($e->getZone()) ?></td>
        <td><?= h($e->getDateEntretien()) ?></td>
        <td><span class="badge <?= statut_badge_class($e->getStatut()) ?>"><?= h($e->getStatutLabel()) ?></span></td>
        <td><?= $e->getNbAudits() ?><?= $e->getMoyenneNotes() !== null ? ' <span class="muted-inline">avg ' . h($e->getMoyenneNotes()) . '/' . AuditModel::NOTE_MAX . '</span>' : '' ?></td>
        <td><a class="link-button" href="index.php?action=maintenance_show&id=<?= $e->getId() ?>">Details</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</div>
<?php
$content = ob_get_clean();
$title = 'Maintenance & audits - Parkini TN';
require __DIR__ . '/layout.php';
