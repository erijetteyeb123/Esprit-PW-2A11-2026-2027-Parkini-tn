<?php
/** models/AuditModel.php - Entité « audit » (contrôle qualité d'un entretien) */
class AuditModel
{
    public const NOTE_MAX = 20;
    public const CONFORMITES = [
        'conforme'     => 'Compliant',
        'a_ameliorer'  => 'To improve',
        'non_conforme' => 'Non-compliant',
    ];

    private int $id = 0;
    private int $idEntretien = 0;
    private ?int $idUser = null;
    private string $dateAudit = '';
    private string $auditeur = '';
    private int $note = 0;
    private string $conformite = 'conforme';
    private string $observations = '';
    private string $actionsCorrectives = '';
    private string $createdAt = '';
    // Champs issus de la jointure avec « entretien »
    private string $entretienTitre = '';
    private string $entretienZone = '';
    private string $entretienDate = '';

    public function getId(): int { return $this->id; }
    public function getIdEntretien(): int { return $this->idEntretien; }
    public function getIdUser(): ?int { return $this->idUser; }
    public function getDateAudit(): string { return $this->dateAudit; }
    public function getAuditeur(): string { return $this->auditeur; }
    public function getNote(): int { return $this->note; }
    public function getConformite(): string { return $this->conformite; }
    public function getConformiteLabel(): string { return self::CONFORMITES[$this->conformite] ?? $this->conformite; }
    public function getObservations(): string { return $this->observations; }
    public function getActionsCorrectives(): string { return $this->actionsCorrectives; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getEntretienTitre(): string { return $this->entretienTitre; }
    public function getEntretienZone(): string { return $this->entretienZone; }
    public function getEntretienDate(): string { return $this->entretienDate; }

    public static function fromArray(array $row): self
    {
        $m = new self();
        $m->id                 = (int) ($row['id_audit'] ?? 0);
        $m->idEntretien        = (int) ($row['id_entretien'] ?? 0);
        $m->idUser             = isset($row['id_user']) ? (int) $row['id_user'] : null;
        $m->dateAudit          = (string) ($row['date_audit'] ?? '');
        $m->auditeur           = (string) ($row['auditeur'] ?? '');
        $m->note               = (int) ($row['note'] ?? 0);
        $m->conformite         = (string) ($row['conformite'] ?? 'conforme');
        $m->observations       = (string) ($row['observations'] ?? '');
        $m->actionsCorrectives = (string) ($row['actions_correctives'] ?? '');
        $m->createdAt          = (string) ($row['created_at'] ?? '');
        $m->entretienTitre     = (string) ($row['entretien_titre'] ?? '');
        $m->entretienZone      = (string) ($row['entretien_zone'] ?? '');
        $m->entretienDate      = (string) ($row['entretien_date'] ?? '');
        return $m;
    }
}
