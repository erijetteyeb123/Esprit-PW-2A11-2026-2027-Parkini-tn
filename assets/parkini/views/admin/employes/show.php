<div class="card" style="margin-bottom:20px">
  <div class="card-head"><h2><?= e($e['prenom'] . ' ' . $e['nom']) ?></h2>
    <div class="actions"><a class="btn btn-light" href="<?= url('employe', 'edit', ['id' => $e['id_employe']]) ?>">Modifier</a>
    <a class="btn btn-light" href="<?= url('employe') ?>">Retour</a></div></div>
  <dl class="details">
    <dt>E-mail</dt><dd><?= e($e['email']) ?></dd>
    <dt>Téléphone</dt><dd><?= e($e['telephone']) ?></dd>
    <dt>Fonction</dt><dd><?= e($e['fonction']) ?></dd>
    <dt>Salaire</dt><dd><?= number_format((float)$e['salaire'], 2, ',', ' ') ?> DT</dd>
    <dt>Embauché le</dt><dd><?= fmt_date($e['date_embauche']) ?></dd>
    <dt>Statut</dt><dd><?= badge(label_statut_employe($e['statut'])) ?></dd>
  </dl>
</div>
<div class="card">
  <div class="card-head"><h2>Plannings de l'employé (<?= count($plannings) ?>)</h2>
    <a class="btn btn-primary" href="<?= url('planning', 'create', ['employe' => $e['id_employe']]) ?>">+ Ajouter un créneau</a></div>
  <table><thead><tr><th>Date</th><th>Parking</th><th>Horaire</th><th>Statut</th></tr></thead><tbody>
  <?php foreach ($plannings as $p): ?>
    <tr><td><?= fmt_date($p['date']) ?></td><td><?= e($p['nom_parking']) ?></td>
    <td><?= fmt_time($p['heure_debut']) ?> – <?= fmt_time($p['heure_fin']) ?></td>
    <td><?= badge(label_statut_planning($p['statut'])) ?></td></tr>
  <?php endforeach; if (!$plannings): ?><tr><td colspan="4">Aucun planning.</td></tr><?php endif; ?>
  </tbody></table>
</div>
