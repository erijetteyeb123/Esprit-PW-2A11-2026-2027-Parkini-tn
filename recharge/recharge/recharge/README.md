<<<<<<< HEAD
# Parkini TN - Module 7 : Station de recharge électrique (MVC, POO, PDO)

La partie **utilisateur (frontoffice)** et la partie **administrateur (backoffice)** sont séparées :
chacune a son dossier de vues et son propre point d'entrée.

## Installation (XAMPP / WAMP)
1. Copier le dossier dans `htdocs/recharge` (ou `www/recharge`) : `frontoffice/`, `backoffice/` et `assets/` doivent être directement dans `recharge/`.
2. phpMyAdmin > onglet SQL > importer `database.sql` (base `parkini_tn` ; peut être réimporté sans erreur).
3. Vérifier `config/database.php` (host, user, mot de passe).

| Partie | Adresse |
|---|---|
| Frontoffice (conducteur) | http://localhost/recharge/frontoffice/index.php |
| Backoffice (admin) | http://localhost/recharge/backoffice/index.php |

Compte admin : `admin@parkini.tn` / `Admin@1234` (table `users`).

## Structure
```
recharge/
├─ index.php                 simple redirection vers frontoffice/index.php
├─ frontoffice/              PARTIE UTILISATEUR (indépendante)
│   ├─ index.php             routeur : bornes, start, end, history, simulate
│   └─ vues : layout, header, footer, recharge_*.php
├─ backoffice/               PARTIE ADMINISTRATEUR (indépendante)
│   ├─ index.php             routeur : login, admin, borne_*, sessions, session_close
│   └─ vues : layout_admin, layout_login, sidebar_admin, login, admin_recharge, bornes_list (liste + fenêtres ajout/modification/suppression), sessions_list
├─ controllers/              AuthController, BorneController, SessionController
├─ models/                   BorneModel, SessionModel (entités : getters / setters / fromArray)
├─ includes/                 bootstrap (session + sécurité + contrôleurs), head, form_helpers, helpers
├─ config/                   database.php (PDO), app.php (types de prise, statuts, règles métier)
├─ assets/                   css, js, img, video, audio
├─ database.sql
├─ REGLES_METIER.md          règles simples + règles avancées
└─ README.md
```
- **Séparation totale** : le frontoffice n'a aucun lien ni aucune page d'administration ; le backoffice n'a aucun lien vers l'espace utilisateur et sa page de connexion est à part (`backoffice/layout_login.php`).
- Tout le backoffice est protégé par un garde unique : `AuthController::requireRole('admin')` dans `backoffice/index.php`. Un compte non admin est refusé dès la connexion.
- Les deux parties partagent seulement le code métier : `controllers/`, `models/`, `config/`, `includes/`, `assets/`.

## Routes
- Frontoffice : `bornes`, `start&id_borne=`, `end&id_session=`, `history`, `simulate`
- Backoffice : `login`, `logout`, `admin`, `borne_list`, `borne_create`, `borne_edit&id=`, `borne_delete`, `sessions`, `session_close`

## Règles métiers
Voir `REGLES_METIER.md` (règles simples S1 à S8, règles avancées R1 à R7).
=======
# Parkini TN - Workshop Sessions & Sécurité PHP

1. Copier le dossier dans `htdocs/parkini` (XAMPP/WAMP).
2. phpMyAdmin > onglet SQL > importer `database.sql` (crée la base `parkini_tn`, la table `users` et un admin).
3. Vérifier `config/database.php` (host, user, mot de passe).
4. Ouvrir http://localhost/parkini/index.php

Compte admin de test : admin@parkini.tn / Admin@1234  (à changer après les tests)
>>>>>>> c881bb3754a67393672a83a1e6278c056e914dd5
