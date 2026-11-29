# Parkini TN - Workshop Sessions & Sécurité PHP

1. Copier le dossier dans `htdocs/parkini` (XAMPP/WAMP).
2. phpMyAdmin > onglet SQL > importer `database.sql` (crée la base `parkini_tn`, la table `users` et un admin).
3. Vérifier `config/database.php` (host, user, mot de passe).
4. Ouvrir http://localhost/parkini/index.php

## Module Abonnements

- Nouvelle installation : importer `database.sql` dans phpMyAdmin.
- Installation existante : sélectionner `parkini_tn` dans phpMyAdmin, puis importer `database_abonnements.sql`.
- Se connecter avec un compte administrateur, ouvrir **Abonnements**, puis créer les formules et saisir les tarifs décidés par l'organisation. Aucun prix n'est fourni par défaut.
- Un utilisateur connecté ouvre **Abonnements** pour choisir une formule et consulter son historique.

Compte admin de test : admin@parkini.tn / Admin@1234  (à changer après les tests)
