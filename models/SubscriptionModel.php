<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class SubscriptionModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    public function getFormules(bool $activeOnly = false): array
    {
        $sql = 'SELECT * FROM formules' . ($activeOnly ? " WHERE statut = 'active'" : '') . ' ORDER BY duree, id';
        return $this->db->query($sql)->fetchAll();
    }

    public function getFormule(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM formules WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function getUserSubscriptions(int $userId): array
    {
        $this->expireElapsedSubscriptions();
        $stmt = $this->db->prepare(
            'SELECT a.*, f.nom AS formule_nom, f.description AS formule_description,
                    p.methode_paiement, p.statut AS paiement_statut, p.reference_transaction
             FROM abonnements a JOIN formules f ON f.id = a.formule_id
             LEFT JOIN paiements p ON p.abonnement_id = a.id
             WHERE a.user_id = :uid ORDER BY a.created_at DESC, p.id DESC'
        );
        $stmt->execute(['uid' => $userId]);
        return $stmt->fetchAll();
    }

    public function getAllSubscriptions(): array
    {
        $this->expireElapsedSubscriptions();
        return $this->db->query(
            'SELECT a.*, f.nom AS formule_nom, u.username, u.email,
                    p.id AS paiement_id, p.methode_paiement, p.montant, p.reference_transaction,
                    p.justificatif, p.statut AS paiement_statut, p.created_at AS paiement_created_at
             FROM abonnements a JOIN formules f ON f.id = a.formule_id
             JOIN users u ON u.id = a.user_id
             LEFT JOIN paiements p ON p.abonnement_id = a.id
             ORDER BY a.created_at DESC, p.id DESC'
        )->fetchAll();
    }

    public function getSubscription(int $id): ?array
    {
        $this->expireElapsedSubscriptions();
        $stmt = $this->db->prepare(
            'SELECT a.*, f.nom AS formule_nom, f.description AS formule_description, f.duree,
                    u.username, u.email, p.id AS paiement_id, p.methode_paiement, p.montant,
                    p.reference_transaction, p.justificatif, p.statut AS paiement_statut, p.created_at AS paiement_created_at
             FROM abonnements a JOIN formules f ON f.id = a.formule_id
             JOIN users u ON u.id = a.user_id
             LEFT JOIN paiements p ON p.abonnement_id = a.id
             WHERE a.id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    private function expireElapsedSubscriptions(): void
    {
        $this->db->exec("UPDATE abonnements SET statut='expire' WHERE statut='actif' AND date_fin < CURDATE()");
    }

    public function saveFormule(?int $id, array $data): void
    {
        if ($id === null) {
            $stmt = $this->db->prepare('INSERT INTO formules (nom, description, prix, duree, statut) VALUES (:n,:d,:p,:du,:s)');
        } else {
            $stmt = $this->db->prepare('UPDATE formules SET nom=:n, description=:d, prix=:p, duree=:du, statut=:s WHERE id=:id');
        }
        $params = ['n' => $data['nom'], 'd' => $data['description'], 'p' => $data['prix'], 'du' => $data['duree'], 's' => $data['statut']];
        if ($id !== null) $params['id'] = $id;
        $stmt->execute($params);
    }

    public function deleteFormule(int $id): bool
    {
        $check = $this->db->prepare('SELECT 1 FROM abonnements WHERE formule_id=:id LIMIT 1');
        $check->execute(['id' => $id]);
        if ($check->fetchColumn()) return false;
        $stmt = $this->db->prepare('DELETE FROM formules WHERE id=:id');
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0;
    }

    public function subscribe(int $userId, array $formule, string $method, ?string $reference, ?string $proof, bool $cardPaid): int
    {
        $this->db->beginTransaction();
        try {
            $this->expireElapsedSubscriptions();
            // Serialize requests for one member to prevent rapid duplicate submissions.
            $lock = $this->db->prepare('SELECT id FROM users WHERE id=:id FOR UPDATE');
            $lock->execute(['id' => $userId]);
            $existing = $this->db->prepare("SELECT a.id FROM abonnements a LEFT JOIN paiements p ON p.abonnement_id=a.id WHERE a.user_id=:uid AND (a.statut='actif' OR p.statut='en_attente') LIMIT 1");
            $existing->execute(['uid' => $userId]);
            if ($existing->fetchColumn()) throw new DomainException('Vous avez déjà un abonnement actif ou un paiement en attente.');

            $status = $cardPaid ? 'paye' : 'en_attente';
            $insert = $this->db->prepare('INSERT INTO abonnements (user_id, formule_id, prix, statut) VALUES (:uid,:fid,:prix,:statut)');
            $insert->execute(['uid' => $userId, 'fid' => $formule['id'], 'prix' => $formule['prix'], 'statut' => $cardPaid ? 'actif' : 'en_attente']);
            $id = (int) $this->db->lastInsertId();
            if ($cardPaid) $this->setDates($id, (int) $formule['duree']);

            $payment = $this->db->prepare('INSERT INTO paiements (abonnement_id,methode_paiement,montant,reference_transaction,justificatif,statut) VALUES (:aid,:m,:montant,:ref,:proof,:s)');
            $payment->execute(['aid' => $id, 'm' => $method, 'montant' => $formule['prix'], 'ref' => $reference, 'proof' => $proof, 's' => $status]);
            $this->db->commit();
            return $id;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function decidePayment(int $subscriptionId, string $decision): void
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT a.statut, a.formule_id, p.statut AS paiement_statut FROM abonnements a JOIN paiements p ON p.abonnement_id=a.id WHERE a.id=:id FOR UPDATE');
            $stmt->execute(['id' => $subscriptionId]);
            $row = $stmt->fetch();
            if (!$row || $row['paiement_statut'] !== 'en_attente' || $row['statut'] !== 'en_attente') {
                throw new DomainException('Ce paiement n’est plus en attente.');
            }
            if ($decision === 'paye') {
                $f = $this->db->prepare('SELECT duree FROM formules WHERE id=:id');
                $f->execute(['id' => $row['formule_id']]);
                $duree = (int) $f->fetchColumn();
                $this->db->prepare("UPDATE paiements SET statut='paye' WHERE abonnement_id=:id")->execute(['id' => $subscriptionId]);
                $this->db->prepare("UPDATE abonnements SET statut='actif' WHERE id=:id")->execute(['id' => $subscriptionId]);
                $this->setDates($subscriptionId, $duree);
            } else {
                $this->db->prepare("UPDATE paiements SET statut='refuse' WHERE abonnement_id=:id")->execute(['id' => $subscriptionId]);
                $this->db->prepare("UPDATE abonnements SET statut='refuse' WHERE id=:id")->execute(['id' => $subscriptionId]);
            }
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function cancelSubscription(int $subscriptionId, ?int $ownerId = null): void
    {
        $this->db->beginTransaction();
        try {
            $owner = $this->db->prepare('SELECT user_id FROM abonnements WHERE id=:id');
            $owner->execute(['id' => $subscriptionId]);
            $userId = $owner->fetchColumn();
            if (!$userId || ($ownerId !== null && (int) $userId !== $ownerId)) {
                throw new DomainException('Souscription introuvable.');
            }

            // Use the same user lock as subscribe() so a cancellation and a new purchase cannot race.
            $lockUser = $this->db->prepare('SELECT id FROM users WHERE id=:id FOR UPDATE');
            $lockUser->execute(['id' => (int) $userId]);
            $stmt = $this->db->prepare(
                'SELECT a.statut, p.statut AS paiement_statut
                 FROM abonnements a LEFT JOIN paiements p ON p.abonnement_id=a.id
                 WHERE a.id=:id FOR UPDATE'
            );
            $stmt->execute(['id' => $subscriptionId]);
            $row = $stmt->fetch();
            if (!$row || !in_array($row['statut'], ['actif', 'en_attente'], true)) {
                throw new DomainException('Seuls un abonnement actif ou en attente peuvent être annulés.');
            }

            $this->db->prepare("UPDATE abonnements SET statut='annule' WHERE id=:id")
                ->execute(['id' => $subscriptionId]);
            if ($row['paiement_statut'] === 'en_attente') {
                $this->db->prepare("UPDATE paiements SET statut='annule' WHERE abonnement_id=:id AND statut='en_attente'")
                    ->execute(['id' => $subscriptionId]);
            }
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    private function setDates(int $id, int $duration): void
    {
        $stmt = $this->db->prepare('UPDATE abonnements SET date_debut=CURDATE(), date_fin=DATE_ADD(CURDATE(), INTERVAL :days DAY) WHERE id=:id');
        $stmt->execute(['days' => $duration - 1, 'id' => $id]);
    }
}
