<?php
/** backoffice/sessions_list.php - Expects: $sessions (SessionModel[]), $csrfToken, $flash */
ob_start();
$total = array_sum(array_map(fn(SessionModel $s) => (float) $s->getMontantTotal(), $sessions));
?>
<?php if (!empty($flash)): ?>
  <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>
<div class="card">
  <div class="card-head">
    <h2>Sessions (<?= count($sessions) ?>) · <?= money($total) ?></h2>
  </div>
  <table>
    <thead><tr><th scope="col">ID</th><th scope="col">Client</th><th scope="col">Immatriculation</th><th scope="col">Borne</th><th scope="col">Début</th><th scope="col">Fin</th><th scope="col">Énergie</th><th scope="col">Remise</th><th scope="col">Montant</th><th scope="col">Statut</th><th scope="col">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($sessions as $s): /** @var SessionModel $s */ ?>
      <tr>
        <td><?= $s->getId() ?></td>
        <td><?= e($s->getNomClient()) ?></td>
        <td><?= e($s->getImmatriculation()) ?></td>
        <td><?= e($s->getNomParking()) ?> · <?= e($s->getNumeroBorne()) ?></td>
        <td><?= date_fr($s->getDateDebut()) ?></td>
        <td><?= date_fr($s->getDateFin()) ?></td>
        <td><?= $s->getEnergieKwh() !== null ? e($s->getEnergieKwh()) . ' kWh' : '—' ?></td>
        <td><?= $s->getRemisePct() > 0 ? '−' . e(rtrim(rtrim(number_format($s->getRemisePct(), 2, '.', ''), '0'), '.')) . ' %' : '—' ?></td>
        <td><?= $s->getMontantTotal() !== null ? money($s->getMontantTotal()) : '—' ?></td>
        <td>
          <span class="badge <?= badge_class($s->getStatut()) ?>"><?= e(statut_label($s->getStatut())) ?></span>
          <?php if ($s->isOubliee()): ?><span class="badge badge-off">Oubliée · <?= duree_fr($s->getMinutesEcoulees()) ?></span><?php endif; ?>
        </td>
        <td class="actions">
          <?php if ($s->isOubliee()): ?>
          <form method="POST" action="index.php?action=rc_admin&p=session_close" class="inline" data-confirm="Voulez-vous vraiment clôturer cette session au forfait de <?= CLOTURE_FORFAIT_HEURES ?> h ?"
                data-confirm-name="<?= e($s->getNomClient() . ' · ' . $s->getImmatriculation()) ?>"
                data-confirm-title="Clôturer la session" data-confirm-btn="Clôturer">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="id" value="<?= $s->getId() ?>">
            <button type="submit" class="btn btn-danger">Clôturer</button>
          </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$sessions): ?><tr><td colspan="11">Aucune session pour le moment.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php
$content = ob_get_clean();
$title = 'Sessions';
$activePage = 'sessions';
require __DIR__ . '/layout_admin.php';
