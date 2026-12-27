<?php
require_once __DIR__ . '/../../../includes/fc/head.php';
?>
<section class="container wide xwide forum">
    <?php renderFlash(); ?>
    <h1>Forum &amp; Communauté</h1>
    <p class="tagline">Échangez astuces et bons plans avec les autres conducteurs.</p>

    <form class="filters" method="GET" action="index.php" novalidate>
        <input type="hidden" name="action" value="fc">
        <input type="hidden" name="c" value="forum">
        <input type="hidden" name="a" value="index">
        <div>
            <label for="q">Recherche</label>
            <input type="text" id="q" name="q" value="<?= e($q) ?>" placeholder="Titre, contenu ou auteur"<?= attrsErreur($errors, 'q') ?>>
            <?= messageErreur($errors, 'q') ?>
        </div>
        <div>
            <label for="categorie">Catégorie</label>
            <select id="categorie" name="categorie"<?= attrsErreur($errors, 'categorie') ?>>
                <option value="">Toutes</option>
                <?php foreach (FC_CATEGORIES as $k => $lib): ?>
                <option value="<?= e($k) ?>" <?= $categorie === $k ? 'selected' : '' ?>><?= e($lib) ?></option>
                <?php endforeach; ?>
            </select>
            <?= messageErreur($errors, 'categorie') ?>
        </div>
        <button type="submit">Rechercher</button>
    </form>

    <p><a class="btn btn-primary" href="index.php?action=fc&amp;c=forum&amp;a=ajouter">+ Nouvelle publication</a></p>

    <?php if (empty($publications)): ?>
        <p class="empty">Aucune publication pour le moment.</p>
    <?php else: ?>
        <div class="forum-list">
        <?php foreach ($publications as $p): ?>
            <article class="forum-card">
                <div class="forum-meta">
                    <span class="badge badge-cat"><?= e(FC_CATEGORIES[$p->getCategorie()] ?? $p->getCategorie()) ?></span>
                    <span>par <strong><?= e($p->getAuteur()) ?></strong> · <?= e(fcDate($p->getDateCreation())) ?></span>
                </div>
                <h2><a href="index.php?action=fc&amp;c=forum&amp;a=voir&amp;id=<?= $p->getIdPublication() ?>"><?= e($p->getTitre()) ?></a></h2>
                <p><?= e(mb_strimwidth($p->getContenu(), 0, 200, '…')) ?></p>
                <?php $idPub = $p->getIdPublication(); $retour = 'index'; require __DIR__ . '/_reactions.php'; ?>
                <div class="forum-meta">
                    <span><?= $p->getNbCommentaires() ?> commentaire(s)</span>
                    <a class="link-more" href="index.php?action=fc&amp;c=forum&amp;a=voir&amp;id=<?= $p->getIdPublication() ?>"><span>Lire la suite</span> <i aria-hidden="true">→</i></a>
                </div>
            </article>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../../../includes/fc/footer.php';
