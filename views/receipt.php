<?php
/** views/receipt.php - Reçu de paiement + QR code du ticket. Expects: $r (ReservationModel), $state, $tx (TransactionModel|null), $qrText, $flash, $backUrl */
ob_start();
$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$modes = ['carte' => 'Paiement en ligne (virtuel)', 'especes' => 'Espèces'];
$tx    = $tx ?? null;
$fmt   = fn(?string $d) => $d ? date('d/m/Y H:i', strtotime($d)) : '-';
?>
<div class="container xwide">
  <?php if (!empty($flash)): ?>
    <div class="alert alert-<?= $e($flash['type']) ?>"><?= $e($flash['message']) ?></div>
  <?php endif; ?>
  <div class="receipt-wrap">
    <div class="receipt pay-box" id="receipt">
      <h1>Reçu de paiement</h1>
      <p class="r-sub">Parkini TN &middot; Réf. <?= $e($r->getRefPaiement() ?? '-') ?></p>
      <span class="r-status <?= $e($state['level']) ?>"><?= $e($state['label']) ?></span>
      <dl>
        <div><dt>Client</dt><dd><?= $e($r->getNomClient()) ?></dd></div>
        <div><dt>Parking</dt><dd><?= $e($r->getParkingNom()) ?></dd></div>
        <div><dt>Place n°</dt><dd><?= $r->getNumeroPlace() ?></dd></div>
        <div><dt>Début</dt><dd><?= $e($fmt($r->getDateDebut())) ?></dd></div>
        <div><dt>Fin</dt><dd><?= $e($fmt($r->getDateFin())) ?></dd></div>
        <div><dt>Mode de paiement</dt><dd><?= $e($modes[$r->getModePaiement()] ?? $r->getModePaiement()) ?></dd></div>
        <div><dt>Payé le</dt><dd><?= $e($fmt($r->getPaidAt())) ?></dd></div>
        <?php if ($tx): ?>
          <div><dt>Transaction</dt><dd><?= $e($tx->getReference()) ?></dd></div>
          <div><dt>Carte</dt><dd><?= $e(($tx->getCardBrand() ?? '-') . ' ' . $tx->getMaskedCard()) ?></dd></div>
        <?php endif; ?>
        <div class="r-total"><dt>Montant</dt><dd><?= number_format($r->getMontantTotal(), 3, '.', ' ') ?> DT</dd></div>
      </dl>
      <div class="r-qr qr-text">
        <a class="qr-link" href="index.php?action=ticket&amp;t=<?= $e($r->getTicketToken()) ?>" title="Ouvrir le reçu"><div data-qr="<?= $e($qrText) ?>" data-qr-level="L" aria-label="QR code du reçu"></div></a>
        <small>Scannez ce QR code avec un téléphone : il affiche « Paiement réussi » avec les données du paiement (sans internet). Sur ordinateur, cliquez dessus pour ouvrir la page du reçu.</small>
        <small class="pay-url"><?= $e($qrText) ?></small>
      </div>
      <div class="r-actions">
        <button type="button" class="btn-cta" data-print>Imprimer / enregistrer en PDF</button>
        <?php if ($r->getModePaiement() === 'carte' && $r->getTicketToken() !== null): ?><a class="btn-cta" href="index.php?action=pay&amp;t=<?= $e($r->getTicketToken()) ?>">Voir la facture</a><?php endif; ?>
        <a class="btn-cta" href="<?= $e($backUrl) ?>">Retour</a>
      </div>
    </div>
  </div>
</div>
<script src="assets/js/qrcode.js"></script>
<script src="assets/js/receipt.js"></script>
<?php
$content = ob_get_clean();
$title = 'Reçu - Parkini TN';
require __DIR__ . '/layout.php';
