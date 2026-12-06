<div class="modal-overlay ouvert" id="modal-formulaire" role="dialog" aria-modal="true" aria-labelledby="modal-formulaire-titre">
    <div class="modal">
        <div class="modal-head">
            <h2 id="modal-formulaire-titre">Ouvrir une maintenance</h2>
            <a class="modal-close" href="admin.php?controller=maintenance&amp;action=index" data-close aria-label="Fermer">&times;</a>
        </div>

    <form class="form" method="POST" action="admin.php?controller=maintenance&amp;action=ouvrir" novalidate>
        <?= csrfField() ?>

        <div class="form-grid">
            <div class="full">
                <label for="m-id_engin">Engin</label>
                <select id="m-id_engin" name="id_engin"<?= attrsErreur($errM, 'id_engin') ?>>
                    <option value="">- Choisir un engin -</option>
                    <?php foreach ($engins as $eng): ?>
                        <option value="<?= (int) $eng->getIdEngin() ?>" <?= $valeurs['id_engin'] === (string) $eng->getIdEngin() ? 'selected' : '' ?>>
                            <?= e($eng->getNom()) ?> - <?= e($eng->getNomParking()) ?> (<?= (int) $eng->getNiveauBatterie() ?> %, <?= e(libelleStatutEngin($eng->getStatut())) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <?= messageErreur($errM, 'id_engin', 'm-') ?>
                <div class="hint">Les engins actuellement loués ou déjà en maintenance ne sont pas proposés.</div>
            </div>

            <div class="full">
                <label for="m-description">Travaux à effectuer</label>
                <select id="m-description" name="description"<?= attrsErreur($errM, 'description') ?>>
                    <option value="">- Choisir les travaux -</option>
                    <?php foreach ($travaux as $t): ?>
                        <option value="<?= e($t) ?>" <?= $valeurs['description'] === $t ? 'selected' : '' ?>><?= e($t) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= messageErreur($errM, 'description', 'm-') ?>
            </div>
        </div>

        <div class="actions">
            <button class="btn btn-primary" type="submit">Ouvrir la maintenance</button>
            <a class="btn btn-light" href="admin.php?controller=maintenance&amp;action=index" data-close>Annuler</a>
        </div>
    </form>
    </div>
</div>
