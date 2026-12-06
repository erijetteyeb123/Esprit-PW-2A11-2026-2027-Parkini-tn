<?php
/** views/parkings_form.php - BO : ajout + modification. Expects: $user, $target (ParkingModel|null), $errors, $old, $csrfToken */
require_once __DIR__ . '/../includes/form_helpers.php';
ob_start();
$errors = $errors ?? [];
$old    = $old ?? [];
$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$isEdit  = $target !== null;
$nom     = $old['nom']           ?? ($isEdit ? $target->getNom() : '');
$adresse = $old['adresse']       ?? ($isEdit ? $target->getAdresse() : '');
$places  = $old['nombre_places'] ?? ($isEdit ? $target->getNombrePlaces() : '');
$tarif   = $old['tarif_horaire'] ?? ($isEdit ? $target->getTarifHoraire() : '');
$statut  = $old['statut']        ?? ($isEdit ? $target->getStatut() : 'ouvert');
$action  = $isEdit ? 'index.php?action=parking_edit&id=' . $target->getId() : 'index.php?action=parking_create';
?>
<div class="card" style="max-width:560px">
  <h2><?= $isEdit ? 'Modifier le parking #' . $target->getId() : 'Ajouter un parking' ?></h2>
  <?php if (!empty($errors['general'])): ?>
    <div class="alert alert-error"><?= $e($errors['general']) ?></div>
  <?php endif; ?>
  <form method="POST" action="<?= $e($action) ?>" class="form" id="parking-form" data-validate="parking" novalidate>
    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
    <label for="nom">Nom</label>
    <input type="text" id="nom" name="nom" value="<?= $e($nom) ?>"<?= field_attrs($errors, 'nom') ?>>
    <?= field_error($errors, 'nom') ?>
    <label for="adresse">Adresse</label>
    <input type="text" id="adresse" name="adresse" value="<?= $e($adresse) ?>"<?= field_attrs($errors, 'adresse') ?>>
    <?= field_error($errors, 'adresse') ?>
    <label for="nombre_places">Nombre de places</label>
    <input type="text" inputmode="numeric" id="nombre_places" name="nombre_places" value="<?= $e($places) ?>"<?= field_attrs($errors, 'nombre_places') ?>>
    <?= field_error($errors, 'nombre_places') ?>
    <label for="tarif_horaire">Tarif horaire (DT)</label>
    <input type="text" inputmode="decimal" id="tarif_horaire" name="tarif_horaire" value="<?= $e($tarif) ?>"<?= field_attrs($errors, 'tarif_horaire') ?>>
    <?= field_error($errors, 'tarif_horaire') ?>
    <label for="statut">Statut</label>
    <select id="statut" name="statut"<?= field_attrs($errors, 'statut') ?>>
      <?php foreach (['ouvert' => 'Ouvert', 'ferme' => 'Fermé', 'complet' => 'Complet'] as $k => $l): ?>
        <option value="<?= $k ?>" <?= $statut === $k ? 'selected' : '' ?>><?= $l ?></option>
      <?php endforeach; ?>
    </select>
    <?= field_error($errors, 'statut') ?>
    <div class="actions">
      <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Enregistrer' : 'Créer le parking' ?></button>
      <a class="btn btn-light" href="index.php?action=parkings">Annuler</a>
    </div>
  </form>
</div>
<script src="assets/js/form-errors.js"></script>
<script src="assets/js/module3.js"></script>
<?php
$content = ob_get_clean();
$title = $isEdit ? 'Modifier un parking' : 'Ajouter un parking';
$activePage = 'parkings';
require __DIR__ . '/layout_admin.php';
