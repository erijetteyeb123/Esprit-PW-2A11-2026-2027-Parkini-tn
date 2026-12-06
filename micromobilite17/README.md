# Parkini TN - Module 6 : Micro-mobilité

PHP (PDO) + HTML, architecture MVC. Contrôle de saisie fait en PHP (pas de validation HTML5).

## Installation
1. Importer `database.sql` dans MySQL (phpMyAdmin).
2. Adapter les identifiants dans `config/database.php`.
3. Placer le dossier dans `htdocs` (XAMPP).

## Front office  -  http://localhost/micromobilite17/index.php
- Consulter les engins (disponibles / loués, avec le nom du locataire), filtrer par type et parking, autonomie affichée
- Louer un engin (batterie >= 15 % et autonomie suffisante), terminer une location
- Page Locations : tous les clients et leurs locations

## Back office (administrateur)  -  http://localhost/micromobilite17/admin.php
- Tableau de bord : statistiques engins / locations / revenus, alertes batterie, locations en retard
- Types d'engins : le type est un champ de l'engin (texte libre) avec sa consommation de batterie en % par minute ; saisir un nouveau type en créant un engin l'ajoute
- Maintenance : ouvrir / terminer une maintenance, recharger la batterie
- Suivi / Localisation : position de chaque engin (parking + GPS), carte, historique des déplacements liés aux locations, mise à jour manuelle de la position
- Engins : liste filtrable, ajouter, modifier, supprimer
  (un engin loué ne se supprime pas et garde son statut ; un engin avec historique ne se supprime pas)
- Locations : suivi avec filtres (client, statut, type), montant total, terminer une location

## Règles métiers avancées

### 1. Consommation de la batterie et recharge
- **Consommation** : à la fin d'une location, la batterie baisse selon la durée et le type d'engin (valeur saisie pour chaque engin : par défaut trottinette 1 %/min, vélo 0,5 %/min). Elle ne descend jamais sous 0 %.
- **Statut automatique** : si la batterie passe sous 15 %, l'engin passe en `maintenance` et l'administrateur voit une alerte (message au moment de la fin de location + encadré « Alerte batterie » sur le tableau de bord). La même règle s'applique quand l'admin saisit un niveau < 15 % pour un engin « disponible ».
- **Autonomie** : les listes d'engins affichent « environ X min d'autonomie ». Une location est refusée si la batterie est < 15 % ou si l'autonomie est inférieure à 20 minutes (trajet minimum).

### 2. Durée maximale et locations en retard
- Une location dure **2 h maximum**. Au-delà, les minutes en dépassement sont facturées **1,5 x** le tarif (la part de surcharge est enregistrée dans `location_engin.surcharge`).
- Une location en cours qui dépasse 2 h est marquée **« En retard »** en rouge (back office, tableau de bord et liste front).
- Le tableau de bord affiche le **nombre de locations en retard** et la liste des engins peut-être oubliés ou abandonnés.

Les constantes de ces règles sont dans `controllers/LocationController.php` (`BATTERIE_MIN`, `AUTONOMIE_MIN_TRAJET`, `DUREE_MAX_MINUTES`, `COEF_SURCHARGE`).

