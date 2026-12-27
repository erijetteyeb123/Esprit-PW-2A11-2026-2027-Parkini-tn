<?php require_once __DIR__ . '/../../../../includes/fc/admin_head.php'; ?>

<div class="card" style="margin-bottom:20px">
    <div class="card-head"><h2>Filtrer les commentaires</h2></div>
    <form class="form filters" method="GET" action="index.php" novalidate>
        <input type="hidden" name="action" value="fc_admin">
        <input type="hidden" name="c" value="commentaire">
        <input type="hidden" name="a" value="index">
        <?php if ($idPub): ?><input type="hidden" name="publication" value="<?= (int) $idPub ?>"><?php endif; ?>
        <div>
            <label for="q">Contenu ou auteur</label>
            <input type="text" id="q" name="q" value="<?= e($q) ?>"<?= attrsErreur($errors, 'q') ?>>
            <?= messageErreur($errors, 'q') ?>
        </div>
        <div class="actions">
            <button class="btn btn-primary" type="submit">Filtrer</button>
            <a class="btn btn-light" href="index.php?action=fc_admin&amp;c=commentaire&amp;a=index">Réinitialiser</a>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-head"><h2>Commentaires (<?= count($commentaires) ?>)</h2></div>
    <?php if (empty($commentaires)): ?>
        <p class="empty">Aucun commentaire trouvé.</p>
    <?php else: ?>
    <table>
        <thead><tr><th scope="col">Commentaire</th><th scope="col">Auteur</th><th scope="col">Publication</th><th scope="col">Date</th><th scope="col">Actions</th></tr></thead>
        <tbody>
        <?php foreach ($commentaires as $c): ?>
            <tr>
                <td><?= e(mb_strimwidth($c->getContenu(), 0, 120, '…')) ?></td>
                <td><?= e($c->getAuteur()) ?></td>
                <td><a href="index.php?action=fc&amp;c=forum&amp;a=voir&amp;id=<?= $c->getIdPublication() ?>"><?= e($c->getTitrePublication()) ?></a></td>
                <td><?= e(fcDate($c->getDateCreation())) ?></td>
                <td class="row-actions">
                    <form method="POST" action="index.php?action=fc_admin&amp;c=commentaire&amp;a=supprimer" onsubmit="return confirm('Supprimer ce commentaire ?')">
                        <?= csrfField() ?><input type="hidden" name="id" value="<?= $c->getIdCommentaire() ?>">
                        <button class="btn btn-danger" type="submit">Supprimer</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../../../../includes/fc/admin_footer.php';
