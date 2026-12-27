<?php
/**
 * backoffice/bornes_list.php - Liste des bornes + fenêtre (modale) d'ajout / de modification.
 * Expects: $bornes (BorneModel[]), $csrfToken, $flash,
 *          $modal (null | ['mode' => 'create'|'edit', 'target' => BorneModel|null, 'errors' => [], 'old' => []])
 *
 * - Sans erreur : la fenêtre est remplie et ouverte par admin-ui.js (clic sur Ajouter / Modifier).
 * - Après un envoi avec erreurs : la page est rechargée avec la fenêtre déjà ouverte et les erreurs sous les champs.
 */
require_once __DIR__ . '/../../../includes/form_helpers.php';
ob_start();

$modal  = $modal ?? null;
$errors = $modal['errors'] ?? [];
$old    = $modal['old'] ?? [];
$target = $modal['target'] ?? null;
$isEdit = ($modal['mode'] ?? '') === 'edit';

$nomParking  = $old['nom_parking']       ?? ($target ? $target->getNomParking() : '');
$numero      = $old['numero_borne']      ?? ($target ? $target->getNumeroBorne() : '');
$typePrise   = $old['type_prise']        ?? ($target ? $target->getTypePrise() : 'Type 2');
$puissance   = $old['puissance_kw']      ?? ($target ? $target->getPuissanceKw() : '');
$tarif       = $old['tarif_kwh']         ?? ($target ? $target->getTarifKwh() : '');
$dateService = $old['date_mise_service'] ?? ($target ? $target->getDateMiseService() : date('Y-m-d'));
$statut      = $old['statut']            ?? ($target ? $target->getStatut() : 'disponible');
$formAction  = $isEdit ? 'index.php?action=rc_admin&p=borne_edit&id=' . $target->getId() : 'index.php?action=rc_admin&p=borne_create';
?>
<?php if (!empty($flash)): ?>
  <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>
<div class="card">
  <div class="card-head">
    <h2>Bornes (<?= count($bornes) ?>)</h2>
    <a class="btn btn-primary js-open-create" href="index.php?action=rc_admin&p=borne_create">
      <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>Ajouter une borne
    </a>
  </div>
  <table>
    <thead><tr><th scope="col">ID</th><th scope="col">Parking</th><th scope="col">N°</th><th scope="col">Prise</th><th scope="col">Puissance</th><th scope="col">Tarif / kWh</th><th scope="col">Mise en service</th><th scope="col">Statut</th><th scope="col">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($bornes as $b): /** @var BorneModel $b */
      $data = [
          'id'                => $b->getId(),
          'nom_parking'       => $b->getNomParking(),
          'numero_borne'      => $b->getNumeroBorne(),
          'type_prise'        => $b->getTypePrise(),
          'puissance_kw'      => $b->getPuissanceKw(),
          'tarif_kwh'         => $b->getTarifKwh(),
          'date_mise_service' => $b->getDateMiseService(),
          'statut'            => $b->getStatut(),
      ]; ?>
      <tr>
        <td><?= $b->getId() ?></td>
        <td><?= e($b->getNomParking()) ?></td>
        <td><?= e($b->getNumeroBorne()) ?></td>
        <td><?= e($b->getTypePrise()) ?></td>
        <td><?= e($b->getPuissanceKw()) ?> kW</td>
        <td><?= money($b->getTarifKwh()) ?></td>
        <td><?= e(date('d/m/Y', strtotime($b->getDateMiseService()))) ?></td>
        <td><span class="badge <?= badge_class($b->getStatut()) ?>"><?= e(statut_label($b->getStatut())) ?></span></td>
        <td class="actions">
          <a class="btn btn-light js-open-edit" href="index.php?action=rc_admin&p=borne_edit&id=<?= $b->getId() ?>" data-borne="<?= e(json_encode($data, JSON_UNESCAPED_UNICODE)) ?>">
            <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>Modifier
          </a>
          <form method="POST" action="index.php?action=rc_admin&p=borne_delete" class="inline"
                data-confirm="Voulez-vous vraiment supprimer cette borne ?"
                data-confirm-name="<?= e($b->getNumeroBorne() . ' · ' . $b->getNomParking()) ?>"
                data-confirm-btn="Supprimer">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="id" value="<?= $b->getId() ?>">
            <button type="submit" class="btn btn-danger">
              <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>Supprimer
            </button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$bornes): ?><tr><td colspan="9">Aucune borne pour le moment.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

