<div class="modal-overlay ouvert" id="modal-formulaire" role="dialog" aria-modal="true" aria-labelledby="modal-formulaire-titre">
    <div class="modal">
        <div class="modal-head">
            <h2 id="modal-formulaire-titre">Recharger une batterie</h2>
            <a class="modal-close" href="admin.php?controller=maintenance&amp;action=index" data-close aria-label="Fermer">&times;</a>
        </div>

    <form class="form" method="POST" action="admin.php?controller=maintenance&amp;action=recharger" novalidate>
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
                <div class="hint">Seuls les engins non loués dont la batterie n'est pas pleine sont proposés.</div>
            </div>

            <div class="full">
                <label for="m-niveau_cible">Niveau de batterie à atteindre (%)</label>
                <input type="text" id="m-niveau_cible" name="niveau_cible" value="<?= e($valeurs['niveau_cible']) ?>" placeholder="1 à 100"<?= attrsErreur($errM, 'niveau_cible') ?>>
                <?= messageErreur($errM, 'niveau_cible', 'm-') ?>
                <div class="hint">Un engin en maintenance pour batterie faible redevient disponible dès que le niveau atteint <?= (int) $batterieMin ?> %.</div>
            </div>
        </div>

        <div class="actions">
            <button class="btn btn-primary" type="submit">Recharger</button>
            <a class="btn btn-light" href="admin.php?controller=maintenance&amp;action=index" data-close>Annuler</a>
        </div>
    </form>
    </div>
</div>
