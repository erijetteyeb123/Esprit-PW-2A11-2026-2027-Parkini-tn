<?php
class BorneModel
{
    private int $id = 0;
    private string $nomParking = '';
    private string $numeroBorne = '';
    private string $typePrise = 'Type 2';
    private float $puissanceKw = 0;
    private float $tarifKwh = 0;
    private string $dateMiseService = '';
    private string $statut = 'disponible';
    private int $sessionEnCours = 0;   // id de la session en cours sur cette borne (0 = aucune)

    public function __construct() {}

    public function getId(): int { return $this->id; }
    public function getNomParking(): string { return $this->nomParking; }
    public function getNumeroBorne(): string { return $this->numeroBorne; }
    public function getTypePrise(): string { return $this->typePrise; }
    public function getPuissanceKw(): float { return $this->puissanceKw; }
    public function getTarifKwh(): float { return $this->tarifKwh; }
    public function getDateMiseService(): string { return $this->dateMiseService; }
    public function getStatut(): string { return $this->statut; }
    public function getSessionEnCours(): int { return $this->sessionEnCours; }

    public function setId(int $id): void { $this->id = $id; }
    public function setNomParking(string $v): void { $this->nomParking = $v; }
    public function setNumeroBorne(string $v): void { $this->numeroBorne = $v; }
    public function setTypePrise(string $v): void { $this->typePrise = $v; }
    public function setPuissanceKw(float $v): void { $this->puissanceKw = $v; }
    public function setTarifKwh(float $v): void { $this->tarifKwh = $v; }
    public function setDateMiseService(string $v): void { $this->dateMiseService = $v; }
    public function setStatut(string $v): void { $this->statut = $v; }
    public function setSessionEnCours(int $v): void { $this->sessionEnCours = $v; }

    public static function fromArray(array $row): self
    {
        $b = new self();
        $b->setId((int) ($row['id_borne'] ?? 0));
        $b->setNomParking((string) ($row['nom_parking'] ?? ''));
        $b->setNumeroBorne((string) ($row['numero_borne'] ?? ''));
        $b->setTypePrise((string) ($row['type_prise'] ?? 'Type 2'));
        $b->setPuissanceKw((float) ($row['puissance_kw'] ?? 0));
        $b->setTarifKwh((float) ($row['tarif_kwh'] ?? 0));
        $b->setDateMiseService((string) ($row['date_mise_service'] ?? ''));
        $b->setStatut((string) ($row['statut'] ?? 'disponible'));
        $b->setSessionEnCours((int) ($row['session_en_cours'] ?? 0));
        return $b;
    }
}
