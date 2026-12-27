<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../models/mm/Engin.php';

// Contrôleur de base : connexion PDO + requêtes partagées par plusieurs contrôleurs
// (recherche et verrouillage d'un engin, liste des types, coordonnées d'un parking).
// La logique n'existe qu'une seule fois.
abstract class BaseController
{
    protected PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    // Coordonnées d'un parking, reprises d'un autre engin qui y est garé (null si inconnues)
    protected function coordonneesParking(string $parking, int $exclureId = 0): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT latitude, longitude FROM engin
             WHERE nom_parking = :p AND latitude IS NOT NULL AND longitude IS NOT NULL AND id_engin <> :id
             ORDER BY id_engin LIMIT 1"
        );
        $stmt->execute([':p' => $parking, ':id' => $exclureId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Cherche un engin par identifiant ; null s'il n'existe pas.
     * Avec $verrou = true, la ligne est verrouillée (FOR UPDATE) : à utiliser dans une transaction.
     */
    protected function trouverEngin(int $id, bool $verrou = false): ?Engin
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM engin WHERE id_engin = :id" . ($verrou ? " FOR UPDATE" : "")
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ? Engin::fromArray($row) : null;
    }

    /**
     * Parkings déjà utilisés : nom => [latitude, longitude] (ou null si aucune coordonnée connue).
     * Les coordonnées sont celles de l'engin dont la position est la plus récente dans ce parking.
     * Sert à la carte de choix de position (le parking choisi recentre la carte).
     */
    protected function parkingsConnus(): array
    {
        $rows = $this->db->query(
            "SELECT nom_parking, latitude, longitude FROM engin ORDER BY nom_parking, date_position DESC, id_engin DESC"
        )->fetchAll();
        $parkings = [];
        foreach ($rows as $r) {
            $nom = $r['nom_parking'];
            if (!array_key_exists($nom, $parkings)) {
                $parkings[$nom] = null;
            }
            if ($parkings[$nom] === null && $r['latitude'] !== null && $r['longitude'] !== null) {
                $parkings[$nom] = [(float) $r['latitude'], (float) $r['longitude']];
            }
        }
        // Parkings Parkini sans engin : proposés aussi dans le formulaire
        foreach ($this->db->query("SELECT nom FROM parkings ORDER BY nom")->fetchAll(PDO::FETCH_COLUMN) as $nom) {
            if (!array_key_exists($nom, $parkings)) {
                $parkings[$nom] = null;
            }
        }
        return $parkings;
    }

    // Types d'engins existants (texte libre saisi sur les engins), classés par ordre alphabétique
    protected function listerTypes(): array
    {
        return $this->db->query("SELECT DISTINCT type FROM engin ORDER BY type")
                        ->fetchAll(PDO::FETCH_COLUMN);
    }

    // '' ou null -> null (pas de coordonnée), sinon la valeur telle quelle
    protected function coordonnee($valeur)
    {
        return ($valeur === null || $valeur === '') ? null : $valeur;
    }
}
