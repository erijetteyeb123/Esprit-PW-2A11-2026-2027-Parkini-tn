<?php
require_once __DIR__ . '/../../../../includes/mm/admin_head.php';
require_once __DIR__ . '/../../../../includes/mm/admin_navbar.php';
?>

<div class="card" style="margin-bottom:20px">
    <div class="card-head">
        <h2>Filtrer les locations</h2>
    </div>

    <form class="form filters" method="GET" action="index.php" novalidate>
        <input type="hidden" name="action" value="mm_admin">
        <input type="hidden" name="c" value="location">
        <input type="hidden" name="a" value="index">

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
                <?php foreach ($types as $t): ?>
                <option value="<?= e($t) ?>" <?= $type === $t ? 'selected' : '' ?>><?= e($t) ?></option>
                <?php endforeach; ?>
            </select>
            <?= messageErreur($errors, 'type') ?>
        </div>

        <div class="actions">
            <button class="btn btn-primary" type="submit">Filtrer</button>
            <a class="btn btn-light" href="index.php?action=mm_admin&amp;c=location&amp;a=index">Réinitialiser</a>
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
                    <th scope="col">#</th>
                    <th scope="col">Client</th>
                    <th scope="col">Engin</th>
                    <th scope="col">Parking</th>
                    <th scope="col">Début</th>
                    <th scope="col">Fin</th>
                    <th scope="col">Montant</th>
                    <th scope="col">Statut</th>
                    <th scope="col">Action</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($locations as $loc): ?>
                <tr class="<?= $loc->getEnRetard() ? 'row-retard' : '' ?>">
                    <td><?= (int) $loc->getIdLocation() ?></td>
                    <td><strong><?= e($loc->getNomClient()) ?></strong></td>
                    <td>
                        <?= e($loc->getNomEngin()) ?>
                        <span class="badge badge-type badge-<?= e(slugType($loc->getType())) ?>"><?= e($loc->getType()) ?></span>
                    </td>
                    <td><?= e($loc->getParkingDepart()) ?><?php if ($loc->getParkingArrivee() !== null && $loc->getParkingArrivee() !== $loc->getParkingDepart()): ?> &rarr; <?= e($loc->getParkingArrivee()) ?><?php endif; ?></td>
                    <td><?= e($loc->getDateDebut()) ?></td>
                    <td><?= $loc->getDateFin() ? e($loc->getDateFin()) : '-' ?></td>
                    <td>
                        <?= $loc->getMontant() !== null ? '<span class="price">' . e(number_format((float) $loc->getMontant(), 3)) . ' DT</span>' : '-' ?>
                        <?php if ((float) $loc->getSurcharge() > 0): ?>
                            <div class="renter">dont surcharge : <strong><?= e(number_format((float) $loc->getSurcharge(), 3)) ?> DT</strong></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="badge badge-<?= e($loc->getStatut()) ?>"><?= $loc->getStatut() === 'en_cours' ? 'En cours' : 'Terminée' ?></span>
                        <?php if ($loc->getEnRetard()): ?>
                            <span class="badge badge-retard">En retard</span>
                            <div class="renter">+<?= e(formaterDuree($loc->getSecondesRetard())) ?> de dépassement</div>
                        <?php endif; ?>
                    </td>
                    <td class="actions">
                        <?php if ($loc->getStatut() === 'en_cours'): ?>
                            <form class="inline" method="POST" action="index.php?action=mm_admin&amp;c=location&amp;a=terminer"
                                  data-confirm="Terminer la location de « <?= e($loc->getNomClient()) ?> » ?" novalidate>
                                <?= csrfField() ?>
                                <input type="hidden" name="id_location" value="<?= (int) $loc->getIdLocation() ?>">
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

<?php
require_once __DIR__ . '/../../../../includes/mm/admin_footer.php';
require_once __DIR__ . '/../../../../includes/mm/admin_scripts.php';
?>
