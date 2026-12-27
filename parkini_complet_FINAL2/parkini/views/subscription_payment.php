<?php
require_once __DIR__ . '/../config/subscriptions.php';
ob_start();
?>
<section class="sub-page sub-narrow">
  <a class="sub-back" href="index.php?action=subscriptions">← Toutes les formules</a>
  <header class="sub-heading"><span class="sub-kicker">ÉTAPE 2 · PAIEMENT</span><h1>Finaliser la souscription</h1></header>
  <?php if (!empty($errors['general'])): ?><div class="sub-alert" role="alert"><?= htmlspecialchars($errors['general'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
  <aside class="sub-summary"><div><span>Formule</span><strong><?= htmlspecialchars($formule['nom'], ENT_QUOTES, 'UTF-8') ?></strong></div><p><?= nl2br(htmlspecialchars($formule['description'], ENT_QUOTES, 'UTF-8')) ?></p><div class="summary-bottom"><span><?= (int) $formule['duree'] ?> jour<?= (int) $formule['duree'] > 1 ? 's' : '' ?></span><strong><?= number_format((float) $formule['prix'], 3, ',', ' ') ?> DT</strong></div></aside>
  <form class="sub-form" action="index.php?action=subscription_submit" method="post" enctype="multipart/form-data" data-sub-payment>
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="formule_id" value="<?= (int) $formule['id'] ?>">
    <h2>Méthode de paiement</h2>
    <?php if (!empty($errors['methode_paiement'])): ?><p class="sub-field-error"><?= htmlspecialchars($errors['methode_paiement'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
    <div class="pay-methods">
      <label class="pay-choice"><input type="radio" name="methode_paiement" value="carte" required <?= (($_POST['methode_paiement'] ?? 'carte') === 'carte') ? 'checked' : '' ?>><span><strong>Carte bancaire</strong><small>Visa / Mastercard · Simulation sécurisée</small></span></label>
      <label class="pay-choice"><input type="radio" name="methode_paiement" value="virement" <?= (($_POST['methode_paiement'] ?? '') === 'virement') ? 'checked' : '' ?>><span><strong>Virement bancaire</strong><small>Activation après validation par l’administration</small></span></label>
      <label class="pay-choice"><input type="radio" name="methode_paiement" value="sur_place" <?= (($_POST['methode_paiement'] ?? '') === 'sur_place') ? 'checked' : '' ?>><span><strong>Paiement sur place</strong><small>Règlement à l’accueil du parking</small></span></label>
    </div>
    <div class="payment-details" data-payment-details="carte">
      <p class="sub-note">Paiement de démonstration : aucune transaction bancaire réelle. Les données de carte ne sont jamais conservées.</p>
      <label>Numéro de carte<input name="card_number" inputmode="numeric" autocomplete="cc-number" maxlength="23" placeholder="4242 4242 4242 4242" data-card-number><?= !empty($errors['card_number']) ? '<span class="sub-field-error">'.htmlspecialchars($errors['card_number'], ENT_QUOTES, 'UTF-8').'</span>' : '' ?></label>
      <div class="sub-fields-2"><label>Expiration (MM/AA)<input name="card_expiry" autocomplete="cc-exp" placeholder="12/28" maxlength="5"><?= !empty($errors['card_expiry']) ? '<span class="sub-field-error">'.htmlspecialchars($errors['card_expiry'], ENT_QUOTES, 'UTF-8').'</span>' : '' ?></label><label>CVV<input name="card_cvv" inputmode="numeric" autocomplete="cc-csc" maxlength="4"><?= !empty($errors['card_cvv']) ? '<span class="sub-field-error">'.htmlspecialchars($errors['card_cvv'], ENT_QUOTES, 'UTF-8').'</span>' : '' ?></label></div>
    </div>
    <div class="payment-details" data-payment-details="virement" hidden>
      <div class="bank-box"><strong>Coordonnées bancaires</strong>
        <?php if (array_filter(SUBSCRIPTION_BANK_DETAILS)): ?><p><?= htmlspecialchars(SUBSCRIPTION_BANK_DETAILS['beneficiaire'], ENT_QUOTES, 'UTF-8') ?><br><?= htmlspecialchars(SUBSCRIPTION_BANK_DETAILS['banque'], ENT_QUOTES, 'UTF-8') ?><br>RIB : <?= htmlspecialchars(SUBSCRIPTION_BANK_DETAILS['rib'], ENT_QUOTES, 'UTF-8') ?></p><?php else: ?><p>Les coordonnées bancaires du parking doivent être renseignées dans <code>config/subscriptions.php</code>.</p><?php endif; ?>
      </div>
      <label>Référence du virement<input name="reference_transaction" maxlength="190" value="<?= htmlspecialchars((string) ($_POST['reference_transaction'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" autocomplete="off"><?= !empty($errors['reference_transaction']) ? '<span class="sub-field-error">'.htmlspecialchars($errors['reference_transaction'], ENT_QUOTES, 'UTF-8').'</span>' : '' ?></label>
      <label>Justificatif (PDF, JPEG ou PNG, 4 Mo max.)<input type="file" name="justificatif" accept="application/pdf,image/jpeg,image/png"><?= !empty($errors['justificatif']) ? '<span class="sub-field-error">'.htmlspecialchars($errors['justificatif'], ENT_QUOTES, 'UTF-8').'</span>' : '' ?></label>
    </div>
    <div class="payment-details" data-payment-details="sur_place" hidden><p class="sub-note">Votre demande sera enregistrée en attente. L’abonnement sera activé après confirmation du règlement par l’administration.</p></div>
    <button class="sub-cta" type="submit">Confirmer et continuer</button>
  </form>
</section>
<?php $content = ob_get_clean(); $title = 'Paiement abonnement · Parkini'; require __DIR__ . '/layout.php';
