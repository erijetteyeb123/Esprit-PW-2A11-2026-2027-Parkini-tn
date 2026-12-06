# Test du suivi GPS en direct (v17)

Prérequis : Apache + MySQL démarrés, `database.sql` importée, internet pour les tuiles de la carte (OpenStreetMap).
Ouvrir **deux onglets** (ou deux fenêtres côte à côte).

## Scénario A : simulation (sans GPS, fonctionne partout)
1. Onglet 1 (client) : http://localhost/micromobilite17/index.php?controller=location&action=historique
   → la location de « Sami Ben Ali » (Trottinette 02) est « En cours » avec les boutons **Activer le suivi GPS** et **Simuler un trajet (démo)**.
2. Onglet 2 (admin) : http://localhost/micromobilite17/admin.php?controller=suivi&action=index
   → carte avec tous les engins ; la mention « Dernière actualisation » change toutes les 4 secondes.
3. Onglet 1 : cliquer sur **Simuler un trajet (démo)** → « Position envoyée à HH:MM:SS (lat, lng) » toutes les 3 secondes.
4. Onglet 2 : la ligne de la Trottinette 02 affiche **En direct** (badge vert) et son marqueur vert se déplace vers le nord-est.
5. Onglet 2 : cliquer sur « Détails / historique » de la Trottinette 02 → la carte suit l'engin et le texte « GPS : … » change en direct.
6. Onglet 1 : cliquer sur **Arrêter la simulation** → au bout de ~30 secondes le badge « En direct » disparaît.

## Scénario B : position réelle du navigateur
1. Onglet 1 : cliquer sur **Activer le suivi GPS** et **autoriser** la localisation dans le navigateur.
   (HTTPS ou `localhost` obligatoire ; sur un ordinateur, la position est approximative.)
2. Onglet 2 : le marqueur se place à votre position réelle et suit vos déplacements.
3. Refuser l'autorisation : message « Autorisation refusée : autorisez la localisation dans le navigateur. »

## Scénario C : règles de sécurité
- Terminer la location (bouton **Terminer** → confirmer) : les boutons de suivi disparaissent et tout envoi tardif est refusé
  (« Cette location est terminée : le suivi GPS est arrêté. »).
- Seul le client de la location (id + nom) peut envoyer une position ; coordonnées hors limites (latitude > 90, longitude > 180) refusées.
- Le serveur ne garde que la dernière position de l'engin (pas d'historique GPS).

## Tests automatiques effectués sur cette version
91 vérifications de requêtes (envoi valide, 13 cas refusés, JSON admin, pages) et 16 vérifications dans un navigateur
(client + admin, position réelle simulée, simulation, arrêt, fin de location, autorisation non accordée).
