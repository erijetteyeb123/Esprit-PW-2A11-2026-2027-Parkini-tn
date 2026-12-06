# Module 7 - Station de recharge : règles métiers

Entités : `Borne_recharge` (1) -> `Session_recharge` (0..n), jointure `Session_recharge.id_borne = Borne_recharge.id_borne`.
Architecture : MVC, POO, PDO (voir `README.md`).

## Règles métiers simples (implémentées)
| # | Règle | Où |
|---|---|---|
| S1 | Une borne est unique par parking + numéro | `BorneController::isTaken` |
| S2 | Puissance > 0, tarif >= 0, type de prise et statut dans une liste fermée, date valide | `BorneController::validate` |
| S3 | On ne démarre une recharge que sur une borne `disponible` ; elle passe `occupee` (puis redevient `disponible` à la fin) | `SessionController::start / finaliser` |
| S4 | Immatriculation : série 1-3 chiffres + `TU` ou `تونس` + numéro 1-4 chiffres (espaces facultatifs, normalisée) | `SessionController::checkPlate` |
| S5 | Nom du conducteur obligatoire, 30 caractères maximum | `SessionController::start` |
| S6 | Montant = énergie (kWh) x tarif de la borne (DT/kWh) | `SessionController::finaliser` |
| S7 | Une borne qui a des sessions ne peut pas être supprimée (clé étrangère) : on la passe « Hors service » | `BorneController::delete` |
| S8 | Back office réservé au rôle `admin` ; formulaires protégés par jeton CSRF | `AuthController::requireRole` |

## Règles métiers avancées (valeur ajoutée)
| # | Fonctionnalité | Principe | Où |
|---|---|---|---|
| R1 | **Une seule recharge active par véhicule** | Un véhicule ne peut pas être branché sur deux bornes en même temps : refus avec le n° de la session en cours | `SessionController::start` |
| R2 | **Contrôle de cohérence de l'énergie** | Une borne ne peut pas délivrer plus de `puissance (kW) x durée (h) x 1,10`. Évite les erreurs de saisie et la fraude | `SessionController::end` (désactivable : `CONTROLE_COHERENCE` dans `config/app.php`) |
| R3 | **Tarification horaire** | Heures creuses 22h-6h : -20 % ; heures de pointe 18h-22h : +20 % ; sinon tarif normal. L'énergie est répartie sur la durée et chaque minute est facturée au coefficient de son heure | `SessionController::calculerMontantBrut` (tranches dans `TARIF_TRANCHES`) |
| R4 | **Remise fidélité** | -10 % dès 5 recharges terminées, -15 % dès 10 (par immatriculation). La facture affiche montant brut, remise et net | `SessionController::remiseFidelite` (`REMISES_FIDELITE`) |
| R5 | **Simulateur de recharge** | Le conducteur saisit capacité de la batterie, niveau actuel et niveau cible : énergie à fournir (rendement 90 %), durée et coût estimés sur chaque borne disponible, avec les badges « Moins chère » et « Plus rapide » | `SessionController::simuler`, vue `frontoffice/recharge_simulate.php` |
| R6 | **Sessions oubliées** | Une session en cours depuis plus de 12 h bloque la borne : alerte dans le tableau de bord, et l'admin peut la clôturer au forfait de 1 h à pleine puissance | `SessionController::forceClose` |
| R7 | **Tableau de bord enrichi** | Revenus par borne et par mois, remises accordées, sessions en cours / oubliées | `SessionController::getStats` |

## Exemple de calcul (R3 + R4)
Borne à 1,000 DT/kWh, 40 kWh de 21h00 à 23h00 :
- 21h-22h (pointe, x1,2) : 20 kWh -> 24,000 DT
- 22h-23h (creuses, x0,8) : 20 kWh -> 16,000 DT
- Montant brut = 40,000 DT ; si le client a 5 recharges terminées : remise 10 % -> **36,000 DT**.

## Pistes pour aller plus loin (à discuter en coaching)
- Réservation d'un créneau sur une borne (3e entité `Reservation`).
- Notification quand la recharge atteint le niveau cible.
- Pénalité de stationnement si le véhicule reste branché après la fin de charge.
