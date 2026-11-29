<?php
declare(strict_types=1);

class AbonnementModel
{
    private int $id = 0;
    private int $userId = 0;
    private int $formuleId = 0;
    private string $dateDebut = '';
    private string $dateFin = '';
    private string $statut = 'actif';
    private string $createdAt = '';
    private string $username = '';
    private string $formuleNom = '';
    private float $prix = 0.0;

    public function getId(): int { return $this->id; }
    public function getUserId(): int { return $this->userId; }
    public function getFormuleId(): int { return $this->formuleId; }
    public function getDateDebut(): string { return $this->dateDebut; }
    public function getDateFin(): string { return $this->dateFin; }
    public function getStatut(): string { return $this->statut; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getUsername(): string { return $this->username; }
    public function getFormuleNom(): string { return $this->formuleNom; }
    public function getPrix(): float { return $this->prix; }
    public function setId(int $value): void { $this->id = $value; }
    public function setUserId(int $value): void { $this->userId = $value; }
    public function setFormuleId(int $value): void { $this->formuleId = $value; }
    public function setDateDebut(string $value): void { $this->dateDebut = $value; }
    public function setDateFin(string $value): void { $this->dateFin = $value; }
    public function setStatut(string $value): void { $this->statut = $value; }
    public function setCreatedAt(string $value): void { $this->createdAt = $value; }
    public function setUsername(string $value): void { $this->username = $value; }
    public function setFormuleNom(string $value): void { $this->formuleNom = $value; }
    public function setPrix(float $value): void { $this->prix = $value; }

    public static function fromArray(array $row): self
    {
        $item = new self();
        $item->setId((int) ($row['id'] ?? 0));
        $item->setUserId((int) ($row['user_id'] ?? 0));
        $item->setFormuleId((int) ($row['formule_id'] ?? 0));
        $item->setDateDebut((string) ($row['date_debut'] ?? ''));
        $item->setDateFin((string) ($row['date_fin'] ?? ''));
        $item->setStatut((string) ($row['statut'] ?? ''));
        $item->setCreatedAt((string) ($row['created_at'] ?? ''));
        $item->setUsername((string) ($row['username'] ?? ''));
        $item->setFormuleNom((string) ($row['formule_nom'] ?? ''));
        $item->setPrix((float) ($row['prix'] ?? 0));
        return $item;
    }
}
