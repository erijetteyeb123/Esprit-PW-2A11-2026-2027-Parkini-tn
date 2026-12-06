<?php
// Entité : un engin (vélo, trottinette...) avec son état (batterie, maintenance, position).
// Attributs privés, getters/setters uniquement. Les champs après "date_position" viennent de jointures
// ou sont renseignés par le contrôleur.
class Engin
{
    private int $id_engin = 0;
    private string $type = '';
    private float $consommation_minute = 0.0;
    private string $nom = '';
    private string $nom_parking = '';
    private ?string $latitude = null;
    private ?string $longitude = null;
    private int $niveau_batterie = 0;
    private float $tarif_minute = 0.0;
    private string $statut = 'disponible';
    private ?string $motif_maintenance = null;
    private ?string $date_debut_maintenance = null;
    private ?string $derniere_recharge = null;
    private ?string $date_position = null;
    private ?string $locataire = null;
    private ?string $loue_depuis = null;
    private int $autonomie_minutes = 0;
    private ?string $motif_refus = null;

    public function getIdEngin(): int
    {
        return $this->id_engin;
    }

    public function setIdEngin(int $id_engin): self
    {
        $this->id_engin = $id_engin;
        return $this;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function setType(string $type): self
    {
        $this->type = $type;
        return $this;
    }

    public function getConsommationMinute(): float
    {
        return $this->consommation_minute;
    }

    public function setConsommationMinute(float $consommation_minute): self
    {
        $this->consommation_minute = $consommation_minute;
        return $this;
    }

    public function getNom(): string
    {
        return $this->nom;
    }

    public function setNom(string $nom): self
    {
        $this->nom = $nom;
        return $this;
    }

    public function getNomParking(): string
    {
        return $this->nom_parking;
    }

    public function setNomParking(string $nom_parking): self
    {
        $this->nom_parking = $nom_parking;
        return $this;
    }

    public function getLatitude(): ?string
    {
        return $this->latitude;
    }

    public function setLatitude(?string $latitude): self
    {
        $this->latitude = $latitude;
        return $this;
    }

    public function getLongitude(): ?string
    {
        return $this->longitude;
    }

    public function setLongitude(?string $longitude): self
    {
        $this->longitude = $longitude;
        return $this;
    }

    public function getNiveauBatterie(): int
    {
        return $this->niveau_batterie;
    }

    public function setNiveauBatterie(int $niveau_batterie): self
    {
        $this->niveau_batterie = $niveau_batterie;
        return $this;
    }

    public function getTarifMinute(): float
    {
        return $this->tarif_minute;
    }

    public function setTarifMinute(float $tarif_minute): self
    {
        $this->tarif_minute = $tarif_minute;
        return $this;
    }

    public function getStatut(): string
    {
        return $this->statut;
    }

    public function setStatut(string $statut): self
    {
        $this->statut = $statut;
        return $this;
    }

    public function getMotifMaintenance(): ?string
    {
        return $this->motif_maintenance;
    }

    public function setMotifMaintenance(?string $motif_maintenance): self
    {
        $this->motif_maintenance = $motif_maintenance;
        return $this;
    }

    public function getDateDebutMaintenance(): ?string
    {
        return $this->date_debut_maintenance;
    }

    public function setDateDebutMaintenance(?string $date_debut_maintenance): self
    {
        $this->date_debut_maintenance = $date_debut_maintenance;
        return $this;
    }

    public function getDerniereRecharge(): ?string
    {
        return $this->derniere_recharge;
    }

    public function setDerniereRecharge(?string $derniere_recharge): self
    {
        $this->derniere_recharge = $derniere_recharge;
        return $this;
    }

    public function getDatePosition(): ?string
    {
        return $this->date_position;
    }

    public function setDatePosition(?string $date_position): self
    {
        $this->date_position = $date_position;
        return $this;
    }

    public function getLocataire(): ?string
    {
        return $this->locataire;
    }

    public function setLocataire(?string $locataire): self
    {
        $this->locataire = $locataire;
        return $this;
    }

    public function getLoueDepuis(): ?string
    {
        return $this->loue_depuis;
    }

    public function setLoueDepuis(?string $loue_depuis): self
    {
        $this->loue_depuis = $loue_depuis;
        return $this;
    }

    public function getAutonomieMinutes(): int
    {
        return $this->autonomie_minutes;
    }

    public function setAutonomieMinutes(int $autonomie_minutes): self
    {
        $this->autonomie_minutes = $autonomie_minutes;
        return $this;
    }

    public function getMotifRefus(): ?string
    {
        return $this->motif_refus;
    }

    public function setMotifRefus(?string $motif_refus): self
    {
        $this->motif_refus = $motif_refus;
        return $this;
    }

    // Convertit une ligne SQL (tableau associatif) en objet
    public static function fromArray(array $row): self
    {
        $o = new self();
        $o->id_engin = (int) ($row['id_engin'] ?? 0);
        $o->type = (string) ($row['type'] ?? '');
        $o->consommation_minute = (float) ($row['consommation_minute'] ?? 0.0);
        $o->nom = (string) ($row['nom'] ?? '');
        $o->nom_parking = (string) ($row['nom_parking'] ?? '');
        $o->latitude = isset($row['latitude']) ? (string) $row['latitude'] : null;
        $o->longitude = isset($row['longitude']) ? (string) $row['longitude'] : null;
        $o->niveau_batterie = (int) ($row['niveau_batterie'] ?? 0);
        $o->tarif_minute = (float) ($row['tarif_minute'] ?? 0.0);
        $o->statut = (string) ($row['statut'] ?? 'disponible');
        $o->motif_maintenance = isset($row['motif_maintenance']) ? (string) $row['motif_maintenance'] : null;
        $o->date_debut_maintenance = isset($row['date_debut_maintenance']) ? (string) $row['date_debut_maintenance'] : null;
        $o->derniere_recharge = isset($row['derniere_recharge']) ? (string) $row['derniere_recharge'] : null;
        $o->date_position = isset($row['date_position']) ? (string) $row['date_position'] : null;
        $o->locataire = isset($row['locataire']) ? (string) $row['locataire'] : null;
        $o->loue_depuis = isset($row['loue_depuis']) ? (string) $row['loue_depuis'] : null;
        $o->autonomie_minutes = (int) ($row['autonomie_minutes'] ?? 0);
        $o->motif_refus = isset($row['motif_refus']) ? (string) $row['motif_refus'] : null;
        return $o;
    }

    public function toArray(): array
    {
        return [
            'id_engin' => $this->id_engin,
            'type' => $this->type,
            'consommation_minute' => $this->consommation_minute,
            'nom' => $this->nom,
            'nom_parking' => $this->nom_parking,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'niveau_batterie' => $this->niveau_batterie,
            'tarif_minute' => $this->tarif_minute,
            'statut' => $this->statut,
            'motif_maintenance' => $this->motif_maintenance,
            'date_debut_maintenance' => $this->date_debut_maintenance,
            'derniere_recharge' => $this->derniere_recharge,
            'date_position' => $this->date_position,
            'locataire' => $this->locataire,
            'loue_depuis' => $this->loue_depuis,
            'autonomie_minutes' => $this->autonomie_minutes,
            'motif_refus' => $this->motif_refus,
        ];
    }
}
