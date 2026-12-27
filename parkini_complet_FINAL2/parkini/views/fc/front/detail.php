<?php
require_once __DIR__ . '/../../../includes/fc/head.php';
$proprio = $publication->getIdUser() === (int) $_SESSION['user_id'];
$admin   = ($_SESSION['role'] ?? '') === 'admin';
?>
<section class="container wide xwide forum">
    <?php renderFlash(); ?>
    <p><a class="link-back" href="index.php?action=fc&amp;c=forum&amp;a=index"><i aria-hidden="true">←</i> Retour au forum</a></p>

    <article class="forum-card forum-full">
        <div class="forum-meta">
            <span class="badge badge-cat"><?= e(FC_CATEGORIES[$publication->getCategorie()] ?? $publication->getCategorie()) ?></span>
            <?php if ($publication->getStatut() === 'masque'): ?><span class="badge badge-masque">Masquée</span><?php endif; ?>
            <span>par <strong><?= e($publication->getAuteur()) ?></strong> · <?= e(fcDate($publication->getDateCreation())) ?>
            <?php if ($publication->getDateModification()): ?>(modifiée le <?= e(fcDate($publication->getDateModification())) ?>)<?php endif; ?></span>
        </div>
        <h1><?= e($publication->getTitre()) ?></h1>
        <div class="forum-body"><?= nl2br(e($publication->getContenu())) ?></div>

        <?php if ($publication->getStatut() === 'publie'): ?>
            <?php $idPub = $publication->getIdPublication(); $retour = 'voir'; require __DIR__ . '/_reactions.php'; ?>
        <?php endif; ?>

        <?php if ($proprio || $admin): ?>
        <div class="forum-actions">
            <?php if ($proprio): ?>
                <a class="btn btn-light" href="index.php?action=fc&amp;c=forum&amp;a=modifier&amp;id=<?= $publication->getIdPublication() ?>">Modifier</a>
            <?php endif; ?>
            <form method="POST" action="index.php?action=fc&amp;c=forum&amp;a=supprimer" onsubmit="return confirm('Supprimer cette publication et ses commentaires ?')">
                <?= csrfField() ?>
                <input type="hidden" name="id" value="<?= $publication->getIdPublication() ?>">
                <button class="btn btn-danger" type="submit">Supprimer</button>
            </form>
        </div>
        <?php endif; ?>
    </article>

    <h2 class="forum-title">Commentaires (<?= count($commentaires) ?>)</h2>
    <?php if (empty($commentaires)): ?>
        <p class="empty">Aucun commentaire pour le moment. Soyez le premier !</p>
    <?php endif; ?>
    <?php foreach ($commentaires as $c): ?>
        <div class="comment">
            <div class="forum-meta"><span><strong><?= e($c->getAuteur()) ?></strong> · <?= e(fcDate($c->getDateCreation())) ?></span>
            <?php if ($c->getIdUser() === (int) $_SESSION['user_id'] || $admin): ?>
                <form method="POST" action="index.php?action=fc&amp;c=forum&amp;a=supprimerCommentaire" onsubmit="return confirm('Supprimer ce commentaire ?')">
                    <?= csrfField() ?>
                    <input type="hidden" name="id" value="<?= $c->getIdCommentaire() ?>">
                    <button class="link-btn" type="submit">Supprimer</button>
                </form>
            <?php endif; ?></div>
            <p><?= nl2br(e($c->getContenu())) ?></p>
        </div>
    <?php endforeach; ?>

    <?php if ($publication->getStatut() === 'publie'): ?>
    <form class="form comment-form" method="POST" action="index.php?action=fc&amp;c=forum&amp;a=commenter" novalidate>
        <?= csrfField() ?>
        <input type="hidden" name="id_publication" value="<?= $publication->getIdPublication() ?>">
        <label for="contenu">Votre commentaire</label>
        <textarea id="contenu" name="contenu" rows="3" maxlength="500"<?= $errC ? ' class="has-error" aria-invalid="true" aria-describedby="contenu-error"' : '' ?> aria-required="true"><?= e($oldC) ?></textarea>
        <?php if ($errC): ?><div class="field-error" id="contenu-error" role="alert"><?= e($errC) ?></div><?php endif; ?>
        <button type="submit">Commenter</button>
    </form>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../../../includes/fc/footer.php';
