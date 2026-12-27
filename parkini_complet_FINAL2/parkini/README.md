# Parkini TN - Workshop Sessions & Sécurité PHP

1. Copier le dossier dans `htdocs/parkini` (XAMPP/WAMP).
2. phpMyAdmin > onglet SQL > importer `database.sql` (crée la base `parkini_tn`, la table `users` et un admin), puis `migration_module3.sql` et `migration_module7_paiement_virtuel.sql`.
3. Vérifier `config/database.php` (host, user, mot de passe).
4. Ouvrir http://localhost/parkini/index.php

Compte admin de test : admin@parkini.tn / Admin@1234  (à changer après les tests)

## Fonctionnalités métier - gestion des utilisateurs
- **Profil** (`?action=profile`) : l'utilisateur modifie son username / email et change son mot de passe (mot de passe actuel exigé).
- **Mot de passe oublié** (`?action=forgot_password`) : lien à usage unique (valable 1 h, hash SHA-256 en base, 1 demande/min/compte).
  - Base existante : exécuter `migration_password_resets.sql` (nouvelle table `password_resets`).
  - En local `mail()` n'envoie rien : avec `MAIL_DEBUG = true` (`config/app.php`) le lien est affiché sur la page et écrit dans `storage/reset_links.log`.
  - En production : `MAIL_DEBUG = false` + configurer `BASE_URL` et l'envoi d'email (SMTP).

## Design (frontoffice + backoffice)
- `assets/css/front.css` / `admin.css` : animations (`@keyframes`), `transition`, `text-shadow`, effets `:hover` / `:focus-visible`, et `@media` (tablette, téléphone, paysage, tactile `hover:none`, `prefers-reduced-motion`, impression).
- Vidéo de fond `assets/video/parking.mp4` : animation d'un parking vue du dessus, générée par `tools/make_video.py` (Python + ffmpeg). Poster : `assets/img/parking-poster.jpg`.
- Images SVG : `assets/img/` (logo, favicon, icônes, voiture). Page d'accueil : `views/home.php`.
- JS : `assets/js/ui.js` (navbar, scroll reveal, vidéo) et `admin-ui.js` (menu mobile, compteurs, confirmation de suppression).


## Module 3 - Parkings & Réservations (Suivi 2)
**Installation** : importer `database.sql` (si pas déjà fait) puis `migration_module3.sql` dans phpMyAdmin (tables `parkings` + `reservations`, FK `reservations.id_parking -> parkings.id_parking`, 3 parkings de test).

**Architecture MVC / POO / PDO**
- `models/ParkingModel.php`, `models/ReservationModel.php`
- `controllers/ParkingController.php`, `controllers/ReservationController.php` (requêtes préparées PDO, jeton CSRF, transactions)
- `views/parkings_*.php`, `views/reservations_*.php` (backoffice) ; `views/parkings_front.php`, `views/reservation_new.php`, `views/my_reservations.php` (frontoffice)
- Routes dans `index.php` : `parkings`, `parking_create|edit|delete`, `reservations`, `reservation_create|edit|cancel|delete` (admin) ; `parkings_front`, `reservation_new`, `my_reservations`, `reservation_cancel_front`, `review_add` (utilisateur connecté)

**Validation** : JavaScript (`assets/js/module3.js`) + PHP (contrôleurs, source de vérité) avec messages sous chaque champ.

**Règles métiers simples** : champs obligatoires et formats ; nom de parking unique ; places 1-1000 ; tarif 0.001-100 DT ; fin > début ; durée 1h-24h ; pas de début dans le passé ; numéro de place valide ; parking ouvert et non complet ; place non réservée sur un créneau qui se chevauche ; suppression d'un parking interdite s'il a des réservations actives ; nombre de places non réductible sous les réservations actives.

**Règles métiers avancées**
1. Montant calculé côté serveur : toute heure entamée est due (jamais envoyé par le client).
2. Remise fidélité : 10 % à partir de 3 réservations terminées.
3. Attribution automatique de la première place libre si le client n'en choisit pas.
4. `places_disponibles` et `statut` (ouvert/complet) du parking synchronisés automatiquement (création, annulation, suppression, expiration).
5. Réservations dont la date de fin est passée -> `terminee` automatiquement.
6. Annulation : remboursement total si > 24h avant le début, 50 % entre 2h et 24h, impossible côté client à moins de 2h.
7. Avis (note 1-5 + commentaire) uniquement après une réservation terminée, un seul par réservation ; note moyenne affichée sur chaque parking.
8. Paiement : carte = payé immédiatement (simulation) avec **reçu + QR code**, espèces = en attente. (Le paiement par virement a été supprimé.)

