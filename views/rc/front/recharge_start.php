<?php
/** frontoffice/recharge_start.php - Expects: $borne (BorneModel), $errors, $old, $csrfToken */
require_once __DIR__ . '/../../../includes/form_helpers.php';
ob_start();
$errors = $errors ?? [];
$old = $old ?? [];
?>
<div class="container">
  <a class="link-button rc-back" href="index.php?action=rc&p=bornes">Retour aux bornes</a>
  <h1>Démarrer une recharge</h1>
  <p class="tagline">Renseignez votre véhicule, la recharge démarre tout de suite.</p>
  <?php if (!empty($errors['general'])): ?>
    <div class="alert alert-error"><?= e($errors['general']) ?></div>
  <?php endif; ?>

  <table>
    <tr><th scope="row">Parking</th><td><?= e($borne->getNomParking()) ?></td></tr>
    <tr><th scope="row">Borne</th><td><?= e($borne->getNumeroBorne()) ?> · <?= e($borne->getTypePrise()) ?></td></tr>
    <tr><th scope="row">Puissance</th><td><?= e($borne->getPuissanceKw()) ?> kW</td></tr>
    <tr><th scope="row">Tarif</th><td><?= money($borne->getTarifKwh()) ?> par kWh</td></tr>
    <tr><th scope="row">Statut</th><td><span class="badge <?= badge_class($borne->getStatut()) ?>"><?= e(statut_label($borne->getStatut())) ?></span></td></tr>
  </table>

  <?php if ($borne->getStatut() !== 'disponible'): ?>
    <div class="alert alert-error form-section">Cette borne n'est pas disponible. Choisissez-en une autre.</div>
  <?php else: ?>
  <form method="POST" action="index.php?action=rc&p=start&id_borne=<?= $borne->getId() ?>" class="form-section" novalidate>
    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
    <input type="hidden" name="id_borne" value="<?= $borne->getId() ?>">
    <label for="nom_client">Nom du conducteur</label>
    <input type="text" id="nom_client" name="nom_client" maxlength="30" autocomplete="name" value="<?= e($old['nom_client'] ?? '') ?>"<?= field_attrs($errors, 'nom_client') ?>>
    <?= field_error($errors, 'nom_client') ?>
    <p class="avatar-hint">30 caractères maximum.</p>
    <label for="immatriculation">Immatriculation</label>
    <input type="text" id="immatriculation" name="immatriculation" maxlength="20" placeholder="215 TU 4521" value="<?= e($old['immatriculation'] ?? '') ?>"<?= field_attrs($errors, 'immatriculation') ?>>
    <?= field_error($errors, 'immatriculation') ?>
    <p class="avatar-hint">Série (1 à 3 chiffres) + TU ou تونس + numéro (1 à 4 chiffres). Espaces facultatifs.</p>
    <button type="submit">Démarrer la recharge</button>
  </form>
  <?php endif; ?>
</div>
<script src="assets/js/form-errors.js"></script>
<?php
$content = ob_get_clean();
$title = 'Démarrer une recharge - Parkini TN';
require __DIR__ . '/layout.php';
