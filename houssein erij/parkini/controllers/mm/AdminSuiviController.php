<?php
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../../models/mm/LocationEngin.php';

// Suivi et localisation des engins. La position (parking + GPS) est portée par l'engin ;
// l'historique des déplacements vient uniquement des locations (parking de départ -> parking d'arrivée).
class AdminSuiviController extends BaseController
{
    // Vue d'ensemble : position actuelle de tous les engins
    public function index(): void
    {
        $positions = $this->listerPositions();

        $avecCarte   = true;   // carte en direct (Leaflet)
        $pageTitle   = 'Suivi et localisation des engins';
        $currentPage = 'suivi';
        require __DIR__ . '/../../views/mm/back/suivi/liste.php';
    }

    // Fiche d'un engin : position, carte, historique des déplacements, formulaire de position
    public function detail(): void
    {
        $id    = validerId($_GET['id'] ?? null);
        $engin = $id ? $this->trouverEngin($id) : null;
        if (!$engin) {
            setFlash('erreur', "Engin introuvable ou identifiant invalide.");
            redirectAdmin('suivi', 'index');
        }

        $errors  = $_SESSION['suivi_errors'] ?? [];
        $valeurs = $_SESSION['suivi_valeurs'] ?? null;
        unset($_SESSION['suivi_errors'], $_SESSION['suivi_valeurs']);
        if (!is_array($valeurs)) {
            $valeurs = ['nom_parking' => $engin->getNomParking(), 'latitude' => '', 'longitude' => ''];
        }

        $historique     = $this->listerDeplacements($id, 100);
        $parkingsConnus = $this->parkingsConnus();

        $avecCarte   = true;   // carte en direct (Leaflet)
        $pageTitle   = 'Suivi : ' . $engin->getNom();
        $currentPage = 'suivi';
        require __DIR__ . '/../../views/mm/back/suivi/detail.php';
    }

    // Positions en direct (JSON), actualisées régulièrement par assets/js/suivi-direct.js.
    // Sans paramètre : tous les engins ; avec ?id= : un seul engin.
    public function positions(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');

        $id  = isset($_GET['id']) ? validerId($_GET['id']) : null;
        $sql = "SELECT e.id_engin, e.nom, e.type, e.statut, e.nom_parking, e.latitude, e.longitude, e.niveau_batterie,
                       e.date_position, l.nom_client AS locataire,
                       TIMESTAMPDIFF(SECOND, e.date_position, NOW()) AS secondes_position
                FROM engin e
                LEFT JOIN location_engin l ON l.id_engin = e.id_engin AND l.statut = 'en_cours'";
        $params = [];
        if (isset($_GET['id'])) {
            $sql .= " WHERE e.id_engin = :id";
            $params[':id'] = $id ?? 0;
        }
        $sql .= " ORDER BY e.nom";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $engins = [];
        foreach ($stmt->fetchAll() as $r) {
            $age = $r['secondes_position'] !== null ? (int) $r['secondes_position'] : null;
            $engins[] = [
                'id_engin'        => (int) $r['id_engin'],
                'nom'             => $r['nom'],
                'type'            => $r['type'],
                'statut'          => $r['statut'],
                'statut_libelle'  => libelleStatutEngin($r['statut']),
                'nom_parking'     => $r['nom_parking'],
                'latitude'        => $r['latitude'] !== null ? (float) $r['latitude'] : null,
                'longitude'       => $r['longitude'] !== null ? (float) $r['longitude'] : null,
                'niveau_batterie' => (int) $r['niveau_batterie'],
                'locataire'       => $r['locataire'],
                'date_position'   => $r['date_position'],
                'secondes_position' => $age,
                // « En direct » : engin loué dont la position a été reçue il y a moins de 30 secondes
                'en_direct'       => $r['statut'] === 'loue' && $age !== null && $age <= 30,
            ];
        }
        echo json_encode(['engins' => $engins, 'heure' => date('H:i:s')], JSON_UNESCAPED_UNICODE);
    }

