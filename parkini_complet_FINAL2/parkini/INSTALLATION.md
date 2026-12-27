# Parkini TN - Installation (XAMPP)

1. Copier le dossier `parkini` dans `C:\xampp\htdocs\`.
2. Démarrer **Apache** et **MySQL** dans XAMPP.
3. Ouvrir phpMyAdmin (http://localhost/phpmyadmin), onglet **Importer**, choisir `install_all.sql` puis **Exécuter**.
   Cela crée la base `parkini_tn` avec toutes les tables (réservations, mobilité, recharge, forum, audits, abonnements...).
   *(Les fichiers `migration_*.sql` sont les mêmes scripts séparés par module ; `migration_audit_user.sql` n'est utile que si
   l'erreur « Unknown column id_user » apparaît sur la table `audit`.)*
4. Ouvrir http://localhost/parkini/ (si le CSS semble ancien : `Ctrl + F5`).
5. Configuration de la base : `config/database.php` (hôte `localhost`, base `parkini_tn`, utilisateur `root`, mot de passe vide par défaut).

## Fonctions ajoutées
- Boutons FR/EN (globe) et mode sombre/clair + torche (back office).
- Accessibilité (A11y) : landmarks, ARIA, focus visible, contrastes.
- Voiture 3D interactive sur l'accueil (`assets/models/car-hero.glb`, three.js en local).
- Modules : Parking & Réservation, Micro-mobilité, Recharge, Forum & Communauté (réactions), Audit & Entretien, Abonnements.

## Paiement de test (abonnements / réservations)
Carte `4242 4242 4242 4242`, date future, CVV `123`.
