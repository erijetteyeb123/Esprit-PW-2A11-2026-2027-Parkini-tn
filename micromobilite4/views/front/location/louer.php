<?php require __DIR__ . '/../../../includes/header.php'; ?>

<section class="container">
    <?php renderFlash(); ?>
    <h1>Louer un engin</h1>
    <p class="tagline">Vérifiez les informations, puis entrez votre nom pour démarrer.</p>

    <dl class="engin-details">
        <dt>Engin</dt>
        <dd><?= e($engin['nom']) ?> <span class="badge badge-<?= e($engin['type']) ?>"><?= $engin['type'] === 'velo' ? 'Vélo' : 'Trottinette' ?></span></dd>
        <dt>Parking</dt>
        <dd><?= e($engin['nom_parking']) ?></dd>
        <dt>Batterie</dt>
        <dd>
            <span class="battery <?= batterieClasse((int) $engin['niveau_batterie']) ?>">
                <span class="bar"><i style="width: <?= max(0, min(100, (int) $engin['niveau_batterie'])) ?>%"></i></span>
                <?= (int) $engin['niveau_batterie'] ?> %
            </span>
        </dd>
        <dt>Autonomie</dt>
        <dd><?= e(libelleAutonomie($engin['type'], (int) $engin['niveau_batterie'])) ?></dd>
        <dt>Tarif</dt>
        <dd><span class="price"><?= e(number_format((float) $engin['tarif_minute'], 3)) ?> DT</span> / minute</dd>
        <dt>Durée maximale</dt>
        <dd><?= e(formaterDuree(LocationEngin::DUREE_MAX_MINUTES * 60)) ?> (au-delà : tarif x <?= e(LocationEngin::COEF_SURCHARGE) ?>)</dd>
    </dl>

    <form method="POST" action="index.php?controller=location&amp;action=louer" novalidate>
        <input type="hidden" name="id_engin" value="<?= (int) $engin['id_engin'] ?>">

        <label for="nom_client">Votre nom</label>
        <input type="text" id="nom_client" name="nom_client" value="<?= e($nomClient) ?>" placeholder="Ex : Mohamed"<?= attrsErreur($errors, 'nom_client') ?>>
        <?= messageErreur($errors, 'nom_client') ?>

        <button type="submit">Démarrer la location</button>
    </form>

    <p class="switch-link"><a href="index.php?controller=engin&amp;action=index">Retour à la liste des engins</a></p>
</section>

<?php require __DIR__ . '/../../../includes/footer.php'; ?>
