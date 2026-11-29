<?php
require_once __DIR__ . '/../models/Engin.php';
require_once __DIR__ . '/../models/LocationEngin.php';

class AdminDashboardController
{
    public function index(): void
    {
        $enginModel    = new Engin();
        $locationModel = new LocationEngin();

        $statsEngins    = $enginModel->getStats();
        $statsLocations = $locationModel->getStats();
        $dernieres      = array_slice($locationModel->getLocations(), 0, 8);
        $alertesBatterie = $enginModel->getAlertesBatterie();   // engins sous le seuil de batterie
        $retards         = $locationModel->getEnRetard();       // locations qui dépassent la durée maximale

        $pageTitle = 'Tableau de bord';
        $active    = 'dashboard';
        require __DIR__ . '/../views/back/dashboard/index.php';
    }
}
