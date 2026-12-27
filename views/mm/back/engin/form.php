<div class="mm-modal-overlay ouvert" id="mm-modal-formulaire" role="dialog" aria-modal="true" aria-labelledby="mm-modal-formulaire-titre">
    <div class="mm-modal">
        <div class="mm-modal-head">
            <h2 id="mm-modal-formulaire-titre"><?= $mode === 'ajout' ? 'Nouvel engin' : 'Modifier « ' . e($engin->getNom()) . ' »' ?></h2>
            <a class="mm-modal-close" href="index.php?action=mm_admin&amp;c=engin&amp;a=index" data-close aria-label="Fermer">&times;</a>
        </div>

    <form class="form" method="POST"
          action="index.php?action=mm_admin&amp;c=engin&amp;a=<?= $mode === 'ajout' ? 'ajouter' : 'modifier' ?>" novalidate>
        <?= csrfField() ?>
        <?php if ($mode === 'edition'): ?>
            <input type="hidden" name="id" value="<?= (int) $engin->getIdEngin() ?>">
        <?php endif; ?>

        <div class="form-grid">
            <div>
                <label for="m-type">Type</label>
                <input type="text" id="m-type" name="type" value="<?= e($valeurs['type']) ?>" list="liste-types" placeholder="Ex : Vélo, Trottinette"<?= attrsErreur($errM, 'type') ?>>
                <datalist id="liste-types">
                    <?php foreach ($types as $t): ?>
                        <option value="<?= e($t) ?>"></option>
                    <?php endforeach; ?>
                </datalist>
                <?= messageErreur($errM, 'type', 'm-') ?>
                <div class="hint">Choisissez un type existant ou saisissez-en un nouveau.</div>
            </div>

            <div>
                <label for="m-consommation_minute">Consommation (% de batterie par minute)</label>
                <input type="text" id="m-consommation_minute" name="consommation_minute" value="<?= e($valeurs['consommation_minute']) ?>" placeholder="Ex : 0.50"<?= attrsErreur($errM, 'consommation_minute') ?>>
                <?= messageErreur($errM, 'consommation_minute', 'm-') ?>
                <?php if (!empty($consos)): ?>
                    <div class="hint">Déjà utilisée :
                        <?php foreach ($consos as $typeConso => $conso): ?>
                            <?= e($typeConso) ?> = <?= e($conso) ?> %/min;
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="full">
                <label for="m-nom">Nom de l'engin</label>
                <input type="text" id="m-nom" name="nom" value="<?= e($valeurs['nom']) ?>" placeholder="Ex : Trottinette 04"<?= attrsErreur($errM, 'nom') ?>>
                <?= messageErreur($errM, 'nom', 'm-') ?>
            </div>

            <div class="full">
                <label for="m-nom_parking">Parking</label>
                <input type="text" id="m-nom_parking" name="nom_parking" list="liste-parkings" autocomplete="off" value="<?= e($valeurs['nom_parking']) ?>" placeholder="Ex : Parking Tunis"<?= attrsErreur($errM, 'nom_parking') ?>>
                <?= messageErreur($errM, 'nom_parking', 'm-') ?>
            </div>

            <?php $idLat = 'm-latitude'; $idLng = 'm-longitude'; $idParking = 'm-nom_parking'; require __DIR__ . '/../_selecteur_carte.php'; ?>

            <div>
                <label for="m-latitude">Latitude (GPS, facultatif)</label>
                <input type="text" id="m-latitude" name="latitude" value="<?= e($valeurs['latitude']) ?>" placeholder="Ex : 36.820500"<?= attrsErreur($errM, 'latitude') ?>>
                <?= messageErreur($errM, 'latitude', 'm-') ?>
            </div>

            <div>
                <label for="m-longitude">Longitude (GPS, facultatif)</label>
                <input type="text" id="m-longitude" name="longitude" value="<?= e($valeurs['longitude']) ?>" placeholder="Ex : 10.179000"<?= attrsErreur($errM, 'longitude') ?>>
                <?= messageErreur($errM, 'longitude', 'm-') ?>
            </div>

            <div>
                <label for="m-niveau_batterie">Niveau de batterie (%)</label>
                <input type="text" id="m-niveau_batterie" name="niveau_batterie" value="<?= e($valeurs['niveau_batterie']) ?>" placeholder="0 à 100"<?= attrsErreur($errM, 'niveau_batterie') ?>>
                <?= messageErreur($errM, 'niveau_batterie', 'm-') ?>
                <div class="hint">Sous <?= (int) $batterieMin ?> %, l'engin passe automatiquement en maintenance.</div>
            </div>

            <div>
                <label for="m-tarif_minute">Tarif par minute (DT)</label>
                <input type="text" id="m-tarif_minute" name="tarif_minute" value="<?= e($valeurs['tarif_minute']) ?>" placeholder="Ex : 0.250"<?= attrsErreur($errM, 'tarif_minute') ?>>
                <?= messageErreur($errM, 'tarif_minute', 'm-') ?>
            </div>

            <div class="full">
                <label for="m-statut">Statut</label>
                <?php if ($statutModifiable): ?>
                    <select id="m-statut" name="statut"<?= attrsErreur($errM, 'statut') ?>>
                        <option value="disponible" <?= $valeurs['statut'] === 'disponible' ? 'selected' : '' ?>>Disponible</option>
                        <option value="maintenance" <?= $valeurs['statut'] === 'maintenance' ? 'selected' : '' ?>>Maintenance</option>
                    </select>
                    <?= messageErreur($errM, 'statut', 'm-') ?>
                <?php else: ?>
                    <div class="locked">
                        <span class="badge badge-loue">Loué</span>
                        Le statut change automatiquement quand la location se termine.
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="actions">
            <button class="btn btn-primary" type="submit"><?= $mode === 'ajout' ? 'Ajouter' : 'Enregistrer' ?></button>
            <a class="btn btn-light" href="index.php?action=mm_admin&amp;c=engin&amp;a=index" data-close>Annuler</a>
        </div>
    </form>
    </div>
</div>
