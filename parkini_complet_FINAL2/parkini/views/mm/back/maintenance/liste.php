<?php
require_once __DIR__ . '/../../../../includes/mm/admin_head.php';
require_once __DIR__ . '/../../../../includes/mm/admin_navbar.php';
?>

<div class="card" style="margin-bottom:20px">
    <div class="card-head">
        <h2>Vehicles in maintenance (<?= count($enMaintenance) ?>)</h2>
        <div class="actions">
            <a class="btn btn-primary" data-modal href="index.php?action=mm_admin&amp;c=maintenance&amp;a=ouvrir">+ Open maintenance</a>
            <a class="btn btn-light" data-modal href="index.php?action=mm_admin&amp;c=maintenance&amp;a=recharger">Recharge a battery</a>
        </div>
    </div>

    <?php if (empty($enMaintenance)): ?>
        <p class="empty">No vehicle in maintenance.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th scope="col">Vehicle</th>
                    <th scope="col">Reason</th>
                    <th scope="col">Battery</th>
                    <th scope="col">Since</th>
                    <th scope="col">Action</th>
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
                            <span class="renter">Low battery (no open maintenance)</span>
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
                            <a class="btn btn-primary" data-modal href="index.php?action=mm_admin&amp;c=maintenance&amp;a=terminer&amp;id=<?= (int) $m->getIdEngin() ?>">Finish</a>
                        <?php else: ?>
                            <a class="btn btn-light" data-modal href="index.php?action=mm_admin&amp;c=maintenance&amp;a=recharger&amp;id_engin=<?= (int) $m->getIdEngin() ?>">Recharge</a>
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
        <h2>Low battery, under <?= (int) $batterieMin ?> % (<?= count($batterieFaible) ?>)</h2>
    </div>

    <?php if (empty($batterieFaible)): ?>
        <p class="empty">No vehicle under the battery threshold.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th scope="col">Vehicle</th>
                    <th scope="col">Status</th>
                    <th scope="col">Battery</th>
                    <th scope="col">Last recharge</th>
                    <th scope="col">Action</th>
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
                            <a class="btn btn-light" data-modal href="index.php?action=mm_admin&amp;c=maintenance&amp;a=recharger&amp;id_engin=<?= (int) $b->getIdEngin() ?>">Recharge</a>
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
require_once __DIR__ . '/../../../../includes/mm/admin_footer.php';
require_once __DIR__ . '/../../../../includes/mm/admin_scripts.php';
?>