<!-- ============ Fenêtre : ajouter / modifier une borne ============ -->
<div class="modal<?= $modal ? ' open' : '' ?>" id="borne-modal" role="dialog" aria-modal="true" aria-labelledby="borne-modal-title" aria-hidden="<?= $modal ? 'false' : 'true' ?>">
  <div class="modal-box">
    <div class="modal-head">
      <h2 id="borne-modal-title"><?= $isEdit ? 'Modifier la borne #' . $target->getId() : 'Ajouter une borne' ?></h2>
      <a class="modal-close js-close" href="index.php?action=rc_admin&p=borne_list" aria-label="Fermer">&times;</a>
    </div>
    <p class="modal-sub" id="borne-modal-sub"><?= $isEdit ? 'Modifiez les informations puis enregistrez.' : 'Renseignez les informations de la nouvelle borne.' ?></p>

    <?php if (!empty($errors['general'])): ?>
      <div class="alert alert-error"><?= e($errors['general']) ?></div>
    <?php endif; ?>

    <form method="POST" action="<?= e($formAction) ?>" class="form" id="borne-form" novalidate>
      <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
      <div class="form-grid">
        <div class="full">
          <label for="nom_parking">Nom du parking</label>
          <input type="text" id="nom_parking" name="nom_parking" maxlength="100" placeholder="Ex : Parking Centre Ville" value="<?= e($nomParking) ?>"<?= field_attrs($errors, 'nom_parking') ?>>
          <?= field_error($errors, 'nom_parking') ?>
        </div>
        <div>
          <label for="numero_borne">Numéro de borne</label>
          <input type="text" id="numero_borne" name="numero_borne" maxlength="20" placeholder="Ex : B01" value="<?= e($numero) ?>"<?= field_attrs($errors, 'numero_borne') ?>>
          <?= field_error($errors, 'numero_borne') ?>
        </div>
        <div>
          <label for="type_prise">Type de prise</label>
          <select id="type_prise" name="type_prise"<?= field_attrs($errors, 'type_prise') ?>>
            <?php foreach (TYPES_PRISE as $t): ?>
              <option value="<?= e($t) ?>" <?= $typePrise === $t ? 'selected' : '' ?>><?= e($t) ?></option>
            <?php endforeach; ?>
          </select>
          <?= field_error($errors, 'type_prise') ?>
        </div>
        <div>
          <label for="puissance_kw">Puissance (kW)</label>
          <input type="text" id="puissance_kw" name="puissance_kw" inputmode="decimal" placeholder="Ex : 22" value="<?= e($puissance) ?>"<?= field_attrs($errors, 'puissance_kw') ?>>
          <?= field_error($errors, 'puissance_kw') ?>
        </div>
        <div>
          <label for="tarif_kwh">Tarif par kWh (<?= DEVISE ?>)</label>
          <input type="text" id="tarif_kwh" name="tarif_kwh" inputmode="decimal" placeholder="Ex : 0,450" value="<?= e($tarif) ?>"<?= field_attrs($errors, 'tarif_kwh') ?>>
          <?= field_error($errors, 'tarif_kwh') ?>
        </div>
        <div>
          <label for="date_mise_service">Date de mise en service</label>
          <input type="date" id="date_mise_service" name="date_mise_service" value="<?= e($dateService) ?>"<?= field_attrs($errors, 'date_mise_service') ?>>
          <?= field_error($errors, 'date_mise_service') ?>
        </div>
        <div>
          <label for="statut">Statut</label>
          <select id="statut" name="statut"<?= field_attrs($errors, 'statut') ?>>
            <?php foreach (STATUTS_BORNE as $k => $label): ?>
              <option value="<?= e($k) ?>" <?= $statut === $k ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
          <?= field_error($errors, 'statut') ?>
        </div>
      </div>
      <div class="actions">
        <a class="btn btn-light js-close" href="index.php?action=rc_admin&p=borne_list">Annuler</a>
        <button type="submit" class="btn btn-primary" id="borne-submit"><?= $isEdit ? 'Enregistrer' : 'Ajouter la borne' ?></button>
      </div>
    </form>
  </div>
</div>
<script src="assets/js/form-errors.js"></script>
<?php
$content = ob_get_clean();
$title = 'Bornes';
$activePage = 'bornes';
require __DIR__ . '/layout_admin.php';
