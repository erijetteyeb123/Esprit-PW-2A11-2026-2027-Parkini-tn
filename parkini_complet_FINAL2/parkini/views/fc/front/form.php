<?php
require_once __DIR__ . '/../../../includes/fc/head.php';
$edit = $mode === 'edition';
?>
<section class="container wide forum">
    <?php renderFlash(); ?>
    <h1><?= $edit ? 'Modifier la publication' : 'Nouvelle publication' ?></h1>
    <form class="form" method="POST" action="index.php?action=fc&amp;c=forum&amp;a=<?= $edit ? 'modifier&amp;id=' . $publication->getIdPublication() : 'ajouter' ?>" novalidate>
        <?= csrfField() ?>
        <?php if ($edit): ?><input type="hidden" name="id" value="<?= $publication->getIdPublication() ?>"><?php endif; ?>

        <label for="titre">Titre</label>
        <input type="text" id="titre" name="titre" value="<?= e($valeurs['titre']) ?>" maxlength="120"<?= attrsErreur($errors, 'titre') ?>>
        <?= messageErreur($errors, 'titre') ?>

        <label for="categorie">Catégorie</label>
        <select id="categorie" name="categorie"<?= attrsErreur($errors, 'categorie') ?>>
            <?php foreach (FC_CATEGORIES as $k => $lib): ?>
            <option value="<?= e($k) ?>" <?= $valeurs['categorie'] === $k ? 'selected' : '' ?>><?= e($lib) ?></option>
            <?php endforeach; ?>
        </select>
        <?= messageErreur($errors, 'categorie') ?>

        <label for="contenu">Contenu</label>
        <textarea id="contenu" name="contenu" rows="8" maxlength="2000"<?= attrsErreur($errors, 'contenu') ?>><?= e($valeurs['contenu']) ?></textarea>
        <?= messageErreur($errors, 'contenu') ?>
        <div class="hint">Entre 10 et 2000 caractères.</div>

        <div class="actions">
            <button type="submit"><?= $edit ? 'Enregistrer' : 'Publier' ?></button>
            <a class="btn btn-light" href="index.php?action=fc&amp;c=forum&amp;a=index">Annuler</a>
        </div>
    </form>
</section>
<?php require __DIR__ . '/../../../includes/fc/footer.php';
