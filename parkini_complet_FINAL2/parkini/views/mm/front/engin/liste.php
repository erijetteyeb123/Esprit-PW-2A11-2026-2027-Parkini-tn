<?php
require_once __DIR__ . '/../../../../includes/mm/head.php';
require_once __DIR__ . '/../../../../includes/mm/navbar.php';
?>

<section class="container wide xwide">
    <?php renderFlash(); ?>
    <h1>Vehicles</h1>
    <p class="tagline">Rent a bike or scooter to reach the city centre after parking your car.</p>

    <form class="filters" method="GET" action="index.php" novalidate>
        <input type="hidden" name="action" value="mm">
        <input type="hidden" name="c" value="engin">
        <input type="hidden" name="a" value="index">

        <div>
            <label for="type">Type</label>
            <select name="type" id="type"<?= attrsErreur($errors, 'type') ?>>
                <option value="">All</option>
                <?php foreach ($types as $t): ?>
                <option value="<?= e($t) ?>" <?= $type === $t ? 'selected' : '' ?>><?= e($t) ?></option>
                <?php endforeach; ?>
            </select>
            <?= messageErreur($errors, 'type') ?>
        </div>

        <div>
            <label for="parking">Parking</label>
            <select name="parking" id="parking"<?= attrsErreur($errors, 'parking') ?>>
                <option value="">All</option>
                <?php foreach ($parkings as $p): ?>
                    <option value="<?= e($p) ?>" <?= $parking === $p ? 'selected' : '' ?>><?= e($p) ?></option>
                <?php endforeach; ?>
            </select>
            <?= messageErreur($errors, 'parking') ?>
        </div>

        <button type="submit">Filter</button>
    </form>

    <?php if (empty($engins)): ?>
        <p class="empty">No vehicle found.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Name</th>
                        <th scope="col">Type</th>
                        <th scope="col">Parking</th>
                        <th scope="col">Battery</th>
                        <th scope="col">Rate / minute</th>
                        <th scope="col">Status</th>
                        <th scope="col">Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($engins as $eng): ?>
                    <?php
                        $niveau = (int) $eng->getNiveauBatterie();
                        $estLoue = $eng->getStatut() === 'loue';
                    ?>
                    <tr>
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
                            <?php if ($estLoue): ?>
                                <span class="badge badge-loue">Rented</span>
                                <?php if ($eng->getLocataire() === ($_SESSION['username'] ?? null)): ?>
                                    <div class="renter">par <strong>you</strong></div>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="badge badge-disponible">Available</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($estLoue): ?>
                                -
                            <?php elseif ($eng->getMotifRefus() === null): ?>
                                <a class="btn-cta green btn-sm" data-modal href="index.php?action=mm&amp;c=location&amp;a=louer&amp;id=<?= (int) $eng->getIdEngin() ?>">Rent</a>
                            <?php else: ?>
                                <span class="btn-disabled"><?= e($eng->getMotifRefus()) ?></span>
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
