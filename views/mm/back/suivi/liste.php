<?php
require_once __DIR__ . '/../../../../includes/mm/admin_head.php';
require_once __DIR__ . '/../../../../includes/mm/admin_navbar.php';
?>

<div class="card">
    <div class="card-head">
        <h2>Carte en direct</h2>
        <span class="renter" id="suivi-etat">Actualisation automatique toutes les 4 secondes</span>
    </div>
    <p class="hint">Un engin loué dont le client active le suivi GPS (page Locations du site client) se déplace sur la carte et affiche « En direct ».</p>
    <div id="carte-suivi" class="carte-suivi" data-mode="tous" data-url="index.php?action=mm_admin&amp;c=suivi&amp;a=positions"></div>
</div>

<div class="card">
    <div class="card-head">
        <h2>Position actuelle des engins (<?= count($positions) ?>)</h2>
    </div>

    <?php if (empty($positions)): ?>
        <p class="empty">Aucun engin.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th scope="col">Engin</th>
                    <th scope="col">Statut</th>
                    <th scope="col">Position (parking)</th>
                    <th scope="col">GPS</th>
                    <th scope="col">Position mise à jour</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($positions as $p): ?>
                <tr data-engin="<?= (int) $p->getIdEngin() ?>">
                    <td>
                        <strong><?= e($p->getNom()) ?></strong>
                        <div class="renter"><span class="badge badge-type badge-<?= e(slugType($p->getType())) ?>"><?= e($p->getType()) ?></span></div>
                    </td>
                    <td>
                        <span class="badge badge-<?= e($p->getStatut()) ?>"><?= e(libelleStatutEngin($p->getStatut())) ?></span>
                        <?php if ($p->getStatut() === 'loue' && $p->getLocataire()): ?>
                            <div class="renter">par <?= e($p->getLocataire()) ?></div>
                        <?php endif; ?>
                    </td>
                    <td><?= e($p->getNomParking()) ?></td>
                    <td class="js-gps">
                        <?php if ($p->getLatitude() !== null && $p->getLongitude() !== null): ?>
                            <?= e(number_format((float) $p->getLatitude(), 6)) ?>, <?= e(number_format((float) $p->getLongitude(), 6)) ?>
                            <div class="renter"><a href="<?= e(urlCarte($p->getLatitude(), $p->getLongitude())) ?>" target="_blank" rel="noopener">Voir sur la carte</a></div>
                        <?php else: ?>
                            <span class="renter">Non renseigné</span>
                        <?php endif; ?>
                    </td>
                    <td class="js-maj">
                        <?= $p->getDatePosition() !== null ? e($p->getDatePosition()) : '-' ?>
                        <?php if ($p->getStatut() === 'loue' && $p->getLoueDepuis() !== null): ?>
                            <div class="renter">loué depuis le <?= e($p->getLoueDepuis()) ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="actions">
                        <a class="btn btn-light" href="index.php?action=mm_admin&amp;c=suivi&amp;a=detail&amp;id=<?= (int) $p->getIdEngin() ?>">Détails / historique</a>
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
