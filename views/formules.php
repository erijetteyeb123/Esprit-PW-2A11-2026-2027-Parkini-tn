<?php
ob_start();
$h = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<div class="container wide">
  <h1>Formules d’abonnement</h1>
  <p class="tagline">Choisissez une formule et consultez vos abonnements.</p>
  <?php if (!empty($errors)): ?><div class="alert alert-error"><?php foreach ($errors as $error): ?><div><?= $h($error) ?></div><?php endforeach; ?></div><?php endif; ?>
  <?php if (!empty($success)): ?><div class="alert alert-success"><?= $h($success) ?></div><?php endif; ?>
  <div class="subscription-grid">
  <?php foreach ($formules as $formule): ?>
    <article class="subscription-card">
      <h2><?= $h($formule->getNom()) ?></h2>
      <div class="muted"><?= nl2br($h($formule->getDescription())) ?></div>
      <div class="price"><?= number_format($formule->getPrix(), 2, ',', ' ') ?> TND</div>
      <div class="muted">Durée : <?= $formule->getDuree() ?> jour<?= $formule->getDuree() > 1 ? 's' : '' ?></div>
      <?php if ($formule->getStatut() === 'active' && ($_SESSION['role'] ?? '') === 'user'): ?>
        <form method="post" action="index.php?action=souscrire" data-validate="subscription">
          <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
          <input type="hidden" name="formule_id" value="<?= $formule->getId() ?>">
          <button type="submit">Souscrire</button><div class="validation-error" aria-live="polite"></div>
        </form>
      <?php elseif ($formule->getStatut() !== 'active'): ?><span class="muted">Indisponible</span><?php endif; ?>
    </article>
  <?php endforeach; ?>
  <?php if (!$formules): ?><p class="empty-state">Aucune formule disponible pour le moment.</p><?php endif; ?>
  </div>
  <h2>Mes abonnements</h2>
  <?php if ($mesAbonnements): ?><table><thead><tr><th>Formule</th><th>Prix</th><th>Début</th><th>Fin</th><th>Statut</th></tr></thead><tbody>
  <?php foreach ($mesAbonnements as $abo): ?><tr><td><?= $h($abo->getFormuleNom()) ?></td><td><?= number_format($abo->getPrix(), 2, ',', ' ') ?> TND</td><td><?= $h($abo->getDateDebut()) ?></td><td><?= $h($abo->getDateFin()) ?></td><td><span class="badge <?= $abo->getStatut() === 'actif' ? 'badge-user' : '' ?>"><?= $h(ucfirst($abo->getStatut())) ?></span></td></tr><?php endforeach; ?>
  </tbody></table><?php else: ?><p class="muted">Vous n’avez pas encore d’abonnement.</p><?php endif; ?>
</div>
<?php $content = ob_get_clean(); $title = 'Abonnements - Parkini TN'; require __DIR__ . '/layout.php';
