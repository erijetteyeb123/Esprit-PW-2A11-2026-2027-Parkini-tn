<?php
/** views/admin_space.php - Expects: $user, $allUsers, $totalUsers, $totalAdmins, $totalRegular, $vpStats, $vpTransactions */
require_once __DIR__ . '/../includes/avatar_helper.php';
ob_start();
$val = fn(array $a, string $k): int => (int) ($a[$k] ?? 0);
$charts = [
  ['title' => 'Utilisateurs par rôle', 'data' => [
    ['label' => 'Utilisateurs', 'value' => (int) $totalRegular, 'color' => '#2f8cf0'],
    ['label' => 'Administrateurs', 'value' => (int) $totalAdmins, 'color' => '#c0392b'],
  ]],
  ['title' => 'Parkings par statut', 'data' => [
    ['label' => 'Ouverts', 'value' => $val($parkingCharts, 'ouvert'), 'color' => '#39b879'],
    ['label' => 'Complets', 'value' => $val($parkingCharts, 'complet'), 'color' => '#f0aa28'],
    ['label' => 'Fermés', 'value' => $val($parkingCharts, 'ferme'), 'color' => '#c0392b'],
  ]],
  ['title' => 'Réservations par statut', 'data' => [
    ['label' => 'Actives', 'value' => $val($resaCharts['statut'], 'active'), 'color' => '#39b879'],
    ['label' => 'Terminées', 'value' => $val($resaCharts['statut'], 'terminee'), 'color' => '#2f8cf0'],
    ['label' => 'Annulées', 'value' => $val($resaCharts['statut'], 'annulee'), 'color' => '#c0392b'],
  ]],
  ['title' => 'Paiements', 'data' => [
    ['label' => 'Payés', 'value' => $val($resaCharts['paiement'], 'paye'), 'color' => '#39b879'],
    ['label' => 'En attente', 'value' => $val($resaCharts['paiement'], 'en_attente'), 'color' => '#f0aa28'],
    ['label' => 'Remboursés', 'value' => $val($resaCharts['paiement'], 'rembourse'), 'color' => '#c0392b'],
  ]],
  ['title' => 'Mode de paiement', 'data' => [
    ['label' => 'Paiement en ligne', 'value' => $val($resaCharts['mode'], 'carte'), 'color' => '#2475d0'],
    ['label' => 'Espèces', 'value' => $val($resaCharts['mode'], 'especes'), 'color' => '#8e6bd8'],
  ]],
];
?>
<div class="stats-grid">
  <div class="stat-card"><div class="label">Total accounts</div><div class="value" data-count="<?= (int) $totalUsers ?>"><?= (int) $totalUsers ?></div></div>
  <div class="stat-card"><div class="label">Regular users</div><div class="value accent" data-count="<?= (int) $totalRegular ?>"><?= (int) $totalRegular ?></div></div>
  <div class="stat-card"><div class="label">Administrators</div><div class="value red" data-count="<?= (int) $totalAdmins ?>"><?= (int) $totalAdmins ?></div></div>
  <div class="stat-card"><div class="label">Parkings</div><div class="value accent" data-count="<?= (int) $totalParkings ?>"><?= (int) $totalParkings ?></div></div>
  <div class="stat-card"><div class="label">Réservations actives</div><div class="value" data-count="<?= (int) $resaStats['actives'] ?>"><?= (int) $resaStats['actives'] ?></div></div>
  <div class="stat-card"><div class="label">Revenus encaissés (DT)</div><div class="value accent"><?= number_format($resaStats['revenus'], 3, '.', ' ') ?></div></div>
</div>
<div class="card">
  <h2>Statistiques</h2>
  <div class="charts-grid">
    <?php foreach ($charts as $c): ?>
      <figure class="chart-card">
        <figcaption><?= htmlspecialchars($c['title'], ENT_QUOTES, 'UTF-8') ?></figcaption>
        <div class="donut" data-donut="<?= htmlspecialchars(json_encode($c['data'], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>"></div>
      </figure>
    <?php endforeach; ?>
  </div>
