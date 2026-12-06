<?php
/** views/partials/reservation_fields.php - Champs du formulaire réservation (BO : modale d'ajout + page de modification).
 *  Expects: $e, $errors, $parkings, $isEdit, $idParking, $nomClient, $place, $debut, $fin, $mode, $paiement */
?>
    <label for="id_parking">Parking</label>
    <select id="id_parking" name="id_parking"<?= field_attrs($errors, 'id_parking') ?>>
      <option value="">-- Choisir --</option>
      <?php foreach ($parkings as $p): /** @var ParkingModel $p */ ?>
        <option value="<?= $p->getId() ?>" data-tarif="<?= $e($p->getTarifHoraire()) ?>" data-places="<?= $p->getNombrePlaces() ?>" <?= (string) $idParking === (string) $p->getId() ? 'selected' : '' ?>>
          <?= $e($p->getNom()) ?> (<?= number_format($p->getTarifHoraire(), 3, '.', '') ?> DT/h)
        </option>
      <?php endforeach; ?>
    </select>
    <?= field_error($errors, 'id_parking') ?>
    <label for="nom_client">Nom du client</label>
    <input type="text" id="nom_client" name="nom_client" value="<?= $e($nomClient) ?>"<?= field_attrs($errors, 'nom_client') ?>>
    <?= field_error($errors, 'nom_client') ?>
    <label for="numero_place">Numéro de place</label>
    <input type="text" inputmode="numeric" id="numero_place" name="numero_place" value="<?= $e($place) ?>"<?= field_attrs($errors, 'numero_place') ?>>
    <?= field_error($errors, 'numero_place') ?>
    <label for="date_debut">Date et heure de début</label>
    <input type="datetime-local" id="date_debut" name="date_debut" value="<?= $e($debut) ?>"<?= field_attrs($errors, 'date_debut') ?>>
    <?= field_error($errors, 'date_debut') ?>
    <label for="date_fin">Date et heure de fin</label>
    <input type="datetime-local" id="date_fin" name="date_fin" value="<?= $e($fin) ?>"<?= field_attrs($errors, 'date_fin') ?>>
    <?= field_error($errors, 'date_fin') ?>
    <label for="mode_paiement">Mode de paiement</label>
    <select id="mode_paiement" name="mode_paiement"<?= field_attrs($errors, 'mode_paiement') ?>>
      <?php foreach (['carte' => 'Carte bancaire', 'especes' => 'Espèces'] as $k => $l): ?>
        <option value="<?= $k ?>" <?= $mode === $k ? 'selected' : '' ?>><?= $l ?></option>
      <?php endforeach; ?>
    </select>
    <?= field_error($errors, 'mode_paiement') ?>
    <label for="statut_paiement">Statut du paiement</label>
    <select id="statut_paiement" name="statut_paiement"<?= field_attrs($errors, 'statut_paiement') ?>>
      <?php foreach (['en_attente' => 'En attente', 'paye' => 'Payé'] + ($isEdit ? ['rembourse' => 'Remboursé'] : []) as $k => $l): ?>
        <option value="<?= $k ?>" <?= $paiement === $k ? 'selected' : '' ?>><?= $l ?></option>
      <?php endforeach; ?>
    </select>
    <?= field_error($errors, 'statut_paiement') ?>
