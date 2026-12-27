<?php require_once __DIR__ . '/../../../../includes/fc/admin_head.php'; ?>

<div class="stat-row">
    <div class="card"><span class="muted">Publications</span><strong><?= (int) $stats['publications'] ?></strong></div>
    <div class="card"><span class="muted">Masquées</span><strong><?= (int) $stats['masquees'] ?></strong></div>
    <div class="card"><span class="muted">Commentaires</span><strong><?= (int) $stats['commentaires'] ?></strong></div>
</div>

<div class="card" style="margin-bottom:20px">
    <div class="card-head"><h2>Filtrer les publications</h2></div>
    <form class="form filters" method="GET" action="index.php" novalidate>
        <input type="hidden" name="action" value="fc_admin">
        <input type="hidden" name="c" value="publication">
        <input type="hidden" name="a" value="index">
        <div>
            <label for="q">Titre, contenu ou auteur</label>
            <input type="text" id="q" name="q" value="<?= e($q) ?>"<?= attrsErreur($errors, 'q') ?>>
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
        <div>
            <label for="statut">Statut</label>
            <select id="statut" name="statut"<?= attrsErreur($errors, 'statut') ?>>
                <option value="">Tous</option>
                <option value="publie" <?= $statut === 'publie' ? 'selected' : '' ?>>Publiée</option>
                <option value="masque" <?= $statut === 'masque' ? 'selected' : '' ?>>Masquée</option>
            </select>
            <?= messageErreur($errors, 'statut') ?>
        </div>
        <div class="actions">
            <button class="btn btn-primary" type="submit">Filtrer</button>
            <a class="btn btn-light" href="index.php?action=fc_admin&amp;c=publication&amp;a=index">Réinitialiser</a>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-head"><h2>Publications (<?= count($publications) ?>)</h2></div>
    <?php if (empty($publications)): ?>
        <p class="empty">Aucune publication trouvée.</p>
    <?php else: ?>
    <table>
        <thead><tr><th scope="col">Titre</th><th scope="col">Catégorie</th><th scope="col">Auteur</th><th scope="col">Date</th><th scope="col">Commentaires</th><th scope="col">Réactions</th><th scope="col">Statut</th><th scope="col">Actions</th></tr></thead>
        <tbody>
        <?php foreach ($publications as $p): ?>
            <tr>
                <td><a href="index.php?action=fc&amp;c=forum&amp;a=voir&amp;id=<?= $p->getIdPublication() ?>"><?= e($p->getTitre()) ?></a></td>
                <td><span class="badge badge-cat"><?= e(FC_CATEGORIES[$p->getCategorie()] ?? $p->getCategorie()) ?></span></td>
                <td><?= e($p->getAuteur()) ?></td>
                <td><?= e(fcDate($p->getDateCreation())) ?></td>
                <td><a href="index.php?action=fc_admin&amp;c=commentaire&amp;a=index&amp;publication=<?= $p->getIdPublication() ?>"><?= $p->getNbCommentaires() ?></a></td>
                <td><?= $p->getNbReactions() ?></td>
                <td><span class="badge badge-<?= e($p->getStatut()) ?>"><?= $p->getStatut() === 'publie' ? 'Publiée' : 'Masquée' ?></span></td>
                <td class="row-actions">
                    <form method="POST" action="index.php?action=fc_admin&amp;c=publication&amp;a=statut">
                        <?= csrfField() ?><input type="hidden" name="id" value="<?= $p->getIdPublication() ?>">
                        <button class="btn btn-light" type="submit"><?= $p->getStatut() === 'publie' ? 'Masquer' : 'Afficher' ?></button>
                    </form>
                    <form method="POST" action="index.php?action=fc_admin&amp;c=publication&amp;a=supprimer" onsubmit="return confirm('Supprimer cette publication et ses commentaires ?')">
                        <?= csrfField() ?><input type="hidden" name="id" value="<?= $p->getIdPublication() ?>">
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
