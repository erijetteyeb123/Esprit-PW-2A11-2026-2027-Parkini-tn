<?php
require_once __DIR__ . '/../models/Engin.php';
require_once __DIR__ . '/../models/LocationEngin.php';

class LocationController
{
    private Engin $enginModel;
    private LocationEngin $locationModel;

    public function __construct()
    {
        $this->enginModel    = new Engin();
        $this->locationModel = new LocationEngin();
    }

    // Formulaire de location (GET) + traitement (POST)
    public function louer(): void
    {
        // Contrôle de l'identifiant de l'engin
        $idEngin = validerId($_GET['id'] ?? $_POST['id_engin'] ?? null);
        $engin   = $idEngin ? $this->enginModel->getById($idEngin) : false;

        if (!$engin) {
            setFlash('erreur', "Engin introuvable ou identifiant invalide.");
            redirect('engin', 'index');
        }

        // Engin déjà loué : on indique qui l'a réservé
        if ($engin['statut'] !== 'disponible') {
            $locataire = $this->locationModel->getLocataireActuel($idEngin);
            setFlash('erreur', $locataire
                ? "Cet engin est déjà loué par " . $locataire . "."
                : "Cet engin n'est pas disponible.");
            redirect('engin', 'index');
        }

        // Règle métier : batterie trop faible / autonomie insuffisante pour un trajet minimum
        $motif = LocationEngin::motifRefus($engin);
        if ($motif !== null) {
            setFlash('erreur', "Location impossible : " . mb_strtolower($motif) . " (" . libelleAutonomie($engin['type'], (int) $engin['niveau_batterie']) . ").");
            redirect('engin', 'index');
        }

        $errors    = [];
        $nomClient = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nomClient = lireTexte($_POST, 'nom_client');

            $erreurNom = validerNomClient($nomClient);
            if ($erreurNom !== null) {
                $errors['nom_client'] = $erreurNom;
            } else {
                try {
                    $this->locationModel->louer($idEngin, $nomClient);
                    setFlash('succes', "Location démarrée. Bon trajet, " . $nomClient . " !");
                    redirect('location', 'historique', ['nom_client' => $nomClient]);
                } catch (Exception $e) {
                    setFlash('erreur', $e->getMessage());
                    redirect('engin', 'index');
                }
            }
        }

        require __DIR__ . '/../views/front/location/louer.php';
    }

    // Terminer une location (POST uniquement)
    public function terminer(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('location', 'historique');
        }

        $idLocation = validerId($_POST['id_location'] ?? null);
        $nomClient  = lireTexte($_POST, 'nom_client');

        if ($idLocation === null) {
            setFlash('erreur', "Identifiant de location invalide.");
            redirect('location', 'historique');
        }
        if ($nomClient === '' || mb_strlen($nomClient) > 100) {
            setFlash('erreur', "Nom du client invalide.");
            redirect('location', 'historique');
        }

        try {
            $resultat = $this->locationModel->terminer($idLocation, $nomClient);
            setFlash('succes', "Location de " . $nomClient . " terminée. " . resumeFinLocation($resultat));
        } catch (Exception $e) {
            setFlash('erreur', $e->getMessage());
        }

        redirect('location', 'historique');
    }

    // Liste de toutes les locations (avec le nom du client), filtre facultatif par nom
    public function historique(): void
    {
        $errors    = [];
        $locations = [];
        $nomClient = lireTexte($_GET, 'nom_client');

        if ($nomClient !== '') {
            $erreurNom = validerNomClient($nomClient);
            if ($erreurNom !== null) {
                $errors['nom_client'] = $erreurNom;
            }
        }

        if (empty($errors)) {
            $locations = $this->locationModel->getLocations($nomClient);
        }

        require __DIR__ . '/../views/front/location/historique.php';
    }
}
