<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/FormuleModel.php';
require_once __DIR__ . '/../models/AbonnementModel.php';

class AbonnementController
{
    private PDO $db;
    public function __construct() { $this->db = Database::getConnexion(); }

    public function getCsrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        return $_SESSION['csrf_token'];
    }

    private function verifyCsrf(array $data): bool
    {
        return isset($data['csrf_token'], $_SESSION['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], (string) $data['csrf_token']);
    }

    /** @return FormuleModel[] */
    public function getFormules(bool $activeOnly = false): array
    {
        $sql = 'SELECT * FROM formules' . ($activeOnly ? " WHERE statut = 'active'" : '') . ' ORDER BY duree, nom';
        return array_map(fn(array $r) => FormuleModel::fromArray($r), $this->db->query($sql)->fetchAll());
    }

    public function getFormule(int $id): ?FormuleModel
    {
        $stmt = $this->db->prepare('SELECT * FROM formules WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? FormuleModel::fromArray($row) : null;
    }

    private function validateFormule(array $data): array
    {
        $nom = trim((string) ($data['nom'] ?? ''));
        $description = trim((string) ($data['description'] ?? ''));
        $prixRaw = trim((string) ($data['prix'] ?? ''));
        $duree = filter_var($data['duree'] ?? null, FILTER_VALIDATE_INT);
        $statut = (string) ($data['statut'] ?? 'active');
        $errors = [];
        if ($nom === '' || mb_strlen($nom) > 100) $errors[] = 'Le nom est obligatoire (100 caractères maximum).';
        if (mb_strlen($description) > 2000) $errors[] = 'La description ne peut dépasser 2 000 caractères.';
        if (!is_numeric($prixRaw) || (float) $prixRaw < 0 || (float) $prixRaw > 99999999.99 || !preg_match('/^\d{1,8}(\.\d{1,2})?$/', $prixRaw)) $errors[] = 'Le prix doit être un montant positif avec deux décimales maximum.';
        if (!in_array($duree, [1, 30, 365], true)) $errors[] = 'La durée doit être 1, 30 ou 365 jours.';
        if (!in_array($statut, ['active', 'inactive'], true)) $errors[] = 'Statut de formule invalide.';
        return [$errors, ['nom' => $nom, 'description' => $description, 'prix' => (float) $prixRaw, 'duree' => $duree, 'statut' => $statut]];
    }

    public function saveFormule(array $data, ?int $id = null): array
    {
        if (!$this->verifyCsrf($data)) return ['Le jeton de sécurité est invalide.'];
        [$errors, $values] = $this->validateFormule($data);
        if ($errors) return $errors;
        if ($id === null) {
            $stmt = $this->db->prepare('INSERT INTO formules (nom, description, prix, duree, statut) VALUES (:nom, :description, :prix, :duree, :statut)');
        } else {
            if (!$this->getFormule($id)) return ['Formule introuvable.'];
            $stmt = $this->db->prepare('UPDATE formules SET nom=:nom, description=:description, prix=:prix, duree=:duree, statut=:statut WHERE id=:id');
            $values['id'] = $id;
        }
        $stmt->execute($values);
        return [];
    }

    public function deleteFormule(array $data, int $id): array
    {
        if (!$this->verifyCsrf($data)) return ['Le jeton de sécurité est invalide.'];
        try {
            $stmt = $this->db->prepare('DELETE FROM formules WHERE id = :id');
            $stmt->execute(['id' => $id]);
            return $stmt->rowCount() ? [] : ['Formule introuvable.'];
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') return ['Cette formule est déjà liée à un abonnement et ne peut pas être supprimée. Désactivez-la plutôt.'];
            throw $e;
        }
    }

    /** @return AbonnementModel[] */
    public function getAbonnements(?int $userId = null): array
    {
        $sql = 'SELECT a.*, u.username, f.nom AS formule_nom, f.prix FROM abonnements a JOIN users u ON u.id=a.user_id JOIN formules f ON f.id=a.formule_id';
        if ($userId !== null) {
            $stmt = $this->db->prepare($sql . ' WHERE a.user_id=:uid ORDER BY a.created_at DESC');
            $stmt->execute(['uid' => $userId]);
            $rows = $stmt->fetchAll();
        } else $rows = $this->db->query($sql . ' ORDER BY a.created_at DESC')->fetchAll();
        return array_map(fn(array $r) => AbonnementModel::fromArray($r), $rows);
    }

    public function souscrire(array $data, int $userId): array
    {
        if (!$this->verifyCsrf($data)) return ['Le jeton de sécurité est invalide.'];
        $formuleId = filter_var($data['formule_id'] ?? null, FILTER_VALIDATE_INT);
        $formule = $formuleId ? $this->getFormule((int) $formuleId) : null;
        if (!$formule || $formule->getStatut() !== 'active') return ['Cette formule n’est pas disponible.'];
        $this->db->beginTransaction();
        try {
            // Le verrou utilisateur sérialise deux souscriptions simultanées du même compte.
            $lock = $this->db->prepare('SELECT id FROM users WHERE id=:uid FOR UPDATE');
            $lock->execute(['uid' => $userId]);
            $expire = $this->db->prepare("UPDATE abonnements SET statut='expire' WHERE user_id=:uid AND statut='actif' AND date_fin < CURDATE()");
            $expire->execute(['uid' => $userId]);
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM abonnements WHERE user_id=:uid AND statut='actif' AND date_fin >= CURDATE()");
            $stmt->execute(['uid' => $userId]);
            if ((int) $stmt->fetchColumn() > 0) {
                $this->db->rollBack();
                return ['Vous avez déjà un abonnement actif. Il expirera avant toute nouvelle souscription.'];
            }
            $stmt = $this->db->prepare("INSERT INTO abonnements (user_id, formule_id, date_debut, date_fin, statut) VALUES (:uid, :fid, CURDATE(), DATE_ADD(CURDATE(), INTERVAL :days DAY), 'actif')");
            $stmt->execute(['uid' => $userId, 'fid' => $formuleId, 'days' => $formule->getDuree() - 1]);
            $this->db->commit();
            return [];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function updateStatut(array $data, int $id): array
    {
        if (!$this->verifyCsrf($data)) return ['Le jeton de sécurité est invalide.'];
        $statut = (string) ($data['statut'] ?? '');
        if (!in_array($statut, ['actif', 'expire', 'annule'], true)) return ['Statut d’abonnement invalide.'];
        if ($statut === 'actif') {
            $stmt = $this->db->prepare('SELECT user_id, date_fin FROM abonnements WHERE id=:id');
            $stmt->execute(['id' => $id]);
            $current = $stmt->fetch();
            if (!$current) return ['Abonnement introuvable.'];
            if ($current['date_fin'] < date('Y-m-d')) return ['Un abonnement arrivé à échéance ne peut pas être réactivé.'];
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM abonnements WHERE user_id=:uid AND id<>:id AND statut='actif' AND date_fin >= CURDATE()");
            $stmt->execute(['uid' => $current['user_id'], 'id' => $id]);
            if ((int) $stmt->fetchColumn() > 0) return ['Cet utilisateur possède déjà un autre abonnement actif.'];
        }
        $stmt = $this->db->prepare('UPDATE abonnements SET statut=:statut WHERE id=:id');
        $stmt->execute(['statut' => $statut, 'id' => $id]);
        return $stmt->rowCount() || $this->abonnementExists($id) ? [] : ['Abonnement introuvable.'];
    }

    private function abonnementExists(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM abonnements WHERE id=:id'); $stmt->execute(['id' => $id]); return (bool) $stmt->fetchColumn();
    }

    public function expireOldSubscriptions(): void
    {
        $this->db->exec("UPDATE abonnements SET statut='expire' WHERE statut='actif' AND date_fin < CURDATE()");
    }
}
