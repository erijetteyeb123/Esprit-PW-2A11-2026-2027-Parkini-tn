<?php
// Carte pour choisir la position (cliquer, ou glisser le marqueur). Variables attendues :
//   $idLat, $idLng, $idParking : id des champs du formulaire ; $parkingsConnus : voir BaseController::parkingsConnus()
$parkingsCoord = [];
foreach ($parkingsConnus as $nomParking => $coord) {
    if ($coord !== null) {
        $parkingsCoord[$nomParking] = $coord;
    }
}
?>
<div class="carte-selecteur full" data-champ-lat="<?= e($idLat) ?>" data-champ-lng="<?= e($idLng) ?>" data-champ-parking="<?= e($idParking) ?>"
     data-parkings="<?= e(json_encode($parkingsCoord, JSON_UNESCAPED_UNICODE)) ?>">
    <div class="carte-choix" role="application" aria-label="Carte : cliquez pour choisir la position"></div>
    <div class="carte-actions">
        <button type="button" class="btn btn-light" data-carte-ma-position>Utiliser ma position</button>
        <span class="carte-aide">Cliquez sur la carte ou glissez le marqueur ; choisir un parking connu place la carte à son emplacement.</span>
    </div>
    <div class="carte-message" role="status" aria-live="polite"></div>
</div>
<datalist id="liste-parkings">
    <?php foreach (array_keys($parkingsConnus) as $nomParking): ?>
        <option value="<?= e($nomParking) ?>"></option>
    <?php endforeach; ?>
</datalist>
