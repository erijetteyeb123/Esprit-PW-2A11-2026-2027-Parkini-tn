<div class="mm-modal-overlay ouvert" id="mm-modal-formulaire" role="dialog" aria-modal="true" aria-labelledby="mm-modal-formulaire-titre">
    <div class="mm-modal">
        <div class="mm-modal-head">
            <h2 id="mm-modal-formulaire-titre">Finish maintenance of « <?= e($engin->getNom()) ?> »</h2>
            <a class="mm-modal-close" href="index.php?action=mm_admin&amp;c=maintenance&amp;a=index" data-close aria-label="Close">&times;</a>
        </div>

    <dl class="summary" style="display:block">
        <div>Parking : <strong><?= e($engin->getNomParking()) ?></strong></div>
        <div>Work: <strong><?= e($engin->getMotifMaintenance()) ?></strong></div>
        <div>Opened: <strong><?= e((string) $engin->getDateDebutMaintenance()) ?></strong></div>
        <div>Battery: <strong><?= (int) $engin->getNiveauBatterie() ?> %</strong>
            <?php if ((int) $engin->getNiveauBatterie() < $batterieMin): ?>
                - sous <?= (int) $batterieMin ?> % : l'engin restera en maintenance tant qu'il n'est pas rechargé.
            <?php endif; ?>
        </div>
    </dl>

    <form class="form" method="POST" action="index.php?action=mm_admin&amp;c=maintenance&amp;a=terminer" novalidate>
        <?= csrfField() ?>
        <input type="hidden" name="id" value="<?= (int) $engin->getIdEngin() ?>">

        <div class="form-grid">
            <div class="full">
                <label for="m-note_fin">Closing note (optional)</label>
                <input type="text" id="m-note_fin" name="note_fin" value="<?= e($note) ?>" placeholder="e.g. Brakes replaced, test OK"<?= attrsErreur($errM, 'note_fin') ?>>
                <?= messageErreur($errM, 'note_fin', 'm-') ?>
            </div>
        </div>

        <div class="actions">
            <button class="btn btn-primary" type="submit">Finish maintenance</button>
            <a class="btn btn-light" href="index.php?action=mm_admin&amp;c=maintenance&amp;a=index" data-close>Cancel</a>
        </div>
    </form>
    </div>
</div>
