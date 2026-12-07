<?php
/**
 * controllers/AuditController.php
 * CRUD des audits d'entretien (backoffice, admin) + consultation (frontoffice).
 * Jointure : audit.id_entretien = entretien.id_entretien
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/AuditModel.php';
require_once __DIR__ . '/UserController.php';

class AuditController
{
    private PDO $db;

    private const SELECT_JOIN =
        'SELECT a.*, e.titre AS entretien_titre, e.zone AS entretien_zone, e.date_entretien AS entretien_date
           FROM audit a INNER JOIN entretien e ON e.id_entretien = a.id_entretien';

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    // ---------- CSRF ----------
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

    // ---------- Consultation ----------
    /** @return AuditModel[] */
    public function getAll(string $q = '', string $conformite = ''): array
    {
        $sql = self::SELECT_JOIN . ' WHERE 1=1';
        $params = [];
        if ($q !== '') {
            $sql .= ' AND (e.titre LIKE :q OR e.zone LIKE :q OR a.auditeur LIKE :q)';
            $params['q'] = '%' . $q . '%';
        }
        if (isset(AuditModel::CONFORMITES[$conformite])) {
            $sql .= ' AND a.conformite = :conf';
            $params['conf'] = $conformite;
        }
        $sql .= ' ORDER BY a.date_audit DESC, a.id_audit DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return array_map(fn(array $r) => AuditModel::fromArray($r), $stmt->fetchAll());
    }

    public function findById(int $id): ?AuditModel
    {
        $stmt = $this->db->prepare(self::SELECT_JOIN . ' WHERE a.id_audit = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? AuditModel::fromArray($row) : null;
    }

    /** Statistiques pour les cartes du backoffice. */
    public function getStats(): array
    {
        $row = $this->db->query(
            "SELECT COUNT(*) AS total, ROUND(AVG(note), 1) AS moyenne,
                    SUM(conformite = 'non_conforme') AS non_conformes
               FROM audit"
        )->fetch();
        return [
            'total'         => (int) ($row['total'] ?? 0),
            'moyenne'       => $row['moyenne'] !== null ? (float) $row['moyenne'] : null,
            'non_conformes' => (int) ($row['non_conformes'] ?? 0),
        ];
    }

    private function entretienExists(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM entretien WHERE id_entretien = :id');
        $stmt->execute(['id' => $id]);
        return (bool) $stmt->fetchColumn();
    }

    // ---------- Validation ----------
    /** @return array<string,string> */
    private function validate(array $post): array
    {
        $errors = [];
        $idE   = (int) ($post['id_entretien'] ?? 0);
        $date  = trim($post['date_audit'] ?? '');
        $aud   = trim($post['auditeur'] ?? '');
        $note  = trim((string) ($post['note'] ?? ''));
        $obs   = trim($post['observations'] ?? '');
        $act   = trim($post['actions_correctives'] ?? '');
        $conf  = $post['conformite'] ?? '';

        if ($idE <= 0) {
            $errors['id_entretien'] = 'Please select a maintenance.';
        } elseif (!$this->entretienExists($idE)) {
            $errors['id_entretien'] = 'This maintenance does not exist.';
        }
        $d = DateTime::createFromFormat('Y-m-d', $date);
        if ($date === '') {
            $errors['date_audit'] = 'Audit date is required.';
        } elseif (!$d || $d->format('Y-m-d') !== $date) {
            $errors['date_audit'] = 'Invalid date.';
        }
        if ($aud === '') {
            $errors['auditeur'] = 'Auditor is required.';
        } elseif (!preg_match('/^[\p{L}\p{M}\p{N}_\' .\-]{2,100}$/u', $aud)) {
            $errors['auditeur'] = 'Auditor name must be 2 to 100 characters (letters, digits, space, _ . -).';
        }
        if ($note === '') {
            $errors['note'] = 'Score is required.';
        } elseif (!preg_match('/^\d{1,2}$/', $note) || (int) $note > AuditModel::NOTE_MAX) {
            $errors['note'] = 'Score must be a whole number between 0 and ' . AuditModel::NOTE_MAX . '.';
        }
        if (!isset(AuditModel::CONFORMITES[$conf])) {
            $errors['conformite'] = 'Invalid compliance level.';
        }
        if ($obs === '') {
            $errors['observations'] = 'Observations are required.';
        } elseif (mb_strlen($obs) < 5 || mb_strlen($obs) > 1000) {
            $errors['observations'] = 'Observations must be 5 to 1000 characters.';
        }
        if (mb_strlen($act) > 1000) {
            $errors['actions_correctives'] = 'Corrective actions must be at most 1000 characters.';
        }
        if ($conf === 'non_conforme' && $act === '' && !isset($errors['actions_correctives'])) {
            $errors['actions_correctives'] = 'Corrective actions are required when the result is non-compliant.';
        }
        return $errors;
    }

    private function params(array $post, ?int $idUser = null): array
    {
        $act = trim($post['actions_correctives'] ?? '');
        return [
            'id_entretien'        => (int) $post['id_entretien'],
            'id_user'             => $idUser,
            'date_audit'          => trim($post['date_audit']),
            'auditeur'            => trim($post['auditeur']),
            'note'                => (int) $post['note'],
            'conformite'          => $post['conformite'],
            'observations'        => trim($post['observations']),
            'actions_correctives' => $act === '' ? null : $act,
        ];
    }

    // ---------- Ajout ----------
    public function create(array $post, ?int $idUser = null): array
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['general' => 'Invalid security token. Please try again.'];
        }
        $errors = $this->validate($post);
        if ($errors) {
            return $errors;
        }
        $stmt = $this->db->prepare(
            'INSERT INTO audit (id_entretien, id_user, date_audit, auditeur, note, conformite, observations, actions_correctives)
             VALUES (:id_entretien, :id_user, :date_audit, :auditeur, :note, :conformite, :observations, :actions_correctives)'
        );
        return $stmt->execute($this->params($post, $idUser)) ? [] : ['general' => 'An error occurred while creating the audit.'];
    }

    // ---------- Modification ----------
    public function update(int $id, array $post): array
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['general' => 'Invalid security token. Please try again.'];
        }
        if (!$this->findById($id)) {
            return ['general' => 'Audit not found.'];
        }
        $errors = $this->validate($post);
        if ($errors) {
            return $errors;
        }
        $stmt = $this->db->prepare(
            'UPDATE audit SET id_entretien = :id_entretien, date_audit = :date_audit, auditeur = :auditeur, note = :note,
                    conformite = :conformite, observations = :observations, actions_correctives = :actions_correctives
              WHERE id_audit = :id'
        );
        $p = $this->params($post);
        unset($p['id_user']);
        return $stmt->execute($p + ['id' => $id]) ? [] : ['general' => 'An error occurred while updating the audit.'];
    }

    // ---------- Suppression ----------
    public function delete(int $id, array $post): array
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['Invalid security token. Please try again.'];
        }
        if (!$this->findById($id)) {
            return ['Audit not found.'];
        }
        $stmt = $this->db->prepare('DELETE FROM audit WHERE id_audit = :id');
        return $stmt->execute(['id' => $id]) ? [] : ['An error occurred while deleting the audit.'];
    }

    // ---------- Frontoffice : l'utilisateur gère SES audits ----------
    /** Audit créé par un utilisateur connecté : l'auditeur est son nom d'utilisateur. */
    public function createByUser(int $userId, string $username, array $post): array
    {
        $post['auditeur'] = $username;
        return $this->create($post, $userId);
    }

    /** Retourne l'audit seulement s'il appartient à l'utilisateur. */
    public function findOwned(int $id, int $userId): ?AuditModel
    {
        $a = $this->findById($id);
        return ($a && $a->getIdUser() === $userId) ? $a : null;
    }

    public function updateByUser(int $id, int $userId, string $username, array $post): array
    {
        if (!$this->findOwned($id, $userId)) {
            return ['general' => 'You can only edit your own audits.'];
        }
        $post['auditeur'] = $username;
        return $this->update($id, $post);
    }

    public function deleteByUser(int $id, int $userId, array $post): array
    {
        if (!$this->findOwned($id, $userId)) {
            return ['You can only delete your own audits.'];
        }
        return $this->delete($id, $post);
    }
}
