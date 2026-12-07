<?php
/** models/EntretienModel.php - Entité « entretien » (intervention de maintenance) */
class EntretienModel
{
    public const TYPES = [
        'preventif'  => 'Preventive',
        'correctif'  => 'Corrective',
        'nettoyage'  => 'Cleaning',
        'inspection' => 'Inspection',
    ];
    public const STATUTS = [
        'planifie' => 'Planned',
        'en_cours' => 'In progress',
        'termine'  => 'Completed',
        'annule'   => 'Cancelled',
    ];

    private int $id = 0;
    private string $titre = '';
    private string $type = 'preventif';
    private string $zone = '';
    private string $description = '';
    private string $dateEntretien = '';
    private string $technicien = '';
    private float $cout = 0.0;
    private string $statut = 'planifie';
    private string $createdAt = '';
    // Champs calculés par la jointure avec « audit »
    private int $nbAudits = 0;
    private ?float $moyenneNotes = null;

    public function getId(): int { return $this->id; }
    public function getTitre(): string { return $this->titre; }
    public function getType(): string { return $this->type; }
    public function getTypeLabel(): string { return self::TYPES[$this->type] ?? $this->type; }
    public function getZone(): string { return $this->zone; }
    public function getDescription(): string { return $this->description; }
    public function getDateEntretien(): string { return $this->dateEntretien; }
    public function getTechnicien(): string { return $this->technicien; }
    public function getCout(): float { return $this->cout; }
    public function getStatut(): string { return $this->statut; }
    public function getStatutLabel(): string { return self::STATUTS[$this->statut] ?? $this->statut; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getNbAudits(): int { return $this->nbAudits; }
    public function getMoyenneNotes(): ?float { return $this->moyenneNotes; }

    public static function fromArray(array $row): self
    {
        $m = new self();
        $m->id            = (int) ($row['id_entretien'] ?? 0);
        $m->titre         = (string) ($row['titre'] ?? '');
        $m->type          = (string) ($row['type_entretien'] ?? 'preventif');
        $m->zone          = (string) ($row['zone'] ?? '');
        $m->description   = (string) ($row['description'] ?? '');
        $m->dateEntretien = (string) ($row['date_entretien'] ?? '');
        $m->technicien    = (string) ($row['technicien'] ?? '');
        $m->cout          = (float) ($row['cout'] ?? 0);
        $m->statut        = (string) ($row['statut'] ?? 'planifie');
        $m->createdAt     = (string) ($row['created_at'] ?? '');
        $m->nbAudits      = (int) ($row['nb_audits'] ?? 0);
        $m->moyenneNotes  = isset($row['moyenne_notes']) ? (float) $row['moyenne_notes'] : null;
        return $m;
    }
}
