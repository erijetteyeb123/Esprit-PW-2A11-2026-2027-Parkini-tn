<?php
/**
 * controllers/EntretienController.php
 * CRUD des entretiens (backoffice, admin) + consultation (frontoffice, utilisateur connecté).
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/EntretienModel.php';
require_once __DIR__ . '/../models/AuditModel.php';
require_once __DIR__ . '/UserController.php';

class EntretienController
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    // ---------- CSRF (même jeton de session que les autres contrôleurs) ----------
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
    private const SELECT_JOIN =
        'SELECT e.*, COUNT(a.id_audit) AS nb_audits, ROUND(AVG(a.note), 1) AS moyenne_notes
           FROM entretien e LEFT JOIN audit a ON a.id_entretien = e.id_entretien';

    /** @return EntretienModel[] */
    public function getAll(string $q = '', string $statut = ''): array
    {
        $sql = self::SELECT_JOIN . ' WHERE 1=1';
        $params = [];
        if ($q !== '') {
            $sql .= ' AND (e.titre LIKE :q OR e.zone LIKE :q OR e.technicien LIKE :q)';
            $params['q'] = '%' . $q . '%';
        }
        if (isset(EntretienModel::STATUTS[$statut])) {
            $sql .= ' AND e.statut = :statut';
            $params['statut'] = $statut;
        }
        $sql .= ' GROUP BY e.id_entretien ORDER BY e.date_entretien DESC, e.id_entretien DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return array_map(fn(array $r) => EntretienModel::fromArray($r), $stmt->fetchAll());
    }

    public function findById(int $id): ?EntretienModel
    {
        $stmt = $this->db->prepare(self::SELECT_JOIN . ' WHERE e.id_entretien = :id GROUP BY e.id_entretien LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? EntretienModel::fromArray($row) : null;
    }

    /** @return AuditModel[] audits d'un entretien */
    public function getAudits(int $idEntretien): array
    {
        $stmt = $this->db->prepare(
            'SELECT a.*, e.titre AS entretien_titre, e.zone AS entretien_zone, e.date_entretien AS entretien_date
               FROM audit a JOIN entretien e ON e.id_entretien = a.id_entretien
              WHERE a.id_entretien = :id ORDER BY a.date_audit DESC, a.id_audit DESC'
        );
        $stmt->execute(['id' => $idEntretien]);
        return array_map(fn(array $r) => AuditModel::fromArray($r), $stmt->fetchAll());
    }

    /** Liste id => « titre (zone) » pour les <select>. */
    public function getChoices(): array
    {
        $rows = $this->db->query('SELECT id_entretien, titre, zone, date_entretien FROM entretien ORDER BY date_entretien DESC, id_entretien DESC')->fetchAll();
        $out = [];
        foreach ($rows as $r) {
            $out[(int) $r['id_entretien']] = '#' . $r['id_entretien'] . ' - ' . $r['titre'] . ' (' . $r['zone'] . ', ' . $r['date_entretien'] . ')';
        }
        return $out;
    }

    public function countAll(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM entretien')->fetchColumn();
    }

    // ---------- Validation ----------
    /** @return array<string,string> */
    private function validate(array $post): array
    {
        $errors = [];
        $titre = trim($post['titre'] ?? '');
        $zone  = trim($post['zone'] ?? '');
        $tech  = trim($post['technicien'] ?? '');
        $desc  = trim($post['description'] ?? '');
        $date  = trim($post['date_entretien'] ?? '');
        $cout  = trim(str_replace(',', '.', (string) ($post['cout'] ?? '')));

        if ($titre === '') {
            $errors['titre'] = 'Title is required.';
        } elseif (mb_strlen($titre) < 3 || mb_strlen($titre) > 120) {
            $errors['titre'] = 'Title must be 3 to 120 characters.';
        }
        if (!isset(EntretienModel::TYPES[$post['type_entretien'] ?? ''])) {
            $errors['type_entretien'] = 'Invalid type.';
        }
        if ($zone === '') {
            $errors['zone'] = 'Zone is required.';
        } elseif (mb_strlen($zone) > 100) {
            $errors['zone'] = 'Zone must be at most 100 characters.';
        }
        if (mb_strlen($desc) > 1000) {
            $errors['description'] = 'Description must be at most 1000 characters.';
        }
        $d = DateTime::createFromFormat('Y-m-d', $date);
        if ($date === '') {
            $errors['date_entretien'] = 'Date is required.';
        } elseif (!$d || $d->format('Y-m-d') !== $date) {
            $errors['date_entretien'] = 'Invalid date.';
        }
        if ($tech === '') {
            $errors['technicien'] = 'Technician is required.';
        } elseif (!preg_match('/^[\p{L}\p{M}\' .\-]{2,100}$/u', $tech)) {
            $errors['technicien'] = 'Technician name must be 2 to 100 letters.';
        }
        if ($cout === '') {
            $errors['cout'] = 'Cost is required (0 if free).';
        } elseif (!is_numeric($cout) || (float) $cout < 0 || (float) $cout > 99999999.99) {
            $errors['cout'] = 'Cost must be a positive number.';
        }
        if (!isset(EntretienModel::STATUTS[$post['statut'] ?? ''])) {
            $errors['statut'] = 'Invalid status.';
        }
        return $errors;
    }

    private function params(array $post): array
    {
        return [
            'titre'          => trim($post['titre']),
            'type_entretien' => $post['type_entretien'],
            'zone'           => trim($post['zone']),
            'description'    => trim($post['description'] ?? '') === '' ? null : trim($post['description']),
            'date_entretien' => trim($post['date_entretien']),
            'technicien'     => trim($post['technicien']),
            'cout'           => number_format((float) str_replace(',', '.', (string) $post['cout']), 2, '.', ''),
            'statut'         => $post['statut'],
        ];
    }

    // ---------- Ajout ----------
    public function create(array $post): array
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['general' => 'Invalid security token. Please try again.'];
        }
        $errors = $this->validate($post);
        if ($errors) {
            return $errors;
        }
        $stmt = $this->db->prepare(
            'INSERT INTO entretien (titre, type_entretien, zone, description, date_entretien, technicien, cout, statut)
             VALUES (:titre, :type_entretien, :zone, :description, :date_entretien, :technicien, :cout, :statut)'
        );
        return $stmt->execute($this->params($post)) ? [] : ['general' => 'An error occurred while creating the maintenance.'];
    }

    // ---------- Modification ----------
    public function update(int $id, array $post): array
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['general' => 'Invalid security token. Please try again.'];
        }
        if (!$this->findById($id)) {
            return ['general' => 'Maintenance not found.'];
        }
        $errors = $this->validate($post);
        if ($errors) {
            return $errors;
        }
        $stmt = $this->db->prepare(
            'UPDATE entretien SET titre = :titre, type_entretien = :type_entretien, zone = :zone, description = :description,
                    date_entretien = :date_entretien, technicien = :technicien, cout = :cout, statut = :statut
              WHERE id_entretien = :id'
        );
        $ok = $stmt->execute($this->params($post) + ['id' => $id]);
        return $ok ? [] : ['general' => 'An error occurred while updating the maintenance.'];
    }

    // ---------- Suppression (les audits liés sont supprimés en cascade) ----------
    public function delete(int $id, array $post): array
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['Invalid security token. Please try again.'];
        }
        if (!$this->findById($id)) {
            return ['Maintenance not found.'];
        }
        $stmt = $this->db->prepare('DELETE FROM entretien WHERE id_entretien = :id');
        return $stmt->execute(['id' => $id]) ? [] : ['An error occurred while deleting the maintenance.'];
    }
}
