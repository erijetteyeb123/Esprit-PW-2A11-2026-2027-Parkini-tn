<?php
ob_start();
$h = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<?php if (!empty($errors)): ?><div class="alert"><?php foreach ($errors as $error): ?><div><?= $h($error) ?></div><?php endforeach; ?></div><?php endif; ?>
<?php if (isset($_GET['saved'])): ?><div class="alert success">Formule enregistrée.</div><?php endif; ?>
<?php if (isset($_GET['deleted'])): ?><div class="alert success">Formule supprimée.</div><?php endif; ?>
<?php if (isset($_GET['status_updated'])): ?><div class="alert success">Statut d’abonnement mis à jour.</div><?php endif; ?>
<?php if (isset($_GET['error'])): ?><div class="alert">La mise à jour du statut a échoué. Vérifiez son état et réessayez.</div><?php endif; ?>
<div class="module-grid">
  <section class="card">
    <h2><?= $editFormule ? 'Modifier la formule' : 'Ajouter une formule' ?></h2>
    <form class="admin-form" method="post" action="index.php?action=formule_save" data-validate="formule">
      <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
      <input type="hidden" name="id" value="<?= $editFormule ? $editFormule->getId() : '' ?>">
      <label for="nom">Nom</label><input id="nom" name="nom" maxlength="100" required value="<?= $h($editFormule?->getNom() ?? '') ?>">
      <label for="description">Description</label><textarea id="description" name="description" maxlength="2000"><?= $h($editFormule?->getDescription() ?? '') ?></textarea>
      <label for="prix">Prix (TND)</label><input id="prix" name="prix" type="number" min="0" max="99999999.99" step="0.01" required value="<?= $editFormule ? number_format($editFormule->getPrix(), 2, '.', '') : '' ?>">
      <label for="duree">Durée</label><select id="duree" name="duree" required><?php foreach ([1 => 'Journalier (1 jour)', 30 => 'Mensuel (30 jours)', 365 => 'Annuel (365 jours)'] as $days => $label): ?><option value="<?= $days ?>" <?= $editFormule && $editFormule->getDuree() === $days ? 'selected' : '' ?>><?= $h($label) ?></option><?php endforeach; ?></select>
      <label for="statut">Statut</label><select id="statut" name="statut"><option value="active" <?= !$editFormule || $editFormule->getStatut() === 'active' ? 'selected' : '' ?>>Active</option><option value="inactive" <?= $editFormule && $editFormule->getStatut() === 'inactive' ? 'selected' : '' ?>>Inactive</option></select>
      <div class="validation-error" aria-live="polite"></div><button type="submit"><?= $editFormule ? 'Enregistrer' : 'Créer la formule' ?></button>
      <?php if ($editFormule): ?><a class="table-action" href="index.php?action=admin_abonnements">Annuler</a><?php endif; ?>
    </form>
  </section>
  <section class="card"><h2>Formules</h2>
    <?php if ($formules): ?><table><thead><tr><th>Nom / durée</th><th>Prix</th><th>Statut</th><th>Actions</th></tr></thead><tbody>
    <?php foreach ($formules as $f): ?><tr><td><?= $h($f->getNom()) ?><br><span class="muted"><?= $f->getDuree() ?> jours</span></td><td><?= number_format($f->getPrix(), 2, ',', ' ') ?> TND</td><td><span class="badge-status <?= $f->getStatut() ?>"><?= $h($f->getStatut()) ?></span></td><td class="table-action"><a href="index.php?action=admin_abonnements&amp;edit=<?= $f->getId() ?>">Modifier</a>
    <form class="inline-form" method="post" action="index.php?action=formule_delete" data-confirm="Supprimer cette formule ?"><input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>"><input type="hidden" name="id" value="<?= $f->getId() ?>"><button type="submit" class="secondary">Supprimer</button></form></td></tr><?php endforeach; ?>
    </tbody></table><?php else: ?><p class="empty-state">Aucune formule. Créez la première en renseignant le tarif décidé par votre organisation.</p><?php endif; ?>
  </section>
</div>
<section class="card" style="margin-top:20px"><h2>Abonnements des utilisateurs</h2>
<?php if ($abonnements): ?><table><thead><tr><th>Utilisateur</th><th>Formule</th><th>Prix</th><th>Dates</th><th>Statut</th><th>Mettre à jour</th></tr></thead><tbody>
<?php foreach ($abonnements as $a): ?><tr><td><?= $h($a->getUsername()) ?> (#<?= $a->getUserId() ?>)</td><td><?= $h($a->getFormuleNom()) ?></td><td><?= number_format($a->getPrix(), 2, ',', ' ') ?> TND</td><td><?= $h($a->getDateDebut()) ?><br><?= $h($a->getDateFin()) ?></td><td><span class="badge-status <?= $h($a->getStatut()) ?>"><?= $h($a->getStatut()) ?></span></td><td><form method="post" action="index.php?action=abonnement_statut"><input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>"><input type="hidden" name="id" value="<?= $a->getId() ?>"><select name="statut"><option value="actif" <?= $a->getStatut()==='actif'?'selected':'' ?>>Actif</option><option value="expire" <?= $a->getStatut()==='expire'?'selected':'' ?>>Expiré</option><option value="annule" <?= $a->getStatut()==='annule'?'selected':'' ?>>Annulé</option></select><button type="submit" class="secondary">Enregistrer</button></form></td></tr><?php endforeach; ?>
</tbody></table><?php else: ?><p class="empty-state">Aucun abonnement enregistré.</p><?php endif; ?></section>
<?php $content = ob_get_clean(); $title = 'Gestion des abonnements'; $activePage = 'abonnements'; require __DIR__ . '/layout_admin.php';
