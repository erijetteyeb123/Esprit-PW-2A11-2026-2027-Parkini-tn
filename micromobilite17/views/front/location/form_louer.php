<div class="modal-overlay ouvert" id="modal-formulaire" role="dialog" aria-modal="true" aria-labelledby="modal-formulaire-titre">
    <div class="modal">
        <div class="modal-head">
            <h2 id="modal-formulaire-titre">Louer un engin</h2>
            <a class="modal-close" href="index.php?controller=engin&amp;action=index" data-close aria-label="Fermer">&times;</a>
        </div>
        <p class="tagline">Vérifiez les informations, puis entrez votre nom pour démarrer.</p>

        <dl class="engin-details">
            <dt>Engin</dt>
            <dd><?= e($engin->getNom()) ?> <span class="badge badge-type badge-<?= e(slugType($engin->getType())) ?>"><?= e($engin->getType()) ?></span></dd>
            <dt>Parking</dt>
            <dd><?= e($engin->getNomParking()) ?></dd>
            <dt>Batterie</dt>
            <dd>
                <span class="battery <?= batterieClasse((int) $engin->getNiveauBatterie()) ?>">
                    <span class="bar"><i style="width: <?= max(0, min(100, (int) $engin->getNiveauBatterie())) ?>%"></i></span>
                    <?= (int) $engin->getNiveauBatterie() ?> %
                </span>
            </dd>
            <dt>Autonomie</dt>
            <dd><?= e(libelleAutonomie($engin->getAutonomieMinutes())) ?></dd>
            <dt>Tarif</dt>
            <dd><span class="price"><?= e(number_format((float) $engin->getTarifMinute(), 3)) ?> DT</span> / minute</dd>
            <dt>Durée maximale</dt>
            <dd><?= e(formaterDuree($dureeMaxMinutes * 60)) ?> (au-delà : tarif x <?= e($coefSurcharge) ?>)</dd>
        </dl>

        <form method="POST" action="index.php?controller=location&amp;action=louer" novalidate>
            <input type="hidden" name="id_engin" value="<?= (int) $engin->getIdEngin() ?>">

            <label for="m-nom_client">Votre nom</label>
            <input type="text" id="m-nom_client" name="nom_client" value="<?= e($nomClient) ?>" placeholder="Ex : Mohamed"<?= attrsErreur($errM, 'nom_client') ?>>
            <?= messageErreur($errM, 'nom_client', 'm-') ?>

            <button type="submit">Démarrer la location</button>
        </form>

        <p class="switch-link"><a href="index.php?controller=engin&amp;action=index" data-close>Annuler</a></p>
    </div>
</div>
