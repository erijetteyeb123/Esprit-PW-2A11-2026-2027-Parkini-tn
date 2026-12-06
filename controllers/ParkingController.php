<?php
/**
 * controllers/ParkingController.php
 * Module 3 - CRUD Parking (backoffice) + consultation (frontoffice).
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/ParkingModel.php';
require_once __DIR__ . '/UserController.php'; // flash() / pullFlash()

class ParkingController
{
    public const STATUTS = ['ouvert', 'ferme', 'complet'];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    // ================= CSRF =================
    public function getCsrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    private function verifyCsrfToken(?string $token): bool
    {
        return $token && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }

    // ================= CONSULTATION =================
    /** @return ParkingModel[] */
    public function getAll(): array
    {
        $rows = $this->db->query('SELECT * FROM parkings ORDER BY id_parking ASC')->fetchAll();
        return self::onlyOfficial(array_map(fn(array $r) => ParkingModel::fromArray($r), $rows));
    }

    /** Noms officiels des seuls parkings proposés (clé du plan => nom). Les autres lignes de MySQL restent en base
     *  (réservations existantes conservées) mais ne sont plus affichées dans les listes. */
    private const OFFICIAL = ['tunis' => 'Parking Tunis', 'ben_arous' => 'Parking Ben Arous', 'ariana' => 'Parking Ariana'];

    /** Ne garde que Parking Tunis, Parking Ben Arous, Parking Ariana (sans doublon : le nom exact est préféré, sinon le plus ancien).
     *  @param ParkingModel[] $list  @return ParkingModel[] dans l'ordre de la liste d'origine */
    private static function onlyOfficial(array $list): array
    {
        $norm = fn(string $n) => strtolower(trim(preg_replace('/\s+/', ' ', $n)));
        $best = [];
        foreach ($list as $p) { /** @var ParkingModel $p */
            $key = $p->getPlanKey();
            if ($key === null || !isset(self::OFFICIAL[$key])) {
                continue;
            }
            $exact = $norm($p->getNom()) === $norm(self::OFFICIAL[$key]);
            if (!isset($best[$key]) || ($exact && !$best[$key][1])) {
                $best[$key] = [$p, $exact];
            }
        }
        $keep = array_map(fn($b) => $b[0]->getId(), $best);
        return array_values(array_filter($list, fn(ParkingModel $p) => in_array($p->getId(), $keep, true)));
    }

    /** Parkings visibles côté client : tous sauf fermés (avec recherche + filtre). @return ParkingModel[] */
    public function search(string $q = '', bool $onlyAvailable = false): array
    {
        $sql = "SELECT * FROM parkings WHERE statut <> 'ferme'";
        $params = [];
        if ($q !== '') {
            $sql .= ' AND (nom LIKE :q1 OR adresse LIKE :q2)';
            $params['q1'] = '%' . $q . '%';
            $params['q2'] = '%' . $q . '%';
        }
        if ($onlyAvailable) {
            $sql .= ' AND places_disponibles > 0';
        }
        $sql .= ' ORDER BY tarif_horaire ASC, nom ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return self::onlyOfficial(array_map(fn(array $r) => ParkingModel::fromArray($r), $stmt->fetchAll()));
    }

    public function findById(int $id): ?ParkingModel
    {
        $stmt = $this->db->prepare('SELECT * FROM parkings WHERE id_parking = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? ParkingModel::fromArray($row) : null;
    }

    /** Note moyenne + nombre d'avis par parking (jointure parkings -> reservations). @return array<int,array{moy:float,nb:int}> */
    public function getRatings(): array
    {
        $rows = $this->db->query(
            'SELECT id_parking, AVG(avis_note) AS moy, COUNT(avis_note) AS nb FROM reservations WHERE avis_note IS NOT NULL GROUP BY id_parking'
        )->fetchAll();
        $out = [];
        foreach ($rows as $r) {
            $out[(int) $r['id_parking']] = ['moy' => (float) $r['moy'], 'nb' => (int) $r['nb']];
        }
        return $out;
    }

    /** Nombre de parkings par statut (graphique du dashboard). @return array<string,int> */
    public function countByStatut(): array
    {
        $rows = $this->db->query('SELECT statut, COUNT(*) FROM parkings GROUP BY statut')->fetchAll(PDO::FETCH_KEY_PAIR);
        return array_map('intval', $rows);
    }

    public function countAll(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM parkings')->fetchColumn();
    }

    private function countActiveReservations(int $idParking): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM reservations WHERE id_parking = :id AND statut = 'active'");
        $stmt->execute(['id' => $idParking]);
        return (int) $stmt->fetchColumn();
    }

    // ================= VALIDATION (règles métiers simples) =================
    /** @return array<string,string> */
    private function validate(array $post, ?int $excludeId = null): array
    {
        $errors  = [];
        $nom     = trim($post['nom'] ?? '');
        $adresse = trim($post['adresse'] ?? '');
        $places  = trim((string) ($post['nombre_places'] ?? ''));
        $tarif   = str_replace(',', '.', trim((string) ($post['tarif_horaire'] ?? '')));
        $statut  = $post['statut'] ?? '';

        if ($nom === '') {
            $errors['nom'] = 'Le nom est obligatoire.';
        } elseif (mb_strlen($nom) < 3 || mb_strlen($nom) > 100) {
            $errors['nom'] = 'Le nom doit contenir entre 3 et 100 caractères.';
        } else {
            $stmt = $this->db->prepare('SELECT id_parking FROM parkings WHERE nom = :n AND id_parking <> :id LIMIT 1');
            $stmt->execute(['n' => $nom, 'id' => $excludeId ?? 0]);
            if ($stmt->fetch()) {
                $errors['nom'] = 'Un parking avec ce nom existe déjà.';
            }
        }

        if ($adresse === '') {
            $errors['adresse'] = "L'adresse est obligatoire.";
        } elseif (mb_strlen($adresse) < 5 || mb_strlen($adresse) > 255) {
            $errors['adresse'] = "L'adresse doit contenir entre 5 et 255 caractères.";
        }

        if ($places === '' || !ctype_digit($places)) {
            $errors['nombre_places'] = 'Le nombre de places doit être un entier positif.';
        } elseif ((int) $places < 1 || (int) $places > 1000) {
            $errors['nombre_places'] = 'Le nombre de places doit être compris entre 1 et 1000.';
        }

        if ($tarif === '' || !is_numeric($tarif)) {
            $errors['tarif_horaire'] = 'Le tarif horaire doit être un nombre.';
        } elseif ((float) $tarif <= 0 || (float) $tarif > 100) {
            $errors['tarif_horaire'] = 'Le tarif horaire doit être compris entre 0.001 et 100 DT.';
        }

        if (!in_array($statut, self::STATUTS, true)) {
            $errors['statut'] = 'Statut invalide.';
        }
        return $errors;
    }

    // ================= AJOUT =================
    public function create(array $post): array
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['general' => 'Jeton de sécurité invalide. Réessayez.'];
        }
        $errors = $this->validate($post);
        if ($errors) {
            return $errors;
        }
        $places = (int) $post['nombre_places'];
        $stmt = $this->db->prepare(
            'INSERT INTO parkings (nom, adresse, nombre_places, places_disponibles, tarif_horaire, statut)
             VALUES (:nom, :adresse, :np, :pd, :tarif, :statut)'
        );
        $ok = $stmt->execute([
            'nom'     => trim($post['nom']),
            'adresse' => trim($post['adresse']),
            'np'      => $places,
            'pd'      => $post['statut'] === 'complet' ? 0 : $places,
            'tarif'   => (float) str_replace(',', '.', (string) $post['tarif_horaire']),
            'statut'  => $post['statut'],
        ]);
        return $ok ? [] : ['general' => 'Erreur lors de la création du parking.'];
    }

    // ================= MODIFICATION =================
    public function update(int $id, array $post): array
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['general' => 'Jeton de sécurité invalide. Réessayez.'];
        }
        $existing = $this->findById($id);
        if (!$existing) {
            return ['general' => 'Parking introuvable.'];
        }
        $errors = $this->validate($post, $id);
        if ($errors) {
            return $errors;
        }

        $newTotal = (int) $post['nombre_places'];
        $active   = $this->countActiveReservations($id);
        // Règle : on ne peut pas descendre sous le nombre de réservations actives
        if ($newTotal < $active) {
            return ['nombre_places' => "Impossible : $active réservation(s) active(s) sur ce parking."];
        }
        $newAvailable = $newTotal - $active;
        $statut = $post['statut'];
        // Règle : statut synchronisé avec les places (un parking sans place libre est 'complet')
        if ($statut === 'ouvert' && $newAvailable === 0) {
            $statut = 'complet';
        } elseif ($statut === 'complet' && $newAvailable > 0) {
            $statut = 'ouvert';
        }

        $stmt = $this->db->prepare(
            'UPDATE parkings SET nom = :nom, adresse = :adresse, nombre_places = :np,
             places_disponibles = :pd, tarif_horaire = :tarif, statut = :statut WHERE id_parking = :id'
        );
        $ok = $stmt->execute([
            'nom'     => trim($post['nom']),
            'adresse' => trim($post['adresse']),
            'np'      => $newTotal,
            'pd'      => $newAvailable,
            'tarif'   => (float) str_replace(',', '.', (string) $post['tarif_horaire']),
            'statut'  => $statut,
            'id'      => $id,
        ]);
        return $ok ? [] : ['general' => 'Erreur lors de la modification du parking.'];
    }

    // ================= SUPPRESSION =================
    public function delete(int $id, array $post): array
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['Jeton de sécurité invalide. Réessayez.'];
        }
        if (!$this->findById($id)) {
            return ['Parking introuvable.'];
        }
        // Règle : pas de suppression si des réservations sont encore actives
        if ($this->countActiveReservations($id) > 0) {
            return ['Suppression impossible : ce parking a des réservations actives.'];
        }
        $stmt = $this->db->prepare('DELETE FROM parkings WHERE id_parking = :id');
        return $stmt->execute(['id' => $id]) ? [] : ['Erreur lors de la suppression du parking.'];
    }
}