## Module 4 - Mises à jour
- **Utilisateurs** : nouveaux champs `nom`, `prénom`, `tel` (inscription, profil, backoffice) ; les clés UNIQUE de `users.username` / `users.email` ont été retirées de la base (l'unicité reste contrôlée côté PHP).
- **Messages de succès** : disparaissent automatiquement après 3 secondes (`assets/js/flash.js`).
- **Dashboard admin** : graphiques circulaires (utilisateurs par rôle, parkings par statut, réservations par statut, paiements, mode de paiement) dessinés en SVG par `assets/js/charts.js`, sans bibliothèque.
- **Confirmations** (supprimer / annuler) : fenêtre dans la page (`assets/js/confirm.js`) au lieu de la boîte `confirm()` du navigateur ; il suffit de mettre `data-confirm="..."` sur un `<form>`.
- **Listes déroulantes** : texte des `<option>` en noir.
- **Ajout d'un parking** et **ajout d'une réservation** et **ajout d'un utilisateur** (backoffice) : formulaire dans une fenêtre modale de la liste (même page).
- **Paiement par carte** : après la réservation, un reçu (`?action=receipt&id=...`) avec QR code s'affiche. Le QR encode le lien public `?action=ticket&t=<jeton>` : en le scannant au parking, on voit les données de paiement et si le ticket est valide.
  - **Mise à jour : le QR code contient maintenant le message « PAIEMENT REUSSI / PAYMENT SUCCESS »** suivi des données du paiement (réf., client, parking, place, créneau, montant, transaction) : en le scannant, le téléphone l'affiche directement, sans Wi-Fi ni internet. Cliquer sur le QR dans le site ouvre toujours la page du reçu. Taille du QR : 3 px par module (environ 180 px) ; pour le changer, modifier `QR_PX_PER_MODULE` dans `assets/js/qrcode.js` (2 = environ 120 px, 4 = environ 240 px). (Le lien `?action=ticket&t=...` n'est plus encodé dans le QR ; `receipt_qr_text()` dans `includes/url_helper.php`.)
  - QR généré hors ligne (`assets/js/qrcode.js`). Pour que le QR soit scannable depuis un téléphone, renseigner `BASE_URL` dans `config/app.php` (ex. `http://192.168.1.20/parkini`) au lieu de `localhost`.
- **Base existante** : exécuter `migration_module4.sql` une seule fois (nouvelle installation : `database.sql` + `migration_module3.sql` suffisent).

## Module 5 - Plans graphiques des parkings (Tunis, Ben Arous, Ariana) + guidage
- **Plan dans la page de réservation** (`views/reservation_new.php`) : dès qu'on choisit un parking, son plan s'affiche dans la même page (image de fond + images de places `normal.png` / `rouge.png` / `bleu.png` de `assets/img/parking/`). Clic sur une place libre = sélection (le champ « numéro de place » est rempli). Les places rouges (réservées) et bleues (en cours d'utilisation) ne sont pas sélectionnables.
- **Synchronisation MySQL** : le plan interroge `index.php?action=parking_places&id_parking=..&debut=..&fin=..` (JSON) à chaque changement de parking / de dates et toutes les 15 s. `ReservationController::getPlacesState()` lit la table `reservations` (même règle de chevauchement que la validation serveur). Aucune table ni colonne ajoutée : `reservations.numero_place` = numéro de la place sur le plan (1 = A01 ... ordre A, B, C).
- **Guidage** : au choix d'une place, un chemin animé (ligne + flèches) part de l'ENTRÉE jusqu'à la place. Après confirmation, `reservation_new&guide=<id>` réaffiche le plan avec le chemin vers la place réservée (bouton « Itinéraire » aussi dans *Mes réservations*).
- **Données du plan** : `ParkingModel::PLANS` (coordonnées de chaque place relevées sur les images `exemple_*`, et trajet de chaque place). Le plan d'un parking est trouvé grâce à son NOM (doit contenir `Tunis`, `Ben Arous` ou `Ariana`) ; un parking sans plan garde l'ancien champ numérique.
- **Nombre de places** à saisir dans le back-office : Tunis = 36, Ben Arous = 32, Ariana = 39.
- **Base existante** : renommer les parkings et ajuster le nombre de places (back-office, ou SQL) :
  `UPDATE parkings SET nom='Parking Tunis', nombre_places=36 WHERE id_parking=1;` (idem Ben Arous = 32 / Ariana = 39 pour les deux autres). Les places restent synchronisées automatiquement ensuite.


## Module 7 - Paiement en ligne VIRTUEL (facture, QR code, carte de démonstration)
**Remplace l'ancien paiement Konnect (supprimé).** Aucun débit réel, aucune API bancaire : c'est une simulation de démonstration.

**Installation / mise à jour** : importer `migration_module7_paiement_virtuel.sql` dans phpMyAdmin (une fois ; relançable sans danger). Il ajoute `reservations.paiement_expire_at` si elle manque et crée la table `virtual_payments`. Aucune donnée existante n'est modifiée.

**Parcours**
1. *Réserver une place* : mode de paiement « Paiement en ligne » -> « Confirmer la réservation » : la place est réservée (rouge) pendant `CARD_HOLD_MINUTES` (15 min, `config/app.php`).
2. Redirection vers la **facture** (`?action=pay&t=<jeton>`) : client, référence (`PKR-000042`), ville, parking, place, date, heure, durée, prix total en TND, statut du paiement (données réelles de la réservation) + badge VIRTUAL PAYMENT.
3. **QR code du reçu** : n'apparaît qu'**après le paiement** (page « PAYMENT SUCCESSFUL » et *Reçu / QR*). Il ne contient **pas de lien** : il contient le **reçu lui-même en texte** (client, réservation, parking, place, date, montant, référence de transaction, type de carte + 4 derniers chiffres). Un téléphone le lit donc **sans Wi-Fi, sans internet et sans accès au PC**. Un QR code ne peut pas contenir d'image : le plan du parking reste visible sur le site (*Voir l'itinéraire vers ma place*). Sur ordinateur, cliquer sur le QR code ouvre la page du reçu.
4. **Formulaire** Cardholder Name / Card Number / Expiry (MM/YY) / CVV / « Pay Now ».
5. Succès : « PAYMENT SUCCESSFUL » + reçu (montant, date, référence de transaction `VP-AAMMJJ-XXXXXX`, type de carte, 4 derniers chiffres). La réservation passe à « payé » ; la place reste rouge.
   Échec de validation : message d'erreur sous chaque champ, réservation non confirmée, le client corrige et réessaie (la tentative est journalisée en `FAILED`).
