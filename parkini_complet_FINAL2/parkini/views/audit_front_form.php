<?php
/** views/audit_front_form.php - Frontoffice : l'utilisateur crée / modifie son audit
 *  Expects: $user, $entretien (EntretienModel), $target (AuditModel|null), $errors, $old, $csrfToken */
require_once __DIR__ . '/../includes/form_helpers.php';
require_once __DIR__ . '/../includes/audit_helpers.php';
ob_start();
$errors = $errors ?? [];
$old    = $old ?? [];
$isEdit = $target !== null;
$v = fn(string $k, $default = '') => $old[$k] ?? $default;
$date = $v('date_audit', $isEdit ? $target->getDateAudit() : date('Y-m-d'));
$note = $v('note', $isEdit ? $target->getNote() : '');
$conf = $v('conformite', $isEdit ? $target->getConformite() : 'conforme');
$obs  = $v('observations', $isEdit ? $target->getObservations() : '');
$act  = $v('actions_correctives', $isEdit ? $target->getActionsCorrectives() : '');
$formAction = $isEdit ? 'index.php?action=audit_my_edit&id=' . $target->getId() : 'index.php?action=audit_my_create&id_entretien=' . $entretien->getId();
?>
<div class="container wide">
  <h1><?= $isEdit ? 'Edit my audit' : 'Add my audit' ?></h1>
  <p class="tagline">Maintenance: <strong><?= h($entretien->getTitre()) ?></strong> &middot; <?= h($entretien->getZone()) ?> &middot; <?= h($entretien->getDateEntretien()) ?><br>Auditor: <?= h($user->getUsername()) ?></p>
  <?php if (!empty($errors['general'])): ?><div class="alert alert-error"><?= h($errors['general']) ?></div><?php endif; ?>
  <?php if (!empty($errors['id_entretien'])): ?><div class="alert alert-error"><?= h($errors['id_entretien']) ?></div><?php endif; ?>
  <form method="POST" action="<?= h($formAction) ?>" novalidate>
    <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
    <input type="hidden" name="id_entretien" value="<?= $entretien->getId() ?>">
    <label for="date_audit">Audit date</label>
    <input type="date" id="date_audit" name="date_audit" value="<?= h($date) ?>"<?= field_attrs($errors, 'date_audit') ?>>
    <?= field_error($errors, 'date_audit') ?>

    <label for="note">Score (0 - <?= AuditModel::NOTE_MAX ?>)</label>
    <input type="number" id="note" name="note" min="0" max="<?= AuditModel::NOTE_MAX ?>" step="1" value="<?= h($note) ?>"<?= field_attrs($errors, 'note') ?>>
    <?= field_error($errors, 'note') ?>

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

    <button type="submit"><?= $isEdit ? 'Save changes' : 'Submit my audit' ?></button>
  </form>
  <div class="switch-link"><a href="index.php?action=maintenance_show&id=<?= $entretien->getId() ?>">Cancel</a></div>
</div>
<script src="assets/js/form-errors.js"></script>
<?php
$content = ob_get_clean();
$title = ($isEdit ? 'Edit my audit' : 'Add my audit') . ' - Parkini TN';
require __DIR__ . '/layout.php';
