<?php
/** frontoffice/recharge_bornes.php - Expects: $bornes (BorneModel[]), $flash */
ob_start();
$nbDispo = count(array_filter($bornes, fn(BorneModel $b) => $b->getStatut() === 'disponible'));
?>
<div class="container xwide">
  <?php if (!empty($flash)): ?>
    <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
  <?php endif; ?>
  <h1>Bornes de recharge</h1>
  <p class="tagline">Choisissez une borne disponible pour démarrer votre recharge.</p>
  <div class="rc-summary"><span class="rc-chip"><?= $nbDispo ?> disponible<?= $nbDispo > 1 ? 's' : '' ?> sur <?= count($bornes) ?></span></div>

  <div class="rc-info">
    <strong>Tarifs selon l'heure :</strong>
    <?php foreach (TARIF_TRANCHES as $t): $pct = (int) round(($t['coef'] - 1) * 100); ?>
      <?= e($t['label']) ?> : <?= $pct > 0 ? '+' : '' ?><?= $pct ?> %<?= ' · ' ?>
    <?php endforeach; ?>
    autres heures : tarif normal.<br>
    <strong>Fidélité :</strong>
    <?php $parts = []; foreach (REMISES_FIDELITE as $seuil => $pct) { $parts[] = "-$pct % dès $seuil recharges"; } echo e(implode(' · ', array_reverse($parts))); ?>.
    <a class="link-button" href="index.php?action=rc&p=simulate">Simuler ma recharge</a>
  </div>

  <div class="rc-grid">
  <?php foreach ($bornes as $b): /** @var BorneModel $b */ ?>
    <article class="rc-borne s-<?= e($b->getStatut()) ?>">
      <div class="rc-head">
        <div>
          <h2><?= e($b->getNomParking()) ?></h2>
          <p class="rc-sub">Borne <?= e($b->getNumeroBorne()) ?></p>
        </div>
        <span class="badge <?= badge_class($b->getStatut()) ?>"><?= e(statut_label($b->getStatut())) ?></span>
      </div>
      <dl class="rc-specs">
        <div><dt>Prise</dt><dd><?= e($b->getTypePrise()) ?></dd></div>
        <div><dt>Puissance</dt><dd><?= e(rtrim(rtrim(number_format($b->getPuissanceKw(), 2, '.', ''), '0'), '.')) ?> kW</dd></div>
        <div><dt>Tarif</dt><dd><?= money($b->getTarifKwh()) ?>/kWh</dd></div>
      </dl>
      <?php if ($b->getStatut() === 'disponible'): ?>
        <a class="btn-cta green" href="index.php?action=rc&p=start&id_borne=<?= $b->getId() ?>">Démarrer une recharge</a>
      <?php elseif (in_array($b->getSessionEnCours(), $mine, true)): ?>
        <a class="btn-cta ghost" href="index.php?action=rc&p=end&id_session=<?= $b->getSessionEnCours() ?>">Terminer ma session</a>
      <?php else: ?>
        <span class="btn-cta off">Indisponible</span>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>
  </div>
  <?php if (!$bornes): ?><p class="rc-empty">Aucune borne n'est installée pour le moment.</p><?php endif; ?>
</div>
<?php
$content = ob_get_clean();
$title = 'Bornes de recharge - Parkini TN';
require __DIR__ . '/layout.php';