    // Mettre à jour la position d'un engin (POST uniquement)
    public function deplacer(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirectAdmin('suivi', 'index');
        }
        $id = validerId($_POST['id'] ?? null);
        if (!csrfValide()) {
            setFlash('erreur', "Session expirée, veuillez réessayer.");
            redirectAdmin('suivi', $id ? 'detail' : 'index', $id ? ['id' => $id] : []);
        }
        $engin = $id ? $this->trouverEngin($id) : null;
        if (!$engin) {
            setFlash('erreur', "Engin introuvable ou identifiant invalide.");
            redirectAdmin('suivi', 'index');
        }
        if ($engin->getStatut() === 'loue') {
            setFlash('erreur', "« " . $engin->getNom() . " » est en cours de location : sa position change à la fin de la location.");
            redirectAdmin('suivi', 'detail', ['id' => $id]);
        }

        $errors  = [];
        $parking = lireTexte($_POST, 'nom_parking');
        $erreurParking = validerNomParking($parking);
        if ($erreurParking !== null) {
            $errors['nom_parking'] = $erreurParking;
        }

        [$errCoord, $lat, $lng] = validerCoordonnees(lireTexte($_POST, 'latitude'), lireTexte($_POST, 'longitude'));
        $errors += $errCoord;

        if (!empty($errors)) {
            $_SESSION['suivi_errors']  = $errors;
            $_SESSION['suivi_valeurs'] = ['nom_parking' => $parking, 'latitude' => $lat, 'longitude' => $lng];
            redirectAdmin('suivi', 'detail', ['id' => $id]);
        }

        try {
            $this->deplacerEngin($id, $parking, $lat === '' ? null : $lat, $lng === '' ? null : $lng);
            setFlash('succes', "Position de « " . $engin->getNom() . " » mise à jour.");
        } catch (Exception $e) {
            setFlash('erreur', $e->getMessage());
        }
        redirectAdmin('suivi', 'detail', ['id' => $id]);
    }

    /* ---------------- Accès aux données (SQL) ---------------- */

    /**
     * Met à jour la position d'un engin (parking + coordonnées GPS) et sa date de position.
     * Sans coordonnées, celles du parking sont reprises si on les connaît.
     */
    private function deplacerEngin(int $id, string $parking, $latitude, $longitude): void
    {
        $lat = $this->coordonnee($latitude);
        $lng = $this->coordonnee($longitude);

        $this->db->beginTransaction();
        try {
            $ancien = $this->trouverEngin($id, true);
            if (!$ancien) {
                throw new Exception("Engin introuvable.");
            }
            if ($ancien->getStatut() === 'loue') {
                throw new Exception("« " . $ancien->getNom() . " » est en cours de location : sa position change à la fin de la location.");
            }

            if ($lat === null && $lng === null) {
                if ($parking === $ancien->getNomParking()) {
                    $lat = $ancien->getLatitude();
                    $lng = $ancien->getLongitude();
                } else {
                    $c   = $this->coordonneesParking($parking, $id);
                    $lat = $c['latitude'] ?? null;
                    $lng = $c['longitude'] ?? null;
                }
            }

            $this->db->prepare(
                "UPDATE engin SET nom_parking = :parking, latitude = :lat, longitude = :lng, date_position = NOW()
                 WHERE id_engin = :id"
            )->execute([':parking' => $parking, ':lat' => $lat, ':lng' => $lng, ':id' => $id]);

            $this->db->commit();
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    // Déplacements d'un engin = ses locations, de la plus récente à la plus ancienne
    private function listerDeplacements(int $idEngin, int $limite = 100): array
    {
        $stmt = $this->db->prepare(
            "SELECT l.*, e.nom AS nom_engin, e.type
             FROM location_engin l
             JOIN engin e ON e.id_engin = l.id_engin
             WHERE l.id_engin = :id
             ORDER BY l.date_debut DESC, l.id_location DESC LIMIT " . (int) $limite
        );
        $stmt->execute([':id' => $idEngin]);
        return array_map([LocationEngin::class, 'fromArray'], $stmt->fetchAll());
    }

    // Position actuelle de tous les engins (+ locataire éventuel de la location en cours)
    private function listerPositions(): array
    {
        $rows = $this->db->query(
            "SELECT e.*, l.nom_client AS locataire, l.date_debut AS loue_depuis
             FROM engin e
             LEFT JOIN location_engin l ON l.id_engin = e.id_engin AND l.statut = 'en_cours'
             ORDER BY e.nom_parking, e.nom"
        )->fetchAll();
        return array_map([Engin::class, 'fromArray'], $rows);
    }
}
