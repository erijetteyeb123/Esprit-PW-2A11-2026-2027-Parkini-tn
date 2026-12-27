<?php
/** views/reservations_form.php - BO : ajout + modification.
 *  Expects: $user, $target (ReservationModel|null), $parkings, $errors, $old, $csrfToken */
require_once __DIR__ . '/../includes/form_helpers.php';
ob_start();
$errors = $errors ?? [];
$old    = $old ?? [];
$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$isEdit = $target !== null;
$toLocal = fn(string $s) => $s !== '' ? date('Y-m-d\TH:i', strtotime($s)) : '';
$idParking = $old['id_parking']    ?? ($isEdit ? $target->getIdParking() : '');
$nomClient = $old['nom_client']    ?? ($isEdit ? $target->getNomClient() : '');
$place     = $old['numero_place']  ?? ($isEdit ? $target->getNumeroPlace() : '');
$debut     = $old['date_debut']    ?? ($isEdit ? $toLocal($target->getDateDebut()) : '');
$fin       = $old['date_fin']      ?? ($isEdit ? $toLocal($target->getDateFin()) : '');
$mode      = $old['mode_paiement'] ?? ($isEdit ? $target->getModePaiement() : 'carte');
$paiement  = $old['statut_paiement'] ?? ($isEdit ? $target->getStatutPaiement() : 'en_attente');
$action    = $isEdit ? 'index.php?action=reservation_edit&id=' . $target->getId() : 'index.php?action=reservation_create';
?>
<div class="card" style="max-width:600px">
  <h2><?= $isEdit ? 'Modifier la réservation #' . $target->getId() : 'Ajouter une réservation' ?></h2>
  <?php if (!empty($errors['general'])): ?>
    <div class="alert alert-error"><?= $e($errors['general']) ?></div>
  <?php endif; ?>
  <form method="POST" action="<?= $e($action) ?>" class="form" id="reservation-form" data-validate="reservation" novalidate>
    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
    <?php require __DIR__ . '/partials/reservation_fields.php'; ?>
    <p class="estimate" id="estimate" aria-live="polite"></p>
    <div class="actions">
      <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Enregistrer' : 'Créer la réservation' ?></button>
      <a class="btn btn-light" href="index.php?action=reservations">Annuler</a>
    </div>
  </form>
</div>
<script src="assets/js/form-errors.js"></script>
<script src="assets/js/module3.js"></script>
<?php
$content = ob_get_clean();
$title = $isEdit ? 'Modifier une réservation' : 'Ajouter une réservation';
$activePage = 'reservations';
require __DIR__ . '/layout_admin.php';
