<?php
/** views/reservation_new.php - FO : réserver une place (avec plan graphique du parking dans la même page).
 *  Expects: $parkings, $errors, $old, $csrfToken, $loyalty (bool), $plans (id_parking => plan), optional $guide (mode guidage après confirmation), $flash */
require_once __DIR__ . '/../includes/form_helpers.php';
ob_start();
$errors = $errors ?? [];
$old    = $old ?? [];
$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$plans = $plans ?? [];
$guide = $guide ?? null;
$jsonAttr = fn($v) => htmlspecialchars((string) json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8');
$legend = function () { ?>
    <div class="plan-legend" aria-label="Légende du plan">
      <span><img src="assets/img/parking/normal.png" alt="" width="16" height="27"> Libre</span>
      <span><img src="assets/img/parking/bleu.png" alt="" width="16" height="27"> Sélectionnée (votre choix)</span>
      <span><img src="assets/img/parking/rouge.png" alt="" width="16" height="27"> Réservée</span>
    </div>
<?php };
?>
<?php if ($guide): /** @var ReservationModel $gr */ $gr = $guide['reservation']; $gplan = $guide['plan'];
  $gfmt   = fn(string $d) => date('d/m/Y H:i', strtotime($d));
  $gLabel = (string) $gr->getNumeroPlace();   // nom de la place sur le plan (A05...), sinon son numéro
  foreach (($gplan['slots'] ?? []) as $sl) {
      if ($sl['n'] === $gr->getNumeroPlace()) { $gLabel = $sl['l']; break; }
  } ?>
<div class="container xwide resa-page">
  <h1>Votre place est réservée</h1>
  <p class="tagline">Suivez le chemin affiché sur le plan : de l'entrée du parking jusqu'à votre place.</p>
  <?php if (!empty($flash)): ?>
    <div class="alert alert-<?= $e($flash['type']) ?>"><?= $e($flash['message']) ?></div>
  <?php endif; ?>
  <p class="guide-summary">
    <strong><?= $e($gr->getParkingNom()) ?></strong> &middot; place
    <strong><?= $e($gLabel) ?></strong>
    (n° <?= $gr->getNumeroPlace() ?>) &middot; <?= $e($gfmt($gr->getDateDebut())) ?> &rarr; <?= $e($gfmt($gr->getDateFin())) ?>
  </p>
  <?php if ($gplan): ?>
    <?php $legend(); ?>
    <div class="plan-section plan-guide" id="plan-guide"
         data-plans="<?= $jsonAttr([$gr->getIdParking() => $gplan]) ?>"
         data-id-parking="<?= $gr->getIdParking() ?>" data-guide-place="<?= $gr->getNumeroPlace() ?>"
         data-debut="<?= $e(date('Y-m-d\TH:i', strtotime($gr->getDateDebut()))) ?>" data-fin="<?= $e(date('Y-m-d\TH:i', strtotime($gr->getDateFin()))) ?>"
         data-status-url="index.php?action=parking_places">
      <div class="plan-canvas" id="plan-canvas"></div>
      <p class="plan-info" id="plan-info" aria-live="polite"></p>
    </div>
  <?php else: ?>
    <div class="alert alert-error">Aucun plan graphique n'est disponible pour ce parking.</div>
  <?php endif; ?>
  <div class="guide-actions">
    <?php if ($gr->getModePaiement() === 'carte' && $gr->getRefPaiement() !== null && $gr->getTicketToken() !== null): ?>
      <a class="btn-cta" href="index.php?action=receipt&amp;id=<?= $gr->getId() ?>">Voir mon reçu / QR code</a>
    <?php endif; ?>
    <a class="btn-cta" href="index.php?action=my_reservations">Mes réservations</a>
    <a class="btn-cta" href="index.php?action=reservation_new">Nouvelle réservation</a>
  </div>
</div>
<script src="assets/js/module3.js"></script>
<?php else: ?>
<div class="container xwide resa-page">
  <h1>Réserver une place</h1>
  <p class="tagline">Le montant est calculé automatiquement (toute heure entamée est due). Choisissez une place libre : elle devient bleue ; elle passe au rouge dès que la réservation est enregistrée.</p>
  <?php if (!empty($errors['general'])): ?>
    <div class="alert alert-error"><?= $e($errors['general']) ?></div>
  <?php endif; ?>
  <?php if (!empty($loyalty)): ?>
    <div class="alert alert-success" data-keep>Fidélité : <?= (int) ReservationController::FIDELITE_PCT ?>% de remise appliquée sur votre réservation.</div>
  <?php endif; ?>
  <form method="POST" action="index.php?action=reservation_new" id="reservation-form" data-validate="reservation" data-discount="<?= !empty($loyalty) ? (int) ReservationController::FIDELITE_PCT : 0 ?>" novalidate>
    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
    <label for="id_parking">Parking</label>
    <select id="id_parking" name="id_parking"<?= field_attrs($errors, 'id_parking') ?>>
      <option value="">-- Choisir un parking --</option>
      <?php foreach ($parkings as $p): /** @var ParkingModel $p */
        $disabled = $p->getPlacesDisponibles() <= 0 || $p->getStatut() !== 'ouvert'; ?>
        <option value="<?= $p->getId() ?>" data-tarif="<?= $e($p->getTarifHoraire()) ?>" data-places="<?= $p->getNombrePlaces() ?>"
          <?= (string) ($old['id_parking'] ?? '') === (string) $p->getId() ? 'selected' : '' ?> <?= $disabled ? 'disabled' : '' ?>>
          <?= $e($p->getNom()) ?> - <?= number_format($p->getTarifHoraire(), 3, '.', '') ?> DT/h (<?= $p->getPlacesDisponibles() ?> libres)
        </option>
      <?php endforeach; ?>
    </select>
    <?= field_error($errors, 'id_parking') ?>
    <?php if ($plans): ?>
    <div class="plan-section" id="plan-section" hidden
         data-plans="<?= $jsonAttr($plans) ?>" data-status-url="index.php?action=parking_places">
      <p class="plan-help">Plan du parking : cliquez sur une place <strong>libre</strong> pour la sélectionner (elle devient <strong>bleue</strong>). Un chemin s'affiche depuis l'entrée. Les places <strong>rouges</strong> sont déjà réservées.</p>
      <?php $legend(); ?>
      <div class="plan-canvas" id="plan-canvas"></div>
      <p class="plan-info" id="plan-info" aria-live="polite"></p>
    </div>
    <?php endif; ?>
    <label for="numero_place">Numéro de place (facultatif : attribuée automatiquement si vide)</label>
    <input type="text" inputmode="numeric" id="numero_place" name="numero_place" value="<?= $e($old['numero_place'] ?? '') ?>"<?= field_attrs($errors, 'numero_place') ?>>
    <?= field_error($errors, 'numero_place') ?>
    <?php foreach (['date_debut' => ['Début', 'début'], 'date_fin' => ['Fin', 'fin']] as $k => $lbl):
      $val = (string) ($old[$k] ?? ''); $vd = substr($val, 0, 10); $vh = strlen($val) >= 16 ? substr($val, 11, 5) : ''; ?>
    <div class="dt-row" role="group" aria-label="<?= $e($lbl[0]) ?> de la réservation">
      <div class="dt-col">
        <label for="<?= $k ?>_d">Date <?= $e($lbl[1]) ?></label>
        <input type="date" id="<?= $k ?>_d" name="<?= $k ?>_d" value="<?= $e($vd) ?>" data-part="<?= $k ?>"<?= !empty($errors[$k]) ? ' class="has-error" aria-invalid="true"' : '' ?>>
      </div>
      <div class="dt-col">
        <label for="<?= $k ?>_h">Heure <?= $e($lbl[1]) ?></label>
        <input type="time" id="<?= $k ?>_h" name="<?= $k ?>_h" value="<?= $e($vh) ?>" data-part="<?= $k ?>"<?= !empty($errors[$k]) ? ' class="has-error" aria-invalid="true"' : '' ?>>
      </div>
    </div>
    <input type="hidden" id="<?= $k ?>" name="<?= $k ?>" value="<?= $e($val) ?>" data-group="<?= $k ?>">
    <?= field_error($errors, $k) ?>
    <?php endforeach; ?>
    <label for="mode_paiement">Mode de paiement</label>
    <select id="mode_paiement" name="mode_paiement"<?= field_attrs($errors, 'mode_paiement') ?>>
      <?php foreach (['carte' => 'Paiement en ligne (facture + carte bancaire virtuelle : aucun débit réel)', 'especes' => 'Espèces (à régler sur place)'] as $k => $l): ?>
        <option value="<?= $k ?>" <?= (($old['mode_paiement'] ?? 'carte') === $k) ? 'selected' : '' ?>><?= $l ?></option>
      <?php endforeach; ?>
    </select>
    <?= field_error($errors, 'mode_paiement') ?>
    <p class="estimate" id="estimate" aria-live="polite"></p>
    <button type="submit">Confirmer la réservation</button>
  </form>
  <div class="switch-link"><a href="index.php?action=parkings_front">&larr; Retour aux parkings</a></div>
</div>
<script src="assets/js/form-errors.js"></script>
<script src="assets/js/module3.js"></script>
<?php endif; ?>
<?php
$content = ob_get_clean();
$title = 'Réserver - Parkini TN';
require __DIR__ . '/layout.php';
