<?php
require_once __DIR__ . '/LocationController.php';

// Tableau de bord : réutilise les requêtes de locations et les règles métiers du contrôleur front
class AdminDashboardController extends LocationController
{
    public function index(): void
    {
        $statsEngins        = $this->statsEngins();
        $statsLocations     = $this->statsLocations();
        $maintenancesEnCours = $this->compterMaintenancesEnCours();   // engins en maintenance avec un motif
        $dernieres          = array_slice($this->listerLocations(), 0, 8);
        $alertesBatterie    = $this->listerAlertesBatterie();   // engins sous le seuil de batterie
        $retards            = $this->listerEnRetard();          // locations qui dépassent la durée maximale

        $batterieMin     = self::BATTERIE_MIN;
        $dureeMaxMinutes = self::DUREE_MAX_MINUTES;
        $pageTitle   = 'Tableau de bord';
        $currentPage = 'dashboard';
        require __DIR__ . '/../../views/mm/back/dashboard/index.php';
    }

    // Alerte admin : engins dont la batterie est sous le seuil (ils sont passés en maintenance)
    private function listerAlertesBatterie(): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM engin e
             WHERE e.niveau_batterie < :seuil
             ORDER BY e.niveau_batterie ASC, e.nom"
        );
        $stmt->execute([':seuil' => self::BATTERIE_MIN]);
        return array_map([Engin::class, 'fromArray'], $stmt->fetchAll());
    }

    private function statsEngins(): array
    {
        $row = $this->db->query(
            "SELECT COUNT(*) AS total,
                    SUM(statut = 'disponible') AS disponibles,
                    SUM(statut = 'loue') AS loues,
                    SUM(statut = 'maintenance') AS maintenance
             FROM engin"
        )->fetch();
        return [
            'total'       => (int) ($row['total'] ?? 0),
            'disponibles' => (int) ($row['disponibles'] ?? 0),
            'loues'       => (int) ($row['loues'] ?? 0),
            'maintenance' => (int) ($row['maintenance'] ?? 0),
        ];
    }

    // Maintenances en cours : engins en maintenance pour lesquels un motif a été saisi
    private function compterMaintenancesEnCours(): int
    {
        return (int) $this->db->query(
            "SELECT COUNT(*) FROM engin WHERE statut = 'maintenance' AND motif_maintenance IS NOT NULL"
        )->fetchColumn();
    }
}
