<div class="card">
  <div class="card-head">
    <h2>Liste des employés (<?= count($employes) ?>)</h2>
    <div class="actions">
      <form class="inline" method="get" action="<?= base_url() ?>/index.php">
        <input type="hidden" name="c" value="employe">
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Rechercher…" class="search-input">
        <button class="btn btn-light" type="submit">Rechercher</button>
      </form>
      <a class="btn btn-primary" href="<?= url('employe', 'create') ?>">+ Ajouter</a>
    </div>
  </div>
  <table>
    <thead><tr><th>Employé</th><th>E-mail</th><th>Téléphone</th><th>Fonction</th><th>Salaire</th><th>Embauche</th><th>Statut</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($employes as $e): ?>
      <tr>
        <td><strong><?= e($e['prenom'] . ' ' . $e['nom']) ?></strong></td>
        <td><?= e($e['email']) ?></td><td><?= e($e['telephone']) ?></td><td><?= e($e['fonction']) ?></td>
        <td><?= number_format((float)$e['salaire'], 2, ',', ' ') ?> DT</td>
        <td><?= fmt_date($e['date_embauche']) ?></td>
        <td><?= badge(label_statut_employe($e['statut'])) ?></td>
        <td class="actions">
          <a class="btn btn-light" href="<?= url('employe', 'show', ['id' => $e['id_employe']]) ?>">Voir</a>
          <a class="btn btn-light" href="<?= url('employe', 'edit', ['id' => $e['id_employe']]) ?>">Modifier</a>
          <form class="inline" method="post" action="<?= url('employe', 'delete') ?>" onsubmit="return confirm('Supprimer cet employé et tous ses plannings ?')">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $e['id_employe'] ?>">
            <button class="btn btn-danger" type="submit">Supprimer</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$employes): ?><tr><td colspan="8">Aucun employé trouvé.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
