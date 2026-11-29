<?php require __DIR__ . '/../../../includes/admin_header.php'; ?>

<?php if (!empty($alertesBatterie)): ?>
    <div class="alert alert-error" role="alert">
        <strong>Alerte batterie :</strong>
        <?= count($alertesBatterie) ?> engin(s) sous <?= (int) LocationEngin::BATTERIE_MIN ?> % de batterie, à recharger.
        <ul class="alert-list">
            <?php foreach ($alertesBatterie as $a): ?>
                <li>
                    <strong><?= e($a['nom']) ?></strong> (<?= e($a['nom_parking']) ?>) : <?= (int) $a['niveau_batterie'] ?> %
                    - <?= e(libelleStatutEngin($a['statut'])) ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if (!empty($retards)): ?>
    <div class="alert alert-error" role="alert">
        <strong>Locations en retard :</strong>
        <?= count($retards) ?> location(s) dépassent la durée maximale de <?= e(formaterDuree(LocationEngin::DUREE_MAX_MINUTES * 60)) ?>
        (engins peut-être oubliés ou abandonnés).
        <ul class="alert-list">
            <?php foreach ($retards as $r): ?>
                <li>
                    <strong><?= e($r['nom']) ?></strong> (<?= e($r['nom_parking']) ?>) loué par <?= e($r['nom_client']) ?>
                    - en cours depuis <?= e(formaterDuree((int) $r['secondes_ecoulees'])) ?>
                    (+<?= e(formaterDuree(dureeEnRetard((int) $r['secondes_ecoulees']))) ?>)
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
        <a class="btn btn-light" href="admin.php?controller=location&amp;action=index">Voir toutes les locations</a>
    </div>

    <?php if (empty($dernieres)): ?>
        <p class="empty">Aucune location pour le moment.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Client</th>
                    <th>Engin</th>
                    <th>Parking</th>
                    <th>Début</th>
                    <th>Statut</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($dernieres as $loc): ?>
                <tr class="<?= !empty($loc['en_retard']) ? 'row-retard' : '' ?>">
                    <td><strong><?= e($loc['nom_client']) ?></strong></td>
                    <td>
                        <?= e($loc['nom']) ?>
                        <span class="badge badge-<?= e($loc['type']) ?>"><?= e(libelleType($loc['type'])) ?></span>
                    </td>
                    <td><?= e($loc['nom_parking']) ?></td>
                    <td><?= e($loc['date_debut']) ?></td>
                    <td>
                        <span class="badge badge-<?= e($loc['statut']) ?>"><?= $loc['statut'] === 'en_cours' ? 'En cours' : 'Terminée' ?></span>
                        <?php if (!empty($loc['en_retard'])): ?><span class="badge badge-retard">En retard</span><?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../../../includes/admin_footer.php'; ?>
