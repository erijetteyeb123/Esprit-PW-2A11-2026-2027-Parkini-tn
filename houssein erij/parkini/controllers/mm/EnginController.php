<?php
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/LocationController.php';   // règles métiers (autonomie, motif de refus)

class EnginController extends BaseController
{
    // Requête commune (front et back office) : engin + locataire de la location en cours
    protected const SELECT_ENGINS =
        "SELECT e.*, l.nom_client AS locataire, l.date_debut AS loue_depuis
         FROM engin e
         LEFT JOIN location_engin l
                ON l.id_engin = e.id_engin AND l.statut = 'en_cours'";

    // Liste des engins (disponibles et loués) avec filtres type / parking
    public function index(): void
    {
        $this->afficherEngins();
    }

    // Affiche la liste ; $modal = formulaire à ouvrir en fenêtre modale par-dessus (voir includes/footer.php)
    public function afficherEngins(?array $modal = null): void
    {
        $errors   = [];
        $parkings = $this->listerParkings();
        $types    = $this->listerTypes();   // types saisis sur les engins

        // Contrôle de saisie des filtres
        $type = lireTexte($_GET, 'type');
        if ($type !== '' && !in_array($type, $types, true)) {
            $errors['type'] = "Type invalide : choisissez un type de la liste.";
            $type = '';
        }

        $parking = lireTexte($_GET, 'parking');
        if ($parking !== '' && !in_array($parking, $parkings, true)) {
            $errors['parking'] = "Parking invalide : choisissez un parking de la liste.";
            $parking = '';
        }

        $engins = $this->listerEnginsPublics($type ?: null, $parking ?: null);

        $pageTitle   = 'Parkini TN - Micro-mobilité';
        $currentPage = 'engin';
        require __DIR__ . '/../../views/mm/front/engin/liste.php';
    }

    /**
     * Engins disponibles ou loués (hors maintenance).
     * Pour un engin loué, "locataire" contient le nom du client de la location en cours.
     */
    protected function listerEnginsPublics(?string $type = null, ?string $parking = null): array
    {
        $sql = self::SELECT_ENGINS . " WHERE e.statut IN ('disponible', 'loue')";
        $params = [];
        if ($type) {
            $sql .= " AND e.type = :type";
            $params[':type'] = $type;
        }
        if ($parking) {
            $sql .= " AND e.nom_parking = :parking";
            $params[':parking'] = $parking;
        }
        $sql .= " ORDER BY e.nom_parking, e.type, e.nom";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $this->hydraterEngins($stmt->fetchAll());
    }

    protected function listerParkings(): array
    {
        return $this->db->query("SELECT DISTINCT nom_parking FROM engin ORDER BY nom_parking")
                        ->fetchAll(PDO::FETCH_COLUMN);
    }

    // Lignes SQL -> entités Engin, avec l'autonomie et le motif de refus calculés par la règle métier
    protected function hydraterEngins(array $rows): array
    {
        return array_map(fn($row) => LocationController::renseignerEngin(Engin::fromArray($row)), $rows);
    }
}
