<?php
require_once __DIR__ . '/LocationController.php';

// Back office des locations : réutilise les requêtes et la fin de location du contrôleur front
class AdminLocationController extends LocationController
{
    // Suivi de toutes les locations (avec filtres)
    public function index(): void
    {
        $errors = [];
        $types  = $this->listerTypes();

        $client = lireTexte($_GET, 'client');
        if ($client !== '') {
            $erreurNom = validerNomClient($client);
            if ($erreurNom !== null) {
                $errors['client'] = $erreurNom;
                $client = '';
            }
        }

        $statut = lireTexte($_GET, 'statut');
        if ($statut !== '' && !in_array($statut, ['en_cours', 'terminee'], true)) {
            $errors['statut'] = "Statut invalide.";
            $statut = '';
        }

        $type = lireTexte($_GET, 'type');
        if ($type !== '' && !in_array($type, $types, true)) {
            $errors['type'] = "Type invalide.";
            $type = '';
        }

        $locations = $this->listerLocations($client, $statut ?: null, $type ?: null);

        // Résumé des résultats affichés
        $totalMontant = 0.0;
        foreach ($locations as $loc) {
            $totalMontant += (float) $loc->getMontant();
        }

        $pageTitle   = 'Suivi des locations';
        $currentPage = 'location';
        require __DIR__ . '/../views/back/location/liste.php';
    }

    // Terminer une location en cours (POST uniquement)
    public function terminer(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirectAdmin('location', 'index');
        }
        if (!csrfValide()) {
            setFlash('erreur', "Session expirée, veuillez réessayer.");
            redirectAdmin('location', 'index');
        }

        $idLocation = validerId($_POST['id_location'] ?? null);
        $location   = $idLocation ? $this->trouverLocation($idLocation) : null;

        if (!$location) {
            setFlash('erreur', "Location introuvable ou identifiant invalide.");
            redirectAdmin('location', 'index');
        }

        try {
            $resultat = $this->terminerLocation($idLocation, $location->getNomClient());
            $message  = "Location de " . $location->getNomClient() . " terminée. " . resumeFinLocation($resultat);
            if ($resultat['maintenance']) {
                // Alerte admin : batterie sous le seuil, l'engin est passé en maintenance
                setFlash('erreur', "ALERTE : batterie sous " . self::BATTERIE_MIN . " %, l'engin est passé en maintenance. " . $message);
            } else {
                setFlash('succes', $message);
            }
        } catch (Exception $e) {
            setFlash('erreur', $e->getMessage());
        }

        redirectAdmin('location', 'index');
    }
}
