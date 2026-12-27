# Module Abonnements

## Installation

1. Vérifier que MySQL/XAMPP est lancé et que la base `parkini_tn` existe.
2. Importer `migration_abonnements.sql` depuis phpMyAdmin, ou lancer depuis le dossier du projet :

   ```powershell
   C:\xampp\mysql\bin\mysql.exe -u root -e "source C:/xampp/htdocs/PARKINI/parkini/migration_abonnements.sql"
   ```

   La migration crée les tables `formules`, `abonnements`, `paiements` et ajoute les quatre offres de départ sans doublonner les noms déjà présents.
3. Renseigner les coordonnées de virement dans `config/subscriptions.php` avant d’ouvrir les paiements par virement.
4. Ouvrir `http://localhost/PARKINI/parkini/index.php?action=subscriptions`.

Les offres initiales sont modifiables depuis **Back Office → Formules**. Les liens **Mes abonnements** et **Abonnements** sont visibles après connexion.

Un membre peut annuler son abonnement actif ou en attente depuis **Mes abonnements**, puis choisir une autre formule. L’administrateur peut annuler un abonnement depuis sa page de détail. L’historique reste conservé ; un paiement déjà confirmé reste marqué payé, sans remboursement automatique.

## Scénarios de démonstration

- Carte Visa : `4242 4242 4242 4242`, expiration future au format `MM/AA`, CVV `123`.
- Carte Mastercard : `5555 5555 5555 4444`, expiration future, CVV `123`.
- Virement : renseigner une référence ou joindre un PDF/JPEG/PNG (4 Mo maximum), puis confirmer le paiement dans l’écran de détail du back office.
- Paiement sur place : la souscription reste en attente jusqu’à confirmation administrative.

Le paiement carte est une simulation locale. Le numéro et le CVV ne sont jamais enregistrés. Les justificatifs de virement sont accessibles uniquement via la route réservée aux administrateurs.

## Vérifications effectuées

- Analyse syntaxique avec PHP 8.2 sur les fichiers PHP du projet.
- Migration importée dans la base locale, puis vérification des quatre formules et des trois tables.
- Parcours carte, virement, paiement sur place, confirmation, refus, dates, double souscription et CRUD vérifiés avec des enregistrements temporaires supprimés ensuite.
- Routes front office et back office testées via le serveur PHP intégré ; un membre reçoit HTTP 403 sur les pages admin.
