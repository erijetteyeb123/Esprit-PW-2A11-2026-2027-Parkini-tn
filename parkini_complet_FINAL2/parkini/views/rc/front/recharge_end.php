<?php
/** frontoffice/recharge_end.php - Expects: $session (SessionModel), $errors, $old, $csrfToken, $flash */
require_once __DIR__ . '/../../../includes/form_helpers.php';
ob_start();
$errors = $errors ?? [];
$old = $old ?? [];
?>
<div class="container">
  <?php if (!empty($flash)): ?>
    <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
  <?php endif; ?>
  <a class="link-button rc-back" href="index.php?action=rc&p=bornes">Retour aux bornes</a>

<?php if ($session->getStatut() === 'en_cours'): ?>
  <h1>Recharge en cours</h1>
  <p class="tagline">Terminez la session une fois votre véhicule débranché.</p>
  <?php if (!empty($errors['general'])): ?>
    <div class="alert alert-error"><?= e($errors['general']) ?></div>
  <?php endif; ?>
  <table>
    <tr><th scope="row">Conducteur</th><td><?= e($session->getNomClient()) ?> · <?= e($session->getImmatriculation()) ?></td></tr>
    <tr><th scope="row">Borne</th><td><?= e($session->getNomParking()) ?> · <?= e($session->getNumeroBorne()) ?> · <?= e($session->getTypePrise()) ?></td></tr>
    <tr><th scope="row">Début</th><td><?= date_fr($session->getDateDebut()) ?></td></tr>
    <tr><th scope="row">Tarif</th><td><?= money($session->getTarifKwh()) ?> par kWh</td></tr>
  </table>
  <form method="POST" action="index.php?action=rc&p=end&id_session=<?= $session->getId() ?>" class="form-section" novalidate>
    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
    <input type="hidden" name="id_session" value="<?= $session->getId() ?>">
    <label for="energie_kwh">Énergie consommée (kWh)</label>
    <input type="text" id="energie_kwh" name="energie_kwh" inputmode="decimal" placeholder="Relevé sur la borne, ex : 24,5" value="<?= e($old['energie_kwh'] ?? '') ?>"<?= field_attrs($errors, 'energie_kwh') ?>>
    <?= field_error($errors, 'energie_kwh') ?>
    <button type="submit">Terminer la session</button>
  </form>

<?php else: ?>
  <?php
    $brut   = $session->getMontantBrut() ?? $session->getMontantTotal();
    $remise = $brut - (float) $session->getMontantTotal();
    $kwh    = (float) $session->getEnergieKwh();
  ?>
  <h1>Facture de recharge</h1>
  <p class="tagline"><?= e($session->getNomClient()) ?> · <?= e($session->getImmatriculation()) ?></p>
  <table>
    <tr><th scope="row">Borne</th><td><?= e($session->getNomParking()) ?> · <?= e($session->getNumeroBorne()) ?> · <?= e($session->getTypePrise()) ?></td></tr>
    <tr><th scope="row">Début</th><td><?= date_fr($session->getDateDebut()) ?></td></tr>
    <tr><th scope="row">Fin</th><td><?= date_fr($session->getDateFin()) ?></td></tr>
    <tr><th scope="row">Énergie</th><td><?= e($session->getEnergieKwh()) ?> kWh</td></tr>
    <tr><th scope="row">Tarif de base</th><td><?= money($session->getTarifKwh()) ?> par kWh</td></tr>
    <?php if ($kwh > 0): ?>
    <tr><th scope="row">Tarif moyen appliqué</th><td><?= money($brut / $kwh) ?> par kWh <span class="avatar-hint">(heures creuses / pointe incluses)</span></td></tr>
    <?php endif; ?>
    <?php if ($session->getRemisePct() > 0): ?>
    <tr><th scope="row">Montant brut</th><td><?= money($brut) ?></td></tr>
    <tr><th scope="row">Remise fidélité (<?= e(rtrim(rtrim(number_format($session->getRemisePct(), 2, '.', ''), '0'), '.')) ?> %)</th><td>− <?= money($remise) ?></td></tr>
    <?php endif; ?>
    <tr class="total"><th>Montant à payer</th><td><?= money($session->getMontantTotal()) ?></td></tr>
  </table>
  <div class="quick-actions"><a class="btn-cta ghost" href="index.php?action=rc&p=history&immatriculation=<?= urlencode($session->getImmatriculation()) ?>">Voir mon historique</a></div>
<?php endif; ?>
</div>
<script src="assets/js/form-errors.js"></script>
<?php
$content = ob_get_clean();
$title = 'Recharge - Parkini TN';
require __DIR__ . '/layout.php';
