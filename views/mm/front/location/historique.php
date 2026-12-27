<?php
require_once __DIR__ . '/../../../../includes/mm/head.php';
require_once __DIR__ . '/../../../../includes/mm/navbar.php';
?>

<section class="container wide xwide">
    <?php renderFlash(); ?>
    <h1>My rentals</h1>
    <p class="tagline">Your bike and scooter rentals.</p>

    <?php if (empty($locations)): ?>
        <p class="empty">No rentals yet. <a href="index.php?action=mm">See available vehicles</a></p>
    <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">#</th>
                            <th scope="col">Client</th>
                            <th scope="col">Vehicle</th>
                            <th scope="col">Parking</th>
                            <th scope="col">Start</th>
                            <th scope="col">End</th>
                            <th scope="col">Amount</th>
                            <th scope="col">Status</th>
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
                                <span class="badge badge-<?= e($loc->getStatut()) ?>"><?= $loc->getStatut() === 'en_cours' ? 'Ongoing' : 'Finished' ?></span>
                                <?php if ($loc->getEnRetard()): ?>
                                    <span class="badge badge-retard">En retard</span>
                                    <div class="renter">+<?= e(formaterDuree($loc->getSecondesRetard())) ?> de dépassement</div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($loc->getStatut() === 'en_cours'): ?>
                                    <a class="btn-cta btn-sm" data-modal href="index.php?action=mm&amp;c=location&amp;a=terminer&amp;id_location=<?= (int) $loc->getIdLocation() ?>">Finish</a>
                                    <div class="suivi-gps" data-suivi-location="<?= (int) $loc->getIdLocation() ?>"
                                         data-suivi-csrf="<?= e(csrfToken()) ?>"
                                         data-suivi-lat="<?= $loc->getEnginLatitude() !== null ? e(number_format($loc->getEnginLatitude(), 6, '.', '')) : '' ?>"
                                         data-suivi-lng="<?= $loc->getEnginLongitude() !== null ? e(number_format($loc->getEnginLongitude(), 6, '.', '')) : '' ?>">
                                        <button type="button" class="btn-sm btn-gps" data-suivi-action="reel">Start GPS tracking</button>
                                        <button type="button" class="btn-sm btn-gps" data-suivi-action="demo">Simulate a trip (demo)</button>
                                        <div class="suivi-etat renter" role="status" aria-live="polite">GPS tracking off.</div>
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
</section>

<?php
require_once __DIR__ . '/../../../../includes/mm/footer.php';
require_once __DIR__ . '/../../../../includes/mm/scripts.php';
?>
