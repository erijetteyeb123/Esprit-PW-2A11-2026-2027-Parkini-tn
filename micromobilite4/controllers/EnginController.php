<?php
require_once __DIR__ . '/../models/Engin.php';
require_once __DIR__ . '/../models/LocationEngin.php';

class EnginController
{
    private Engin $enginModel;

    public function __construct()
    {
        $this->enginModel = new Engin();
    }

    // Liste des engins (disponibles et loués) avec filtres type / parking
    public function index(): void
    {
        $errors   = [];
        $parkings = $this->enginModel->getParkings();

        // Contrôle de saisie des filtres
        $type = lireTexte($_GET, 'type');
        if ($type !== '' && !in_array($type, ['velo', 'trottinette'], true)) {
            $errors['type'] = "Type invalide : choisissez Vélo ou Trottinette.";
            $type = '';
        }

        $parking = lireTexte($_GET, 'parking');
        if ($parking !== '' && !in_array($parking, $parkings, true)) {
            $errors['parking'] = "Parking invalide : choisissez un parking de la liste.";
            $parking = '';
        }

        $engins = $this->enginModel->getListe($type ?: null, $parking ?: null);

        require __DIR__ . '/../views/front/engin/liste.php';
    }
}
