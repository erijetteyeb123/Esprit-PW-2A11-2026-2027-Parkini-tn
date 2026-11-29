# Parkini TN - Module 6 : Micro-mobilité

PHP (PDO) + HTML, architecture MVC. Contrôle de saisie fait en PHP (pas de validation HTML5).

## Installation
1. Importer `database.sql` dans MySQL (phpMyAdmin).
2. Adapter les identifiants dans `config/database.php`.
3. Placer le dossier dans `htdocs` (XAMPP).

## Front office  -  http://localhost/micromobilite4/index.php
- Consulter les engins (disponibles / loués, avec le nom du locataire), filtrer par type et parking, autonomie affichée
- Louer un engin (batterie >= 15 % et autonomie suffisante), terminer une location
- Page Locations : tous les clients et leurs locations

## Back office (administrateur)  -  http://localhost/micromobilite4/admin.php
- Tableau de bord : statistiques engins / locations / revenus, alertes batterie, locations en retard
- Engins : liste filtrable, ajouter, modifier, supprimer
  (un engin loué ne se supprime pas et garde son statut ; un engin avec historique ne se supprime pas)
- Locations : suivi avec filtres (client, statut, type), montant total, terminer une location

## Règles métiers avancées

### 1. Consommation de la batterie et recharge
- **Consommation** : à la fin d'une location, la batterie baisse selon la durée (trottinette : 1 %/min, vélo : 0,5 %/min). Elle ne descend jamais sous 0 %.
- **Statut automatique** : si la batterie passe sous 15 %, l'engin passe en `maintenance` et l'administrateur voit une alerte (message au moment de la fin de location + encadré « Alerte batterie » sur le tableau de bord). La même règle s'applique quand l'admin saisit un niveau < 15 % pour un engin « disponible ».
- **Autonomie** : les listes d'engins affichent « environ X min d'autonomie ». Une location est refusée si la batterie est < 15 % ou si l'autonomie est inférieure à 20 minutes (trajet minimum).

### 2. Durée maximale et locations en retard
- Une location dure **2 h maximum**. Au-delà, les minutes en dépassement sont facturées **1,5 x** le tarif (la part de surcharge est enregistrée dans `location_engin.surcharge`).
- Une location en cours qui dépasse 2 h est marquée **« En retard »** en rouge (back office, tableau de bord et liste front).
- Le tableau de bord affiche le **nombre de locations en retard** et la liste des engins peut-être oubliés ou abandonnés.

Les constantes de ces règles sont dans `models/LocationEngin.php` (`BATTERIE_MIN`, `CONSOMMATION_PAR_MINUTE`, `AUTONOMIE_MIN_TRAJET`, `DUREE_MAX_MINUTES`, `COEF_SURCHARGE`).

## Structure
config/ controllers/ includes/ models/ views/front/ views/back/ assets/ admin.php index.php database.sql

> Après mise à jour : réimporter `database.sql` (nouvelles colonnes `surcharge` et `batterie_consommee`).
