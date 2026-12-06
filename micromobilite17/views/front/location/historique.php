<?php
require_once __DIR__ . '/../../../includes/head.php';
require_once __DIR__ . '/../../../includes/navbar.php';
?>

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
                            <td>
                                <?php if ($loc->getStatut() === 'en_cours'): ?>
                                    <a class="btn-cta btn-sm" data-modal href="index.php?controller=location&amp;action=terminer&amp;id_location=<?= (int) $loc->getIdLocation() ?>">Terminer</a>
                                    <div class="suivi-gps" data-suivi-location="<?= (int) $loc->getIdLocation() ?>"
                                         data-suivi-client="<?= e($loc->getNomClient()) ?>"
                                         data-suivi-lat="<?= $loc->getEnginLatitude() !== null ? e(number_format($loc->getEnginLatitude(), 6, '.', '')) : '' ?>"
                                         data-suivi-lng="<?= $loc->getEnginLongitude() !== null ? e(number_format($loc->getEnginLongitude(), 6, '.', '')) : '' ?>">
                                        <button type="button" class="btn-sm btn-gps" data-suivi-action="reel">Activer le suivi GPS</button>
                                        <button type="button" class="btn-sm btn-gps" data-suivi-action="demo">Simuler un trajet (démo)</button>
                                        <div class="suivi-etat renter" role="status" aria-live="polite">Suivi GPS désactivé.</div>
                                    </div>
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

<?php
require_once __DIR__ . '/../../../includes/footer.php';
require_once __DIR__ . '/../../../includes/scripts.php';
?>
