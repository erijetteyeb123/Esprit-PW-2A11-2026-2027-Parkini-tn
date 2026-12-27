<div class="mm-modal-overlay ouvert" id="mm-modal-formulaire" role="dialog" aria-modal="true" aria-labelledby="mm-modal-formulaire-titre">
    <div class="mm-modal">
        <div class="mm-modal-head">
            <h2 id="mm-modal-formulaire-titre">Rent a vehicle</h2>
            <a class="mm-modal-close" href="index.php?action=mm&amp;c=engin&amp;a=index" data-close aria-label="Close">&times;</a>
        </div>
        <p class="tagline">Check the details, then start the rental.</p>

        <dl class="engin-details">
            <dt>Vehicle</dt>
            <dd><?= e($engin->getNom()) ?> <span class="badge badge-type badge-<?= e(slugType($engin->getType())) ?>"><?= e($engin->getType()) ?></span></dd>
            <dt>Parking</dt>
            <dd><?= e($engin->getNomParking()) ?></dd>
            <dt>Battery</dt>
            <dd>
                <span class="battery <?= batterieClasse((int) $engin->getNiveauBatterie()) ?>">
                    <span class="bar"><i style="width: <?= max(0, min(100, (int) $engin->getNiveauBatterie())) ?>%"></i></span>
                    <?= (int) $engin->getNiveauBatterie() ?> %
                </span>
            </dd>
            <dt>Range</dt>
            <dd><?= e(libelleAutonomie($engin->getAutonomieMinutes())) ?></dd>
            <dt>Rate</dt>
            <dd><span class="price"><?= e(number_format((float) $engin->getTarifMinute(), 3)) ?> DT</span> / minute</dd>
            <dt>Maximum duration</dt>
            <dd><?= e(formaterDuree($dureeMaxMinutes * 60)) ?> (au-delà : tarif x <?= e($coefSurcharge) ?>)</dd>
        </dl>

        <form method="POST" action="index.php?action=mm&amp;c=location&amp;a=louer" novalidate>
            <input type="hidden" name="id_engin" value="<?= (int) $engin->getIdEngin() ?>">

            <?= csrfField() ?>
            <p>Rental in the name of <strong><?= e($nomClient) ?></strong>.</p>

            <button type="submit">Start rental</button>
        </form>

        <p class="switch-link"><a href="index.php?action=mm&amp;c=engin&amp;a=index" data-close>Cancel</a></p>
    </div>
</div>
