<div class="mm-modal-overlay ouvert" id="mm-modal-formulaire" role="dialog" aria-modal="true" aria-labelledby="mm-modal-formulaire-titre">
    <div class="mm-modal">
        <div class="mm-modal-head">
            <h2 id="mm-modal-formulaire-titre">End rental</h2>
            <a class="mm-modal-close" href="index.php?action=mm&amp;c=location&amp;a=historique" data-close aria-label="Close">&times;</a>
        </div>
        <p class="tagline">Confirmez la fin de la location de <strong><?= e($location->getNomClient()) ?></strong> :
            <?= e($location->getNomEngin()) ?> (<?= e($location->getType()) ?>), démarrée le <?= e($location->getDateDebut()) ?>.</p>
        <?php if ($location->getEnRetard()): ?>
            <p><span class="badge badge-retard">En retard</span> +<?= e(formaterDuree($location->getSecondesRetard())) ?> de dépassement : une surcharge sera appliquée.</p>
        <?php endif; ?>

        <form method="POST" action="index.php?action=mm&amp;c=location&amp;a=terminer" novalidate>
            <input type="hidden" name="id_location" value="<?= (int) $location->getIdLocation() ?>">
            <?= csrfField() ?>
            <button type="submit">End rental</button>
        </form>

        <p class="switch-link"><a href="index.php?action=mm&amp;c=location&amp;a=historique" data-close>Cancel</a></p>
    </div>
</div>