## Architecture MVC (stricte)
- **models/** : deux entités seulement (`Engin` et `LocationEngin`) avec uniquement des attributs privés, getters/setters et `fromArray()`. Aucun SQL, aucune logique.
- **controllers/** : toute la logique métier, le SQL (requêtes préparées, transactions), la validation PHP, le CSRF et les messages flash. `BaseController` porte la connexion `Database::getConnexion()`.
- **views/** (`front/` et `back/`) : affichage uniquement (getters + `e()`), aucune requête SQL.
- **includes/** : composants communs `head.php`, `navbar.php`, `footer.php`, `scripts.php` (front) et `admin_head.php`, `admin_navbar.php`, `admin_footer.php`, `admin_scripts.php` (back), avec `$pageTitle` et `$currentPage`.
- **config/database.php** : connexion PDO en Singleton (`getConnexion()`).
- Routeurs : `index.php` (front) et `admin.php` (back), avec listes blanches de contrôleurs et d'actions.

## Modèle de données : 2 tables
- **engin** : type (texte), consommation_minute, nom, nom_parking, latitude, longitude, niveau_batterie, tarif_minute, statut, motif_maintenance, date_debut_maintenance, derniere_recharge, date_position.
- **location_engin** : engin, client, dates, montant, surcharge, batterie_consommee, parking_depart, parking_arrivee, statut.

## Nouveautés v17 (back office)
1. **Types** : champ « type » de l'engin + consommation de batterie propre à l'engin (les types déjà utilisés sont proposés).
2. **Maintenance et recharge** (menu *Maintenance*) : ouvrir une maintenance avec un motif, la terminer (l'engin redevient disponible si batterie ≥ 15 %), recharger la batterie (niveau cible > niveau actuel, impossible sur un engin loué).
3. **Suivi / Localisation** : position actuelle de chaque engin, carte OpenStreetMap (internet nécessaire), historique des déplacements issus des locations (parking de départ → parking d'arrivée), mise à jour manuelle de la position.

**Limites du modèle à 2 tables :** pas d'historique des maintenances ni des recharges (seule la maintenance en cours est conservée), pas d'historique des déplacements manuels.
**Important :** réimportez `database.sql` (UTF-8) dans phpMyAdmin ; elle remplace les tables des versions précédentes.

## Formulaires en fenêtre modale (v17)
Tous les formulaires du back office s'ouvrent dans une fenêtre modale par-dessus la liste, sans changer de page : ajouter / modifier un engin, ouvrir / terminer une maintenance, recharger une batterie, mettre à jour la position.
- Le contrôleur affiche la liste et y ajoute le formulaire (`$modal`, inclus par `includes/admin_footer.php`) ; les vues `form*.php` ne contiennent plus que le contenu de la fenêtre.
- `assets/js/modal.js` (chargé par `admin_scripts.php`) ouvre et ferme la fenêtre : lien `data-modal`, bouton ×, bouton Annuler, clic sur le fond, touche Échap. Sans JavaScript, le lien ouvre la même page avec la fenêtre déjà ouverte.
- La validation reste faite en PHP : en cas d'erreur, la page se recharge avec la fenêtre ouverte, les valeurs saisies et les messages d'erreur. Les champs des fenêtres ont des id préfixés par `m-` pour ne pas entrer en conflit avec les filtres de la liste.

## Site client en fenêtres modales (v17)
Les formulaires du front office s'ouvrent aussi en fenêtre modale par-dessus la liste : **Louer** (page Engins : détails de l'engin + nom du client) et **Terminer** (page Locations : confirmation de fin de location). Même mécanisme que le back office (`includes/footer.php` + `assets/js/modal.js`), style sombre dans `assets/css/front.css`. Si le nom est invalide, la fenêtre se rouvre avec le message d'erreur PHP. Les filtres de recherche restent de simples formulaires GET dans la page.

## Maintenance : travaux en liste déroulante (v17)
Le champ « Travaux à effectuer » du formulaire *Ouvrir une maintenance* est une liste déroulante (freins, pneu, chaîne, batterie, moteur, éclairage, direction, entretien, contrôle de sécurité, autre). La liste est la constante `AdminMaintenanceController::TRAVAUX` ; le choix est vérifié en PHP.

## Langue (v17)
Toute l'interface est en français (pages, messages d'erreur, listes, attributs d'accessibilité, confirmations). Les engins d'exemple s'appellent « Vélo 01 », « Vélo 02 », « Vélo 03 ».

## Suivi GPS en direct (v17)
- **Client** (page *Locations* du site) : pendant une location en cours, deux boutons : **Activer le suivi GPS** (position réelle du navigateur, autorisation demandée) et **Simuler un trajet (démo)** (déplacement fictif, sans GPS). La position est envoyée toutes les 3 secondes à `index.php?controller=location&action=position` (réponse JSON, validée en PHP : numéro de location + nom du client, latitude/longitude, location en cours).
- **Admin** (*Suivi / Localisation*) : carte Leaflet/OpenStreetMap qui se met à jour toutes les 4 secondes (`admin.php?controller=suivi&action=positions`, JSON). Un engin loué dont la position date de moins de 30 secondes affiche **En direct**. La fiche d'un engin suit son marqueur.
- Le serveur ne conserve que la dernière position de l'engin (colonnes `latitude`, `longitude`, `date_position` de `engin`) : pas de nouvelle table.
- Internet est nécessaire pour la carte (Leaflet + tuiles OpenStreetMap) ; sans internet, les coordonnées restent actualisées en texte.
- Scénario de test détaillé : `tests/scenario_suivi_direct.md`.

## Carte de choix de position (v17)

- Ajouter un engin, Modifier un engin et « Mettre à jour la position » (suivi) affichent une carte (Leaflet / OpenStreetMap).
- Cliquer sur la carte ou glisser le marqueur remplit la latitude et la longitude (6 décimales). Les champs restent visibles et modifiables : les modifier déplace le marqueur.
- Saisir ou choisir un parking déjà connu (liste de suggestions) recentre la carte sur ses coordonnées.
- Bouton « Utiliser ma position » : géolocalisation du navigateur.
- La carte nécessite internet ; sans connexion, un message s'affiche et les champs texte restent utilisables.
- Aucun changement de base de données. Validation toujours côté PHP.
