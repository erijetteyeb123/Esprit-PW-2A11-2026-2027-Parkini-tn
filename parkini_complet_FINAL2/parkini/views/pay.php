<?php
/** views/pay.php - FACTURE d'une réservation + formulaire de PAIEMENT VIRTUEL (carte bancaire de démonstration).
 *  Le QR code n'apparaît qu'APRÈS le paiement et contient le LIEN de la page web du reçu.
 *  Expects: $r (ReservationModel|null), $payState, $payNotice, $payErrors, $payOld, $tx (TransactionModel|null), $isOwner, $qrText (lien du reçu), $urlWarning, $csrfToken, $flash */
require_once __DIR__ . '/../includes/form_helpers.php';
ob_start();
$e       = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$fmtDT   = fn(?string $d) => $d ? date('d/m/Y H:i', strtotime($d)) : '-';
$payErrors = $payErrors ?? [];
$payOld    = $payOld ?? [];
$tx        = $tx ?? null;
$payLabels = ['en_attente' => 'En attente de paiement', 'paye' => 'Payé', 'rembourse' => 'Remboursé'];
$cur       = defined('PAYMENT_CURRENCY') ? PAYMENT_CURRENCY : 'TND';
?>
<div class="container xwide">
  <?php if (!empty($flash)): ?>
    <div class="alert alert-<?= $e($flash['type']) ?>"><?= $e($flash['message']) ?></div>
  <?php endif; ?>
  <div class="receipt-wrap">
    <div class="receipt pay-box" id="invoice">
    <?php if (!$r): ?>
      <h1>Lien de facture invalide</h1>
      <span class="r-status bad">Réservation introuvable</span>
      <p class="r-sub">Ce lien ou ce QR code ne correspond à aucune réservation.</p>
      <?php if (!empty($payNotice)): ?><div class="alert alert-<?= $e($payNotice['type']) ?>"><?= $e($payNotice['message']) ?></div><?php endif; ?>
    <?php else: ?>
      <h1>Facture</h1>
      <p class="r-sub">Parkini TN &middot; Réf. <?= $e($r->getReference()) ?></p>
      <span class="vp-tag">VIRTUAL PAYMENT</span>

      <?php if (!empty($payNotice)): ?>
        <div class="alert alert-<?= $e($payNotice['type']) ?>" data-keep><?= $e($payNotice['message']) ?></div>
      <?php endif; ?>

      <?php if ($payState === 'paye'): ?>
        <div class="vp-success" role="status">
          <div class="vp-check" aria-hidden="true">&#10003;</div>
          <strong>PAYMENT SUCCESSFUL</strong>
          <span>Votre réservation est confirmée.</span>
        </div>
      <?php elseif ($payState === 'a_payer'): ?>
        <span class="r-status warn">Paiement en attente</span>
      <?php elseif ($payState === 'expire'): ?>
        <span class="r-status bad">Délai de paiement dépassé</span>
        <p class="pay-lead">Le paiement n'a pas été effectué dans le délai prévu : la réservation a été annulée et la place est de nouveau libre. Aucun montant n'a été débité.</p>
      <?php elseif ($payState === 'annulee'): ?>
        <span class="r-status bad">Réservation annulée</span>
      <?php elseif ($payState === 'rembourse'): ?>
        <span class="r-status bad">Paiement remboursé</span>
      <?php elseif ($payState === 'especes'): ?>
        <span class="r-status warn">Paiement en espèces</span>
        <p class="pay-lead">Cette réservation se règle en espèces sur place.</p>
      <?php endif; ?>

      <?php /* ---- Facture : uniquement les vraies données de la réservation ---- */
        $sameDay = date('Y-m-d', strtotime($r->getDateDebut())) === date('Y-m-d', strtotime($r->getDateFin()));
        $dateTxt = date('d/m/Y', strtotime($r->getDateDebut())) . ($sameDay ? '' : ' → ' . date('d/m/Y', strtotime($r->getDateFin())));
        $heureTxt = date('H:i', strtotime($r->getDateDebut())) . ' → ' . date('H:i', strtotime($r->getDateFin()));
        $ville = $r->getVille();
      ?>
      <dl>
        <div><dt>Client</dt><dd><?= $e($r->getNomClient()) ?></dd></div>
        <div><dt>Référence de réservation</dt><dd><?= $e($r->getReference()) ?></dd></div>
        <?php if ($ville !== ''): ?><div><dt>Ville</dt><dd><?= $e($ville) ?></dd></div><?php endif; ?>
        <div><dt>Parking</dt><dd><?= $e($r->getParkingNom()) ?></dd></div>
        <?php if ($r->getParkingAdresse() !== ''): ?><div><dt>Adresse</dt><dd><?= $e($r->getParkingAdresse()) ?></dd></div><?php endif; ?>
        <div><dt>Place n°</dt><dd><?= $r->getNumeroPlace() ?></dd></div>
        <div><dt>Date</dt><dd><?= $e($dateTxt) ?></dd></div>
        <div><dt>Heure</dt><dd><?= $e($heureTxt) ?></dd></div>
        <div><dt>Durée</dt><dd><?= $e($r->getDureeLabel()) ?></dd></div>
        <div><dt>Statut du paiement</dt><dd><span class="badge pay-<?= $e($r->getStatutPaiement()) ?>"><?= $e($payLabels[$r->getStatutPaiement()] ?? $r->getStatutPaiement()) ?></span></dd></div>
        <div class="r-total"><dt>Prix total</dt><dd><?= number_format($r->getMontantTotal(), 3, '.', ' ') ?> <?= $e($cur) ?></dd></div>
      </dl>

      <?php if ($payState === 'paye'): ?>
        <?php /* ---- Reçu de paiement virtuel ---- */ ?>
        <div class="vp-receipt">
          <h2>Reçu de paiement</h2>
          <dl>
            <div><dt>Montant</dt><dd><?= number_format($tx ? $tx->getMontant() : $r->getMontantTotal(), 3, '.', ' ') ?> <?= $e($cur) ?></dd></div>
            <div><dt>Date</dt><dd><?= $e($fmtDT($tx ? $tx->getCreatedAt() : $r->getPaidAt())) ?></dd></div>
            <div><dt>Référence de transaction</dt><dd><?= $e($tx ? $tx->getReference() : ($r->getRefPaiement() ?? '-')) ?></dd></div>
            <div><dt>Type de carte</dt><dd><?= $e($tx && $tx->getCardBrand() ? $tx->getCardBrand() : '-') ?></dd></div>
            <div><dt>4 derniers chiffres</dt><dd><?= $e($tx && $tx->getCardLast4() ? $tx->getCardLast4() : '-') ?></dd></div>
          </dl>
          <p class="vp-note">Paiement virtuel de démonstration &ndash; Aucun montant réel n'a été débité.</p>
        </div>
      <?php endif; ?>

      <?php if ($payState === 'a_payer'): ?>
        <p class="pay-hold">Votre place est <strong>réservée<?= $r->getPaiementExpireAt() ? " jusqu'à " . $e(date('H:i', strtotime((string) $r->getPaiementExpireAt()))) : '' ?></strong>. Sans paiement avant cette heure, elle est libérée automatiquement.</p>

        <?php /* ---- Formulaire de carte bancaire VIRTUELLE ---- */ ?>
        <form method="POST" action="index.php?action=pay_start" id="vp-form" class="vp-form" novalidate autocomplete="off">
          <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
          <input type="hidden" name="t" value="<?= $e($r->getTicketToken()) ?>">
          <p class="vp-demo" role="note">Paiement virtuel de démonstration &ndash; Aucun montant réel ne sera débité.</p>

          <div class="vp-field">
            <label for="card_name">Cardholder Name</label>
            <input type="text" id="card_name" name="card_name" autocomplete="off" maxlength="60" placeholder="Nom du titulaire"
                   value="<?= $e($payOld['card_name'] ?? '') ?>"<?= field_attrs($payErrors, 'card_name') ?>>
            <?= field_error($payErrors, 'card_name') ?>
          </div>

          <div class="vp-field">
            <label for="card_number">Card Number <span class="vp-brand" id="vp-brand" aria-live="polite"></span></label>
            <input type="text" id="card_number" name="card_number" inputmode="numeric" autocomplete="off" maxlength="23" placeholder="1234 5678 9012 3456"<?= field_attrs($payErrors, 'card_number') ?>>
            <?= field_error($payErrors, 'card_number') ?>
          </div>

          <div class="vp-row">
            <div class="vp-field">
              <label for="card_expiry">Expiry Date (MM/YY)</label>
              <input type="text" id="card_expiry" name="card_expiry" inputmode="numeric" autocomplete="off" maxlength="5" placeholder="MM/YY"
                     value="<?= $e($payOld['card_expiry'] ?? '') ?>"<?= field_attrs($payErrors, 'card_expiry') ?>>
              <?= field_error($payErrors, 'card_expiry') ?>
            </div>
            <div class="vp-field">
              <label for="card_cvv">CVV</label>
              <input type="password" id="card_cvv" name="card_cvv" inputmode="numeric" autocomplete="off" maxlength="4" placeholder="•••"<?= field_attrs($payErrors, 'card_cvv') ?>>
              <?= field_error($payErrors, 'card_cvv') ?>
            </div>
          </div>

          <button type="submit" class="btn-cta pay-btn" id="vp-submit">Pay Now</button>
          <p class="pay-secure">&#128274; Simulation : la carte est seulement contrôlée (format, clé de Luhn, date, CVV). Parkini n'enregistre jamais le numéro complet ni le CVV : seuls le type de carte et les 4 derniers chiffres sont conservés.</p>
          <p class="pay-secure">Carte de test : <code>4242 4242 4242 4242</code>, date future, CVV <code>123</code>.</p>
        </form>
      <?php endif; ?>

      <?php /* ---- QR code du REÇU : affiché seulement une fois payé ; il contient « PAIEMENT REUSSI » + les données du paiement ---- */ ?>
      <?php if ($qrText !== ''): ?>
        <div class="r-qr qr-text">
          <a class="qr-link" href="index.php?action=ticket&amp;t=<?= $e($r->getTicketToken()) ?>" title="Ouvrir le reçu"><div data-qr="<?= $e($qrText) ?>" data-qr-level="L" aria-label="QR code du reçu"></div></a>
          <small>Scannez ce QR code avec un téléphone : il affiche « Paiement réussi » avec le client, la place, le montant et la référence de transaction (sans internet). Sur ordinateur, cliquez dessus pour ouvrir la page du reçu.</small>
          <small class="pay-url"><?= $e($qrText) ?></small>
        </div>
      <?php endif; ?>

      <div class="r-actions">
        <button type="button" class="btn-cta" data-print>Imprimer la facture</button>
        <?php if ($payState === 'paye' && $isOwner): ?>
          <?php if ($r->getRefPaiement() !== null): ?><a class="btn-cta" href="index.php?action=receipt&amp;id=<?= $r->getId() ?>">Voir mon reçu / ticket</a><?php endif; ?>
          <?php if ($r->getStatut() === 'active'): ?><a class="btn-cta" href="index.php?action=reservation_new&amp;guide=<?= $r->getId() ?>">Voir l'itinéraire vers ma place</a><?php endif; ?>
        <?php endif; ?>
        <?php if ($payState === 'a_payer' && $isOwner): ?>
          <form method="POST" action="index.php?action=reservation_cancel_front" data-confirm="Annuler cette réservation et libérer la place ?">
            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
            <input type="hidden" name="id" value="<?= $r->getId() ?>">
            <button type="submit" class="btn-mini danger">Annuler et libérer la place</button>
          </form>
        <?php endif; ?>
        <?php if (in_array($payState, ['expire', 'annulee'], true) && $isOwner): ?><a class="btn-cta" href="index.php?action=reservation_new">Nouvelle réservation</a><?php endif; ?>
        <?php if ($isOwner): ?><a class="btn-cta" href="index.php?action=my_reservations">Mes réservations</a><?php endif; ?>
      </div>
    <?php endif; ?>
    </div>
  </div>
</div>
<script src="assets/js/qrcode.js"></script>
<script src="assets/js/receipt.js"></script>
<script src="assets/js/virtual-payment.js"></script>
<?php
$content = ob_get_clean();
$title = 'Facture & paiement - Parkini TN';
require __DIR__ . '/layout.php';
