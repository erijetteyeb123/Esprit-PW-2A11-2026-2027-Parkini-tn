<?php
declare(strict_types=1);

class FormuleModel
{
    private int $id = 0;
    private string $nom = '';
    private string $description = '';
    private float $prix = 0.0;
    private int $duree = 1;
    private string $statut = 'active';

    public function getId(): int { return $this->id; }
    public function getNom(): string { return $this->nom; }
    public function getDescription(): string { return $this->description; }
    public function getPrix(): float { return $this->prix; }
    public function getDuree(): int { return $this->duree; }
    public function getStatut(): string { return $this->statut; }
    public function setId(int $id): void { $this->id = $id; }
    public function setNom(string $nom): void { $this->nom = $nom; }
    public function setDescription(string $description): void { $this->description = $description; }
    public function setPrix(float $prix): void { $this->prix = $prix; }
    public function setDuree(int $duree): void { $this->duree = $duree; }
    public function setStatut(string $statut): void { $this->statut = $statut; }

    public static function fromArray(array $row): self
    {
        $item = new self();
        $item->setId((int) ($row['id'] ?? 0));
        $item->setNom((string) ($row['nom'] ?? ''));
        $item->setDescription((string) ($row['description'] ?? ''));
        $item->setPrix((float) ($row['prix'] ?? 0));
        $item->setDuree((int) ($row['duree'] ?? 1));
        $item->setStatut((string) ($row['statut'] ?? 'active'));
        return $item;
    }
}
