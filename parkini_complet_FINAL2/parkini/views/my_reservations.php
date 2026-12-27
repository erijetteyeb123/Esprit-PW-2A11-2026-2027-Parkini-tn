<?php
/** views/my_reservations.php - FO : historique, annulation, avis. Expects: $reservations, $csrfToken, $flash */
ob_start();
$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$stLabels  = ['active' => 'Active', 'terminee' => 'Terminée', 'annulee' => 'Annulée'];
$payLabels = ['en_attente' => 'En attente', 'paye' => 'Payé', 'rembourse' => 'Remboursé'];
?>
<div class="container xwide">
  <h1>Mes réservations</h1>
  <p class="tagline">Historique, annulation et avis.</p>
  <?php if (!empty($flash)): ?>
    <div class="alert alert-<?= $e($flash['type']) ?>"><?= $e($flash['message']) ?></div>
  <?php endif; ?>
  <div class="quick-actions"><a href="index.php?action=reservation_new" class="btn-cta">+ Nouvelle réservation</a></div>
  <div class="table-scroll">
  <table class="resa-table">
    <thead><tr><th scope="col">Parking</th><th scope="col">Place</th><th scope="col">Période</th><th scope="col">Montant</th><th scope="col">Statut</th><th scope="col">Actions / avis</th></tr></thead>
    <tbody>
    <?php if (!$reservations): ?><tr><td colspan="6">Aucune réservation pour le moment.</td></tr><?php endif; ?>
    <?php foreach ($reservations as $r): /** @var ReservationModel $r */ ?>
      <tr>
        <td><?= $e($r->getParkingNom()) ?></td>
        <td><?= $r->getNumeroPlace() ?></td>
        <td><?= $e(date('d/m/Y H:i', strtotime($r->getDateDebut()))) ?><br>&rarr; <?= $e(date('d/m/Y H:i', strtotime($r->getDateFin()))) ?></td>
        <td><?= number_format($r->getMontantTotal(), 3, '.', ' ') ?> DT<br><span class="badge pay-<?= $e($r->getStatutPaiement()) ?>"><?= $e($payLabels[$r->getStatutPaiement()] ?? '') ?></span></td>
        <td><span class="badge st-<?= $e($r->getStatut()) ?>"><?= $e($stLabels[$r->getStatut()] ?? '') ?></span></td>
        <td>
          <?php if ($r->getModePaiement() === 'carte' && $r->getRefPaiement() !== null && $r->getTicketToken() !== null): ?>
            <a class="btn-mini" href="index.php?action=receipt&amp;id=<?= $r->getId() ?>">Reçu / QR</a>
          <?php endif; ?>
          <?php if ($r->getModePaiement() === 'carte' && $r->getTicketToken() !== null): ?>
            <?php if ($r->getStatut() === 'active' && $r->getStatutPaiement() === 'en_attente'): ?>
              <a class="btn-mini" href="index.php?action=pay&amp;t=<?= $e($r->getTicketToken()) ?>">Facture / Payer</a>
            <?php else: ?>
              <a class="btn-mini" href="index.php?action=pay&amp;t=<?= $e($r->getTicketToken()) ?>">Facture</a>
            <?php endif; ?>
          <?php endif; ?>
          <?php if ($r->getStatut() === 'active'): ?>
            <a class="btn-mini" href="index.php?action=reservation_new&amp;guide=<?= $r->getId() ?>">Itinéraire</a>
            <form method="POST" action="index.php?action=reservation_cancel_front" data-confirm="Annuler cette réservation ?">
              <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
              <input type="hidden" name="id" value="<?= $r->getId() ?>">
              <button type="submit" class="btn-mini danger">Annuler</button>
            </form>
          <?php elseif ($r->getStatut() === 'terminee' && $r->getAvisNote() === null): ?>
            <form method="POST" action="index.php?action=review_add" class="review-form" data-validate="review" novalidate>
              <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
              <input type="hidden" name="id" value="<?= $r->getId() ?>">
              <select name="avis_note" aria-label="Note">
                <option value="">Note</option>
                <?php for ($i = 5; $i >= 1; $i--): ?><option value="<?= $i ?>"><?= str_repeat('★', $i) ?></option><?php endfor; ?>
              </select>
              <input type="text" name="avis_commentaire" aria-label="Commentaire" placeholder="Commentaire (facultatif)" maxlength="500">
              <button type="submit" class="btn-mini">Donner un avis</button>
            </form>
          <?php elseif ($r->getAvisNote() !== null): ?>
            <?= str_repeat('★', $r->getAvisNote()) . str_repeat('☆', 5 - $r->getAvisNote()) ?>
            <?php if ($r->getAvisCommentaire()): ?><br><small><?= $e($r->getAvisCommentaire()) ?></small><?php endif; ?>
          <?php else: ?>-<?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</div>
<script src="assets/js/module3.js"></script>
<?php
$content = ob_get_clean();
$title = 'Mes réservations - Parkini TN';
require __DIR__ . '/layout.php';
