<div class="container wide">
  <h1>Mon planning</h1>
  <p class="tagline">Sélectionnez votre nom pour voir vos prochains créneaux.</p>
  <form method="get" action="<?= base_url() ?>/index.php">
    <input type="hidden" name="c" value="front"><input type="hidden" name="a" value="planning">
    <label for="employe">Employé</label>
    <select id="employe" name="employe" onchange="this.form.submit()">
      <option value="0">— Choisir —</option>
      <?php foreach ($employes as $e): ?>
        <option value="<?= $e['id_employe'] ?>" <?= $employe && $employe['id_employe'] == $e['id_employe'] ? 'selected' : '' ?>><?= e($e['prenom'] . ' ' . $e['nom']) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit">Afficher</button>
  </form>

  <?php if ($employe): ?>
    <h2><?= e($employe['prenom'] . ' ' . $employe['nom']) ?> <span class="muted-inline"><?= e($employe['fonction']) ?></span></h2>
    <?php if (!$plannings): ?>
      <div class="alert alert-success" style="margin-top:16px">Aucun créneau à venir.</div>
    <?php else: ?>
      <div class="table-wrap"><table class="plan-table">
        <thead><tr><th>Date</th><th>Parking</th><th>Horaire</th><th>Statut</th></tr></thead>
        <tbody>
        <?php foreach ($plannings as $p): ?>
          <tr><td><?= fmt_date($p['date']) ?></td><td><?= e($p['nom_parking']) ?></td>
          <td><?= fmt_time($p['heure_debut']) ?> – <?= fmt_time($p['heure_fin']) ?></td>
          <td><?= badge(label_statut_planning($p['statut'])) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    <?php endif; ?>
  <?php endif; ?>
</div>
