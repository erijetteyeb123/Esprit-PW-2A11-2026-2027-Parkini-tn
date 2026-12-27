<?php
require_once __DIR__ . '/../../../../includes/mm/admin_head.php';
require_once __DIR__ . '/../../../../includes/mm/admin_navbar.php';
?>

<?php if (!empty($alertesBatterie)): ?>
    <div class="alert alert-error" role="alert">
        <strong>Alerte batterie :</strong>
        <?= count($alertesBatterie) ?> engin(s) sous <?= (int) $batterieMin ?> % de batterie, à recharger.
        <ul class="alert-list">
            <?php foreach ($alertesBatterie as $a): ?>
                <li>
                    <strong><?= e($a->getNom()) ?></strong> (<?= e($a->getNomParking()) ?>) : <?= (int) $a->getNiveauBatterie() ?> %
                    - <?= e(libelleStatutEngin($a->getStatut())) ?>
                    <?php if ($a->getStatut() !== 'loue'): ?>
                        - <a data-modal href="index.php?action=mm_admin&amp;c=maintenance&amp;a=recharger&amp;id_engin=<?= (int) $a->getIdEngin() ?>">Recharger</a>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if (!empty($retards)): ?>
    <div class="alert alert-error" role="alert">
        <strong>Locations en retard :</strong>
        <?= count($retards) ?> location(s) dépassent la durée maximale de <?= e(formaterDuree($dureeMaxMinutes * 60)) ?>
        (engins peut-être oubliés ou abandonnés).
        <ul class="alert-list">
            <?php foreach ($retards as $r): ?>
                <li>
                    <strong><?= e($r->getNomEngin()) ?></strong> (<?= e($r->getParkingDepart()) ?>) loué par <?= e($r->getNomClient()) ?>
                    - en cours depuis <?= e(formaterDuree((int) $r->getSecondesEcoulees())) ?>
                    (+<?= e(formaterDuree($r->getSecondesRetard())) ?>)
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="stats-grid">
    <div class="stat-card">
        <div class="label">Engins</div>
        <div class="value" data-count="<?= (int) $statsEngins['total'] ?>"><?= (int) $statsEngins['total'] ?></div>
    </div>
    <div class="stat-card">
        <div class="label">Disponibles</div>
        <div class="value accent" data-count="<?= (int) $statsEngins['disponibles'] ?>"><?= (int) $statsEngins['disponibles'] ?></div>
    </div>
    <div class="stat-card">
        <div class="label">Loués</div>
        <div class="value red" data-count="<?= (int) $statsEngins['loues'] ?>"><?= (int) $statsEngins['loues'] ?></div>
    </div>
    <div class="stat-card">
        <div class="label">En maintenance</div>
        <div class="value" data-count="<?= (int) $statsEngins['maintenance'] ?>"><?= (int) $statsEngins['maintenance'] ?></div>
    </div>
    <div class="stat-card">
        <div class="label">Maintenances en cours</div>
        <div class="value" data-count="<?= (int) $maintenancesEnCours ?>"><?= (int) $maintenancesEnCours ?></div>
    </div>
    <div class="stat-card">
        <div class="label">Locations en cours</div>
        <div class="value accent" data-count="<?= (int) $statsLocations['en_cours'] ?>"><?= (int) $statsLocations['en_cours'] ?></div>
    </div>
    <div class="stat-card">
        <div class="label">Locations en retard</div>
        <div class="value red" data-count="<?= (int) $statsLocations['en_retard'] ?>"><?= (int) $statsLocations['en_retard'] ?></div>
    </div>
    <div class="stat-card">
        <div class="label">Revenus (DT)</div>
        <div class="value"><?= e(number_format($statsLocations['revenu'], 3)) ?></div>
    </div>
</div>

<div class="card">
    <div class="card-head">
        <h2>Locations en cours et récentes</h2>
        <a class="btn btn-light" href="index.php?action=mm_admin&amp;c=location&amp;a=index">Voir toutes les locations</a>
    </div>

    <?php if (empty($dernieres)): ?>
        <p class="empty">Aucune location pour le moment.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th scope="col">Client</th>
                    <th scope="col">Engin</th>
                    <th scope="col">Parking</th>
                    <th scope="col">Début</th>
                    <th scope="col">Statut</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($dernieres as $loc): ?>
                <tr class="<?= $loc->getEnRetard() ? 'row-retard' : '' ?>">
                    <td><strong><?= e($loc->getNomClient()) ?></strong></td>
                    <td>
                        <?= e($loc->getNomEngin()) ?>
                        <span class="badge badge-type badge-<?= e(slugType($loc->getType())) ?>"><?= e($loc->getType()) ?></span>
                    </td>
                    <td><?= e($loc->getParkingDepart()) ?><?php if ($loc->getParkingArrivee() !== null && $loc->getParkingArrivee() !== $loc->getParkingDepart()): ?> &rarr; <?= e($loc->getParkingArrivee()) ?><?php endif; ?></td>
                    <td><?= e($loc->getDateDebut()) ?></td>
                    <td>
                        <span class="badge badge-<?= e($loc->getStatut()) ?>"><?= $loc->getStatut() === 'en_cours' ? 'En cours' : 'Terminée' ?></span>
                        <?php if ($loc->getEnRetard()): ?><span class="badge badge-retard">En retard</span><?php endif; ?>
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
