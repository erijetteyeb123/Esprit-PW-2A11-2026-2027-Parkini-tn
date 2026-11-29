<?php require __DIR__ . '/../../../includes/admin_header.php'; ?>

<div class="card" style="margin-bottom:20px">
    <div class="card-head">
        <h2>Filtrer les locations</h2>
    </div>

    <form class="form filters" method="GET" action="admin.php" novalidate>
        <input type="hidden" name="controller" value="location">
        <input type="hidden" name="action" value="index">

        <div>
            <label for="client">Nom du client</label>
            <input type="text" id="client" name="client" value="<?= e($client) ?>" placeholder="Ex : Mohamed"<?= attrsErreur($errors, 'client') ?>>
            <?= messageErreur($errors, 'client') ?>
        </div>

        <div>
            <label for="statut">Statut</label>
            <select id="statut" name="statut"<?= attrsErreur($errors, 'statut') ?>>
                <option value="">Tous</option>
                <option value="en_cours" <?= $statut === 'en_cours' ? 'selected' : '' ?>>En cours</option>
                <option value="terminee" <?= $statut === 'terminee' ? 'selected' : '' ?>>Terminée</option>
            </select>
            <?= messageErreur($errors, 'statut') ?>
        </div>

        <div>
            <label for="type">Type d'engin</label>
            <select id="type" name="type"<?= attrsErreur($errors, 'type') ?>>
                <option value="">Tous</option>
                <option value="velo" <?= $type === 'velo' ? 'selected' : '' ?>>Vélo</option>
                <option value="trottinette" <?= $type === 'trottinette' ? 'selected' : '' ?>>Trottinette</option>
            </select>
            <?= messageErreur($errors, 'type') ?>
        </div>

        <div class="actions">
            <button class="btn btn-primary" type="submit">Filtrer</button>
            <a class="btn btn-light" href="admin.php?controller=location&amp;action=index">Réinitialiser</a>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-head">
        <h2>Locations</h2>
    </div>

    <div class="summary">
        <span><strong><?= count($locations) ?></strong> location(s)</span>
        <span>Montant total : <strong><?= e(number_format($totalMontant, 3)) ?> DT</strong></span>
    </div>

    <?php if (empty($locations)): ?>
        <p class="empty">Aucune location trouvée.</p>
    <?php else: ?>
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
                        <span class="badge badge-<?= e($loc['type']) ?>"><?= e(libelleType($loc['type'])) ?></span>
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
                    <td class="actions">
                        <?php if ($loc['statut'] === 'en_cours'): ?>
                            <form class="inline" method="POST" action="admin.php?controller=location&amp;action=terminer"
                                  data-confirm="Terminer la location de « <?= e($loc['nom_client']) ?> » ?" novalidate>
                                <?= csrfField() ?>
                                <input type="hidden" name="id_location" value="<?= (int) $loc['id_location'] ?>">
                                <button class="btn btn-primary" type="submit">Terminer</button>
                            </form>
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

<?php require __DIR__ . '/../../../includes/admin_footer.php'; ?>
