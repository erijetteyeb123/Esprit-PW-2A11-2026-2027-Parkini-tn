<?php
require_once __DIR__ . '/../../../includes/head.php';
require_once __DIR__ . '/../../../includes/navbar.php';
?>

<section class="container wide xwide">
    <?php renderFlash(); ?>
    <h1>Engins</h1>
    <p class="tagline">Louez un vélo ou une trottinette pour rejoindre le centre-ville après avoir garé votre voiture.</p>

    <form class="filters" method="GET" action="index.php" novalidate>
        <input type="hidden" name="controller" value="engin">
        <input type="hidden" name="action" value="index">

        <div>
            <label for="type">Type</label>
            <select name="type" id="type"<?= attrsErreur($errors, 'type') ?>>
                <option value="">Tous</option>
                <?php foreach ($types as $t): ?>
                <option value="<?= e($t) ?>" <?= $type === $t ? 'selected' : '' ?>><?= e($t) ?></option>
                <?php endforeach; ?>
            </select>
            <?= messageErreur($errors, 'type') ?>
        </div>

        <div>
            <label for="parking">Parking</label>
            <select name="parking" id="parking"<?= attrsErreur($errors, 'parking') ?>>
                <option value="">Tous</option>
                <?php foreach ($parkings as $p): ?>
                    <option value="<?= e($p) ?>" <?= $parking === $p ? 'selected' : '' ?>><?= e($p) ?></option>
                <?php endforeach; ?>
            </select>
            <?= messageErreur($errors, 'parking') ?>
        </div>

        <button type="submit">Filtrer</button>
    </form>

    <?php if (empty($engins)): ?>
        <p class="empty">Aucun engin trouvé.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Nom</th>
                        <th>Type</th>
                        <th>Parking</th>
                        <th>Batterie</th>
                        <th>Tarif / minute</th>
                        <th>Statut</th>
                        <th>Action</th>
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
                                <span class="badge badge-loue">Loué</span>
                                <?php if (!empty($eng->getLocataire())): ?>
                                    <div class="renter">par <strong><?= e($eng->getLocataire()) ?></strong></div>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="badge badge-disponible">Disponible</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($estLoue): ?>
                                -
                            <?php elseif ($eng->getMotifRefus() === null): ?>
                                <a class="btn-cta green btn-sm" data-modal href="index.php?controller=location&amp;action=louer&amp;id=<?= (int) $eng->getIdEngin() ?>">Louer</a>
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
require_once __DIR__ . '/../../../includes/footer.php';
require_once __DIR__ . '/../../../includes/scripts.php';
?>