6. **Admin > Dashboard** : section « Transactions - VIRTUAL PAYMENT » (référence, client, réservation, parking/place, montant, type de carte, 4 derniers chiffres, date/heure, SUCCESS/FAILED).

**Validation** : JavaScript (`assets/js/virtual-payment.js`) + PHP (`PaymentController::validateCard`, source de vérité) : champs obligatoires, nom (lettres, espaces, ' -), numéro de 13 à 19 chiffres, clé de Luhn, date MM/YY non expirée, CVV de 3 chiffres (4 pour American Express). Ce n'est qu'une simulation : elle ne vérifie ni le solde, ni l'existence réelle de la carte, ni une autorisation bancaire.
Cartes de test : Visa `4242 4242 4242 4242`, Mastercard `5555 5555 5555 4444` (CVV 123), American Express `3782 822463 10005` (CVV 1234), date d'expiration future.

**Sécurité** : le numéro complet de carte et le CVV ne sont jamais enregistrés (ni MySQL, ni session, ni logs) ; seuls le type de carte et les 4 derniers chiffres le sont. Jeton CSRF sur le formulaire. Formulaire en POST. Pas de script inline (CSP).
**Double paiement** : bouton bloqué après le 1er clic (JS) + verrou MySQL `SELECT ... FOR UPDATE` dans `ReservationController::settlePayment` : la transaction et le changement de statut sont écrits dans une seule transaction SQL ; une 2e requête (double clic, F5, 2 onglets) voit « payé » et ne crée rien. Succès => redirection (PRG) : F5 ne renvoie jamais le formulaire.

**Fichiers du module** : `controllers/PaymentController.php`, `models/TransactionModel.php`, `views/pay.php`, `assets/js/virtual-payment.js`, styles `.vp-*` dans `assets/css/module3.css`, routes `pay` / `pay_start` dans `index.php`.

## Module 8 - Assistant (chatbot) d'aide
Bouton « Aide » flottant en bas à gauche de toutes les pages (dans le backoffice, juste à droite de la barre latérale) (frontoffice + backoffice) : explique comment utiliser le site (inscription, réservation, plan, prix, paiement, carte de test, reçu/QR, annulation, avis, admin).
- Langues : FR / TN (darija en lettres latines) / EN (boutons en haut du chat).
- 100 % local : aucune API, aucune base de données, compatible avec la CSP (pas de script inline).
- Fichiers : `includes/chatbot.php`, `assets/css/chatbot.css`, `assets/js/chatbot.js` (base de connaissances `KB` : ajouter/modifier les réponses et mots-clés dans ce fichier).
- Inclus par `includes/footer.php` et `views/layout_admin.php`.


## Module 6 - Micro-mobilité (vélos et trottinettes)
**Installation** : importer `migration_module6_micromobilite.sql` (après `database.sql` et `migration_module3.sql`).
Si les anciennes tables `engin` / `location_engin` du module seul existent déjà, supprimez-les avant l'import (il manque la colonne `user_id`).

- Utilisateur connecté : `?action=mm` (engins), `?action=mm&c=location` (mes locations, suivi GPS).
- Admin : `?action=mm_admin` (tableau de bord, engins, maintenance, suivi, locations).
- La location est liée au compte (`location_engin.user_id`) ; formulaires protégés par jeton CSRF.
- Lien avec les parkings par le NOM (`engin.nom_parking` = `parkings.nom`) : renommer un parking demande de mettre à jour ses engins.
- Fichiers : `controllers/mm/`, `models/mm/`, `views/mm/`, `includes/mm/`, `assets/js/mm/`.
- Le paiement des locations d'engins n'est pas branché sur le paiement virtuel (module 7) : le montant est seulement calculé.
- Carte : Leaflet 1.9.4 local (`assets/vendor/leaflet`), tuiles OpenStreetMap (internet nécessaire).
