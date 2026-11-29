<?php require __DIR__ . '/../../../includes/admin_header.php'; ?>

<div class="card" style="margin-bottom:20px">
    <div class="card-head">
        <h2>Filtrer les engins</h2>
        <a class="btn btn-primary" href="admin.php?controller=engin&amp;action=ajouter">+ Ajouter un engin</a>
    </div>

    <form class="form filters" method="GET" action="admin.php" novalidate>
        <input type="hidden" name="controller" value="engin">
        <input type="hidden" name="action" value="index">

        <div>
            <label for="q">Nom ou parking</label>
            <input type="text" id="q" name="q" value="<?= e($recherche) ?>" placeholder="Ex : Trottinette, Lafayette"<?= attrsErreur($errors, 'q') ?>>
            <?= messageErreur($errors, 'q') ?>
        </div>

        <div>
            <label for="type">Type</label>
            <select id="type" name="type"<?= attrsErreur($errors, 'type') ?>>
                <option value="">Tous</option>
                <option value="velo" <?= $type === 'velo' ? 'selected' : '' ?>>Vélo</option>
                <option value="trottinette" <?= $type === 'trottinette' ? 'selected' : '' ?>>Trottinette</option>
            </select>
            <?= messageErreur($errors, 'type') ?>
        </div>

        <div>
            <label for="statut">Statut</label>
            <select id="statut" name="statut"<?= attrsErreur($errors, 'statut') ?>>
                <option value="">Tous</option>
                <option value="disponible" <?= $statut === 'disponible' ? 'selected' : '' ?>>Disponible</option>
                <option value="loue" <?= $statut === 'loue' ? 'selected' : '' ?>>Loué</option>
                <option value="maintenance" <?= $statut === 'maintenance' ? 'selected' : '' ?>>Maintenance</option>
            </select>
            <?= messageErreur($errors, 'statut') ?>
        </div>

        <div class="actions">
            <button class="btn btn-primary" type="submit">Filtrer</button>
            <a class="btn btn-light" href="admin.php?controller=engin&amp;action=index">Réinitialiser</a>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-head">
        <h2>Engins (<?= count($engins) ?>)</h2>
    </div>

    <?php if (empty($engins)): ?>
        <p class="empty">Aucun engin trouvé.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Nom</th>
                    <th>Type</th>
                    <th>Parking</th>
                    <th>Batterie</th>
                    <th>Tarif / min</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($engins as $eng): ?>
                <?php $niveau = (int) $eng['niveau_batterie']; ?>
                <tr>
                    <td><?= (int) $eng['id_engin'] ?></td>
                    <td><strong><?= e($eng['nom']) ?></strong></td>
                    <td><span class="badge badge-<?= e($eng['type']) ?>"><?= e(libelleType($eng['type'])) ?></span></td>
                    <td><?= e($eng['nom_parking']) ?></td>
                    <td>
                        <span class="battery <?= batterieClasse($niveau) ?>">
                            <span class="bar"><i style="width: <?= max(0, min(100, $niveau)) ?>%"></i></span>
                            <?= $niveau ?> %
                        </span>
                        <div class="autonomie"><?= e(libelleAutonomie($eng['type'], $niveau)) ?></div>
                    </td>
                    <td><span class="price"><?= e(number_format((float) $eng['tarif_minute'], 3)) ?> DT</span></td>
                    <td>
                        <span class="badge badge-<?= e($eng['statut']) ?>"><?= e(libelleStatutEngin($eng['statut'])) ?></span>
                        <?php if ($eng['statut'] === 'loue' && !empty($eng['locataire'])): ?>
                            <div class="renter">par <strong><?= e($eng['locataire']) ?></strong></div>
                        <?php endif; ?>
                    </td>
                    <td class="actions">
                        <a class="btn btn-light" href="admin.php?controller=engin&amp;action=modifier&amp;id=<?= (int) $eng['id_engin'] ?>">Modifier</a>
                        <form class="inline" method="POST" action="admin.php?controller=engin&amp;action=supprimer"
                              data-confirm="Supprimer l'engin « <?= e($eng['nom']) ?> » ?" novalidate>
                            <?= csrfField() ?>
                            <input type="hidden" name="id" value="<?= (int) $eng['id_engin'] ?>">
                            <button class="btn btn-danger" type="submit">Supprimer</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../../../includes/admin_footer.php'; ?>