</div>
<div class="card" style="margin-top:22px" id="virtual-payments">
  <div class="card-head">
    <h2>Transactions <span class="badge badge-admin">VIRTUAL PAYMENT</span></h2>
  </div>
  <p style="margin:0 0 12px;font-size:13px;opacity:.8">
    Paiements virtuels de démonstration : aucun montant réel débité. Seuls le type de carte et les 4 derniers chiffres sont conservés (jamais le numéro complet ni le CVV).
    <?php if (!empty($vpStats['ready'])): ?>
      &mdash; <strong><?= (int) $vpStats['success'] ?></strong> réussie(s), <strong><?= (int) $vpStats['failed'] ?></strong> refusée(s),
      total virtuel : <strong><?= number_format((float) $vpStats['total'], 3, '.', ' ') ?> DT</strong>.
    <?php endif; ?>
  </p>
  <?php if (empty($vpStats['ready'])): ?>
    <div class="alert alert-error">Table des transactions absente : exécutez <code>migration_module7_paiement_virtuel.sql</code> dans phpMyAdmin.</div>
  <?php endif; ?>
  <div style="overflow-x:auto">
  <table>
    <thead><tr><th scope="col">Transaction</th><th scope="col">Client</th><th scope="col">Réservation</th><th scope="col">Parking / place</th><th scope="col">Montant</th><th scope="col">Type de carte</th><th scope="col">4 derniers chiffres</th><th scope="col">Date et heure</th><th scope="col">Statut</th></tr></thead>
    <tbody>
    <?php if (empty($vpTransactions)): ?>
      <tr><td colspan="9">Aucune transaction pour le moment.</td></tr>
    <?php endif; ?>
    <?php foreach ($vpTransactions as $t): /** @var TransactionModel $t */ ?>
      <tr>
        <td><?= htmlspecialchars($t->getReference(), ENT_QUOTES, 'UTF-8') ?><br><small>VIRTUAL PAYMENT</small></td>
        <td><?= htmlspecialchars($t->getNomClient(), ENT_QUOTES, 'UTF-8') ?></td>
        <td><?= htmlspecialchars($t->getReferenceReservation(), ENT_QUOTES, 'UTF-8') ?></td>
        <td><?= htmlspecialchars($t->getParkingNom(), ENT_QUOTES, 'UTF-8') ?> &middot; place <?= $t->getNumeroPlace() ?></td>
        <td><?= number_format($t->getMontant(), 3, '.', ' ') ?> <?= htmlspecialchars($t->getDevise(), ENT_QUOTES, 'UTF-8') ?></td>
        <td><?= htmlspecialchars($t->getCardBrand() ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
        <td><?= htmlspecialchars($t->getCardLast4() ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
        <td><?= htmlspecialchars(date('d/m/Y H:i:s', strtotime($t->getCreatedAt())), ENT_QUOTES, 'UTF-8') ?></td>
        <td><span class="badge <?= $t->isSuccess() ? 'pay-paye' : 'pay-rembourse' ?>"><?= $t->isSuccess() ? 'SUCCESS' : 'FAILED' ?></span>
          <?php if (!$t->isSuccess() && $t->getMotifEchec()): ?><br><small><?= htmlspecialchars($t->getMotifEchec(), ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</div>
<div class="card" style="margin-top:22px">
  <h2>All users</h2>
  <table>
    <thead><tr><th scope="col">ID</th><th scope="col">Username</th><th scope="col">Nom</th><th scope="col">Prénom</th><th scope="col">Téléphone</th><th scope="col">Email</th><th scope="col">Role</th><th scope="col">Created at</th></tr></thead>
    <tbody>
    <?php foreach ($allUsers as $u): /** @var UserModel $u */ ?>
      <tr>
        <td><?= $u->getId() ?></td>
        <td><div class="user-cell"><img src="<?= htmlspecialchars(avatar_url_for_user($u->getId()), ENT_QUOTES, 'UTF-8') ?>" alt="" width="34" height="34"><?= htmlspecialchars($u->getUsername(), ENT_QUOTES, 'UTF-8') ?></div></td>
        <td><?= htmlspecialchars($u->getNom(), ENT_QUOTES, 'UTF-8') ?: '-' ?></td>
        <td><?= htmlspecialchars($u->getPrenom(), ENT_QUOTES, 'UTF-8') ?: '-' ?></td>
        <td><?= htmlspecialchars($u->getTel(), ENT_QUOTES, 'UTF-8') ?: '-' ?></td>
        <td><?= htmlspecialchars($u->getEmail(), ENT_QUOTES, 'UTF-8') ?></td>
        <td><span class="badge <?= $u->getRole() === 'admin' ? 'badge-admin' : 'badge-user' ?>"><?= htmlspecialchars($u->getRole(), ENT_QUOTES, 'UTF-8') ?></span></td>
        <td><?= htmlspecialchars($u->getCreatedAt(), ENT_QUOTES, 'UTF-8') ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<script src="assets/js/charts.js"></script>
<?php
$content = ob_get_clean();
$title = 'Dashboard';
$activePage = 'dashboard';
require __DIR__ . '/layout_admin.php';
