<?php
/** frontoffice/recharge_history.php - Expects: $plateInput, $errors, $sessions (SessionModel[]) */
require_once __DIR__ . '/../../../includes/form_helpers.php';
ob_start();
$errors = $errors ?? [];
$totalKwh = array_sum(array_map(fn(SessionModel $s) => (float) $s->getEnergieKwh(), $sessions));
$totalDt  = array_sum(array_map(fn(SessionModel $s) => (float) $s->getMontantTotal(), $sessions));
?>
<div class="container xwide">
  <h1>Mon historique de recharge</h1>
  <p class="tagline">Entrez l'immatriculation de votre véhicule pour retrouver vos sessions.</p>

  <form method="GET" action="index.php" class="rc-search" novalidate>
    <input type="hidden" name="action" value="rc"><input type="hidden" name="p" value="history">
    <div class="rc-field">
      <label for="immatriculation">Immatriculation</label>
      <input type="text" id="immatriculation" name="immatriculation" maxlength="20" placeholder="215 TU 4521" value="<?= e($plateInput) ?>"<?= field_attrs($errors, 'immatriculation') ?>>
      <?= field_error($errors, 'immatriculation') ?>
    </div>
    <button type="submit">Afficher</button>
  </form>

<?php if ($plateInput !== '' && empty($errors)): ?>
  <?php if (!$sessions): ?>
    <div class="alert alert-error form-section">Aucune recharge trouvée pour « <?= e($plateInput) ?> ».</div>
  <?php else: ?>
    <div class="rc-summary">
      <span class="rc-chip"><?= count($sessions) ?> session<?= count($sessions) > 1 ? 's' : '' ?></span>
      <span class="rc-chip"><?= number_format($totalKwh, 2, ',', ' ') ?> kWh</span>
      <span class="rc-chip"><?= money($totalDt) ?> au total</span>
    </div>
    <div class="rc-scroll">
    <table class="rc-table">
      <thead><tr><th scope="col">Date</th><th scope="col">Parking / borne</th><th scope="col">Énergie</th><th scope="col">Montant</th><th scope="col">Statut</th><th scope="col"></th></tr></thead>
      <tbody>
      <?php foreach ($sessions as $s): /** @var SessionModel $s */ ?>
        <tr>
          <td><?= date_fr($s->getDateDebut()) ?></td>
          <td><?= e($s->getNomParking()) ?> · <?= e($s->getNumeroBorne()) ?></td>
          <td><?= $s->getEnergieKwh() !== null ? e($s->getEnergieKwh()) . ' kWh' : '—' ?></td>
          <td><?= $s->getMontantTotal() !== null ? money($s->getMontantTotal()) : '—' ?></td>
          <td><span class="badge <?= badge_class($s->getStatut()) ?>"><?= e(statut_label($s->getStatut())) ?></span></td>
          <td><a class="link-button" href="index.php?action=rc&p=end&id_session=<?= $s->getId() ?>"><?= $s->getStatut() === 'en_cours' ? 'Terminer' : 'Facture' ?></a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    </div>
  <?php endif; ?>
<?php endif; ?>
</div>
<script src="assets/js/form-errors.js"></script>
<?php
$content = ob_get_clean();
$title = 'Mon historique - Parkini TN';
require __DIR__ . '/layout.php';
