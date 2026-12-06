<?php
require_once __DIR__ . '/../../../includes/admin_head.php';
require_once __DIR__ . '/../../../includes/admin_navbar.php';
?>

<div class="card" style="margin-bottom:20px">
    <div class="card-head">
        <h2>Engins en maintenance (<?= count($enMaintenance) ?>)</h2>
        <div class="actions">
            <a class="btn btn-primary" data-modal href="admin.php?controller=maintenance&amp;action=ouvrir">+ Ouvrir une maintenance</a>
            <a class="btn btn-light" data-modal href="admin.php?controller=maintenance&amp;action=recharger">Recharger une batterie</a>
        </div>
    </div>

    <?php if (empty($enMaintenance)): ?>
        <p class="empty">Aucun engin en maintenance.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Engin</th>
                    <th>Motif</th>
                    <th>Batterie</th>
                    <th>Depuis</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($enMaintenance as $m): ?>
                <?php $niveau = (int) $m->getNiveauBatterie(); ?>
                <tr>
                    <td>
                        <strong><?= e($m->getNom()) ?></strong>
                        <span class="badge badge-type badge-<?= e(slugType($m->getType())) ?>"><?= e($m->getType()) ?></span>
                        <div class="renter"><?= e($m->getNomParking()) ?></div>
                    </td>
                    <td>
                        <?php if ($m->getMotifMaintenance() !== null): ?>
                            <?= e($m->getMotifMaintenance()) ?>
                        <?php else: ?>
                            <span class="renter">Batterie faible (aucune maintenance ouverte)</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="battery <?= batterieClasse($niveau) ?>">
                            <span class="bar"><i style="width: <?= max(0, min(100, $niveau)) ?>%"></i></span>
                            <?= $niveau ?> %
                        </span>
                    </td>
                    <td><?= $m->getDateDebutMaintenance() !== null ? e($m->getDateDebutMaintenance()) : '-' ?></td>
                    <td class="actions">
                        <?php if ($m->getMotifMaintenance() !== null): ?>
                            <a class="btn btn-primary" data-modal href="admin.php?controller=maintenance&amp;action=terminer&amp;id=<?= (int) $m->getIdEngin() ?>">Terminer</a>
                        <?php else: ?>
                            <a class="btn btn-light" data-modal href="admin.php?controller=maintenance&amp;action=recharger&amp;id_engin=<?= (int) $m->getIdEngin() ?>">Recharger</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-head">
        <h2>Batterie faible, sous <?= (int) $batterieMin ?> % (<?= count($batterieFaible) ?>)</h2>
    </div>

    <?php if (empty($batterieFaible)): ?>
        <p class="empty">Aucun engin sous le seuil de batterie.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Engin</th>
                    <th>Statut</th>
                    <th>Batterie</th>
                    <th>Dernière recharge</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($batterieFaible as $b): ?>
                <?php $niveau = (int) $b->getNiveauBatterie(); ?>
                <tr>
                    <td>
                        <strong><?= e($b->getNom()) ?></strong>
                        <span class="badge badge-type badge-<?= e(slugType($b->getType())) ?>"><?= e($b->getType()) ?></span>
                        <div class="renter"><?= e($b->getNomParking()) ?></div>
                    </td>
                    <td><span class="badge badge-<?= e($b->getStatut()) ?>"><?= e(libelleStatutEngin($b->getStatut())) ?></span></td>
                    <td>
                        <span class="battery <?= batterieClasse($niveau) ?>">
                            <span class="bar"><i style="width: <?= max(0, min(100, $niveau)) ?>%"></i></span>
                            <?= $niveau ?> %
                        </span>
                    </td>
                    <td><?= $b->getDerniereRecharge() !== null ? e($b->getDerniereRecharge()) : '-' ?></td>
                    <td class="actions">
                        <?php if ($b->getStatut() !== 'loue'): ?>
                            <a class="btn btn-light" data-modal href="admin.php?controller=maintenance&amp;action=recharger&amp;id_engin=<?= (int) $b->getIdEngin() ?>">Recharger</a>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php
require_once __DIR__ . '/../../../includes/admin_footer.php';
require_once __DIR__ . '/../../../includes/admin_scripts.php';
?>
