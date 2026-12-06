<?php
/** views/ticket.php - REÇU DE PAIEMENT ouvert en scannant le QR code (publique, accessible par jeton secret : aucun formulaire de carte ici).
 *  Expects: $r (ReservationModel|null), $state (array|null), $tx (TransactionModel|null) */
ob_start();
$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$modes = ['carte' => 'Paiement en ligne (virtuel)', 'especes' => 'Espèces'];
$pay   = ['en_attente' => 'En attente', 'paye' => 'Payé', 'rembourse' => 'Remboursé'];
$fmt   = fn(?string $d) => $d ? date('d/m/Y H:i', strtotime($d)) : '-';
$tx    = $tx ?? null;
$cur   = defined('PAYMENT_CURRENCY') ? PAYMENT_CURRENCY : 'TND';
?>
<div class="container xwide">
  <div class="receipt-wrap">
    <div class="receipt pay-box">
    <?php if (!$r): ?>
      <h1>Reçu introuvable</h1>
      <span class="r-status bad">Reçu invalide</span>
      <p class="r-sub">Ce QR code ne correspond à aucune réservation.</p>
    <?php else: ?>
      <h1>Reçu de paiement</h1>
      <p class="r-sub">Parkini TN &middot; Réf. <?= $e($r->getReference()) ?></p>
      <span class="vp-tag">VIRTUAL PAYMENT</span>
      <span class="r-status <?= $e($state['level']) ?>"><?= $e($state['label']) ?></span>
      <dl>
        <div><dt>Client</dt><dd><?= $e($r->getNomClient()) ?></dd></div>
        <div><dt>Référence de réservation</dt><dd><?= $e($r->getReference()) ?></dd></div>
        <div><dt>Parking</dt><dd><?= $e($r->getParkingNom()) ?></dd></div>
        <div><dt>Place n°</dt><dd><?= $r->getNumeroPlace() ?></dd></div>
        <div><dt>Début</dt><dd><?= $e($fmt($r->getDateDebut())) ?></dd></div>
        <div><dt>Fin</dt><dd><?= $e($fmt($r->getDateFin())) ?></dd></div>
        <div><dt>Mode de paiement</dt><dd><?= $e($modes[$r->getModePaiement()] ?? $r->getModePaiement()) ?></dd></div>
        <div><dt>Statut du paiement</dt><dd><?= $e($pay[$r->getStatutPaiement()] ?? $r->getStatutPaiement()) ?></dd></div>
        <?php if ($r->getStatutPaiement() === 'paye'): ?>
          <div><dt>Payé le</dt><dd><?= $e($fmt($tx ? $tx->getCreatedAt() : $r->getPaidAt())) ?></dd></div>
          <div><dt>Référence de transaction</dt><dd><?= $e($tx ? $tx->getReference() : ($r->getRefPaiement() ?? '-')) ?></dd></div>
          <?php if ($tx): ?>
            <div><dt>Carte</dt><dd><?= $e(($tx->getCardBrand() ?? '-') . ' ' . $tx->getMaskedCard()) ?></dd></div>
          <?php endif; ?>
        <?php endif; ?>
        <div class="r-total"><dt>Montant</dt><dd><?= number_format($tx ? $tx->getMontant() : $r->getMontantTotal(), 3, '.', ' ') ?> <?= $e($cur) ?></dd></div>
      </dl>
      <?php if ($r->getModePaiement() === 'carte'): ?>
        <p class="vp-note">Paiement virtuel de démonstration &ndash; Aucun montant réel n'a été débité.</p>
      <?php endif; ?>
      <?php if ($r->getModePaiement() === 'carte' && $r->getStatutPaiement() === 'en_attente' && $r->getStatut() === 'active' && $r->getTicketToken() !== null): ?>
        <div class="r-actions"><a class="btn-cta" href="index.php?action=pay&amp;t=<?= $e($r->getTicketToken()) ?>">Payer cette réservation</a></div>
      <?php endif; ?>
    <?php endif; ?>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
$title = 'Reçu - Parkini TN';
require __DIR__ . '/layout.php';
