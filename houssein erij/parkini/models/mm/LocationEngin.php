<?php
// Entité : une location d'engin (client, durées, montant, parkings de départ et d'arrivée).
// Attributs privés, getters/setters uniquement. Les champs après "statut" viennent de jointures ou sont calculés.
class LocationEngin
{
    private int $id_location = 0;
    private int $id_engin = 0;
    private string $nom_client = '';
    private string $date_debut = '';
    private ?string $date_fin = null;
    private ?float $montant = null;
    private float $surcharge = 0.0;
    private ?int $batterie_consommee = null;
    private string $parking_depart = '';
    private ?string $parking_arrivee = null;
    private string $statut = 'en_cours';
    private string $nom_engin = '';
    private string $type = '';
    private int $secondes_ecoulees = 0;
    private bool $en_retard = false;
    private int $secondes_retard = 0;
    private ?float $engin_latitude = null;    // position actuelle de l'engin (jointure)
    private ?float $engin_longitude = null;

    public function getIdLocation(): int
    {
        return $this->id_location;
    }

    public function setIdLocation(int $id_location): self
    {
        $this->id_location = $id_location;
        return $this;
    }

    public function getIdEngin(): int
    {
        return $this->id_engin;
    }

    public function setIdEngin(int $id_engin): self
    {
        $this->id_engin = $id_engin;
        return $this;
    }

    public function getNomClient(): string
    {
        return $this->nom_client;
    }

    public function setNomClient(string $nom_client): self
    {
        $this->nom_client = $nom_client;
        return $this;
    }

    public function getDateDebut(): string
    {
        return $this->date_debut;
    }

    public function setDateDebut(string $date_debut): self
    {
        $this->date_debut = $date_debut;
        return $this;
    }

    public function getDateFin(): ?string
    {
        return $this->date_fin;
    }

    public function setDateFin(?string $date_fin): self
    {
        $this->date_fin = $date_fin;
        return $this;
    }

    public function getMontant(): ?float
    {
        return $this->montant;
    }

    public function setMontant(?float $montant): self
    {
        $this->montant = $montant;
        return $this;
    }

    public function getSurcharge(): float
    {
        return $this->surcharge;
    }

    public function setSurcharge(float $surcharge): self
    {
        $this->surcharge = $surcharge;
        return $this;
    }

    public function getBatterieConsommee(): ?int
    {
        return $this->batterie_consommee;
    }

    public function setBatterieConsommee(?int $batterie_consommee): self
    {
        $this->batterie_consommee = $batterie_consommee;
        return $this;
    }

    public function getParkingDepart(): string
    {
        return $this->parking_depart;
    }

    public function setParkingDepart(string $parking_depart): self
    {
        $this->parking_depart = $parking_depart;
        return $this;
    }

    public function getParkingArrivee(): ?string
    {
        return $this->parking_arrivee;
    }

    public function setParkingArrivee(?string $parking_arrivee): self
    {
        $this->parking_arrivee = $parking_arrivee;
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

    public function getNomEngin(): string
    {
        return $this->nom_engin;
    }

    public function setNomEngin(string $nom_engin): self
    {
        $this->nom_engin = $nom_engin;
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

    public function getSecondesEcoulees(): int
    {
        return $this->secondes_ecoulees;
    }

    public function setSecondesEcoulees(int $secondes_ecoulees): self
    {
        $this->secondes_ecoulees = $secondes_ecoulees;
        return $this;
    }

    public function getEnRetard(): bool
    {
        return $this->en_retard;
    }

    public function setEnRetard(bool $en_retard): self
    {
        $this->en_retard = $en_retard;
        return $this;
    }

    public function getSecondesRetard(): int
    {
        return $this->secondes_retard;
    }

    public function setSecondesRetard(int $secondes_retard): self
    {
        $this->secondes_retard = $secondes_retard;
        return $this;
    }

    // Convertit une ligne SQL (tableau associatif) en objet
    public function getEnginLatitude(): ?float
    {
        return $this->engin_latitude;
    }

    public function setEnginLatitude(?float $engin_latitude): self
    {
        $this->engin_latitude = $engin_latitude;
        return $this;
    }

    public function getEnginLongitude(): ?float
    {
        return $this->engin_longitude;
    }

    public function setEnginLongitude(?float $engin_longitude): self
    {
        $this->engin_longitude = $engin_longitude;
        return $this;
    }

    public static function fromArray(array $row): self
    {
        $o = new self();
        $o->id_location = (int) ($row['id_location'] ?? 0);
        $o->id_engin = (int) ($row['id_engin'] ?? 0);
        $o->nom_client = (string) ($row['nom_client'] ?? '');
        $o->date_debut = (string) ($row['date_debut'] ?? '');
        $o->date_fin = isset($row['date_fin']) ? (string) $row['date_fin'] : null;
        $o->montant = isset($row['montant']) ? (float) $row['montant'] : null;
        $o->surcharge = (float) ($row['surcharge'] ?? 0.0);
        $o->batterie_consommee = isset($row['batterie_consommee']) ? (int) $row['batterie_consommee'] : null;
        $o->parking_depart = (string) ($row['parking_depart'] ?? '');
        $o->parking_arrivee = isset($row['parking_arrivee']) ? (string) $row['parking_arrivee'] : null;
        $o->statut = (string) ($row['statut'] ?? 'en_cours');
        $o->nom_engin = (string) ($row['nom_engin'] ?? '');
        $o->type = (string) ($row['type'] ?? '');
        $o->secondes_ecoulees = (int) ($row['secondes_ecoulees'] ?? 0);
        $o->en_retard = (bool) ($row['en_retard'] ?? false);
        $o->secondes_retard = (int) ($row['secondes_retard'] ?? 0);
        $o->engin_latitude = isset($row['engin_latitude']) ? (float) $row['engin_latitude'] : null;
        $o->engin_longitude = isset($row['engin_longitude']) ? (float) $row['engin_longitude'] : null;
        return $o;
    }

    public function toArray(): array
    {
        return [
            'id_location' => $this->id_location,
            'id_engin' => $this->id_engin,
            'nom_client' => $this->nom_client,
            'date_debut' => $this->date_debut,
            'date_fin' => $this->date_fin,
            'montant' => $this->montant,
            'surcharge' => $this->surcharge,
            'batterie_consommee' => $this->batterie_consommee,
            'parking_depart' => $this->parking_depart,
            'parking_arrivee' => $this->parking_arrivee,
            'statut' => $this->statut,
            'nom_engin' => $this->nom_engin,
            'type' => $this->type,
            'secondes_ecoulees' => $this->secondes_ecoulees,
            'en_retard' => $this->en_retard,
            'secondes_retard' => $this->secondes_retard,
        ];
    }
}
