<?php
/**
 * models/TransactionModel.php - Entité « transaction de paiement virtuel » (table virtual_payments).
 *
 * Sécurité : cette entité ne possède AUCUN champ pour le numéro complet de carte ni pour le CVV.
 * Seuls le type de carte (Visa, Mastercard...) et les 4 derniers chiffres sont conservés.
 * Les champs client / parking / place sont une copie figée au moment du paiement : l'historique reste lisible
 * même si la réservation est supprimée plus tard par l'administrateur.
 */
class TransactionModel
{
    private int $id = 0;
    private string $reference = '';
    private ?int $idReservation = null;
    private string $referenceReservation = '';
    private string $nomClient = '';
    private string $parkingNom = '';
    private int $numeroPlace = 0;
    private float $montant = 0.0;
    private string $devise = 'TND';
    private ?string $cardBrand = null;
    private ?string $cardLast4 = null;
    private string $statut = 'FAILED';
    private ?string $motifEchec = null;
    private string $createdAt = '';

    public function getId(): int { return $this->id; }
    public function getReference(): string { return $this->reference; }
    public function getIdReservation(): ?int { return $this->idReservation; }
    public function getReferenceReservation(): string { return $this->referenceReservation; }
    public function getNomClient(): string { return $this->nomClient; }
    public function getParkingNom(): string { return $this->parkingNom; }
    public function getNumeroPlace(): int { return $this->numeroPlace; }
    public function getMontant(): float { return $this->montant; }
    public function getDevise(): string { return $this->devise; }
    public function getCardBrand(): ?string { return $this->cardBrand; }
    public function getCardLast4(): ?string { return $this->cardLast4; }
    public function getStatut(): string { return $this->statut; }
    public function getMotifEchec(): ?string { return $this->motifEchec; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function isSuccess(): bool { return $this->statut === 'SUCCESS'; }

    /** Numéro masqué pour l'affichage : •••• •••• •••• 4242 (jamais plus que les 4 derniers chiffres). */
    public function getMaskedCard(): string
    {
        return $this->cardLast4 !== null && $this->cardLast4 !== '' ? '•••• ' . $this->cardLast4 : '-';
    }

    public static function fromArray(array $r): self
    {
        $t = new self();
        $t->id                   = (int) ($r['id_transaction'] ?? 0);
        $t->reference            = (string) ($r['transaction_ref'] ?? '');
        $t->idReservation        = isset($r['id_reservation']) ? (int) $r['id_reservation'] : null;
        $t->referenceReservation = (string) ($r['reference_reservation'] ?? '');
        $t->nomClient            = (string) ($r['nom_client'] ?? '');
        $t->parkingNom           = (string) ($r['parking_nom'] ?? '');
        $t->numeroPlace          = (int) ($r['numero_place'] ?? 0);
        $t->montant              = (float) ($r['montant'] ?? 0);
        $t->devise               = (string) ($r['devise'] ?? 'TND');
        $t->cardBrand            = isset($r['card_brand']) ? (string) $r['card_brand'] : null;
        $t->cardLast4            = isset($r['card_last4']) ? (string) $r['card_last4'] : null;
        $t->statut               = (string) ($r['statut'] ?? 'FAILED');
        $t->motifEchec           = isset($r['motif_echec']) ? (string) $r['motif_echec'] : null;
        $t->createdAt            = (string) ($r['created_at'] ?? '');
        return $t;
    }
}
