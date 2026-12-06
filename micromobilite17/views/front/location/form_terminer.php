<div class="modal-overlay ouvert" id="modal-formulaire" role="dialog" aria-modal="true" aria-labelledby="modal-formulaire-titre">
    <div class="modal">
        <div class="modal-head">
            <h2 id="modal-formulaire-titre">Terminer la location</h2>
            <a class="modal-close" href="index.php?controller=location&amp;action=historique" data-close aria-label="Fermer">&times;</a>
        </div>
        <p class="tagline">Confirmez la fin de la location de <strong><?= e($location->getNomClient()) ?></strong> :
            <?= e($location->getNomEngin()) ?> (<?= e($location->getType()) ?>), démarrée le <?= e($location->getDateDebut()) ?>.</p>
        <?php if ($location->getEnRetard()): ?>
            <p><span class="badge badge-retard">En retard</span> +<?= e(formaterDuree($location->getSecondesRetard())) ?> de dépassement : une surcharge sera appliquée.</p>
        <?php endif; ?>

        <form method="POST" action="index.php?controller=location&amp;action=terminer" novalidate>
            <input type="hidden" name="id_location" value="<?= (int) $location->getIdLocation() ?>">
            <input type="hidden" name="nom_client" value="<?= e($location->getNomClient()) ?>">
            <button type="submit">Terminer la location</button>
        </form>

        <p class="switch-link"><a href="index.php?controller=location&amp;action=historique" data-close>Annuler</a></p>
    </div>
</div>
