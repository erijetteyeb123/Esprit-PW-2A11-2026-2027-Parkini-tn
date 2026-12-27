<?php
require_once __DIR__ . '/../../includes/rc/config.php';

class SessionModel
{
    private int $id = 0;
    private int $idBorne = 0;
    private string $nomClient = '';
    private string $immatriculation = '';
    private string $dateDebut = '';
    private ?string $dateFin = null;
    private ?float $energieKwh = null;
    private ?float $montantTotal = null;
    private string $statut = 'en_cours';
    // Infos de la borne (jointure Session_recharge.id_borne = Borne_recharge.id_borne)
    private string $nomParking = '';
    private string $numeroBorne = '';
    private string $typePrise = '';
    private float $tarifKwh = 0;
    private float $puissanceKw = 0;
    // Règles avancées
    private ?float $montantBrut = null;   // avant remise fidélité
    private float $remisePct = 0;
    private int $minutesEcoulees = 0;     // depuis le début de la session (calculé par MySQL)

    public function __construct() {}

    public function getId(): int { return $this->id; }
    public function getIdBorne(): int { return $this->idBorne; }
    public function getNomClient(): string { return $this->nomClient; }
    public function getImmatriculation(): string { return $this->immatriculation; }
    public function getDateDebut(): string { return $this->dateDebut; }
    public function getDateFin(): ?string { return $this->dateFin; }
    public function getEnergieKwh(): ?float { return $this->energieKwh; }
    public function getMontantTotal(): ?float { return $this->montantTotal; }
    public function getStatut(): string { return $this->statut; }
    public function getNomParking(): string { return $this->nomParking; }
    public function getNumeroBorne(): string { return $this->numeroBorne; }
    public function getTypePrise(): string { return $this->typePrise; }
    public function getTarifKwh(): float { return $this->tarifKwh; }
    public function getPuissanceKw(): float { return $this->puissanceKw; }
    public function getMontantBrut(): ?float { return $this->montantBrut; }
    public function getRemisePct(): float { return $this->remisePct; }
    public function getMinutesEcoulees(): int { return $this->minutesEcoulees; }

    /** R6 : session en cours depuis plus de SESSION_OUBLIEE_HEURES heures */
    public function isOubliee(): bool
    {
        return $this->statut === 'en_cours' && $this->minutesEcoulees >= SESSION_OUBLIEE_HEURES * 60;
    }

    public function setId(int $v): void { $this->id = $v; }
    public function setIdBorne(int $v): void { $this->idBorne = $v; }
    public function setNomClient(string $v): void { $this->nomClient = $v; }
    public function setImmatriculation(string $v): void { $this->immatriculation = $v; }
    public function setDateDebut(string $v): void { $this->dateDebut = $v; }
    public function setDateFin(?string $v): void { $this->dateFin = $v; }
    public function setEnergieKwh(?float $v): void { $this->energieKwh = $v; }
    public function setMontantTotal(?float $v): void { $this->montantTotal = $v; }
    public function setStatut(string $v): void { $this->statut = $v; }
    public function setNomParking(string $v): void { $this->nomParking = $v; }
    public function setNumeroBorne(string $v): void { $this->numeroBorne = $v; }
    public function setTypePrise(string $v): void { $this->typePrise = $v; }
    public function setTarifKwh(float $v): void { $this->tarifKwh = $v; }
    public function setPuissanceKw(float $v): void { $this->puissanceKw = $v; }
    public function setMontantBrut(?float $v): void { $this->montantBrut = $v; }
    public function setRemisePct(float $v): void { $this->remisePct = $v; }
    public function setMinutesEcoulees(int $v): void { $this->minutesEcoulees = $v; }

    public static function fromArray(array $row): self
    {
        $s = new self();
        $s->setId((int) ($row['id_session'] ?? 0));
        $s->setIdBorne((int) ($row['id_borne'] ?? 0));
        $s->setNomClient((string) ($row['nom_client'] ?? ''));
        $s->setImmatriculation((string) ($row['immatriculation'] ?? ''));
        $s->setDateDebut((string) ($row['date_debut'] ?? ''));
        $s->setDateFin($row['date_fin'] ?? null);
        $s->setEnergieKwh(isset($row['energie_kwh']) ? (float) $row['energie_kwh'] : null);
        $s->setMontantTotal(isset($row['montant_total']) ? (float) $row['montant_total'] : null);
        $s->setStatut((string) ($row['statut'] ?? 'en_cours'));
        $s->setNomParking((string) ($row['nom_parking'] ?? ''));
        $s->setNumeroBorne((string) ($row['numero_borne'] ?? ''));
        $s->setTypePrise((string) ($row['type_prise'] ?? ''));
        $s->setTarifKwh((float) ($row['tarif_kwh'] ?? 0));
        $s->setPuissanceKw((float) ($row['puissance_kw'] ?? 0));
        $s->setMontantBrut(isset($row['montant_brut']) ? (float) $row['montant_brut'] : null);
        $s->setRemisePct((float) ($row['remise_pct'] ?? 0));
        $s->setMinutesEcoulees((int) ($row['minutes_ecoulees'] ?? 0));
        return $s;
    }
}
