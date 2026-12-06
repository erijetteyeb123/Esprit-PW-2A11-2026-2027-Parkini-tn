<?php
/**
 * controllers/PaymentController.php
 * PAIEMENT VIRTUEL DE DÉMONSTRATION (carte bancaire simulée) : aucun débit réel, aucune API bancaire.
 *
 * Ce que fait la validation (uniquement une SIMULATION) : champs obligatoires, format du nom, numéro de 13 à 19 chiffres,
 * clé de Luhn, date d'expiration MM/YY non dépassée, CVV de 3 chiffres (4 pour American Express).
 * Elle ne vérifie ni le solde, ni l'existence réelle de la carte, ni une autorisation bancaire.
 *
 * Sécurité des données :
 *  - le numéro complet de carte et le CVV ne sont JAMAIS enregistrés : ni dans MySQL, ni dans la session, ni dans les logs.
 *    Ils vivent uniquement dans $post pendant la requête ; seuls le type de carte et les 4 derniers chiffres sont conservés ;
 *  - un paiement réussi change la réservation ET écrit la transaction dans UNE seule transaction MySQL verrouillée :
 *    double clic, rafraîchissement ou deux onglets ne peuvent pas payer deux fois (voir ReservationController::settlePayment).
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/url_helper.php';
require_once __DIR__ . '/../models/ReservationModel.php';
require_once __DIR__ . '/../models/TransactionModel.php';

class PaymentController
{
    /** Au-delà, les tentatives refusées d'une même réservation ne sont plus journalisées (évite de remplir la table). */
    private const MAX_FAILED_LOGGED = 20;

    private ReservationController $resa;
    private PDO $db;

    public function __construct(ReservationController $resa)
    {
        $this->resa = $resa;
        $this->db   = Database::getConnexion();   // même connexion (singleton) que ReservationController : transaction commune
    }

    // ================= ÉTAT DE LA RÉSERVATION =================

    /** Peut-on encore payer cette réservation en ligne ? (active, non payée, paiement en ligne, délai de réservation provisoire non dépassé) */
    public function canPay(ReservationModel $r): bool
    {
        if ($r->getStatut() !== 'active' || $r->getStatutPaiement() !== 'en_attente' || $r->getModePaiement() !== 'carte') {
            return false;
        }
        $exp = $r->getPaiementExpireAt();
        return $exp === null || strtotime($exp) > time();
    }

    /** État affiché par la page facture : paye | rembourse | annulee | expire | especes | a_payer. */
    public function pageState(ReservationModel $r): string
    {
        if ($r->getStatutPaiement() === 'rembourse') {
            return 'rembourse';
        }
        if ($r->getStatut() === 'annulee') {
            if ($r->getStatutPaiement() === 'paye') {
                return 'annulee';
            }
            // annulée par le délai dépassé (expire) ou annulée volontairement avant la fin du délai (annulee)
            return ($r->getPaiementExpireAt() !== null && strtotime($r->getPaiementExpireAt()) <= time()) ? 'expire' : 'annulee';
        }
        if ($r->getStatutPaiement() === 'paye') {
            return 'paye';
        }
        if ($r->getModePaiement() === 'especes') {
            return 'especes';
        }
        if ($r->getStatut() === 'terminee') {
            return 'annulee';
        }
        return $this->canPay($r) ? 'a_payer' : 'expire';
    }

    // ================= CARTE : TYPE, LUHN, VALIDATION =================

    /** Type de carte simulé, d'après les premiers chiffres du numéro. */
    public static function detectBrand(string $digits): string
    {
        if (preg_match('/^3[47]/', $digits)) {
            return 'American Express';
        }
        if (preg_match('/^4/', $digits)) {
            return 'Visa';
        }
        if (preg_match('/^(5[1-5]|2(2[2-9][1-9]|2[3-9]\d|[3-6]\d\d|7[01]\d|720))/', $digits)) {
            return 'Mastercard';
        }
        if (preg_match('/^(6011|65|64[4-9]|622)/', $digits)) {
            return 'Discover';
        }
        return 'Carte bancaire';
    }

    /** Nombre de chiffres du CVV selon le type de carte : 4 pour American Express, 3 pour les autres. */
    public static function cvvLength(string $brand): int
    {
        return $brand === 'American Express' ? 4 : 3;
    }

    /** Clé de Luhn (contrôle de cohérence du numéro : ne prouve PAS que la carte existe). */
    public static function luhn(string $digits): bool
    {
        if ($digits === '' || !ctype_digit($digits)) {
            return false;
        }
        $sum = 0;
        $alt = false;
        for ($i = strlen($digits) - 1; $i >= 0; $i--) {
            $d = (int) $digits[$i];
            if ($alt) {
                $d *= 2;
                if ($d > 9) {
                    $d -= 9;
                }
            }
            $sum += $d;
            $alt = !$alt;
        }
        return $sum % 10 === 0;
    }

    /**
     * Validation PHP (source de vérité ; le JavaScript n'est qu'un confort). Ne lit que le tableau reçu et ne l'écrit nulle part.
     * @return array{errors:array<string,string>,brand:?string,last4:?string}
     *         brand / last4 ne sont renseignés que si le NUMÉRO est valide (aucune trace d'un numéro invalide).
     */
    public function validateCard(array $post): array
    {
        $errors = [];
        $name = trim((string) preg_replace('/\s+/u', ' ', (string) ($post['card_name'] ?? '')));
        $num  = (string) preg_replace('/[ \-]/', '', (string) ($post['card_number'] ?? ''));   // espaces et tirets de saisie tolérés
        $exp  = trim((string) ($post['card_expiry'] ?? ''));
        $cvv  = trim((string) ($post['card_cvv'] ?? ''));

        // Nom du titulaire
        if ($name === '') {
            $errors['card_name'] = 'Le nom du titulaire est obligatoire.';
        } elseif (!preg_match('/^\p{L}[\p{L}\p{M} .\'’-]{1,59}$/u', $name) || preg_match_all('/\p{L}/u', $name) < 2) {
            $errors['card_name'] = 'Nom invalide : lettres, espaces, apostrophes et tirets uniquement (2 à 60 caractères).';
        }

        // Numéro de carte
        $numOk = false;
        if ($num === '') {
            $errors['card_number'] = 'Le numéro de carte est obligatoire.';
        } elseif (!ctype_digit($num)) {
            $errors['card_number'] = 'Le numéro de carte ne doit contenir que des chiffres.';
        } elseif (strlen($num) < 13 || strlen($num) > 19) {
            $errors['card_number'] = 'Le numéro de carte doit contenir de 13 à 19 chiffres.';
        } elseif (!self::luhn($num)) {
            $errors['card_number'] = 'Numéro de carte invalide (clé de contrôle incorrecte).';
        } else {
            $numOk = true;
        }
        $brand = $numOk ? self::detectBrand($num) : null;

        // Date d'expiration MM/YY : la carte est valable jusqu'à la fin du mois indiqué
        if ($exp === '') {
            $errors['card_expiry'] = "La date d'expiration est obligatoire.";
        } elseif (!preg_match('#^(0[1-9]|1[0-2])\s*/\s*(\d{2})$#', $exp, $m)) {
            $errors['card_expiry'] = "Format de date invalide : MM/YY (ex. 08/29).";
        } else {
            $month = (int) $m[1];
            $year  = 2000 + (int) $m[2];
            $last  = (int) date('t', mktime(0, 0, 0, $month, 1, $year));
            if (mktime(23, 59, 59, $month, $last, $year) < time()) {
                $errors['card_expiry'] = 'Cette carte est expirée.';
            } elseif ($year > (int) date('Y') + 20) {
                $errors['card_expiry'] = "Date d'expiration trop éloignée.";
            }
        }

        // CVV : 3 chiffres, 4 pour American Express (le type n'est connu que si le numéro est valide)
        if ($cvv === '') {
            $errors['card_cvv'] = 'Le CVV est obligatoire.';
        } elseif (!ctype_digit($cvv) || !in_array(strlen($cvv), [3, 4], true)) {
            $errors['card_cvv'] = 'Le CVV doit contenir 3 ou 4 chiffres.';
        } elseif ($brand !== null && strlen($cvv) !== self::cvvLength($brand)) {
            $errors['card_cvv'] = $brand === 'American Express'
                ? 'Le CVV d\'une carte American Express contient 4 chiffres.'
                : 'Le CVV de ce type de carte contient 3 chiffres.';
        }

        return ['errors' => $errors, 'brand' => $brand, 'last4' => $numOk ? substr($num, -4) : null];
    }

    // ================= PAIEMENT =================

    /**
     * Traite le formulaire « Pay Now ».
     * @return array{status:string,errors:array<string,string>,message:string}
     *         status : success | already | invalid | unavailable | error
     */
    public function pay(ReservationModel $r, array $post): array
    {
        // Relecture de l'état RÉEL en base (le formulaire peut dater : double clic, deux onglets, QR scanné sur un autre appareil)
        $fresh = $this->resa->findById($r->getId());
        if (!$fresh) {
            return ['status' => 'unavailable', 'errors' => [], 'message' => 'Réservation introuvable.'];
        }
        $r = $fresh;
        if ($r->getStatutPaiement() === 'paye') {
            return ['status' => 'already', 'errors' => [], 'message' => 'Cette réservation est déjà payée.'];
        }
        if (!$this->canPay($r)) {
            return ['status' => 'unavailable', 'errors' => [], 'message' => 'Cette réservation ne peut plus être payée (délai dépassé, annulée ou déjà réglée).'];
        }

        $v = $this->validateCard($post);
        if ($v['errors']) {
            $this->logFailed($r, $v);
            return ['status' => 'invalid', 'errors' => $v['errors'],
                    'message' => 'Paiement refusé : vérifiez les informations de la carte. La réservation n\'est pas confirmée et aucun montant n\'est débité.'];
        }

        $txRef = $this->newTxRef();
        $brand = (string) $v['brand'];
        $last4 = (string) $v['last4'];
        $name  = $r->getParkingNom();
        $result = $this->resa->settlePayment($r->getId(), $txRef, function (array $row) use ($txRef, $brand, $last4, $name) {
            // Exécuté DANS la transaction MySQL de settlePayment : transaction + statut de la réservation sont enregistrés ensemble ou pas du tout
            $this->insertTransaction([
                'ref' => $txRef, 'id_reservation' => (int) $row['id_reservation'],
                'ref_resa' => 'PKR-' . str_pad((string) $row['id_reservation'], 6, '0', STR_PAD_LEFT),
                'client' => (string) $row['nom_client'], 'parking' => $name, 'place' => (int) $row['numero_place'],
                'montant' => (float) $row['montant_total'], 'brand' => $brand, 'last4' => $last4, 'statut' => 'SUCCESS', 'motif' => null,
            ]);
        });

        switch ($result) {
            case 'paid':
                return ['status' => 'success', 'errors' => [], 'message' => 'PAYMENT SUCCESSFUL'];
            case 'already':
                return ['status' => 'already', 'errors' => [], 'message' => 'Cette réservation est déjà payée.'];
            case 'unavailable':
            case 'missing':
                return ['status' => 'unavailable', 'errors' => [], 'message' => 'Cette réservation ne peut plus être payée (délai dépassé, annulée ou déjà réglée).'];
            default:
                $hint = APP_DEBUG ? ' [Base de données non à jour ? Exécutez migration_module7_paiement_virtuel.sql dans phpMyAdmin.]' : '';
                return ['status' => 'error', 'errors' => [], 'message' => "Le paiement n'a pas pu être enregistré. Aucun montant n'a été débité, réessayez dans un instant." . $hint];
        }
    }

    /** Référence de transaction unique, ex. VP-261206-A1B2C3 (16 caractères : tient aussi dans reservations.ref_paiement). */
    private function newTxRef(): string
    {
        return 'VP-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
    }

    /** Écrit une ligne dans virtual_payments (ne reçoit jamais de numéro de carte ni de CVV : le tableau n'a pas ces clés). */
    private function insertTransaction(array $d): void
    {
        $this->db->prepare(
            'INSERT INTO virtual_payments (transaction_ref, id_reservation, reference_reservation, nom_client, parking_nom, numero_place,
                                           montant, devise, card_brand, card_last4, statut, motif_echec, created_at)
             VALUES (:ref, :idr, :rr, :cl, :pk, :pl, :m, :dv, :cb, :l4, :st, :mo, :at)'
        )->execute([
            'ref' => $d['ref'], 'idr' => $d['id_reservation'], 'rr' => $d['ref_resa'], 'cl' => $d['client'], 'pk' => $d['parking'],
            'pl' => $d['place'], 'm' => $d['montant'], 'dv' => PAYMENT_CURRENCY, 'cb' => $d['brand'], 'l4' => $d['last4'],
            'st' => $d['statut'], 'mo' => $d['motif'], 'at' => date('Y-m-d H:i:s'),
        ]);
    }

    /** Journalise une tentative refusée (statut FAILED) : type de carte et 4 derniers chiffres seulement si le numéro était valide. */
    private function logFailed(ReservationModel $r, array $v): void
    {
        try {
            $st = $this->db->prepare("SELECT COUNT(*) FROM virtual_payments WHERE id_reservation = :id AND statut = 'FAILED'");
            $st->execute(['id' => $r->getId()]);
            if ((int) $st->fetchColumn() >= self::MAX_FAILED_LOGGED) {
                return;
            }
            $labels = ['card_name' => 'nom', 'card_number' => 'numéro de carte', 'card_expiry' => "date d'expiration", 'card_cvv' => 'CVV'];
            $bad = [];
            foreach (array_keys($v['errors']) as $k) {
                $bad[] = $labels[$k] ?? $k;
            }
            $this->insertTransaction([
                'ref' => $this->newTxRef(), 'id_reservation' => $r->getId(), 'ref_resa' => $r->getReference(),
                'client' => $r->getNomClient(), 'parking' => $r->getParkingNom(), 'place' => $r->getNumeroPlace(),
                'montant' => $r->getMontantTotal(), 'brand' => $v['brand'], 'last4' => $v['last4'], 'statut' => 'FAILED',
                'motif' => 'Champs invalides : ' . implode(', ', $bad),
            ]);
        } catch (Throwable $e) {
            error_log('virtual payment (échec non journalisé) : ' . $e->getMessage());   // jamais de donnée de carte dans ce message
        }
    }

    // ================= CONSULTATION =================

    /** Transaction réussie d'une réservation (reçu : montant, date, référence, type de carte, 4 derniers chiffres), ou null. */
    public function findSuccessByReservation(int $idReservation): ?TransactionModel
    {
        try {
            $st = $this->db->prepare(
                "SELECT * FROM virtual_payments WHERE id_reservation = :id AND statut = 'SUCCESS' ORDER BY id_transaction DESC LIMIT 1"
            );
            $st->execute(['id' => $idReservation]);
            $row = $st->fetch();
            return $row ? TransactionModel::fromArray($row) : null;
        } catch (Throwable $e) {
            error_log('findSuccessByReservation: ' . $e->getMessage());   // ex. table virtual_payments pas encore créée
            return null;
        }
    }

    /** Dernières transactions pour la page Admin. @return TransactionModel[] */
    public function getRecent(int $limit = 100): array
    {
        try {
            $rows = $this->db->query(
                'SELECT * FROM virtual_payments ORDER BY created_at DESC, id_transaction DESC LIMIT ' . max(1, $limit)
            )->fetchAll();
            return array_map(fn(array $r) => TransactionModel::fromArray($r), $rows);
        } catch (Throwable $e) {
            error_log('getRecent: ' . $e->getMessage());
            return [];
        }
    }

    /** Totaux pour la page Admin. @return array{success:int,failed:int,total:float,ready:bool} ready = false si la table n'existe pas encore */
    public function stats(): array
    {
        try {
            $row = $this->db->query(
                "SELECT COALESCE(SUM(statut = 'SUCCESS'), 0) AS ok, COALESCE(SUM(statut = 'FAILED'), 0) AS ko,
                        COALESCE(SUM(CASE WHEN statut = 'SUCCESS' THEN montant END), 0) AS total
                 FROM virtual_payments"
            )->fetch();
            return ['success' => (int) $row['ok'], 'failed' => (int) $row['ko'], 'total' => (float) $row['total'], 'ready' => true];
        } catch (Throwable $e) {
            error_log('payment stats: ' . $e->getMessage());
            return ['success' => 0, 'failed' => 0, 'total' => 0.0, 'ready' => false];
        }
    }
}
