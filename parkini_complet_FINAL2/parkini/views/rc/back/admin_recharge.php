<?php
/** backoffice/admin_recharge.php - Expects: $stats (total, par_borne, par_mois) */
ob_start();
$t = $stats['total'];
?>
<div class="stats-grid">
  <div class="stat-card"><div class="label">Revenus</div><div class="value accent"><?= number_format((float) $t['revenus'], 3, ',', ' ') ?> <small><?= DEVISE ?></small></div></div>
  <div class="stat-card"><div class="label">Énergie délivrée</div><div class="value"><?= number_format((float) $t['kwh'], 2, ',', ' ') ?> <small>kWh</small></div></div>
  <div class="stat-card"><div class="label">Sessions terminées</div><div class="value" data-count="<?= (int) $t['nb'] ?>"><?= (int) $t['nb'] ?></div></div>
  <div class="stat-card"><div class="label">Remises fidélité</div><div class="value"><?= number_format((float) $t['remises'], 3, ',', ' ') ?> <small><?= DEVISE ?></small></div></div>
  <div class="stat-card"><div class="label">Sessions en cours</div><div class="value" data-count="<?= (int) $t['en_cours'] ?>"><?= (int) $t['en_cours'] ?></div></div>
  <div class="stat-card"><div class="label">Sessions oubliées</div><div class="value red" data-count="<?= (int) $t['oubliees'] ?>"><?= (int) $t['oubliees'] ?></div></div>
</div>

<?php if ((int) $t['oubliees'] > 0): ?>
  <div class="alert alert-error"><?= (int) $t['oubliees'] ?> session(s) en cours depuis plus de <?= SESSION_OUBLIEE_HEURES ?> h : la borne est bloquée. <a href="index.php?action=rc_admin&p=sessions">Voir les sessions</a></div>
<?php endif; ?>

<div class="card">
  <h2>Revenus par borne</h2>
  <table>
    <thead><tr><th scope="col">Parking</th><th scope="col">Borne</th><th scope="col">Sessions</th><th scope="col">Énergie</th><th scope="col">Revenus</th></tr></thead>
    <tbody>
    <?php foreach ($stats['par_borne'] as $r): ?>
      <tr>
        <td><?= e($r['nom_parking']) ?></td>
        <td><?= e($r['numero_borne']) ?></td>
        <td><?= (int) $r['nb'] ?></td>
        <td><?= number_format((float) $r['kwh'], 2, ',', ' ') ?> kWh</td>
        <td><?= money($r['revenus']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<div class="card">
  <h2>Revenus par mois</h2>
  <table>
    <thead><tr><th scope="col">Mois</th><th scope="col">Sessions</th><th scope="col">Énergie</th><th scope="col">Revenus</th></tr></thead>
    <tbody>
    <?php foreach ($stats['par_mois'] as $r): ?>
      <tr>
        <td><?= e($r['mois']) ?></td>
        <td><?= (int) $r['nb'] ?></td>
        <td><?= number_format((float) $r['kwh'], 2, ',', ' ') ?> kWh</td>
        <td><?= money($r['revenus']) ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$stats['par_mois']): ?><tr><td colspan="4">Aucune session terminée pour le moment.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php
$content = ob_get_clean();
$title = 'Dashboard';
$activePage = 'dashboard';
require __DIR__ . '/layout_admin.php';
