<?php
/** frontoffice/recharge_simulate.php - Expects: $old (GET), $errors, $results (array de résultats triés par coût) */
require_once __DIR__ . '/../../../includes/form_helpers.php';
ob_start();
$errors  = $errors ?? [];
$results = $results ?? [];
$type    = $old['type_prise'] ?? '';
$moinsChere = $results ? $results[0]['borne']->getId() : 0;
$plusRapide = 0;
if ($results) {
    $min = min(array_column($results, 'minutes'));
    foreach ($results as $r) { if ($r['minutes'] === $min) { $plusRapide = $r['borne']->getId(); break; } }
}
?>
<div class="container xwide">
  <h1>Simulateur de recharge</h1>
  <p class="tagline">Estimez le coût et la durée de votre recharge, et trouvez la borne la plus adaptée.</p>

  <form method="GET" action="index.php" novalidate>
    <input type="hidden" name="action" value="rc"><input type="hidden" name="p" value="simulate">
    <div class="rc-form-row">
      <div class="rc-field">
        <label for="capacite">Capacité de la batterie (kWh)</label>
        <input type="text" id="capacite" name="capacite" inputmode="decimal" placeholder="ex : 50" value="<?= e($old['capacite'] ?? '') ?>"<?= field_attrs($errors, 'capacite') ?>>
        <?= field_error($errors, 'capacite') ?>
      </div>
      <div class="rc-field">
        <label for="niveau_actuel">Niveau actuel (%)</label>
        <input type="text" id="niveau_actuel" name="niveau_actuel" inputmode="numeric" placeholder="ex : 20" value="<?= e($old['niveau_actuel'] ?? '') ?>"<?= field_attrs($errors, 'niveau_actuel') ?>>
        <?= field_error($errors, 'niveau_actuel') ?>
      </div>
      <div class="rc-field">
        <label for="niveau_cible">Niveau souhaité (%)</label>
        <input type="text" id="niveau_cible" name="niveau_cible" inputmode="numeric" placeholder="ex : 80" value="<?= e($old['niveau_cible'] ?? '') ?>"<?= field_attrs($errors, 'niveau_cible') ?>>
        <?= field_error($errors, 'niveau_cible') ?>
      </div>
      <div class="rc-field">
        <label for="type_prise">Type de prise</label>
        <select id="type_prise" name="type_prise">
          <option value="">Tous les types</option>
          <?php foreach (TYPES_PRISE as $t): ?>
            <option value="<?= e($t) ?>" <?= $type === $t ? 'selected' : '' ?>><?= e($t) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <button type="submit">Simuler</button>
  </form>

<?php if (isset($old['capacite']) && empty($errors)): ?>
  <?php if (!$results): ?>
    <div class="alert alert-error form-section">Aucune borne disponible pour ce type de prise en ce moment.</div>
  <?php else: ?>
    <div class="rc-summary">
      <span class="rc-chip">Énergie à fournir : <?= number_format($results[0]['energie'], 2, ',', ' ') ?> kWh</span>
      <span class="rc-chip">Rendement de charge : <?= (int) (RENDEMENT_CHARGE * 100) ?> %</span>
    </div>
    <div class="rc-scroll">
    <table class="rc-table">
      <thead><tr><th scope="col">Borne</th><th scope="col">Prise</th><th scope="col">Puissance</th><th scope="col">Durée estimée</th><th scope="col">Coût estimé</th><th scope="col">Conseil</th></tr></thead>
      <tbody>
      <?php foreach ($results as $r): $b = $r['borne']; /** @var BorneModel $b */ ?>
        <tr>
          <td><?= e($b->getNomParking()) ?> · <?= e($b->getNumeroBorne()) ?></td>
          <td><?= e($b->getTypePrise()) ?></td>
          <td><?= e(rtrim(rtrim(number_format($b->getPuissanceKw(), 2, '.', ''), '0'), '.')) ?> kW</td>
          <td><?= duree_fr($r['minutes']) ?></td>
          <td><?= money($r['cout']) ?></td>
          <td>
            <?php if ($b->getId() === $moinsChere): ?><span class="badge badge-ok">Moins chère</span><?php endif; ?>
            <?php if ($b->getId() === $plusRapide): ?><span class="badge badge-busy">Plus rapide</span><?php endif; ?>
          </td>
          <td><a class="link-button" href="index.php?action=rc&p=start&id_borne=<?= $b->getId() ?>">Démarrer</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    </div>
    <p class="avatar-hint">Estimation au tarif de l'heure actuelle (heures creuses / pointe incluses), avant remise fidélité.</p>
  <?php endif; ?>
<?php endif; ?>
</div>
<script src="assets/js/form-errors.js"></script>
<?php
$content = ob_get_clean();
$title = 'Simulateur de recharge - Parkini TN';
require __DIR__ . '/layout.php';
