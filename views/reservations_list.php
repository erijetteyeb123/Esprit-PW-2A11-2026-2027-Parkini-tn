<?php
/** views/reservations_list.php - BO : liste des réservations (jointure). Expects: $user, $reservations, $csrfToken, $flash, $fStatut, $fQ */
require_once __DIR__ . '/../includes/form_helpers.php';
ob_start();
$errors    = $errors ?? [];
$old       = $old ?? [];
$parkings  = $parkings ?? [];
$modalOpen = !empty($modalOpen);
$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$stLabels = ['active' => 'Active', 'terminee' => 'Terminée', 'annulee' => 'Annulée'];
$payLabels = ['en_attente' => 'En attente', 'paye' => 'Payé', 'rembourse' => 'Remboursé'];
?>
<?php if (!empty($flash)): ?>
  <div class="alert alert-<?= $e($flash['type']) ?>"><?= $e($flash['message']) ?></div>
<?php endif; ?>
<div class="card">
  <div class="card-head">
    <h2>Réservations (<?= count($reservations) ?>)</h2>
    <a class="btn btn-primary" href="index.php?action=reservation_create" data-modal-open="reservation-modal">+ Ajouter une réservation</a>
  </div>
  <form method="GET" action="index.php" class="filters">
    <input type="hidden" name="action" value="reservations">
    <input type="text" name="q" aria-label="Rechercher une réservation" placeholder="Client ou parking..." value="<?= $e($fQ) ?>">
    <select name="statut" aria-label="Filtrer par statut">
      <option value="">Tous les statuts</option>
      <?php foreach ($stLabels as $k => $l): ?>
        <option value="<?= $k ?>" <?= $fStatut === $k ? 'selected' : '' ?>><?= $l ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-light">Filtrer</button>
  </form>
  <table>
    <thead><tr><th scope="col">ID</th><th scope="col">Parking</th><th scope="col">Client</th><th scope="col">Place</th><th scope="col">Début</th><th scope="col">Fin</th><th scope="col">Montant</th><th scope="col">Paiement</th><th scope="col">Statut</th><th scope="col">Avis</th><th scope="col">Actions</th></tr></thead>
    <tbody>
    <?php if (!$reservations): ?>
      <tr><td colspan="11">Aucune réservation.</td></tr>
    <?php endif; ?>
    <?php foreach ($reservations as $r): /** @var ReservationModel $r */ ?>
      <tr>
        <td><?= $r->getId() ?></td>
        <td><?= $e($r->getParkingNom()) ?></td>
        <td><?= $e($r->getNomClient()) ?></td>
        <td><?= $r->getNumeroPlace() ?></td>
        <td><?= $e(date('d/m/Y H:i', strtotime($r->getDateDebut()))) ?></td>
        <td><?= $e(date('d/m/Y H:i', strtotime($r->getDateFin()))) ?></td>
        <td><?= number_format($r->getMontantTotal(), 3, '.', ' ') ?> DT</td>
        <td><span class="badge pay-<?= $e($r->getStatutPaiement()) ?>"><?= $e($payLabels[$r->getStatutPaiement()] ?? '') ?></span><br><small><?= $e($r->getModePaiement()) ?></small></td>
        <td><span class="badge st-<?= $e($r->getStatut()) ?>"><?= $e($stLabels[$r->getStatut()] ?? '') ?></span></td>
        <td><?= $r->getAvisNote() !== null ? str_repeat('★', $r->getAvisNote()) . str_repeat('☆', 5 - $r->getAvisNote()) : '-' ?>
          <?php if ($r->getAvisCommentaire()): ?><br><small><?= $e($r->getAvisCommentaire()) ?></small><?php endif; ?></td>
        <td class="actions">
          <?php if ($r->getRefPaiement() !== null && $r->getTicketToken() !== null): ?>
            <a class="btn btn-light" href="index.php?action=receipt&id=<?= $r->getId() ?>">Reçu</a>
          <?php endif; ?>
          <?php if ($r->getStatut() === 'active'): ?>
            <a class="btn btn-light" href="index.php?action=reservation_edit&id=<?= $r->getId() ?>">Modifier</a>
            <form method="POST" action="index.php?action=reservation_cancel" class="inline" data-confirm="Annuler cette réservation ?">
              <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
              <input type="hidden" name="id" value="<?= $r->getId() ?>">
              <button type="submit" class="btn btn-light">Annuler</button>
            </form>
          <?php endif; ?>
          <form method="POST" action="index.php?action=reservation_delete" class="inline" data-confirm="Supprimer définitivement cette réservation ?">
            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
            <input type="hidden" name="id" value="<?= $r->getId() ?>">
            <button type="submit" class="btn btn-danger">Supprimer</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<!-- Formulaire d'ajout : s'ouvre dans la même fenêtre (modale) -->
<?php
  $isEdit    = false;
  $idParking = $old['id_parking']      ?? '';
  $nomClient = $old['nom_client']      ?? '';
  $place     = $old['numero_place']    ?? '';
  $debut     = $old['date_debut']      ?? '';
  $fin       = $old['date_fin']        ?? '';
  $mode      = $old['mode_paiement']   ?? 'carte';
  $paiement  = $old['statut_paiement'] ?? 'en_attente';
?>
<div class="modal" id="reservation-modal" role="dialog" aria-modal="true" aria-labelledby="reservation-modal-title" hidden<?= $modalOpen ? ' data-open="1"' : '' ?>>
  <div class="modal-box">
    <button type="button" class="modal-close" data-modal-close aria-label="Fermer">&times;</button>
    <h2 id="reservation-modal-title">Ajouter une réservation</h2>
    <?php if (!empty($errors['general'])): ?>
      <div class="alert alert-error"><?= $e($errors['general']) ?></div>
    <?php endif; ?>
    <form method="POST" action="index.php?action=reservation_create" class="form" id="reservation-form" data-validate="reservation" novalidate>
      <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
      <?php require __DIR__ . '/partials/reservation_fields.php'; ?>
      <p class="estimate" id="estimate" aria-live="polite"></p>
      <div class="actions">
        <button type="submit" class="btn btn-primary">Créer la réservation</button>
        <button type="button" class="btn btn-light" data-modal-close>Annuler</button>
      </div>
    </form>
  </div>
</div>
<script src="assets/js/form-errors.js"></script>
<script src="assets/js/module3.js"></script>
<script src="assets/js/modal.js"></script>
<?php
$content = ob_get_clean();
$title = 'Réservations';
$activePage = 'reservations';
require __DIR__ . '/layout_admin.php';
