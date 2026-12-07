<?php
/** views/entretiens_form.php - Ajout + modification
 *  Expects: $user, $target (EntretienModel|null), $errors, $old, $csrfToken */
require_once __DIR__ . '/../includes/form_helpers.php';
require_once __DIR__ . '/../includes/audit_helpers.php';
ob_start();
$errors = $errors ?? [];
$old    = $old ?? [];
$isEdit = $target !== null;
$v = fn(string $k, $default = '') => $old[$k] ?? $default;
$titre  = $v('titre', $isEdit ? $target->getTitre() : '');
$type   = $v('type_entretien', $isEdit ? $target->getType() : 'preventif');
$zone   = $v('zone', $isEdit ? $target->getZone() : '');
$desc   = $v('description', $isEdit ? $target->getDescription() : '');
$date   = $v('date_entretien', $isEdit ? $target->getDateEntretien() : date('Y-m-d'));
$tech   = $v('technicien', $isEdit ? $target->getTechnicien() : '');
$cout   = $v('cout', $isEdit ? number_format($target->getCout(), 2, '.', '') : '0');
$statut = $v('statut', $isEdit ? $target->getStatut() : 'planifie');
$formAction = $isEdit ? 'index.php?action=entretien_edit&id=' . $target->getId() : 'index.php?action=entretien_create';
?>
<div class="card" style="max-width:640px">
  <h2><?= $isEdit ? 'Edit maintenance #' . $target->getId() : 'Add a maintenance' ?></h2>
  <?php if (!empty($errors['general'])): ?>
    <div class="alert alert-error"><?= h($errors['general']) ?></div>
  <?php endif; ?>
  <form method="POST" action="<?= h($formAction) ?>" class="form" novalidate>
    <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
    <label for="titre">Title</label>
    <input type="text" id="titre" name="titre" maxlength="120" value="<?= h($titre) ?>"<?= field_attrs($errors, 'titre') ?>>
    <?= field_error($errors, 'titre') ?>

    <label for="type_entretien">Type</label>
    <select id="type_entretien" name="type_entretien"<?= field_attrs($errors, 'type_entretien') ?>>
      <?php foreach (EntretienModel::TYPES as $k => $label): ?>
        <option value="<?= h($k) ?>" <?= $type === $k ? 'selected' : '' ?>><?= h($label) ?></option>
      <?php endforeach; ?>
    </select>
    <?= field_error($errors, 'type_entretien') ?>

    <label for="zone">Zone</label>
    <input type="text" id="zone" name="zone" maxlength="100" value="<?= h($zone) ?>" placeholder="e.g. Parking A - Level 1"<?= field_attrs($errors, 'zone') ?>>
    <?= field_error($errors, 'zone') ?>

    <label for="description">Description (optional)</label>
    <textarea id="description" name="description" rows="3" maxlength="1000"<?= field_attrs($errors, 'description') ?>><?= h($desc) ?></textarea>
    <?= field_error($errors, 'description') ?>

    <div class="form-row">
      <div>
        <label for="date_entretien">Date</label>
        <input type="date" id="date_entretien" name="date_entretien" value="<?= h($date) ?>"<?= field_attrs($errors, 'date_entretien') ?>>
        <?= field_error($errors, 'date_entretien') ?>
      </div>
      <div>
        <label for="cout">Cost (TND)</label>
        <input type="text" inputmode="decimal" id="cout" name="cout" value="<?= h($cout) ?>"<?= field_attrs($errors, 'cout') ?>>
        <?= field_error($errors, 'cout') ?>
      </div>
    </div>

    <label for="technicien">Technician</label>
    <input type="text" id="technicien" name="technicien" maxlength="100" value="<?= h($tech) ?>"<?= field_attrs($errors, 'technicien') ?>>
    <?= field_error($errors, 'technicien') ?>

    <label for="statut">Status</label>
    <select id="statut" name="statut"<?= field_attrs($errors, 'statut') ?>>
      <?php foreach (EntretienModel::STATUTS as $k => $label): ?>
        <option value="<?= h($k) ?>" <?= $statut === $k ? 'selected' : '' ?>><?= h($label) ?></option>
      <?php endforeach; ?>
    </select>
    <?= field_error($errors, 'statut') ?>

    <div class="actions">
      <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Save changes' : 'Create maintenance' ?></button>
      <a class="btn btn-light" href="index.php?action=entretiens">Cancel</a>
    </div>
  </form>
</div>
<script src="assets/js/form-errors.js"></script>
<?php
$content = ob_get_clean();
$title = $isEdit ? 'Edit maintenance' : 'Add maintenance';
$activePage = 'entretiens';
require __DIR__ . '/layout_admin.php';
