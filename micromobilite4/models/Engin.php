<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/LocationEngin.php';

class Engin
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Engins disponibles ou loués (hors maintenance).
     * Pour un engin loué, "locataire" contient le nom du client de la location en cours.
     */
    public function getListe(?string $type = null, ?string $parking = null): array
    {
        $sql = "SELECT e.*, l.nom_client AS locataire
                FROM engin e
                LEFT JOIN location_engin l
                       ON l.id_engin = e.id_engin AND l.statut = 'en_cours'
                WHERE e.statut IN ('disponible', 'loue')";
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
        return $stmt->fetchAll();
    }

    public function getById(int $id)
    {
        $stmt = $this->db->prepare("SELECT * FROM engin WHERE id_engin = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    public function getParkings(): array
    {
        return $this->db->query("SELECT DISTINCT nom_parking FROM engin ORDER BY nom_parking")
                        ->fetchAll(PDO::FETCH_COLUMN);
    }

    /* ------------------------- Back office ------------------------- */

    /**
     * Tous les engins (tous statuts) avec filtres facultatifs.
     * "locataire" = client de la location en cours pour un engin loué.
     */
    public function getTous(?string $type = null, ?string $statut = null, ?string $recherche = null): array
    {
        $sql = "SELECT e.*, l.nom_client AS locataire
                FROM engin e
                LEFT JOIN location_engin l
                       ON l.id_engin = e.id_engin AND l.statut = 'en_cours'
                WHERE 1 = 1";
        $params = [];
        if ($type) {
            $sql .= " AND e.type = :type";
            $params[':type'] = $type;
        }
        if ($statut) {
            $sql .= " AND e.statut = :statut";
            $params[':statut'] = $statut;
        }
        if ($recherche) {
            $sql .= " AND (e.nom LIKE :q1 OR e.nom_parking LIKE :q2)";
            $like = '%' . addcslashes($recherche, '%_\\') . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
        }
        $sql .= " ORDER BY e.id_engin DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function create(array $d): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO engin (type, nom, nom_parking, niveau_batterie, tarif_minute, statut)
             VALUES (:type, :nom, :parking, :batterie, :tarif, :statut)"
        );
        $stmt->execute([
            ':type'     => $d['type'],
            ':nom'      => $d['nom'],
            ':parking'  => $d['nom_parking'],
            ':batterie' => (int) $d['niveau_batterie'],
            ':tarif'    => $d['tarif_minute'],
            ':statut'   => $d['statut'] ?? 'disponible',
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $sql = "UPDATE engin
                SET type = :type, nom = :nom, nom_parking = :parking,
                    niveau_batterie = :batterie, tarif_minute = :tarif";
        $params = [
            ':type'     => $d['type'],
            ':nom'      => $d['nom'],
            ':parking'  => $d['nom_parking'],
            ':batterie' => (int) $d['niveau_batterie'],
            ':tarif'    => $d['tarif_minute'],
            ':id'       => $id,
        ];
        // Le statut n'est modifié que s'il est fourni (un engin loué garde son statut)
        if (!empty($d['statut'])) {
            $sql .= ", statut = :statut";
            $params[':statut'] = $d['statut'];
        }
        $sql .= " WHERE id_engin = :id";
        $this->db->prepare($sql)->execute($params);
    }

    public function delete(int $id): void
    {
        $this->db->prepare("DELETE FROM engin WHERE id_engin = :id")->execute([':id' => $id]);
    }

    public function aDesLocations(int $id): bool
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM location_engin WHERE id_engin = :id");
        $stmt->execute([':id' => $id]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Alerte admin : engins dont la batterie est sous le seuil (ils sont passés en maintenance).
     */
    public function getAlertesBatterie(): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM engin WHERE niveau_batterie < :seuil ORDER BY niveau_batterie ASC, nom"
        );
        $stmt->execute([':seuil' => LocationEngin::BATTERIE_MIN]);
        return $stmt->fetchAll();
    }

    public function getStats(): array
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
}
