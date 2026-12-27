<?php
/**
 * controllers/BorneController.php
 * Gestion des bornes de recharge (CRUD) - réservé à l'administrateur.
 */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../models/rc/BorneModel.php';
require_once __DIR__ . '/../../includes/rc/helpers.php';

class BorneController
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    // ================= CSRF (même jeton de session que AuthController) =================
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
    /** @return BorneModel[] (avec l'id de la session en cours s'il y en a une) */
    public function getAll(): array
    {
        $rows = $this->db->query(
            "SELECT b.*, s.id_session AS session_en_cours
             FROM borne_recharge b
             LEFT JOIN session_recharge s ON s.id_borne = b.id_borne AND s.statut = 'en_cours'
             ORDER BY b.nom_parking, b.numero_borne"
        )->fetchAll();
        return array_map(fn(array $r) => BorneModel::fromArray($r), $rows);
    }

    public function findById(int $id): ?BorneModel
    {
        $stmt = $this->db->prepare('SELECT * FROM borne_recharge WHERE id_borne = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? BorneModel::fromArray($row) : null;
    }

    /** Une borne est identifiée par (parking + numéro) : pas de doublon. */
    private function isTaken(string $parking, string $numero, int $excludeId = 0): bool
    {
        $stmt = $this->db->prepare(
            'SELECT id_borne FROM borne_recharge WHERE nom_parking = :p AND numero_borne = :n AND id_borne <> :id LIMIT 1'
        );
        $stmt->execute(['p' => $parking, 'n' => $numero, 'id' => $excludeId]);
        return (bool) $stmt->fetch();
    }

    // ================= VALIDATION =================
    /** @return array<string,string> erreurs indexées par champ */
    private function validate(array $post, int $excludeId = 0): array
    {
        $errors   = [];
        $parking  = trim($post['nom_parking'] ?? '');
        $numero   = trim($post['numero_borne'] ?? '');
        $puissance = str_replace(',', '.', trim($post['puissance_kw'] ?? ''));
        $tarif     = str_replace(',', '.', trim($post['tarif_kwh'] ?? ''));
        $date      = $post['date_mise_service'] ?? '';

        if ($parking === '') {
            $errors['nom_parking'] = "Le nom du parking est obligatoire.";
        } elseif (mb_strlen($parking) > 100) {
            $errors['nom_parking'] = "Le nom du parking ne doit pas dépasser 100 caractères.";
        }

        if ($numero === '') {
            $errors['numero_borne'] = "Le numéro de borne est obligatoire.";
        } elseif (mb_strlen($numero) > 20) {
            $errors['numero_borne'] = "Le numéro de borne ne doit pas dépasser 20 caractères.";
        }

        if (!in_array($post['type_prise'] ?? '', TYPES_PRISE, true)) {
            $errors['type_prise'] = "Type de prise invalide.";
        }
        if (!is_numeric($puissance) || (float) $puissance <= 0) {
            $errors['puissance_kw'] = "La puissance doit être un nombre supérieur à 0.";
        }
        if (!is_numeric($tarif) || (float) $tarif < 0) {
            $errors['tarif_kwh'] = "Le tarif doit être un nombre positif.";
        }
        if (!DateTime::createFromFormat('Y-m-d', $date)) {
            $errors['date_mise_service'] = "Date de mise en service invalide.";
        }
        if (!isset(STATUTS_BORNE[$post['statut'] ?? ''])) {
            $errors['statut'] = "Statut invalide.";
        }

        if (!isset($errors['nom_parking']) && !isset($errors['numero_borne']) && $this->isTaken($parking, $numero, $excludeId)) {
            $errors['numero_borne'] = "Ce numéro de borne existe déjà dans ce parking.";
        }
        return $errors;
    }

    private function params(array $post): array
    {
        return [
            'nom_parking'       => trim($post['nom_parking']),
            'numero_borne'      => trim($post['numero_borne']),
            'type_prise'        => $post['type_prise'],
            'puissance_kw'      => (float) str_replace(',', '.', $post['puissance_kw']),
            'tarif_kwh'         => (float) str_replace(',', '.', $post['tarif_kwh']),
            'date_mise_service' => $post['date_mise_service'],
            'statut'            => $post['statut'],
        ];
    }

    // ================= AJOUT =================
    public function create(array $post): array
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['general' => "Jeton de sécurité invalide. Réessayez."];
        }
        $errors = $this->validate($post);
        if ($errors) {
            return $errors;
        }
        $stmt = $this->db->prepare(
            'INSERT INTO borne_recharge (nom_parking, numero_borne, type_prise, puissance_kw, tarif_kwh, date_mise_service, statut)
             VALUES (:nom_parking, :numero_borne, :type_prise, :puissance_kw, :tarif_kwh, :date_mise_service, :statut)'
        );
        return $stmt->execute($this->params($post)) ? [] : ['general' => "Erreur lors de l'ajout de la borne."];
    }

    // ================= MODIFICATION =================
    public function update(int $id, array $post): array
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['general' => "Jeton de sécurité invalide. Réessayez."];
        }
        $errors = $this->validate($post, $id);
        if ($errors) {
            return $errors;
        }
        $params = $this->params($post) + ['id' => $id];
        $stmt = $this->db->prepare(
            'UPDATE borne_recharge SET nom_parking = :nom_parking, numero_borne = :numero_borne, type_prise = :type_prise,
             puissance_kw = :puissance_kw, tarif_kwh = :tarif_kwh, date_mise_service = :date_mise_service, statut = :statut
             WHERE id_borne = :id'
        );
        return $stmt->execute($params) ? [] : ['general' => "Erreur lors de la modification de la borne."];
    }

    // ================= SUPPRESSION =================
    public function delete(int $id, array $post): array
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Jeton de sécurité invalide. Réessayez."];
        }
        if (!$this->findById($id)) {
            return ["Borne introuvable."];
        }
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM session_recharge WHERE id_borne = :id');
        $stmt->execute(['id' => $id]);
        if ((int) $stmt->fetchColumn() > 0) {
            return ["Suppression impossible : cette borne a des sessions. Passez-la plutôt en « Hors service »."];
        }
        $stmt = $this->db->prepare('DELETE FROM borne_recharge WHERE id_borne = :id');
        return $stmt->execute(['id' => $id]) ? [] : ["Erreur lors de la suppression."];
    }
}
