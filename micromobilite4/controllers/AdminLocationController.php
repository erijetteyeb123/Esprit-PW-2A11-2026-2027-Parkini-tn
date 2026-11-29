<?php
require_once __DIR__ . '/../models/LocationEngin.php';

class AdminLocationController
{
    private LocationEngin $locationModel;

    public function __construct()
    {
        $this->locationModel = new LocationEngin();
    }

    // Suivi de toutes les locations (avec filtres)
    public function index(): void
    {
        $errors = [];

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
        if ($type !== '' && !in_array($type, ['velo', 'trottinette'], true)) {
            $errors['type'] = "Type invalide.";
            $type = '';
        }

        $locations = $this->locationModel->getLocations($client, $statut ?: null, $type ?: null);

        // Résumé des résultats affichés
        $totalMontant = 0.0;
        foreach ($locations as $loc) {
            $totalMontant += (float) $loc['montant'];
        }

        $pageTitle = 'Suivi des locations';
        $active    = 'location';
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
        $location   = $idLocation ? $this->locationModel->getById($idLocation) : false;

        if (!$location) {
            setFlash('erreur', "Location introuvable ou identifiant invalide.");
            redirectAdmin('location', 'index');
        }

        try {
            $resultat = $this->locationModel->terminer($idLocation, $location['nom_client']);
            $message  = "Location de " . $location['nom_client'] . " terminée. " . resumeFinLocation($resultat);
            if ($resultat['maintenance']) {
                // Alerte admin : batterie sous le seuil, l'engin est passé en maintenance
                setFlash('erreur', "ALERTE : batterie sous " . LocationEngin::BATTERIE_MIN . " %, l'engin est passé en maintenance. " . $message);
            } else {
                setFlash('succes', $message);
            }
        } catch (Exception $e) {
            setFlash('erreur', $e->getMessage());
        }

        redirectAdmin('location', 'index');
    }
}
