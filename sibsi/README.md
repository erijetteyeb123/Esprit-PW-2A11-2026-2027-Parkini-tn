# Parkini TN - Workshop Sessions & Sécurité PHP

1. Copier le dossier dans `htdocs/parkini` (XAMPP/WAMP).
2. phpMyAdmin > onglet SQL > importer `sql/database.sql` (crée la base `parkini_tn`, la table `users` et un admin).
3. Vérifier `config/database.php` (host, user, mot de passe).
4. Ouvrir http://localhost/parkini/index.php

Compte admin de test : admin@parkini.tn / Admin@1234  (à changer après les tests)

## Fonctionnalités métier - gestion des utilisateurs
- **Profil** (`?action=profile`) : l'utilisateur modifie son username / email et change son mot de passe (mot de passe actuel exigé).
- **Mot de passe oublié** (`?action=forgot_password`) : lien à usage unique (valable 1 h, hash SHA-256 en base, 1 demande/min/compte).
  - Base existante : exécuter `sql/migration_password_resets.sql` (nouvelle table `password_resets`).
  - En local `mail()` n'envoie rien : avec `MAIL_DEBUG = true` (`config/app.php`) le lien est affiché sur la page et écrit dans `storage/reset_links.log`.
  - En production : `MAIL_DEBUG = false` + configurer `BASE_URL` et l'envoi d'email (SMTP).

## Design (frontoffice + backoffice)
- `assets/css/front.css` / `admin.css` : animations (`@keyframes`), `transition`, `text-shadow`, effets `:hover` / `:focus-visible`, et `@media` (tablette, téléphone, paysage, tactile `hover:none`, `prefers-reduced-motion`, impression).
- Vidéo de fond `assets/video/parking.mp4` (+ `.webm`) : animation d'un parking vue du dessus, générée par `tools/make_video.py` (Python + ffmpeg). Poster : `assets/img/parking-poster.jpg`.
- Images SVG : `assets/img/` (logo, favicon, icônes, voiture). Page d'accueil : `views/home.php`.
- JS : `assets/js/ui.js` (navbar, scroll reveal, vidéo) et `admin-ui.js` (menu mobile, compteurs, confirmation de suppression).

## Module « Audit Entretien » (entretien + audit)
- Base existante : exécuter `sql/migration_audit_entretien.sql` (tables `entretien` et `audit`, jointure `audit.id_entretien = entretien.id_entretien`, suppression en cascade). Une nouvelle installation via `sql/database.sql` les contient déjà.
- **Backoffice (admin)** : `?action=entretiens` et `?action=audits` - CRUD complet (ajout, consultation, modification, suppression), recherche + filtre, statistiques, protection CSRF, validation serveur.
- **Frontoffice (utilisateur connecté)** : `?action=maintenance` (liste filtrable) et `?action=maintenance_show&id=N` (fiche + audits), en lecture seule.
- Fichiers : `models/EntretienModel.php`, `models/AuditModel.php`, `controllers/EntretienController.php`, `controllers/AuditController.php`, vues `views/entretiens_*.php`, `views/audits_*.php`, `views/maintenance_front*.php`. Mêmes assets (admin.css / front.css / admin-ui.js / form-errors.js), quelques classes ajoutées en fin de CSS.
- **Audit par l'utilisateur** : depuis la fiche d'un entretien (`?action=maintenance_show&id=N`), l'utilisateur connecté ajoute (`audit_my_create`), modifie (`audit_my_edit`) et supprime (`audit_my_delete`) **ses propres** audits (colonne `audit.id_user`). L'admin gère tous les audits depuis le backoffice.
  - Base déjà importée avec l'ancienne version : exécuter `sql/migration_audit_user.sql`.
