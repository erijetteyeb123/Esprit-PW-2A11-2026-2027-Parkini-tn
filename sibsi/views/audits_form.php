<?php
/** views/audits_form.php - Ajout + modification
 *  Expects: $user, $target (AuditModel|null), $errors, $old, $csrfToken, $choices (id => libellé entretien) */
require_once __DIR__ . '/../includes/form_helpers.php';
require_once __DIR__ . '/../includes/audit_helpers.php';
ob_start();
$errors = $errors ?? [];
$old    = $old ?? [];
$isEdit = $target !== null;
$v = fn(string $k, $default = '') => $old[$k] ?? $default;
$idE   = (int) $v('id_entretien', $isEdit ? $target->getIdEntretien() : 0);
$date  = $v('date_audit', $isEdit ? $target->getDateAudit() : date('Y-m-d'));
$aud   = $v('auditeur', $isEdit ? $target->getAuditeur() : '');
$note  = $v('note', $isEdit ? $target->getNote() : '');
$conf  = $v('conformite', $isEdit ? $target->getConformite() : 'conforme');
$obs   = $v('observations', $isEdit ? $target->getObservations() : '');
$act   = $v('actions_correctives', $isEdit ? $target->getActionsCorrectives() : '');
$formAction = $isEdit ? 'index.php?action=audit_edit&id=' . $target->getId() : 'index.php?action=audit_create';
?>
<div class="card" style="max-width:640px">
  <h2><?= $isEdit ? 'Edit audit #' . $target->getId() : 'Add an audit' ?></h2>
  <?php if (!empty($errors['general'])): ?>
    <div class="alert alert-error"><?= h($errors['general']) ?></div>
  <?php endif; ?>
  <?php if (!$choices): ?>
    <div class="alert alert-error">No maintenance exists yet. <a class="plain-link" href="index.php?action=entretien_create">Create one first</a>.</div>
  <?php endif; ?>
  <form method="POST" action="<?= h($formAction) ?>" class="form" novalidate>
    <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
    <label for="id_entretien">Maintenance</label>
    <select id="id_entretien" name="id_entretien"<?= field_attrs($errors, 'id_entretien') ?>>
      <option value="">- Select a maintenance -</option>
      <?php foreach ($choices as $id => $label): ?>
        <option value="<?= (int) $id ?>" <?= $idE === (int) $id ? 'selected' : '' ?>><?= h($label) ?></option>
      <?php endforeach; ?>
    </select>
    <?= field_error($errors, 'id_entretien') ?>

    <div class="form-row">
      <div>
        <label for="date_audit">Audit date</label>
        <input type="date" id="date_audit" name="date_audit" value="<?= h($date) ?>"<?= field_attrs($errors, 'date_audit') ?>>
        <?= field_error($errors, 'date_audit') ?>
      </div>
      <div>
        <label for="note">Score (0 - <?= AuditModel::NOTE_MAX ?>)</label>
        <input type="number" id="note" name="note" min="0" max="<?= AuditModel::NOTE_MAX ?>" step="1" value="<?= h($note) ?>"<?= field_attrs($errors, 'note') ?>>
        <?= field_error($errors, 'note') ?>
      </div>
    </div>

    <label for="auditeur">Auditor</label>
    <input type="text" id="auditeur" name="auditeur" maxlength="100" value="<?= h($aud) ?>"<?= field_attrs($errors, 'auditeur') ?>>
    <?= field_error($errors, 'auditeur') ?>

    <label for="conformite">Result</label>
    <select id="conformite" name="conformite"<?= field_attrs($errors, 'conformite') ?>>
      <?php foreach (AuditModel::CONFORMITES as $k => $label): ?>
        <option value="<?= h($k) ?>" <?= $conf === $k ? 'selected' : '' ?>><?= h($label) ?></option>
      <?php endforeach; ?>
    </select>
    <?= field_error($errors, 'conformite') ?>

    <label for="observations">Observations</label>
    <textarea id="observations" name="observations" rows="4" maxlength="1000"<?= field_attrs($errors, 'observations') ?>><?= h($obs) ?></textarea>
    <?= field_error($errors, 'observations') ?>

    <label for="actions_correctives">Corrective actions (required if non-compliant)</label>
    <textarea id="actions_correctives" name="actions_correctives" rows="3" maxlength="1000"<?= field_attrs($errors, 'actions_correctives') ?>><?= h($act) ?></textarea>
    <?= field_error($errors, 'actions_correctives') ?>

    <div class="actions">
      <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Save changes' : 'Create audit' ?></button>
      <a class="btn btn-light" href="index.php?action=audits">Cancel</a>
    </div>
  </form>
</div>
<script src="assets/js/form-errors.js"></script>
<?php
$content = ob_get_clean();
$title = $isEdit ? 'Edit audit' : 'Add audit';
$activePage = 'audits';
require __DIR__ . '/layout_admin.php';
