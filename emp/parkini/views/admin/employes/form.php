<?php
function field_err(array $errors, string $k): string
{ return isset($errors[$k]) ? '<div class="field-error">' . e($errors[$k]) . '</div>' : ''; }
function cls(array $errors, string $k): string { return isset($errors[$k]) ? ' class="has-error"' : ''; }
?>
<div class="card" style="max-width:720px">
  <div class="card-head"><h2><?= $id ? 'Modifier l\'employé' : 'Ajouter un employé' ?></h2></div>
  <form class="form" method="post" novalidate data-validate action="<?= $id ? url('employe', 'edit', ['id' => $id]) : url('employe', 'create') ?>">
    <?= csrf_field() ?>
    <div class="grid-2">
      <div><label for="nom">Nom</label>
        <input id="nom" name="nom" type="text" value="<?= e(old($data, 'nom')) ?>" data-rule="name"<?= cls($errors, 'nom') ?>><?= field_err($errors, 'nom') ?></div>
      <div><label for="prenom">Prénom</label>
        <input id="prenom" name="prenom" type="text" value="<?= e(old($data, 'prenom')) ?>" data-rule="name"<?= cls($errors, 'prenom') ?>><?= field_err($errors, 'prenom') ?></div>
      <div><label for="email">E-mail</label>
        <input id="email" name="email" type="email" value="<?= e(old($data, 'email')) ?>" data-rule="email"<?= cls($errors, 'email') ?>><?= field_err($errors, 'email') ?></div>
      <div><label for="telephone">Téléphone</label>
        <input id="telephone" name="telephone" type="text" value="<?= e(old($data, 'telephone')) ?>" placeholder="21234567" data-rule="phone"<?= cls($errors, 'telephone') ?>><?= field_err($errors, 'telephone') ?></div>
      <div><label for="fonction">Fonction</label>
        <input id="fonction" name="fonction" type="text" value="<?= e(old($data, 'fonction')) ?>" data-rule="text3"<?= cls($errors, 'fonction') ?>><?= field_err($errors, 'fonction') ?></div>
      <div><label for="salaire">Salaire (DT)</label>
        <input id="salaire" name="salaire" type="number" step="0.01" min="0" value="<?= e(old($data, 'salaire')) ?>" data-rule="positive"<?= cls($errors, 'salaire') ?>><?= field_err($errors, 'salaire') ?></div>
      <div><label for="date_embauche">Date d'embauche</label>
        <input id="date_embauche" name="date_embauche" type="date" max="<?= date('Y-m-d') ?>" value="<?= e(old($data, 'date_embauche')) ?>" data-rule="pastdate"<?= cls($errors, 'date_embauche') ?>><?= field_err($errors, 'date_embauche') ?></div>
      <div><label for="statut">Statut</label>
        <select id="statut" name="statut"<?= cls($errors, 'statut') ?>>
          <?php foreach (['actif' => 'Actif', 'conge' => 'En congé', 'inactif' => 'Inactif'] as $v => $l): ?>
            <option value="<?= $v ?>" <?= old($data, 'statut') === $v ? 'selected' : '' ?>><?= $l ?></option>
          <?php endforeach; ?>
        </select><?= field_err($errors, 'statut') ?></div>
    </div>
    <div class="actions">
      <button class="btn btn-primary" type="submit"><?= $id ? 'Enregistrer' : 'Ajouter' ?></button>
      <a class="btn btn-light" href="<?= url('employe') ?>">Annuler</a>
    </div>
  </form>
</div>
