<?php
require_once __DIR__ . '/../../../../includes/mm/admin_head.php';
require_once __DIR__ . '/../../../../includes/mm/admin_navbar.php';
?>

<div class="card">
    <div class="card-head">
        <h2><?= e($engin->getNom()) ?> <span class="badge badge-<?= e($engin->getStatut()) ?>"><?= e(libelleStatutEngin($engin->getStatut())) ?></span></h2>
        <a class="btn btn-light" href="index.php?action=mm_admin&amp;c=suivi&amp;a=index">&larr; Tous les engins</a>
    </div>

    <p>
        <span class="badge badge-type badge-<?= e(slugType($engin->getType())) ?>"><?= e($engin->getType()) ?></span>
        Parking actuel : <strong><?= e($engin->getNomParking()) ?></strong> &middot;
        Batterie : <strong><?= (int) $engin->getNiveauBatterie() ?> %</strong>
        <?php if ($engin->getDatePosition() !== null): ?>
            &middot; Position mise à jour le <strong><?= e($engin->getDatePosition()) ?></strong>
        <?php endif; ?>
    </p>

    <p id="suivi-lecture" class="suivi-lecture" aria-live="polite">
        <?php if ($engin->getLatitude() !== null && $engin->getLongitude() !== null): ?>
            GPS : <?= e(number_format((float) $engin->getLatitude(), 6)) ?>, <?= e(number_format((float) $engin->getLongitude(), 6)) ?>
            &middot; <a href="<?= e(urlCarte($engin->getLatitude(), $engin->getLongitude())) ?>" target="_blank" rel="noopener">Ouvrir sur OpenStreetMap</a>
        <?php else: ?>
            Coordonnées GPS non renseignées : la position est connue au niveau du parking uniquement.
        <?php endif; ?>
    </p>
    <p class="hint">La carte se met à jour toute seule (toutes les 4 secondes). Quand le client loue cet engin et active le suivi GPS, le marqueur bouge et « En direct » s'affiche.
        <span id="suivi-etat"></span></p>
    <div id="carte-suivi" class="carte-suivi" data-mode="un"
         data-url="index.php?action=mm_admin&amp;c=suivi&amp;a=positions&amp;id=<?= (int) $engin->getIdEngin() ?>"></div>
</div>

<div class="card">
    <div class="card-head">
        <h2>Position de l'engin</h2>
        <?php if ($engin->getStatut() !== 'loue'): ?>
            <a class="btn btn-primary" href="index.php?action=mm_admin&amp;c=suivi&amp;a=detail&amp;id=<?= (int) $engin->getIdEngin() ?>&amp;modal=position" data-open="mm-modal-formulaire">Mettre à jour la position</a>
        <?php endif; ?>
    </div>
    <?php if ($engin->getStatut() === 'loue'): ?>
        <p class="hint">Engin en cours de location : sa position sera mise à jour à la fin de la location.</p>
    <?php else: ?>
        <p>Parking actuel : <strong><?= e($engin->getNomParking()) ?></strong></p>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-head"><h2>Historique des déplacements (<?= count($historique) ?>)</h2></div>
    <p class="hint">Seuls les déplacements liés aux locations sont historisés (parking de départ et parking d'arrivée de chaque location). Les mises à jour manuelles de position, les maintenances et les recharges ne sont pas conservées dans un historique.</p>
    <?php if (empty($historique)): ?>
        <p class="empty">Aucune location pour cet engin.</p>
    <?php else: ?>
        <table>
            <thead><tr><th scope="col">Date</th><th scope="col">Client</th><th scope="col">Déplacement</th><th scope="col">Statut</th></tr></thead>
            <tbody>
            <?php foreach ($historique as $h): ?>
                <tr>
                    <td><?= e($h->getDateDebut()) ?></td>
                    <td><?= e($h->getNomClient()) ?></td>
                    <td>
                        <?= e($h->getParkingDepart()) ?> &rarr;
                        <?= $h->getParkingArrivee() !== null ? e($h->getParkingArrivee()) : '<span class="renter">en cours</span>' ?>
                    </td>
                    <td><span class="badge badge-<?= e($h->getStatut()) ?>"><?= $h->getStatut() === 'en_cours' ? 'En cours' : 'Terminée' ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php if ($engin->getStatut() !== 'loue'): ?>
<div class="mm-modal-overlay<?= (!empty($errors) || ($_GET['modal'] ?? '') === 'position') ? ' ouvert' : '' ?>" id="mm-modal-formulaire" role="dialog" aria-modal="true" aria-labelledby="mm-modal-formulaire-titre">
    <div class="mm-modal">
        <div class="mm-modal-head">
            <h2 id="mm-modal-formulaire-titre">Mettre à jour la position</h2>
            <a class="mm-modal-close" href="index.php?action=mm_admin&amp;c=suivi&amp;a=detail&amp;id=<?= (int) $engin->getIdEngin() ?>" data-close aria-label="Fermer">&times;</a>
        </div>
    <form class="form" method="POST" action="index.php?action=mm_admin&amp;c=suivi&amp;a=deplacer" novalidate>
        <?= csrfField() ?>
        <input type="hidden" name="id" value="<?= (int) $engin->getIdEngin() ?>">
        <div class="form-grid">
            <div class="full">
                <label for="nom_parking">Nouveau parking</label>
                <input type="text" id="nom_parking" name="nom_parking" list="liste-parkings" autocomplete="off" value="<?= e($valeurs['nom_parking']) ?>"<?= attrsErreur($errors, 'nom_parking') ?>>
                <?= messageErreur($errors, 'nom_parking') ?>
            </div>
            <?php $idLat = 'latitude'; $idLng = 'longitude'; $idParking = 'nom_parking'; require __DIR__ . '/../_selecteur_carte.php'; ?>
            <div>
                <label for="latitude">Latitude (facultatif)</label>
                <input type="text" id="latitude" name="latitude" value="<?= e($valeurs['latitude']) ?>"<?= attrsErreur($errors, 'latitude') ?>>
                <?= messageErreur($errors, 'latitude') ?>
            </div>
            <div>
                <label for="longitude">Longitude (facultatif)</label>
                <input type="text" id="longitude" name="longitude" value="<?= e($valeurs['longitude']) ?>"<?= attrsErreur($errors, 'longitude') ?>>
                <?= messageErreur($errors, 'longitude') ?>
            </div>
        </div>
        <div class="actions">
            <button class="btn btn-primary" type="submit">Enregistrer la position</button>
            <a class="btn btn-light" href="index.php?action=mm_admin&amp;c=suivi&amp;a=detail&amp;id=<?= (int) $engin->getIdEngin() ?>" data-close>Annuler</a>
        </div>
    </form>
    </div>
</div>
<?php endif; ?>

<?php
require_once __DIR__ . '/../../../../includes/mm/admin_footer.php';
require_once __DIR__ . '/../../../../includes/mm/admin_scripts.php';
?>
