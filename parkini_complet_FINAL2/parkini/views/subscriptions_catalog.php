<?php
ob_start();
?>
<section class="sub-page">
  <?php if (!empty($flash)): ?><div class="sub-alert" role="alert"><?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
  <header class="sub-heading"><span class="sub-kicker">PARKINI · ABONNEMENTS</span><h1>Choisissez votre formule</h1><p>Un accès simple au parking, pour la durée qui vous convient.</p><a class="sub-secondary" href="index.php?action=my_subscriptions">Consulter mes abonnements</a></header>
  <?php if (!$formules): ?><div class="sub-empty">Aucune formule n’est disponible pour le moment.</div><?php else: ?>
  <div class="plan-grid">
    <?php foreach ($formules as $formule): ?>
    <article class="plan-card">
      <span class="plan-duration"><?= (int) $formule['duree'] ?> jour<?= (int) $formule['duree'] > 1 ? 's' : '' ?></span>
      <h2><?= htmlspecialchars($formule['nom'], ENT_QUOTES, 'UTF-8') ?></h2>
      <p><?= nl2br(htmlspecialchars($formule['description'], ENT_QUOTES, 'UTF-8')) ?></p>
      <div class="plan-price"><?= number_format((float) $formule['prix'], 3, ',', ' ') ?><small> DT</small></div>
      <a class="sub-cta" href="index.php?action=subscription_pay&id=<?= (int) $formule['id'] ?>">Souscrire</a>
    </article>
    <?php endforeach; ?>
  </div><?php endif; ?>
</section>
<?php $content = ob_get_clean(); $title = 'Formules abonnement · Parkini'; require __DIR__ . '/layout.php';
