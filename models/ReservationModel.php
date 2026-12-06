<?php
/** models/ReservationModel.php - Entité Réservation (jointure avec Parking via id_parking) */
class ReservationModel
{
    private int $id = 0;
    private int $idParking = 0;
    private string $nomClient = '';
    private int $numeroPlace = 0;
    private string $dateDebut = '';
    private string $dateFin = '';
    private float $montantTotal = 0.0;
    private string $modePaiement = 'carte';
    private string $statutPaiement = 'en_attente';
    private ?int $avisNote = null;
    private ?string $avisCommentaire = null;
    private string $statut = 'active';
    private ?string $ticketToken = null;
    private ?string $refPaiement = null;
    private ?string $paidAt = null;
    private ?string $paiementExpireAt = null;   // fin de la réservation provisoire en attente du paiement en ligne
    // Champs issus de la jointure
    private string $parkingNom = '';
    private string $parkingAdresse = '';

    public function __construct() {}

    public function getId(): int { return $this->id; }
    public function getIdParking(): int { return $this->idParking; }
    public function getNomClient(): string { return $this->nomClient; }
    public function getNumeroPlace(): int { return $this->numeroPlace; }
    public function getDateDebut(): string { return $this->dateDebut; }
    public function getDateFin(): string { return $this->dateFin; }
    public function getMontantTotal(): float { return $this->montantTotal; }
    public function getModePaiement(): string { return $this->modePaiement; }
    public function getStatutPaiement(): string { return $this->statutPaiement; }
    public function getAvisNote(): ?int { return $this->avisNote; }
    public function getAvisCommentaire(): ?string { return $this->avisCommentaire; }
    public function getStatut(): string { return $this->statut; }
    public function getParkingNom(): string { return $this->parkingNom; }
    public function getTicketToken(): ?string { return $this->ticketToken; }
    public function getRefPaiement(): ?string { return $this->refPaiement; }
    public function getPaidAt(): ?string { return $this->paidAt; }
    public function getPaiementExpireAt(): ?string { return $this->paiementExpireAt; }
    public function getParkingAdresse(): string { return $this->parkingAdresse; }

    /** Référence de réservation affichée au client (facture, reçu, admin), ex. PKR-000042. Calculée depuis l'identifiant : aucune colonne en plus. */
    public function getReference(): string { return 'PKR-' . str_pad((string) $this->id, 6, '0', STR_PAD_LEFT); }

    /** Ville du parking (Tunis, Ben Arous ou Ariana), déduite du nom du parking comme pour le plan graphique ; '' si inconnue. */
    public function getVille(): string
    {
        $n = strtolower(strtr($this->parkingNom, ['é' => 'e', 'è' => 'e', 'É' => 'e', 'È' => 'e', 'ê' => 'e']));
        $n = ' ' . trim((string) preg_replace('/[^a-z0-9]+/', ' ', $n)) . ' ';
        foreach (['ben arous' => 'Ben Arous', 'benarous' => 'Ben Arous', 'ariana' => 'Ariana', 'tunis' => 'Tunis'] as $needle => $label) {
            if (strpos($n, ' ' . $needle . ' ') !== false) {
                return $label;
            }
        }
        return '';
    }

    /** Durée de la réservation en minutes. */
    public function getDureeMinutes(): int
    {
        return max(0, (int) round((strtotime($this->dateFin) - strtotime($this->dateDebut)) / 60));
    }

    /** Durée lisible : « 2 h », « 1 h 30 ». */
    public function getDureeLabel(): string
    {
        $m = $this->getDureeMinutes();
        $h = intdiv($m, 60);
        $r = $m % 60;
        return $r === 0 ? $h . ' h' : ($h > 0 ? $h . ' h ' . str_pad((string) $r, 2, '0', STR_PAD_LEFT) : $r . ' min');
    }

    public function setId(int $v): void { $this->id = $v; }
    public function setIdParking(int $v): void { $this->idParking = $v; }
    public function setNomClient(string $v): void { $this->nomClient = $v; }
    public function setNumeroPlace(int $v): void { $this->numeroPlace = $v; }
    public function setDateDebut(string $v): void { $this->dateDebut = $v; }
    public function setDateFin(string $v): void { $this->dateFin = $v; }
    public function setMontantTotal(float $v): void { $this->montantTotal = $v; }
    public function setModePaiement(string $v): void { $this->modePaiement = $v; }
    public function setStatutPaiement(string $v): void { $this->statutPaiement = $v; }
    public function setAvisNote(?int $v): void { $this->avisNote = $v; }
    public function setAvisCommentaire(?string $v): void { $this->avisCommentaire = ($v === '' ? null : $v); }
    public function setStatut(string $v): void { $this->statut = $v; }
    public function setParkingNom(string $v): void { $this->parkingNom = $v; }
    public function setParkingAdresse(string $v): void { $this->parkingAdresse = $v; }
    public function setTicketToken(?string $v): void { $this->ticketToken = ($v === '' ? null : $v); }
    public function setRefPaiement(?string $v): void { $this->refPaiement = ($v === '' ? null : $v); }
    public function setPaidAt(?string $v): void { $this->paidAt = ($v === '' ? null : $v); }
    public function setPaiementExpireAt(?string $v): void { $this->paiementExpireAt = ($v === '' ? null : $v); }

    public static function fromArray(array $r): self
    {
        $x = new self();
        $x->setId((int) ($r['id_reservation'] ?? 0));
        $x->setIdParking((int) ($r['id_parking'] ?? 0));
        $x->setNomClient((string) ($r['nom_client'] ?? ''));
        $x->setNumeroPlace((int) ($r['numero_place'] ?? 0));
        $x->setDateDebut((string) ($r['date_debut'] ?? ''));
        $x->setDateFin((string) ($r['date_fin'] ?? ''));
        $x->setMontantTotal((float) ($r['montant_total'] ?? 0));
        $x->setModePaiement((string) ($r['mode_paiement'] ?? 'carte'));
        $x->setStatutPaiement((string) ($r['statut_paiement'] ?? 'en_attente'));
        $x->setAvisNote(isset($r['avis_note']) ? (int) $r['avis_note'] : null);
        $x->setAvisCommentaire($r['avis_commentaire'] ?? null);
        $x->setStatut((string) ($r['statut'] ?? 'active'));
        $x->setParkingNom((string) ($r['parking_nom'] ?? ''));
        $x->setParkingAdresse((string) ($r['parking_adresse'] ?? ''));
        $x->setTicketToken($r['ticket_token'] ?? null);
        $x->setRefPaiement($r['ref_paiement'] ?? null);
        $x->setPaidAt($r['paid_at'] ?? null);
        $x->setPaiementExpireAt($r['paiement_expire_at'] ?? null);
        return $x;
    }
}
