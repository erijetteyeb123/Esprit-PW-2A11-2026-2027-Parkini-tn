[1mdiff --cc README.md[m
[1mindex 976c678,ffff1d7..0000000[m
[1m--- a/README.md[m
[1m+++ b/README.md[m
[36m@@@ -1,46 -1,8 +1,57 @@@[m
[32m++<<<<<<< HEAD[m
[32m +# Parkini TN - Module 7 : Station de recharge électrique (MVC, POO, PDO)[m
[32m +[m
[32m +La partie **utilisateur (frontoffice)** et la partie **administrateur (backoffice)** sont séparées :[m
[32m +chacune a son dossier de vues et son propre point d'entrée.[m
[32m +[m
[32m +## Installation (XAMPP / WAMP)[m
[32m +1. Copier le dossier dans `htdocs/recharge` (ou `www/recharge`) : `frontoffice/`, `backoffice/` et `assets/` doivent être directement dans `recharge/`.[m
[32m +2. phpMyAdmin > onglet SQL > importer `database.sql` (base `parkini_tn` ; peut être réimporté sans erreur).[m
[32m +3. Vérifier `config/database.php` (host, user, mot de passe).[m
[32m +[m
[32m +| Partie | Adresse |[m
[32m +|---|---|[m
[32m +| Frontoffice (conducteur) | http://localhost/recharge/frontoffice/index.php |[m
[32m +| Backoffice (admin) | http://localhost/recharge/backoffice/index.php |[m
[32m +[m
[32m +Compte admin : `admin@parkini.tn` / `Admin@1234` (table `users`).[m
[32m +[m
[32m +## Structure[m
[32m +```[m
[32m +recharge/[m
[32m +├─ index.php                 simple redirection vers frontoffice/index.php[m
[32m +├─ frontoffice/              PARTIE UTILISATEUR (indépendante)[m
[32m +│   ├─ index.php             routeur : bornes, start, end, history, simulate[m
[32m +│   └─ vues : layout, header, footer, recharge_*.php[m
[32m +├─ backoffice/               PARTIE ADMINISTRATEUR (indépendante)[m
[32m +│   ├─ index.php             routeur : login, admin, borne_*, sessions, session_close[m
[32m +│   └─ vues : layout_admin, layout_login, sidebar_admin, login, admin_recharge, bornes_list (liste + fenêtres ajout/modification/suppression), sessions_list[m
[32m +├─ controllers/              AuthController, BorneController, SessionController[m
[32m +├─ models/                   BorneModel, SessionModel (entités : getters / setters / fromArray)[m
[32m +├─ includes/                 bootstrap (session + sécurité + contrôleurs), head, form_helpers, helpers[m
[32m +├─ config/                   database.php (PDO), app.php (types de prise, statuts, règles métier)[m
[32m +├─ assets/                   css, js, img, video, audio[m
[32m +├─ database.sql[m
[32m +├─ REGLES_METIER.md          règles simples + règles avancées[m
[32m +└─ README.md[m
[32m +```[m
[32m +- **Séparation totale** : le frontoffice n'a aucun lien ni aucune page d'administration ; le backoffice n'a aucun lien vers l'espace utilisateur et sa page de connexion est à part (`backoffice/layout_login.php`).[m
[32m +- Tout le backoffice est protégé par un garde unique : `AuthController::requireRole('admin')` dans `backoffice/index.php`. Un compte non admin est refusé dès la connexion.[m
[32m +- Les deux parties partagent seulement le code métier : `controllers/`, `models/`, `config/`, `includes/`, `assets/`.[m
[32m +[m
[32m +## Routes[m
[32m +- Frontoffice : `bornes`, `start&id_borne=`, `end&id_session=`, `history`, `simulate`[m
[32m +- Backoffice : `login`, `logout`, `admin`, `borne_list`, `borne_create`, `borne_edit&id=`, `borne_delete`, `sessions`, `session_close`[m
[32m +[m
[32m +## Règles métiers[m
[32m +Voir `REGLES_METIER.md` (règles simples S1 à S8, règles avancées R1 à R7).[m
[32m++=======[m
[32m+ # Parkini TN - Workshop Sessions & Sécurité PHP[m
[32m+ [m
[32m+ 1. Copier le dossier dans `htdocs/parkini` (XAMPP/WAMP).[m
[32m+ 2. phpMyAdmin > onglet SQL > importer `database.sql` (crée la base `parkini_tn`, la table `users` et un admin).[m
[32m+ 3. Vérifier `config/database.php` (host, user, mot de passe).[m
[32m+ 4. Ouvrir http://localhost/parkini/index.php[m
[32m+ [m
[32m+ Compte admin de test : admin@parkini.tn / Admin@1234  (à changer après les tests)[m
[32m++>>>>>>> c881bb3754a67393672a83a1e6278c056e914dd5[m
