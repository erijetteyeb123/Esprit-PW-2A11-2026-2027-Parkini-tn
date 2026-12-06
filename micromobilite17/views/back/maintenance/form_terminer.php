<div class="modal-overlay ouvert" id="modal-formulaire" role="dialog" aria-modal="true" aria-labelledby="modal-formulaire-titre">
    <div class="modal">
        <div class="modal-head">
            <h2 id="modal-formulaire-titre">Terminer la maintenance de « <?= e($engin->getNom()) ?> »</h2>
            <a class="modal-close" href="admin.php?controller=maintenance&amp;action=index" data-close aria-label="Fermer">&times;</a>
        </div>

    <dl class="summary" style="display:block">
        <div>Parking : <strong><?= e($engin->getNomParking()) ?></strong></div>
        <div>Travaux : <strong><?= e($engin->getMotifMaintenance()) ?></strong></div>
        <div>Ouverte le : <strong><?= e((string) $engin->getDateDebutMaintenance()) ?></strong></div>
        <div>Batterie : <strong><?= (int) $engin->getNiveauBatterie() ?> %</strong>
            <?php if ((int) $engin->getNiveauBatterie() < $batterieMin): ?>
                - sous <?= (int) $batterieMin ?> % : l'engin restera en maintenance tant qu'il n'est pas rechargé.
            <?php endif; ?>
        </div>
    </dl>

    <form class="form" method="POST" action="admin.php?controller=maintenance&amp;action=terminer" novalidate>
        <?= csrfField() ?>
        <input type="hidden" name="id" value="<?= (int) $engin->getIdEngin() ?>">

        <div class="form-grid">
            <div class="full">
                <label for="m-note_fin">Note de clôture (facultative)</label>
                <input type="text" id="m-note_fin" name="note_fin" value="<?= e($note) ?>" placeholder="Ex : Freins remplacés, essai OK"<?= attrsErreur($errM, 'note_fin') ?>>
                <?= messageErreur($errM, 'note_fin', 'm-') ?>
            </div>
        </div>

        <div class="actions">
            <button class="btn btn-primary" type="submit">Terminer la maintenance</button>
            <a class="btn btn-light" href="admin.php?controller=maintenance&amp;action=index" data-close>Annuler</a>
        </div>
    </form>
    </div>
</div>
