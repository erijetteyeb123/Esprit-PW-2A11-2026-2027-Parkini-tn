<div class="card">
  <div class="card-head">
    <h2>Plannings (<?= count($plannings) ?>)</h2>
    <div class="actions">
      <form class="inline filters" method="get" action="<?= base_url() ?>/index.php">
        <input type="hidden" name="c" value="planning">
        <select name="employe" aria-label="Employé">
          <option value="0">Tous les employés</option>
          <?php foreach ($employes as $e): ?>
            <option value="<?= $e['id_employe'] ?>" <?= $idE == $e['id_employe'] ? 'selected' : '' ?>><?= e($e['prenom'] . ' ' . $e['nom']) ?></option>
          <?php endforeach; ?>
        </select>
        <input type="date" name="date" value="<?= e($date) ?>" aria-label="Date">
        <button class="btn btn-light" type="submit">Filtrer</button>
      </form>
      <a class="btn btn-primary" href="<?= url('planning', 'create') ?>">+ Ajouter</a>
    </div>
  </div>
  <table>
    <thead><tr><th>Employé</th><th>Parking</th><th>Date</th><th>Début</th><th>Fin</th><th>Statut</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($plannings as $p): ?>
      <tr>
        <td><strong><?= e($p['prenom'] . ' ' . $p['nom']) ?></strong><br><small><?= e($p['fonction']) ?></small></td>
        <td><?= e($p['nom_parking']) ?></td><td><?= fmt_date($p['date']) ?></td>
        <td><?= fmt_time($p['heure_debut']) ?></td><td><?= fmt_time($p['heure_fin']) ?></td>
        <td><?= badge(label_statut_planning($p['statut'])) ?></td>
        <td class="actions">
          <a class="btn btn-light" href="<?= url('planning', 'edit', ['id' => $p['id_planning']]) ?>">Modifier</a>
          <form class="inline" method="post" action="<?= url('planning', 'delete') ?>" onsubmit="return confirm('Supprimer ce planning ?')">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $p['id_planning'] ?>">
            <button class="btn btn-danger" type="submit">Supprimer</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$plannings): ?><tr><td colspan="7">Aucun planning trouvé.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
