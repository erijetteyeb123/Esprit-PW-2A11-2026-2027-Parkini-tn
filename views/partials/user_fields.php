<?php
/** views/partials/user_fields.php - Champs du formulaire utilisateur (BO : modale d'ajout + page de modification).
 *  Expects: $e, $errors, $isEdit, $nom, $prenom, $tel, $username, $email, $role */
?>
    <label for="nom">Nom</label>
    <input type="text" id="nom" name="nom" maxlength="50" value="<?= $e($nom) ?>"<?= field_attrs($errors, 'nom') ?>>
    <?= field_error($errors, 'nom') ?>
    <label for="prenom">Prénom</label>
    <input type="text" id="prenom" name="prenom" maxlength="50" value="<?= $e($prenom) ?>"<?= field_attrs($errors, 'prenom') ?>>
    <?= field_error($errors, 'prenom') ?>
    <label for="tel">Téléphone</label>
    <input type="tel" id="tel" name="tel" inputmode="tel" maxlength="20" placeholder="22 123 456" value="<?= $e($tel) ?>"<?= field_attrs($errors, 'tel') ?>>
    <?= field_error($errors, 'tel') ?>
    <label for="username">Nom d'utilisateur</label>
    <input type="text" id="username" name="username" value="<?= $e($username) ?>"<?= field_attrs($errors, 'username') ?>>
    <?= field_error($errors, 'username') ?>
    <label for="email">Adresse e-mail</label>
    <input type="email" id="email" name="email" value="<?= $e($email) ?>"<?= field_attrs($errors, 'email') ?>>
    <?= field_error($errors, 'email') ?>
    <label for="role">Rôle</label>
    <select id="role" name="role"<?= field_attrs($errors, 'role') ?>>
      <option value="user"  <?= $role === 'user'  ? 'selected' : '' ?>>user</option>
      <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>admin</option>
    </select>
    <?= field_error($errors, 'role') ?>
    <label for="password">Mot de passe<?= $isEdit ? ' (vide = inchangé)' : ' (8 caractères min.)' ?></label>
    <input type="password" id="password" name="password" autocomplete="new-password"<?= field_attrs($errors, 'password') ?>>
    <?= field_error($errors, 'password') ?>
    <label for="password_confirm">Confirmer le mot de passe</label>
    <input type="password" id="password_confirm" name="password_confirm" autocomplete="new-password"<?= field_attrs($errors, 'password_confirm') ?>>
    <?= field_error($errors, 'password_confirm') ?>
