<?php
/**
 * controllers/ReservationController.php
 * Module 3 - CRUD Réservation (jointure avec Parking) : backoffice + frontoffice.
 *
 * Règles métiers simples  : champs obligatoires, dates cohérentes, durée 1h-24h, place valide,
 *                           parking ouvert, place non déjà réservée sur la période.
 * Règles métiers avancées : montant calculé côté serveur (heure entamée = heure due), remise fidélité,
 *                           attribution automatique de la place, mise à jour automatique des places
 *                           disponibles / statut du parking, terminaison automatique des réservations
 *                           expirées, annulation avec remboursement selon le délai, avis après séjour.
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/ReservationModel.php';
require_once __DIR__ . '/../models/ParkingModel.php';
require_once __DIR__ . '/UserController.php'; // flash() / pullFlash()

class ReservationController
{
    public const MODES        = ['especes', 'carte'];   // le virement a été supprimé
    public const STATUTS      = ['active', 'terminee', 'annulee'];
    public const PAIEMENTS    = ['en_attente', 'paye', 'rembourse'];
    public const DUREE_MIN_H  = 1;
    public const DUREE_MAX_H  = 24;
    public const FIDELITE_MIN = 3;     // nb de réservations terminées pour avoir la remise
    public const FIDELITE_PCT = 10;    // remise en %
    public const ANNUL_MIN_H  = 2;     // annulation impossible à moins de 2h du début
    public const REMB_TOTAL_H = 24;    // remboursement total si annulé plus de 24h avant

    private PDO $db;
    private int $lastId = 0;

    public function __construct()
    {
        $this->db = Database::getConnexion();
        $this->closeExpired();
    }

    /** Id de la dernière réservation créée par create() (pour afficher son reçu). */
    public function getLastId(): int
    {
        return $this->lastId;
    }

    /** Jeton aléatoire (32 caractères hexadécimaux) encodé dans le QR code du reçu. */
    private function newTicketToken(): string
    {
        return bin2hex(random_bytes(16));
    }

    /** Référence de transaction affichée sur le reçu, ex. PK-261202-A1B2C3. */
    private function newPaymentRef(): string
    {
        return 'PK-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
    }

    // ================= CSRF =================
    public function getCsrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    private function verifyCsrfToken(?string $token): bool
    {
        return $token && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }

    /** Vérification publique du jeton CSRF (formulaires de la page de paiement). */
    public function isValidCsrf(?string $token): bool
    {
        return $this->verifyCsrfToken($token);
    }

    // ================= OUTILS =================
    private function parseDate(?string $v): ?DateTime
    {
        $v = trim((string) $v);
        $d = DateTime::createFromFormat('Y-m-d\TH:i', $v) ?: DateTime::createFromFormat('Y-m-d H:i:s', $v);
        return $d ?: null;
    }

    /** Montant = (heures entamées) x tarif, avec remise fidélité éventuelle. */
    public function computeAmount(DateTime $debut, DateTime $fin, float $tarif, string $nomClient): array
    {
        $minutes = max(0, (int) round(($fin->getTimestamp() - $debut->getTimestamp()) / 60));
        $heures  = (int) ceil($minutes / 60);
        $brut    = $heures * $tarif;
        $remise  = $this->hasLoyaltyDiscount($nomClient) ? self::FIDELITE_PCT : 0;
        $total   = round($brut * (1 - $remise / 100), 3);
        return ['heures' => $heures, 'brut' => $brut, 'remise' => $remise, 'total' => $total];
    }

    public function hasLoyaltyDiscount(string $nomClient): bool
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM reservations WHERE nom_client = :n AND statut = 'terminee'");
        $stmt->execute(['n' => $nomClient]);
        return (int) $stmt->fetchColumn() >= self::FIDELITE_MIN;
    }

    /** Recalcule places_disponibles et statut d'un parking à partir des réservations actives. */
    private function syncParking(int $idParking): void
    {
        $stmt = $this->db->prepare(
            "UPDATE parkings p
             SET p.places_disponibles = GREATEST(0, p.nombre_places - (SELECT COUNT(*) FROM reservations r WHERE r.id_parking = p.id_parking AND r.statut = 'active')),
                 p.statut = CASE
                     WHEN p.statut = 'ferme' THEN 'ferme'
                     WHEN p.nombre_places - (SELECT COUNT(*) FROM reservations r WHERE r.id_parking = p.id_parking AND r.statut = 'active') <= 0 THEN 'complet'
                     ELSE 'ouvert' END
             WHERE p.id_parking = :id"
        );
        $stmt->execute(['id' => $idParking]);
    }

    /** Règle avancée : les réservations actives dont la date de fin est passée deviennent 'terminee'. */
    private function closeExpired(): void
    {
        $this->releaseExpiredHolds();
        $ids = $this->db->query("SELECT DISTINCT id_parking FROM reservations WHERE statut = 'active' AND date_fin < NOW()")->fetchAll(PDO::FETCH_COLUMN);
        if (!$ids) {
            return;
        }
        $this->db->exec("UPDATE reservations SET statut = 'terminee' WHERE statut = 'active' AND date_fin < NOW()");
        foreach ($ids as $id) {
            $this->syncParking((int) $id);
        }
    }

    /** Paiement en ligne : une réservation provisoire (place rouge) non payée dans le délai CARD_HOLD_MINUTES est annulée
     *  et la place redevient libre. */
    private function releaseExpiredHolds(): void
    {
        try {
            $ids = $this->db->query(
                "SELECT DISTINCT id_parking FROM reservations
                 WHERE statut = 'active' AND statut_paiement = 'en_attente' AND mode_paiement = 'carte'
                   AND paiement_expire_at IS NOT NULL AND paiement_expire_at < NOW()"
            )->fetchAll(PDO::FETCH_COLUMN);
            if (!$ids) {
                return;
            }
            $this->db->exec(
                "UPDATE reservations SET statut = 'annulee'
                 WHERE statut = 'active' AND statut_paiement = 'en_attente' AND mode_paiement = 'carte'
                   AND paiement_expire_at IS NOT NULL AND paiement_expire_at < NOW()"
            );
            foreach ($ids as $id) {
                $this->syncParking((int) $id);
            }
        } catch (Throwable $e) {
            error_log('releaseExpiredHolds: ' . $e->getMessage());   // ex. migration_module7_paiement_virtuel.sql pas encore exécutée
        }
    }

    private function placeIsTaken(int $idParking, int $place, DateTime $debut, DateTime $fin, int $excludeId = 0): bool
    {
        $stmt = $this->db->prepare(
            "SELECT id_reservation FROM reservations
             WHERE id_parking = :p AND numero_place = :n AND statut = 'active' AND id_reservation <> :x
               AND date_debut < :fin AND date_fin > :debut LIMIT 1"
        );
        $stmt->execute([
            'p' => $idParking, 'n' => $place, 'x' => $excludeId,
            'debut' => $debut->format('Y-m-d H:i:s'), 'fin' => $fin->format('Y-m-d H:i:s'),
        ]);
        return (bool) $stmt->fetch();
    }

    /** Première place libre du parking sur la période (attribution automatique). */
    private function firstFreePlace(ParkingModel $parking, DateTime $debut, DateTime $fin): ?int
    {
        for ($n = 1; $n <= $parking->getNombrePlaces(); $n++) {
            if (!$this->placeIsTaken($parking->getId(), $n, $debut, $fin)) {
                return $n;
            }
        }
        return null;
    }

    private function getParking(int $id): ?ParkingModel
    {
        $stmt = $this->db->prepare('SELECT * FROM parkings WHERE id_parking = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? ParkingModel::fromArray($row) : null;
    }

    // ================= CONSULTATION (jointure) =================
    private const SELECT_JOIN = 'SELECT r.*, p.nom AS parking_nom, p.adresse AS parking_adresse FROM reservations r INNER JOIN parkings p ON p.id_parking = r.id_parking';

    /** @return ReservationModel[] */
    public function getAll(string $statut = '', string $q = ''): array
    {
        $sql = self::SELECT_JOIN . ' WHERE 1=1';
        $params = [];
        if (in_array($statut, self::STATUTS, true)) {
            $sql .= ' AND r.statut = :s';
            $params['s'] = $statut;
        }
        if ($q !== '') {
            $sql .= ' AND (r.nom_client LIKE :q1 OR p.nom LIKE :q2)';
            $params['q1'] = '%' . $q . '%';
            $params['q2'] = '%' . $q . '%';
        }
        $sql .= ' ORDER BY r.date_debut DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return array_map(fn(array $r) => ReservationModel::fromArray($r), $stmt->fetchAll());
    }

    /** @return ReservationModel[] */
    public function getByClient(string $nomClient): array
    {
        $stmt = $this->db->prepare(self::SELECT_JOIN . ' WHERE r.nom_client = :n ORDER BY r.date_debut DESC');
        $stmt->execute(['n' => $nomClient]);
        return array_map(fn(array $r) => ReservationModel::fromArray($r), $stmt->fetchAll());
    }

    public function findById(int $id): ?ReservationModel
    {
        $stmt = $this->db->prepare(self::SELECT_JOIN . ' WHERE r.id_reservation = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? ReservationModel::fromArray($row) : null;
    }

    /** Réservation correspondant au jeton du QR code (vérification du ticket au parking). */
    public function findByToken(string $token): ?ReservationModel
    {
        if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
            return null;
        }
        $stmt = $this->db->prepare(self::SELECT_JOIN . ' WHERE r.ticket_token = :t LIMIT 1');
        $stmt->execute(['t' => $token]);
        $row = $stmt->fetch();
        return $row ? ReservationModel::fromArray($row) : null;
    }

    /**
     * Enregistre un paiement VIRTUEL réussi (appelée uniquement par PaymentController, après validation PHP de la carte).
     * Tout se passe dans UNE transaction MySQL avec verrou (SELECT ... FOR UPDATE) : même en cas de double clic ou de deux
     * requêtes simultanées, la réservation n'est payée qu'une seule fois (la 2e requête voit « payé » et renvoie 'already').
     * @param callable|null $record appelée DANS la transaction avec la ligne de la réservation : sert à écrire la transaction
     *                              (table virtual_payments) de façon atomique avec le changement de statut.
     * @return string paid | already (déjà payée) | unavailable (annulée, expirée, terminée ou pas en paiement en ligne) | missing | error
     */
    public function settlePayment(int $id, string $txRef, ?callable $record = null): string
    {
        try {
            $this->db->beginTransaction();
            $stmt = $this->db->prepare('SELECT * FROM reservations WHERE id_reservation = :id FOR UPDATE');
            $stmt->execute(['id' => $id]);
            $row = $stmt->fetch();
            if (!$row) {
                $this->db->rollBack();
                return 'missing';
            }
            if ($row['statut_paiement'] === 'paye') {
                $this->db->commit();
                return 'already';
            }
            $expired = $row['paiement_expire_at'] !== null && strtotime((string) $row['paiement_expire_at']) <= time();
            if ($row['statut_paiement'] !== 'en_attente' || $row['statut'] !== 'active' || $row['mode_paiement'] !== 'carte' || $expired) {
                $this->db->rollBack();
                return 'unavailable';
            }
            $this->db->prepare(
                'UPDATE reservations SET statut_paiement = :sp, ref_paiement = :ref, paid_at = :pat, paiement_expire_at = NULL
                 WHERE id_reservation = :id'
            )->execute(['sp' => 'paye', 'ref' => $txRef, 'pat' => date('Y-m-d H:i:s'), 'id' => $id]);
            // Place : la réservation reste « active » (place rouge) ; on resynchronise quand même places_disponibles / statut du parking
            $this->syncParking((int) $row['id_parking']);
            if ($record !== null) {
                $record($row);
            }
            $this->db->commit();
            return 'paid';
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('settlePayment: ' . $e->getMessage());   // le message ne contient jamais de donnée de carte
            return 'error';
        }
    }

    /**
     * Validité d'un ticket à l'instant présent.
     * @return array{code:string,label:string,level:string} level : ok | warn | bad
     */
    public function ticketState(ReservationModel $r): array
    {
        if ($r->getStatut() === 'annulee') {
            return ['code' => 'annulee', 'label' => 'Réservation annulée', 'level' => 'bad'];
        }
        if ($r->getStatutPaiement() === 'rembourse') {
            return ['code' => 'rembourse', 'label' => 'Paiement remboursé', 'level' => 'bad'];
        }
        if ($r->getStatutPaiement() !== 'paye') {
            if ($r->getModePaiement() === 'carte') {
                return ['code' => 'a_payer', 'label' => 'Paiement en ligne non effectué', 'level' => 'warn'];
            }
            return ['code' => 'a_payer', 'label' => 'Paiement en attente : à régler sur place', 'level' => 'warn'];
        }
        $now = time();
        if ($now < strtotime($r->getDateDebut())) {
            return ['code' => 'avenir', 'label' => 'Payé : pas encore commencé', 'level' => 'warn'];
        }
        if ($now > strtotime($r->getDateFin()) || $r->getStatut() === 'terminee') {
            return ['code' => 'expire', 'label' => 'Payé : réservation terminée', 'level' => 'warn'];
        }
        return ['code' => 'valide', 'label' => 'Ticket valide : paiement confirmé', 'level' => 'ok'];
    }

    /** Statistiques pour le dashboard admin. */
    public function stats(): array
    {
        $row = $this->db->query(
            "SELECT COUNT(*) AS total,
                    SUM(statut = 'active') AS actives,
                    COALESCE(SUM(CASE WHEN statut_paiement = 'paye' THEN montant_total END), 0) AS revenus
             FROM reservations"
        )->fetch();
        return ['total' => (int) $row['total'], 'actives' => (int) $row['actives'], 'revenus' => (float) $row['revenus']];
    }

    /** Répartitions pour les graphiques circulaires du dashboard. @return array{statut:array<string,int>,mode:array<string,int>,paiement:array<string,int>} */
    public function chartStats(): array
    {
        $count = function (string $col): array {
            $rows = $this->db->query("SELECT $col, COUNT(*) FROM reservations GROUP BY $col")->fetchAll(PDO::FETCH_KEY_PAIR);
            return array_map('intval', $rows);
        };
        return ['statut' => $count('statut'), 'mode' => $count('mode_paiement'), 'paiement' => $count('statut_paiement')];
    }

    // ================= ÉTAT DES PLACES (plan graphique, synchronisé avec MySQL) =================
    /**
     * Places RÉSERVÉES d'un parking, lues dans la table reservations (source de vérité partagée par tous les utilisateurs).
     *  - une place présente dans le résultat = réservée (affichée en ROUGE sur le plan) ;
     *  - les autres places sont libres (couleur normale). Le BLEU n'existe que côté navigateur : c'est la place que CE client vient de
     *    sélectionner ; une simple sélection n'est jamais enregistrée en base.
     * Une réservation par carte en attente de paiement compte comme réservée jusqu'à la fin du délai CARD_HOLD_MINUTES.
     * Si une période (début/fin) est fournie, seules les réservations qui chevauchent cette période comptent
     * (même règle que placeIsTaken() : le plan ne contredit jamais la validation serveur).
     * @return array<int,string> numero_place => 'rouge'
     */
    public function getPlacesState(int $idParking, ?string $debut = null, ?string $fin = null): array
    {
        $d1 = $debut !== null && $debut !== '' ? $this->parseDate($debut) : null;
        $d2 = $fin !== null && $fin !== '' ? $this->parseDate($fin) : null;
        $sql = "SELECT DISTINCT numero_place FROM reservations
                WHERE id_parking = :p AND statut = 'active' AND date_fin > NOW()";
        $params = ['p' => $idParking];
        if ($d1 && $d2 && $d2 > $d1) {
            $sql .= ' AND date_debut < :fin AND date_fin > :debut';
            $params['debut'] = $d1->format('Y-m-d H:i:s');
            $params['fin']   = $d2->format('Y-m-d H:i:s');
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $state = [];
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $n) {
            $state[(int) $n] = 'rouge';
        }
        return $state;
    }

    // ================= VALIDATION =================
    /**
     * @param bool $front  true : le client ne choisit ni le nom ni le statut ; place facultative
     * @return array{errors:array<string,string>,data:array}
     */
    private function validate(array $post, bool $front, int $excludeId = 0, bool $isCreate = true): array
    {
        $errors = [];
        $idParking = (int) ($post['id_parking'] ?? 0);
        $parking   = $idParking > 0 ? $this->getParking($idParking) : null;
        $nom       = $front ? (string) ($_SESSION['username'] ?? '') : trim((string) ($post['nom_client'] ?? ''));
        $placeRaw  = trim((string) ($post['numero_place'] ?? ''));
        $debut     = $this->parseDate($post['date_debut'] ?? '');
        $fin       = $this->parseDate($post['date_fin'] ?? '');
        $mode      = (string) ($post['mode_paiement'] ?? '');

        if (!$parking) {
            $errors['id_parking'] = 'Veuillez choisir un parking valide.';
        }

        if (!$front) {
            if ($nom === '') {
                $errors['nom_client'] = 'Le nom du client est obligatoire.';
            } elseif (!preg_match('/^[\p{L}0-9 _\-\.\']{3,100}$/u', $nom)) {
                $errors['nom_client'] = 'Nom invalide (3 à 100 caractères : lettres, chiffres, espace, - _ . \').';
            }
        }

        if (!$debut) {
            $errors['date_debut'] = 'La date de début est obligatoire.';
        }
        if (!$fin) {
            $errors['date_fin'] = 'La date de fin est obligatoire.';
        }
        if ($debut && $fin) {
            $minutes = ($fin->getTimestamp() - $debut->getTimestamp()) / 60;
            if ($fin <= $debut) {
                $errors['date_fin'] = 'La date de fin doit être postérieure à la date de début.';
            } elseif ($minutes < self::DUREE_MIN_H * 60) {
                $errors['date_fin'] = 'Durée minimale : ' . self::DUREE_MIN_H . ' heure.';
            } elseif ($minutes > self::DUREE_MAX_H * 60) {
                $errors['date_fin'] = 'Durée maximale : ' . self::DUREE_MAX_H . ' heures.';
            }
            if ($isCreate && $debut < new DateTime('-5 minutes')) {
                $errors['date_debut'] = 'La date de début ne peut pas être dans le passé.';
            }
        }

        if (!in_array($mode, self::MODES, true)) {
            $errors['mode_paiement'] = 'Mode de paiement invalide.';
        }

        $place = null;
        if ($placeRaw !== '') {
            if (!ctype_digit($placeRaw) || (int) $placeRaw < 1) {
                $errors['numero_place'] = 'Le numéro de place doit être un entier positif.';
            } else {
                $place = (int) $placeRaw;
                if ($parking && $place > $parking->getNombrePlaces()) {
                    $errors['numero_place'] = 'Ce parking possède seulement ' . $parking->getNombrePlaces() . ' places.';
                }
            }
        } elseif (!$front) {
            $errors['numero_place'] = 'Le numéro de place est obligatoire.';
        }

        if ($parking && !isset($errors['id_parking'])) {
            // Un nouveau créneau n'est possible que sur un parking ouvert avec des places libres
            if ($isCreate) {
                if ($parking->getStatut() === 'ferme') {
                    $errors['id_parking'] = 'Ce parking est fermé.';
                } elseif ($parking->getPlacesDisponibles() <= 0) {
                    $errors['id_parking'] = 'Ce parking est complet.';
                }
            }
            if (!$errors && $debut && $fin) {
                if ($place === null) {
                    $place = $this->firstFreePlace($parking, $debut, $fin); // règle avancée : attribution auto
                    if ($place === null) {
                        $errors['id_parking'] = 'Aucune place libre sur ce créneau.';
                    }
                } elseif ($this->placeIsTaken($parking->getId(), $place, $debut, $fin, $excludeId)) {
                    $errors['numero_place'] = 'Cette place est déjà réservée sur ce créneau.';
                }
            }
        }

        return ['errors' => $errors, 'data' => compact('parking', 'nom', 'place', 'debut', 'fin', 'mode')];
    }

    // ================= AJOUT =================
    /**
     * Anti-doublon (double clic, deux requêtes quasi simultanées) : si ce client vient d'enregistrer, il y a moins de 15 secondes,
     * la même réservation active (même parking, même créneau, même place si elle est précisée), on renvoie son identifiant.
     * @return int id de la réservation existante, ou 0
     */
    private function recentDuplicateId(array $post): int
    {
        $nom   = (string) ($_SESSION['username'] ?? '');
        $debut = $this->parseDate($post['date_debut'] ?? '');
        $fin   = $this->parseDate($post['date_fin'] ?? '');
        $idP   = (int) ($post['id_parking'] ?? 0);
        if ($nom === '' || !$debut || !$fin || $idP < 1) {
            return 0;
        }
        $params = ['n' => $nom, 'p' => $idP, 'd' => $debut->format('Y-m-d H:i:s'), 'f' => $fin->format('Y-m-d H:i:s')];
        $sql = "SELECT id_reservation FROM reservations
                WHERE nom_client = :n AND id_parking = :p AND date_debut = :d AND date_fin = :f AND statut = 'active'
                  AND created_at >= (NOW() - INTERVAL 15 SECOND)";
        $place = trim((string) ($post['numero_place'] ?? ''));
        if ($place !== '' && ctype_digit($place)) {
            $sql .= ' AND numero_place = :pl';
            $params['pl'] = (int) $place;
        }
        $stmt = $this->db->prepare($sql . ' ORDER BY id_reservation DESC LIMIT 1');
        $stmt->execute($params);
        $id = $stmt->fetchColumn();
        return $id === false ? 0 : (int) $id;
    }

    /** @return array<string,string> erreurs (vide = succès) */
    public function create(array $post, bool $front): array
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['general' => 'Jeton de sécurité invalide. Réessayez.'];
        }
        // Double clic sur « Confirmer la réservation » : la même réservation vient d'être enregistrée, on ne crée pas de doublon
        if ($front) {
            $dup = $this->recentDuplicateId($post);
            if ($dup > 0) {
                $this->lastId = $dup;
                return [];
            }
        }
        $v = $this->validate($post, $front);
        if ($v['errors']) {
            return $v['errors'];
        }
        extract($v['data']); // parking, nom, place, debut, fin, mode
        $calc = $this->computeAmount($debut, $fin, $parking->getTarifHoraire(), $nom);

        // Front : rien n'est jamais « payé » à la création. Paiement en ligne (valeur 'carte') = réservation provisoire (place rouge)
        // pendant CARD_HOLD_MINUTES, le temps de régler la facture par paiement virtuel ; espèces = à régler sur place.
        // Back : l'administrateur choisit le statut.
        $paiement = 'en_attente';
        $expire   = null;
        if ($front) {
            if ($mode === 'carte') {
                $expire = date('Y-m-d H:i:s', time() + CARD_HOLD_MINUTES * 60);
            }
        } elseif (in_array($post['statut_paiement'] ?? '', ['en_attente', 'paye'], true)) {
            $paiement = $post['statut_paiement'];
        }
        $autoPlace = trim((string) ($post['numero_place'] ?? '')) === '';

        try {
            $this->db->beginTransaction();
            // Verrou sur le parking : deux clients qui valident en même temps sont traités l'un après l'autre,
            // la place est donc re-vérifiée SOUS verrou juste avant l'enregistrement (aucune double réservation possible).
            $this->db->prepare('SELECT id_parking FROM parkings WHERE id_parking = :id FOR UPDATE')->execute(['id' => $parking->getId()]);
            if ($this->placeIsTaken($parking->getId(), $place, $debut, $fin)) {
                if ($autoPlace) {
                    $place = $this->firstFreePlace($parking, $debut, $fin);
                }
                if ($place === null) {
                    $this->db->rollBack();
                    return ['id_parking' => 'Aucune place libre sur ce créneau.'];
                }
                if (!$autoPlace) {
                    $this->db->rollBack();
                    return ['numero_place' => "Cette place vient d'être réservée par un autre utilisateur. Choisissez-en une autre."];
                }
            }
            $stmt = $this->db->prepare(
                "INSERT INTO reservations (id_parking, nom_client, numero_place, date_debut, date_fin, montant_total, mode_paiement, statut_paiement, statut,
                                           ticket_token, ref_paiement, paid_at, paiement_expire_at)
                 VALUES (:p, :n, :pl, :d, :f, :m, :mode, :sp, 'active', :tok, :ref, :pat, :exp)"
            );
            $stmt->execute([
                'p' => $parking->getId(), 'n' => $nom, 'pl' => $place,
                'd' => $debut->format('Y-m-d H:i:s'), 'f' => $fin->format('Y-m-d H:i:s'),
                'm' => $calc['total'], 'mode' => $mode, 'sp' => $paiement,
                'tok' => $this->newTicketToken(),
                'ref' => $paiement === 'paye' ? $this->newPaymentRef() : null,
                'pat' => $paiement === 'paye' ? date('Y-m-d H:i:s') : null,
                'exp' => $expire,
            ]);
            $this->lastId = (int) $this->db->lastInsertId();
            $this->syncParking($parking->getId());
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log($e->getMessage());
            if (APP_DEBUG && stripos($e->getMessage(), 'Unknown column') !== false) {
                return ['general' => 'Base de données non à jour : exécutez migration_module7_paiement_virtuel.sql (et migration_module4.sql si ce n\'est pas fait) dans phpMyAdmin.'];
            }
            return ['general' => 'Erreur lors de la création de la réservation.'];
        }
        return [];
    }

    // ================= MODIFICATION (admin) =================
    public function update(int $id, array $post): array
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['general' => 'Jeton de sécurité invalide. Réessayez.'];
        }
        $existing = $this->findById($id);
        if (!$existing) {
            return ['general' => 'Réservation introuvable.'];
        }
        if ($existing->getStatut() !== 'active') {
            return ['general' => 'Seules les réservations actives sont modifiables.'];
        }
        $v = $this->validate($post, false, $id, false);
        $errors = $v['errors'];
        // Changer de parking : il doit avoir de la place
        if (!$errors && $v['data']['parking']->getId() !== $existing->getIdParking() && $v['data']['parking']->getPlacesDisponibles() <= 0) {
            $errors['id_parking'] = 'Ce parking est complet.';
        }
        $statutPaiement = (string) ($post['statut_paiement'] ?? '');
        if (!in_array($statutPaiement, self::PAIEMENTS, true)) {
            $errors['statut_paiement'] = 'Statut de paiement invalide.';
        }
        if ($errors) {
            return $errors;
        }
        extract($v['data']);
        $calc = $this->computeAmount($debut, $fin, $parking->getTarifHoraire(), $nom);

        try {
            $this->db->beginTransaction();
            $becomesPaid = $statutPaiement === 'paye' && $existing->getRefPaiement() === null;
            $stmt = $this->db->prepare(
                'UPDATE reservations SET id_parking = :p, nom_client = :n, numero_place = :pl, date_debut = :d, date_fin = :f,
                 montant_total = :m, mode_paiement = :mode, statut_paiement = :sp,
                 ref_paiement = COALESCE(ref_paiement, :ref), paid_at = COALESCE(paid_at, :pat),
                 paiement_expire_at = IF(:sp2 = \'paye\', NULL, paiement_expire_at),
                 ticket_token = COALESCE(ticket_token, :tok) WHERE id_reservation = :id'
            );
            $stmt->execute([
                'p' => $parking->getId(), 'n' => $nom, 'pl' => $place,
                'd' => $debut->format('Y-m-d H:i:s'), 'f' => $fin->format('Y-m-d H:i:s'),
                'm' => $calc['total'], 'mode' => $mode, 'sp' => $statutPaiement, 'sp2' => $statutPaiement, 'id' => $id,
                'ref' => $becomesPaid ? $this->newPaymentRef() : null,
                'pat' => $becomesPaid ? date('Y-m-d H:i:s') : null,
                'tok' => $this->newTicketToken(),
            ]);
            $this->syncParking($existing->getIdParking());
            $this->syncParking($parking->getId());
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log($e->getMessage());
            return ['general' => 'Erreur lors de la modification de la réservation.'];
        }
        return [];
    }

    // ================= ANNULATION (front + back) =================
    /** Règle avancée : remboursement selon le délai avant le début. @return array{errors:string[],message:string} */
    public function cancel(int $id, array $post, ?string $owner = null): array
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['errors' => ['Jeton de sécurité invalide. Réessayez.'], 'message' => ''];
        }
        $r = $this->findById($id);
        if (!$r || ($owner !== null && $r->getNomClient() !== $owner)) {
            return ['errors' => ['Réservation introuvable.'], 'message' => ''];
        }
        if ($r->getStatut() !== 'active') {
            return ['errors' => ['Cette réservation ne peut plus être annulée.'], 'message' => ''];
        }
        $heures = (strtotime($r->getDateDebut()) - time()) / 3600;
        // Réservation provisoire non payée (carte en attente) : aucun paiement à rembourser, la place peut être libérée à tout moment
        $unpaidHold = $r->getStatutPaiement() === 'en_attente' && $r->getModePaiement() === 'carte' && $r->getPaiementExpireAt() !== null;
        if ($owner !== null && $heures < self::ANNUL_MIN_H && !$unpaidHold) {
            return ['errors' => ['Annulation impossible à moins de ' . self::ANNUL_MIN_H . 'h du début.'], 'message' => ''];
        }

        $rembourse = 0.0;
        $newPaiement = $r->getStatutPaiement();
        if ($r->getStatutPaiement() === 'paye') {
            $rembourse = $heures >= self::REMB_TOTAL_H ? $r->getMontantTotal() : ($heures >= self::ANNUL_MIN_H ? $r->getMontantTotal() * 0.5 : 0.0);
            $newPaiement = $rembourse > 0 ? 'rembourse' : 'paye';
        } else {
            $newPaiement = 'en_attente';
        }

        try {
            $this->db->beginTransaction();
            $this->db->prepare("UPDATE reservations SET statut = 'annulee', statut_paiement = :sp WHERE id_reservation = :id")
                     ->execute(['sp' => $newPaiement, 'id' => $id]);
            $this->syncParking($r->getIdParking());
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log($e->getMessage());
            return ['errors' => ["Erreur lors de l'annulation."], 'message' => ''];
        }
        $msg = 'Réservation annulée.';
        if ($rembourse > 0) {
            $msg .= ' Remboursement : ' . number_format($rembourse, 3, '.', ' ') . ' DT.';
        }
        return ['errors' => [], 'message' => $msg];
    }

    // ================= SUPPRESSION (admin) =================
    public function delete(int $id, array $post): array
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['Jeton de sécurité invalide. Réessayez.'];
        }
        $r = $this->findById($id);
        if (!$r) {
            return ['Réservation introuvable.'];
        }
        try {
            $this->db->beginTransaction();
            $this->db->prepare('DELETE FROM reservations WHERE id_reservation = :id')->execute(['id' => $id]);
            $this->syncParking($r->getIdParking());
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log($e->getMessage());
            return ['Erreur lors de la suppression.'];
        }
        return [];
    }

    // ================= AVIS (front) =================
    /** Règle : un seul avis, uniquement sur une réservation terminée, par son propriétaire, note 1 à 5. */
    public function addReview(int $id, array $post, string $owner): array
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['general' => 'Jeton de sécurité invalide. Réessayez.'];
        }
        $r = $this->findById($id);
        if (!$r || $r->getNomClient() !== $owner) {
            return ['general' => 'Réservation introuvable.'];
        }
        if ($r->getStatut() !== 'terminee') {
            return ['general' => "Vous pourrez donner votre avis une fois la réservation terminée."];
        }
        if ($r->getAvisNote() !== null) {
            return ['general' => 'Vous avez déjà donné votre avis.'];
        }
        $errors = [];
        $note = trim((string) ($post['avis_note'] ?? ''));
        $com  = trim((string) ($post['avis_commentaire'] ?? ''));
        if ($note === '' || !ctype_digit($note) || (int) $note < 1 || (int) $note > 5) {
            $errors['avis_note'] = 'La note doit être comprise entre 1 et 5.';
        }
        if (mb_strlen($com) > 500) {
            $errors['avis_commentaire'] = 'Le commentaire ne doit pas dépasser 500 caractères.';
        } elseif ($com !== '' && mb_strlen($com) < 3) {
            $errors['avis_commentaire'] = 'Le commentaire est trop court (3 caractères minimum).';
        }
        if ($errors) {
            return $errors;
        }
        $ok = $this->db->prepare('UPDATE reservations SET avis_note = :n, avis_commentaire = :c WHERE id_reservation = :id')
                       ->execute(['n' => (int) $note, 'c' => $com === '' ? null : $com, 'id' => $id]);
        return $ok ? [] : ['general' => "Erreur lors de l'enregistrement de l'avis."];
    }
}
