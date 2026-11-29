<?php
if (!function_exists('field_err')) {
    function field_err(array $errors, string $k): string
    { return isset($errors[$k]) ? '<div class="field-error">' . e($errors[$k]) . '</div>' : ''; }
    function cls(array $errors, string $k): string { return isset($errors[$k]) ? ' class="has-error"' : ''; }
}
?>
<div class="card" style="max-width:720px">
  <div class="card-head"><h2><?= $id ? 'Modifier le planning' : 'Ajouter un planning' ?></h2></div>
  <form class="form" method="post" novalidate data-validate action="<?= $id ? url('planning', 'edit', ['id' => $id]) : url('planning', 'create') ?>">
    <?= csrf_field() ?>
    <div class="grid-2">
      <div><label for="id_employe">Employé</label>
        <select id="id_employe" name="id_employe" data-rule="required"<?= cls($errors, 'id_employe') ?>>
          <option value="">— Choisir —</option>
          <?php foreach ($employes as $e): ?>
            <option value="<?= $e['id_employe'] ?>" <?= (int)old($data, 'id_employe') === (int)$e['id_employe'] ? 'selected' : '' ?>><?= e($e['prenom'] . ' ' . $e['nom']) ?></option>
          <?php endforeach; ?>
        </select><?= field_err($errors, 'id_employe') ?></div>
      <div><label for="nom_parking">Nom du parking</label>
        <input id="nom_parking" name="nom_parking" type="text" value="<?= e(old($data, 'nom_parking')) ?>" data-rule="text3"<?= cls($errors, 'nom_parking') ?>><?= field_err($errors, 'nom_parking') ?></div>
      <div><label for="date">Date</label>
        <input id="date" name="date" type="date" value="<?= e(old($data, 'date')) ?>" data-rule="required"<?= cls($errors, 'date') ?>><?= field_err($errors, 'date') ?></div>
      <div><label for="statut">Statut</label>
        <select id="statut" name="statut"<?= cls($errors, 'statut') ?>>
          <?php foreach (['prevu' => 'Prévu', 'realise' => 'Réalisé', 'annule' => 'Annulé'] as $v => $l): ?>
            <option value="<?= $v ?>" <?= old($data, 'statut') === $v ? 'selected' : '' ?>><?= $l ?></option>
          <?php endforeach; ?>
        </select><?= field_err($errors, 'statut') ?></div>
      <div><label for="heure_debut">Heure de début</label>
        <input id="heure_debut" name="heure_debut" type="time" value="<?= e(old($data, 'heure_debut')) ?>" data-rule="required"<?= cls($errors, 'heure_debut') ?>><?= field_err($errors, 'heure_debut') ?></div>
      <div><label for="heure_fin">Heure de fin</label>
        <input id="heure_fin" name="heure_fin" type="time" value="<?= e(old($data, 'heure_fin')) ?>" data-rule="after:heure_debut"<?= cls($errors, 'heure_fin') ?>><?= field_err($errors, 'heure_fin') ?></div>
    </div>
    <div class="actions">
      <button class="btn btn-primary" type="submit"><?= $id ? 'Enregistrer' : 'Ajouter' ?></button>
      <a class="btn btn-light" href="<?= url('planning') ?>">Annuler</a>
    </div>
  </form>
</div>
