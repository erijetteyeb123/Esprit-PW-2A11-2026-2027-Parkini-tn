<?php
// Barre de réactions d'une publication. Variables : $idPub, $retour ('voir' ou 'index'), $reactions
$r     = $reactions[$idPub] ?? [];
$mine  = $r['mine'] ?? null;
$total = $r['total'] ?? 0;
$cnt   = $r['counts'] ?? [];
arsort($cnt);
?>
<div class="react">
    <?php if ($total > 0): ?>
    <div class="react-sum" title="<?= e(implode(' · ', array_map(fn($t, $n) => FC_REACTIONS[$t][1] . ' ' . $n, array_keys($cnt), $cnt))) ?>">
        <?php foreach (array_slice(array_keys($cnt), 0, 3) as $t): ?><span><?= FC_REACTIONS[$t][0] ?></span><?php endforeach; ?>
        <b><?= $total ?></b>
    </div>
    <?php endif; ?>
    <form class="react-form" method="POST" action="index.php?action=fc&amp;c=forum&amp;a=reagir">
        <?= csrfField() ?>
        <input type="hidden" name="id_publication" value="<?= (int) $idPub ?>">
        <input type="hidden" name="retour" value="<?= e($retour) ?>">
        <button class="react-main<?= $mine ? ' on' : '' ?>" type="submit" name="type" value="<?= e($mine ?: 'like') ?>">
            <span><?= FC_REACTIONS[$mine ?: 'like'][0] ?></span> <?= e(FC_REACTIONS[$mine ?: 'like'][1]) ?>
        </button>
        <div class="react-pop" role="group" aria-label="Réactions">
            <?php foreach (FC_REACTIONS as $k => [$emoji, $lib]): ?>
            <button type="submit" name="type" value="<?= e($k) ?>" title="<?= e($lib) ?>" aria-label="<?= e($lib) ?>"<?= $mine === $k ? ' class="sel"' : '' ?>><?= $emoji ?></button>
            <?php endforeach; ?>
        </div>
    </form>
</div>
