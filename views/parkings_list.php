<?php
/** views/parkings_list.php - BO : liste des parkings. Expects: $user, $parkings, $csrfToken, $flash */
require_once __DIR__ . '/../includes/form_helpers.php';
ob_start();
$errors    = $errors ?? [];
$old       = $old ?? [];
$modalOpen = !empty($modalOpen);
$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$labels = ['ouvert' => 'Ouvert', 'ferme' => 'Fermé', 'complet' => 'Complet'];
?>
<?php if (!empty($flash)): ?>
  <div class="alert alert-<?= $e($flash['type']) ?>"><?= $e($flash['message']) ?></div>
<?php endif; ?>
<div class="card">
  <div class="card-head">
    <h2>Parkings (<?= count($parkings) ?>)</h2>
    <a class="btn btn-primary" href="index.php?action=parking_create" data-modal-open="parking-modal">+ Ajouter un parking</a>
  </div>
  <table>
    <thead><tr><th scope="col">ID</th><th scope="col">Nom</th><th scope="col">Adresse</th><th scope="col">Places</th><th scope="col">Tarif / h</th><th scope="col">Statut</th><th scope="col">Actions</th></tr></thead>
    <tbody>
    <?php if (!$parkings): ?>
      <tr><td colspan="7">Aucun parking pour le moment.</td></tr>
    <?php endif; ?>
    <?php foreach ($parkings as $p): /** @var ParkingModel $p */ ?>
      <tr>
        <td><?= $p->getId() ?></td>
        <td><?= $e($p->getNom()) ?></td>
        <td><?= $e($p->getAdresse()) ?></td>
        <td><?= $p->getPlacesDisponibles() ?> / <?= $p->getNombrePlaces() ?></td>
        <td><?= number_format($p->getTarifHoraire(), 3, '.', ' ') ?> DT</td>
        <td><span class="badge st-<?= $e($p->getStatut()) ?>"><?= $e($labels[$p->getStatut()] ?? $p->getStatut()) ?></span></td>
        <td class="actions">
          <a class="btn btn-light" href="index.php?action=parking_edit&id=<?= $p->getId() ?>">Modifier</a>
          <form method="POST" action="index.php?action=parking_delete" class="inline" data-confirm="Supprimer ce parking ?">
            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
            <input type="hidden" name="id" value="<?= $p->getId() ?>">
            <button type="submit" class="btn btn-danger">Supprimer</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<!-- Formulaire d'ajout : s'ouvre dans la même fenêtre (modale) -->
<div class="modal" id="parking-modal" role="dialog" aria-modal="true" aria-labelledby="parking-modal-title" hidden<?= $modalOpen ? ' data-open="1"' : '' ?>>
  <div class="modal-box">
    <button type="button" class="modal-close" data-modal-close aria-label="Fermer">&times;</button>
    <h2 id="parking-modal-title">Ajouter un parking</h2>
    <?php if (!empty($errors['general'])): ?>
      <div class="alert alert-error"><?= $e($errors['general']) ?></div>
    <?php endif; ?>
    <form method="POST" action="index.php?action=parking_create" class="form" id="parking-form" data-validate="parking" novalidate>
      <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
      <label for="nom">Nom</label>
      <input type="text" id="nom" name="nom" value="<?= $e($old['nom'] ?? '') ?>"<?= field_attrs($errors, 'nom') ?>>
      <?= field_error($errors, 'nom') ?>
      <label for="adresse">Adresse</label>
      <input type="text" id="adresse" name="adresse" value="<?= $e($old['adresse'] ?? '') ?>"<?= field_attrs($errors, 'adresse') ?>>
      <?= field_error($errors, 'adresse') ?>
      <label for="nombre_places">Nombre de places</label>
      <input type="text" inputmode="numeric" id="nombre_places" name="nombre_places" value="<?= $e($old['nombre_places'] ?? '') ?>"<?= field_attrs($errors, 'nombre_places') ?>>
      <?= field_error($errors, 'nombre_places') ?>
      <label for="tarif_horaire">Tarif horaire (DT)</label>
      <input type="text" inputmode="decimal" id="tarif_horaire" name="tarif_horaire" value="<?= $e($old['tarif_horaire'] ?? '') ?>"<?= field_attrs($errors, 'tarif_horaire') ?>>
      <?= field_error($errors, 'tarif_horaire') ?>
      <label for="statut">Statut</label>
      <select id="statut" name="statut"<?= field_attrs($errors, 'statut') ?>>
        <?php foreach (['ouvert' => 'Ouvert', 'ferme' => 'Fermé', 'complet' => 'Complet'] as $k => $l): ?>
          <option value="<?= $k ?>" <?= ($old['statut'] ?? 'ouvert') === $k ? 'selected' : '' ?>><?= $l ?></option>
        <?php endforeach; ?>
      </select>
      <?= field_error($errors, 'statut') ?>
      <div class="actions">
        <button type="submit" class="btn btn-primary">Créer le parking</button>
        <button type="button" class="btn btn-light" data-modal-close>Annuler</button>
      </div>
    </form>
  </div>
</div>
<script src="assets/js/form-errors.js"></script>
<script src="assets/js/module3.js"></script>
<script src="assets/js/modal.js"></script>
<?php
$content = ob_get_clean();
$title = 'Parkings';
$activePage = 'parkings';
require __DIR__ . '/layout_admin.php';
