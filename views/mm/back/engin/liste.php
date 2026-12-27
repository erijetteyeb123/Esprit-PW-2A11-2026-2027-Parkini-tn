<?php
require_once __DIR__ . '/../../../../includes/mm/admin_head.php';
require_once __DIR__ . '/../../../../includes/mm/admin_navbar.php';
?>

<div class="card" style="margin-bottom:20px">
    <div class="card-head">
        <h2>Filtrer les engins</h2>
        <a class="btn btn-primary" data-modal href="index.php?action=mm_admin&amp;c=engin&amp;a=ajouter">+ Ajouter un engin</a>
    </div>

    <form class="form filters" method="GET" action="index.php" novalidate>
        <input type="hidden" name="action" value="mm_admin">
        <input type="hidden" name="c" value="engin">
        <input type="hidden" name="a" value="index">

        <div>
            <label for="q">Nom ou parking</label>
            <input type="text" id="q" name="q" value="<?= e($recherche) ?>" placeholder="Ex : Trottinette, Tunis"<?= attrsErreur($errors, 'q') ?>>
            <?= messageErreur($errors, 'q') ?>
        </div>

        <div>
            <label for="type">Type</label>
            <select id="type" name="type"<?= attrsErreur($errors, 'type') ?>>
                <option value="">Tous</option>
                <?php foreach ($types as $t): ?>
                <option value="<?= e($t) ?>" <?= $type === $t ? 'selected' : '' ?>><?= e($t) ?></option>
                <?php endforeach; ?>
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
            <a class="btn btn-light" href="index.php?action=mm_admin&amp;c=engin&amp;a=index">Réinitialiser</a>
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
                    <th scope="col">#</th>
                    <th scope="col">Nom</th>
                    <th scope="col">Type</th>
                    <th scope="col">Parking</th>
                    <th scope="col">Batterie</th>
                    <th scope="col">Tarif / min</th>
                    <th scope="col">Statut</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($engins as $eng): ?>
                <?php $niveau = (int) $eng->getNiveauBatterie(); ?>
                <tr>
                    <td><?= (int) $eng->getIdEngin() ?></td>
                    <td><strong><?= e($eng->getNom()) ?></strong></td>
                    <td><span class="badge badge-type badge-<?= e(slugType($eng->getType())) ?>"><?= e($eng->getType()) ?></span></td>
                    <td><?= e($eng->getNomParking()) ?></td>
                    <td>
                        <span class="battery <?= batterieClasse($niveau) ?>">
                            <span class="bar"><i style="width: <?= max(0, min(100, $niveau)) ?>%"></i></span>
                            <?= $niveau ?> %
                        </span>
                        <div class="autonomie"><?= e(libelleAutonomie($eng->getAutonomieMinutes())) ?></div>
                    </td>
                    <td><span class="price"><?= e(number_format((float) $eng->getTarifMinute(), 3)) ?> DT</span></td>
                    <td>
                        <span class="badge badge-<?= e($eng->getStatut()) ?>"><?= e(libelleStatutEngin($eng->getStatut())) ?></span>
                        <?php if ($eng->getStatut() === 'loue' && !empty($eng->getLocataire())): ?>
                            <div class="renter">par <strong><?= e($eng->getLocataire()) ?></strong></div>
                        <?php endif; ?>
                    </td>
                    <td class="actions">
                        <a class="btn btn-light" href="index.php?action=mm_admin&amp;c=suivi&amp;a=detail&amp;id=<?= (int) $eng->getIdEngin() ?>">Suivi</a>
                        <a class="btn btn-light" data-modal href="index.php?action=mm_admin&amp;c=engin&amp;a=modifier&amp;id=<?= (int) $eng->getIdEngin() ?>">Modifier</a>
                        <form class="inline" method="POST" action="index.php?action=mm_admin&amp;c=engin&amp;a=supprimer"
                              data-confirm="Supprimer l'engin « <?= e($eng->getNom()) ?> » ?" novalidate>
                            <?= csrfField() ?>
                            <input type="hidden" name="id" value="<?= (int) $eng->getIdEngin() ?>">
                            <button class="btn btn-danger" type="submit">Supprimer</button>
                        </form>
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
