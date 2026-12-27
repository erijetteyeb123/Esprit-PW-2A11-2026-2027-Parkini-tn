<div class="mm-modal-overlay ouvert" id="mm-modal-formulaire" role="dialog" aria-modal="true" aria-labelledby="mm-modal-formulaire-titre">
    <div class="mm-modal">
        <div class="mm-modal-head">
            <h2 id="mm-modal-formulaire-titre">Open maintenance</h2>
            <a class="mm-modal-close" href="index.php?action=mm_admin&amp;c=maintenance&amp;a=index" data-close aria-label="Close">&times;</a>
        </div>

    <form class="form" method="POST" action="index.php?action=mm_admin&amp;c=maintenance&amp;a=ouvrir" novalidate>
        <?= csrfField() ?>

        <div class="form-grid">
            <div class="full">
                <label for="m-id_engin">Vehicle</label>
                <select id="m-id_engin" name="id_engin"<?= attrsErreur($errM, 'id_engin') ?>>
                    <option value="">- Choose a vehicle -</option>
                    <?php foreach ($engins as $eng): ?>
                        <option value="<?= (int) $eng->getIdEngin() ?>" <?= $valeurs['id_engin'] === (string) $eng->getIdEngin() ? 'selected' : '' ?>>
                            <?= e($eng->getNom()) ?> - <?= e($eng->getNomParking()) ?> (<?= (int) $eng->getNiveauBatterie() ?> %, <?= e(libelleStatutEngin($eng->getStatut())) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <?= messageErreur($errM, 'id_engin', 'm-') ?>
                <div class="hint">Rented vehicles and those already in maintenance are not listed.</div>
            </div>

            <div class="full">
                <label for="m-description">Work to do</label>
                <select id="m-description" name="description"<?= attrsErreur($errM, 'description') ?>>
                    <option value="">- Choose the work -</option>
                    <?php foreach ($travaux as $t): ?>
                        <option value="<?= e($t) ?>" <?= $valeurs['description'] === $t ? 'selected' : '' ?>><?= e($t) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= messageErreur($errM, 'description', 'm-') ?>
            </div>
        </div>

        <div class="actions">
            <button class="btn btn-primary" type="submit">Open maintenance</button>
            <a class="btn btn-light" href="index.php?action=mm_admin&amp;c=maintenance&amp;a=index" data-close>Cancel</a>
        </div>
    </form>
    </div>
</div>
