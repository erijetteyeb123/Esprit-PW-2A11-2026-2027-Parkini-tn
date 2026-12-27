<div class="mm-modal-overlay ouvert" id="mm-modal-formulaire" role="dialog" aria-modal="true" aria-labelledby="mm-modal-formulaire-titre">
    <div class="mm-modal">
        <div class="mm-modal-head">
            <h2 id="mm-modal-formulaire-titre">Recharge a battery</h2>
            <a class="mm-modal-close" href="index.php?action=mm_admin&amp;c=maintenance&amp;a=index" data-close aria-label="Close">&times;</a>
        </div>

    <form class="form" method="POST" action="index.php?action=mm_admin&amp;c=maintenance&amp;a=recharger" novalidate>
        <?= csrfField() ?>

        <div class="form-grid">
            <div class="full">
                <label for="m-id_engin">Vehicle</label>
                <select id="m-id_engin" name="id_engin"<?= attrsErreur($errM, 'id_engin') ?>>
                    <option value="">- Choose a vehicle -</option>
                    <?php foreach ($engins as $eng): ?>
                        <option value="<?= (int) $eng->getIdEngin() ?>" <?= $valeurs['id_engin'] === (string) $eng->getIdEngin() ? 'selected' : '' ?> <?= ($eng->getStatut() === 'loue' || $eng->getNiveauBatterie() >= 100) ? 'disabled' : '' ?>>
                            <?= e($eng->getNom()) ?> - <?= e($eng->getNomParking()) ?> (<?= (int) $eng->getNiveauBatterie() ?> %, <?= e(libelleStatutEngin($eng->getStatut())) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <?= messageErreur($errM, 'id_engin', 'm-') ?>
                <div class="hint">Rented or fully charged vehicles are greyed out.</div>
            </div>

            <div class="full">
                <label for="m-niveau_cible">Target battery level (%)</label>
                <input type="text" id="m-niveau_cible" name="niveau_cible" value="<?= e($valeurs['niveau_cible']) ?>" placeholder="1 to 100"<?= attrsErreur($errM, 'niveau_cible') ?>>
                <?= messageErreur($errM, 'niveau_cible', 'm-') ?>
                <div class="hint">A vehicle in maintenance for low battery becomes available again at <?= (int) $batterieMin ?> %.</div>
            </div>
        </div>

        <div class="actions">
            <button class="btn btn-primary" type="submit">Recharge</button>
            <a class="btn btn-light" href="index.php?action=mm_admin&amp;c=maintenance&amp;a=index" data-close>Cancel</a>
        </div>
    </form>
    </div>
</div>
