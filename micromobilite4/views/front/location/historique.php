<?php require __DIR__ . '/../../../includes/header.php'; ?>

<section class="container wide xwide">
    <?php renderFlash(); ?>
    <h1>Locations</h1>
    <p class="tagline">Toutes les locations d'engins : qui a loué quel vélo ou quelle trottinette, et quand.</p>

    <form class="filters single" method="GET" action="index.php" novalidate>
        <input type="hidden" name="controller" value="location">
        <input type="hidden" name="action" value="historique">

        <div>
            <label for="nom_client">Rechercher par nom du client (facultatif)</label>
            <input type="text" id="nom_client" name="nom_client" value="<?= e($nomClient) ?>" placeholder="Ex : Mohamed"<?= attrsErreur($errors, 'nom_client') ?>>
            <?= messageErreur($errors, 'nom_client') ?>
        </div>

        <button type="submit">Filtrer</button>
    </form>

    <?php if (empty($errors)): ?>
        <?php if (empty($locations)): ?>
            <p class="empty">
                <?php if ($nomClient !== ''): ?>
                    Aucune location trouvée pour « <?= e($nomClient) ?> ».
                <?php else: ?>
                    Aucune location pour le moment.
                <?php endif; ?>
            </p>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Client</th>
                            <th>Engin</th>
                            <th>Parking</th>
                            <th>Début</th>
                            <th>Fin</th>
                            <th>Montant</th>
                            <th>Statut</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($locations as $loc): ?>
                        <tr class="<?= !empty($loc['en_retard']) ? 'row-retard' : '' ?>">
                            <td><?= (int) $loc['id_location'] ?></td>
                            <td><strong><?= e($loc['nom_client']) ?></strong></td>
                            <td>
                                <?= e($loc['nom']) ?>
                                <span class="badge badge-<?= e($loc['type']) ?>"><?= $loc['type'] === 'velo' ? 'Vélo' : 'Trottinette' ?></span>
                            </td>
                            <td><?= e($loc['nom_parking']) ?></td>
                            <td><?= e($loc['date_debut']) ?></td>
                            <td><?= $loc['date_fin'] ? e($loc['date_fin']) : '-' ?></td>
                            <td>
                                <?= $loc['montant'] !== null ? '<span class="price">' . e(number_format((float) $loc['montant'], 3)) . ' DT</span>' : '-' ?>
                                <?php if ((float) $loc['surcharge'] > 0): ?>
                                    <div class="renter">dont surcharge : <strong><?= e(number_format((float) $loc['surcharge'], 3)) ?> DT</strong></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge badge-<?= e($loc['statut']) ?>"><?= $loc['statut'] === 'en_cours' ? 'En cours' : 'Terminée' ?></span>
                                <?php if (!empty($loc['en_retard'])): ?>
                                    <span class="badge badge-retard">En retard</span>
                                    <div class="renter">+<?= e(formaterDuree(dureeEnRetard((int) $loc['secondes_ecoulees']))) ?> de dépassement</div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($loc['statut'] === 'en_cours'): ?>
                                    <form class="inline-form" method="POST" action="index.php?controller=location&amp;action=terminer" novalidate>
                                        <input type="hidden" name="id_location" value="<?= (int) $loc['id_location'] ?>">
                                        <input type="hidden" name="nom_client" value="<?= e($loc['nom_client']) ?>">
                                        <button class="btn-sm" type="submit">Terminer</button>
                                    </form>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/../../../includes/footer.php'; ?>
