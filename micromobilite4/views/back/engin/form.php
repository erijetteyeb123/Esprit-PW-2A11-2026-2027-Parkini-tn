<?php require __DIR__ . '/../../../includes/admin_header.php'; ?>

<div class="card card-narrow">
    <div class="card-head">
        <h2><?= $mode === 'ajout' ? 'Nouvel engin' : 'Modifier « ' . e($engin['nom']) . ' »' ?></h2>
    </div>

    <form class="form" method="POST"
          action="admin.php?controller=engin&amp;action=<?= $mode === 'ajout' ? 'ajouter' : 'modifier' ?>" novalidate>
        <?= csrfField() ?>
        <?php if ($mode === 'edition'): ?>
            <input type="hidden" name="id" value="<?= (int) $engin['id_engin'] ?>">
        <?php endif; ?>

        <div class="form-grid">
            <div>
                <label for="type">Type</label>
                <select id="type" name="type"<?= attrsErreur($errors, 'type') ?>>
                    <option value="velo" <?= $valeurs['type'] === 'velo' ? 'selected' : '' ?>>Vélo</option>
                    <option value="trottinette" <?= $valeurs['type'] === 'trottinette' ? 'selected' : '' ?>>Trottinette</option>
                </select>
                <?= messageErreur($errors, 'type') ?>
            </div>

            <div>
                <label for="nom">Nom de l'engin</label>
                <input type="text" id="nom" name="nom" value="<?= e($valeurs['nom']) ?>" placeholder="Ex : Trottinette 04"<?= attrsErreur($errors, 'nom') ?>>
                <?= messageErreur($errors, 'nom') ?>
            </div>

            <div class="full">
                <label for="nom_parking">Parking</label>
                <input type="text" id="nom_parking" name="nom_parking" value="<?= e($valeurs['nom_parking']) ?>" placeholder="Ex : Parking Centre Lafayette"<?= attrsErreur($errors, 'nom_parking') ?>>
                <?= messageErreur($errors, 'nom_parking') ?>
            </div>

            <div>
                <label for="niveau_batterie">Niveau de batterie (%)</label>
                <input type="text" id="niveau_batterie" name="niveau_batterie" value="<?= e($valeurs['niveau_batterie']) ?>" placeholder="0 à 100"<?= attrsErreur($errors, 'niveau_batterie') ?>>
                <?= messageErreur($errors, 'niveau_batterie') ?>
                <div class="hint">Sous <?= (int) LocationEngin::BATTERIE_MIN ?> %, l'engin passe automatiquement en maintenance.</div>
            </div>

            <div>
                <label for="tarif_minute">Tarif par minute (DT)</label>
                <input type="text" id="tarif_minute" name="tarif_minute" value="<?= e($valeurs['tarif_minute']) ?>" placeholder="Ex : 0.250"<?= attrsErreur($errors, 'tarif_minute') ?>>
                <?= messageErreur($errors, 'tarif_minute') ?>
            </div>

            <div class="full">
                <label for="statut">Statut</label>
                <?php if ($statutModifiable): ?>
                    <select id="statut" name="statut"<?= attrsErreur($errors, 'statut') ?>>
                        <option value="disponible" <?= $valeurs['statut'] === 'disponible' ? 'selected' : '' ?>>Disponible</option>
                        <option value="maintenance" <?= $valeurs['statut'] === 'maintenance' ? 'selected' : '' ?>>Maintenance</option>
                    </select>
                    <?= messageErreur($errors, 'statut') ?>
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
            <a class="btn btn-light" href="admin.php?controller=engin&amp;action=index">Annuler</a>
        </div>
    </form>
</div>

<?php require __DIR__ . '/../../../includes/admin_footer.php'; ?>
