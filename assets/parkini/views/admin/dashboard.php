<div class="stats-grid">
  <div class="stat-card"><div class="label">Employés</div><div class="value accent"><?= $nbEmployes ?></div></div>
  <div class="stat-card"><div class="label">Plannings</div><div class="value"><?= $nbPlannings ?></div></div>
  <div class="stat-card"><div class="label">Créneaux aujourd'hui</div><div class="value red"><?= $nbAujourdhui ?></div></div>
</div>
<div class="card">
  <div class="card-head"><h2>Plannings du jour</h2>
    <a class="btn btn-primary" href="<?= url('planning', 'create') ?>">+ Nouveau planning</a></div>
  <?php if (!$prochains): ?><p>Aucun planning aujourd'hui.</p><?php else: ?>
  <table><thead><tr><th>Employé</th><th>Parking</th><th>Horaire</th><th>Statut</th></tr></thead><tbody>
  <?php foreach ($prochains as $p): ?>
    <tr><td><?= e($p['prenom'] . ' ' . $p['nom']) ?></td><td><?= e($p['nom_parking']) ?></td>
    <td><?= fmt_time($p['heure_debut']) ?> – <?= fmt_time($p['heure_fin']) ?></td>
    <td><?= badge(label_statut_planning($p['statut'])) ?></td></tr>
  <?php endforeach; ?></tbody></table><?php endif; ?>
</div>
