<?php
/** views/parkings_front.php - FO : consulter les parkings (aperçu du plan au survol). Expects: $parkings, $ratings, $q, $onlyAvailable, $flash */
ob_start();
$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$labels = ['ouvert' => 'Ouvert', 'complet' => 'Complet'];
?>
<div class="container xwide">
  <h1>Parkings</h1>
  <p class="tagline">Choisissez votre parking et réservez votre place.</p>
  <?php if (!empty($flash)): ?>
    <div class="alert alert-<?= $e($flash['type']) ?>"><?= $e($flash['message']) ?></div>
  <?php endif; ?>
  <form method="GET" action="index.php" class="filters-front">
    <input type="hidden" name="action" value="parkings_front">
    <input type="text" name="q" aria-label="Rechercher un parking" placeholder="Rechercher par nom ou adresse..." value="<?= $e($q) ?>">
    <label class="check"><input type="checkbox" name="dispo" value="1" <?= $onlyAvailable ? 'checked' : '' ?>> Places disponibles uniquement</label>
    <button type="submit" class="btn-cta">Rechercher</button>
  </form>
  <div class="parking-grid">
    <?php if (!$parkings): ?><p>Aucun parking trouvé.</p><?php endif; ?>
    <?php foreach ($parkings as $p): /** @var ParkingModel $p */
      $rt = $ratings[$p->getId()] ?? null; ?>
      <div class="parking-card">
        <div class="pc-head">
          <h3><?= $e($p->getNom()) ?></h3>
          <span class="badge st-<?= $e($p->getStatut()) ?>"><?= $e($labels[$p->getStatut()] ?? $p->getStatut()) ?></span>
        </div>
        <p class="pc-addr"><?= $e($p->getAdresse()) ?></p>
        <p class="pc-meta"><strong><?= number_format($p->getTarifHoraire(), 3, '.', ' ') ?> DT</strong> / heure &middot; <?= $p->getPlacesDisponibles() ?> / <?= $p->getNombrePlaces() ?> places libres</p>
        <p class="pc-rating"><?= $rt ? '★ ' . number_format($rt['moy'], 1) . ' (' . $rt['nb'] . ' avis)' : 'Pas encore d\'avis' ?></p>
        <?php if ($p->getPlacesDisponibles() > 0 && $p->getStatut() === 'ouvert'): ?>
          <a class="btn-cta" href="index.php?action=reservation_new&id_parking=<?= $p->getId() ?>">Réserver</a>
        <?php else: ?>
          <span class="muted-inline">Indisponible</span>
        <?php endif; ?>
        <?php if (!empty($enginsDispo[$p->getNom()])): ?>
          <p class="pc-meta"><a href="index.php?action=mm&amp;parking=<?= $e(rawurlencode($p->getNom())) ?>"><?= (int) $enginsDispo[$p->getNom()] ?> vélo(s) / trottinette(s) disponible(s)</a></p>
        <?php endif; ?>
        <?php $plan = $p->getPlan(); if ($plan): ?>
          <?php /* Aperçu du plan affiché au survol de la carte (CSS seulement) : même image de fond et mêmes places que la page de réservation */ ?>
          <div class="pk-preview" aria-hidden="true">
            <div class="pk-prev-title">Plan du parking <?= $e($plan['label']) ?> &middot; <?= count($plan['slots']) ?> places</div>
            <svg aria-hidden="true" focusable="false" viewBox="0 0 <?= (int) $plan['w'] ?> <?= (int) $plan['h'] ?>" role="img" aria-label="Plan du parking <?= $e($plan['label']) ?>">
              <image href="<?= $e($plan['bg']) ?>" x="0" y="0" width="<?= (int) $plan['w'] ?>" height="<?= (int) $plan['h'] ?>"/>
              <?php foreach ($plan['slots'] as $sl): ?>
                <image href="assets/img/parking/normal.png" x="-30" y="-51" width="60" height="102" transform="translate(<?= (int) $sl['x'] ?> <?= (int) $sl['y'] ?>) rotate(<?= (int) $sl['r'] ?>)"/>
              <?php endforeach; ?>
            </svg>
            <div class="pk-prev-note">Aperçu de l'emplacement des places. L'état en temps réel s'affiche à la réservation.</div>
          </div>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
</div>
<script src="assets/js/parking-preview.js?v=20"></script>
<?php
$content = ob_get_clean();
$title = 'Parkings - Parkini TN';
require __DIR__ . '/layout.php';
