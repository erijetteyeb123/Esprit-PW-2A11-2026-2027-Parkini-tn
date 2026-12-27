<?php
/**
 * controllers/SessionController.php
 * Sessions de recharge : démarrer, terminer, historique, simulateur, suivi + revenus (admin).
 *
 * Règles simples :  borne disponible, plaque TU/تونس, nom <= 30 car., montant = énergie x tarif.
 * Règles avancées : R1 une seule recharge active par véhicule
 *                   R2 contrôle de cohérence de l'énergie (puissance x durée)
 *                   R3 tarification horaire (heures creuses / pointe)
 *                   R4 remise fidélité
 *                   R5 simulateur de recharge (coût, durée, borne conseillée)
 *                   R6 sessions oubliées : alerte + clôture administrative
 */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../models/rc/SessionModel.php';
require_once __DIR__ . '/../../includes/rc/helpers.php';

class SessionController
{
    private PDO $db;
    private int $lastId = 0;

    // Session + infos de la borne (jointure sur id_borne) + minutes écoulées calculées par MySQL
    private const SELECT = 'SELECT s.*, b.nom_parking, b.numero_borne, b.type_prise, b.puissance_kw, b.tarif_kwh,
                                   TIMESTAMPDIFF(MINUTE, s.date_debut, NOW()) AS minutes_ecoulees
                            FROM session_recharge s JOIN borne_recharge b ON b.id_borne = s.id_borne';

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    // ================= CSRF (même jeton de session que AuthController) =================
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

    /** Id de la session créée par le dernier start() */
    public function getLastId(): int
    {
        return $this->lastId;
    }

    // ================= CONSULTATION =================
    public function findById(int $id): ?SessionModel
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE s.id_session = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? SessionModel::fromArray($row) : null;
    }

    /** @return SessionModel[] toutes les sessions (admin) */
    public function getAll(): array
    {
        $rows = $this->db->query(self::SELECT . ' ORDER BY s.date_debut DESC')->fetchAll();
        return array_map(fn(array $r) => SessionModel::fromArray($r), $rows);
    }

    /** @return SessionModel[] historique d'un conducteur (par immatriculation) */
    public function getByPlate(string $plate): array
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE s.immatriculation = :plate ORDER BY s.date_debut DESC');
        $stmt->execute(['plate' => $plate]);
        return array_map(fn(array $r) => SessionModel::fromArray($r), $stmt->fetchAll());
    }

    public function ownedIds(): array
    {
        $q = $this->db->prepare('SELECT id_session FROM session_recharge WHERE user_id = ?');
        $q->execute([(int) $_SESSION['user_id']]);
        return array_map('intval', $q->fetchAll(PDO::FETCH_COLUMN));
    }

    // ================= VALIDATION DE L'IMMATRICULATION =================
    /**
     * Série (1 à 3 chiffres) + TU ou تونس + numéro (1 à 4 chiffres). Espaces facultatifs.
     * @return array [immatriculation normalisée (ex. "215 TU 4521") | null, message d'erreur | null]
     */
    public function checkPlate(string $raw): array
    {
        $s = mb_strtoupper(preg_replace('/\s+/u', '', trim($raw)), 'UTF-8');
        if ($s === '') {
            return [null, "Saisissez l'immatriculation."];
        }
        if (!preg_match('/^(\d*)(\D*)(\d*)$/u', $s, $m)) {
            return [null, "Chiffres uniquement dans les deux parties numériques (ex : 215 TU 4521)."];
        }
        [, $serie, $mot, $num] = $m;
        if ($mot !== 'TU' && $mot !== 'تونس') {
            return [null, "Le mot du milieu doit être TU ou تونس."];
        }
        if (!preg_match('/^\d{1,3}$/', $serie)) {
            return [null, "La série doit contenir de 1 à 3 chiffres."];
        }
        if (!preg_match('/^\d{1,4}$/', $num)) {
            return [null, "Le numéro final doit contenir de 1 à 4 chiffres."];
        }
        return ["$serie $mot $num", null];
    }

    // ================= R3 : TARIFICATION HORAIRE =================
    /** Coefficient de tarif pour une heure de la journée (0 à 23). */
    private function coefHeure(int $heure): float
    {
        foreach (TARIF_TRANCHES as $t) {
            // tranche qui passe minuit (ex. 22h -> 6h) ou tranche dans la journée (ex. 18h -> 22h)
            $dedans = $t['debut'] < $t['fin']
                ? ($heure >= $t['debut'] && $heure < $t['fin'])
                : ($heure >= $t['debut'] || $heure < $t['fin']);
            if ($dedans) {
                return $t['coef'];
            }
        }
        return 1.0;
    }

    /**
     * Montant brut (avant remise) : l'énergie est répartie régulièrement sur la durée,
     * chaque minute est facturée au tarif de la borne x coefficient de son heure.
     */
    public function calculerMontantBrut(string $debut, string $fin, float $kwh, float $tarif): float
    {
        $t0 = strtotime($debut);
        $minutes = max(1, (int) ceil((strtotime($fin) - $t0) / 60));
        $kwhParMinute = $kwh / $minutes;
        $total = 0.0;
        for ($i = 0; $i < $minutes; $i++) {
            $total += $kwhParMinute * $tarif * $this->coefHeure((int) date('G', $t0 + $i * 60));
        }
        return round($total, 3);
    }

    // ================= R4 : REMISE FIDÉLITÉ =================
    /** % de remise selon le nombre de recharges déjà terminées pour cette immatriculation. */
    public function remiseFidelite(string $plate): float
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM session_recharge WHERE immatriculation = :p AND statut = 'terminee'");
        $stmt->execute(['p' => $plate]);
        $nb = (int) $stmt->fetchColumn();
        foreach (REMISES_FIDELITE as $seuil => $pct) {
            if ($nb >= $seuil) {
                return (float) $pct;
            }
        }
        return 0.0;
    }

    // ================= DÉMARRER UNE SESSION =================
    /** @return array<string,string> erreurs indexées par champ (vide = session démarrée) */
    public function start(int $idBorne, array $post): array
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['general' => "Jeton de sécurité invalide. Réessayez."];
        }

        $errors = [];
        $nom = trim(preg_replace('/\s+/u', ' ', $post['nom_client'] ?? ''));
        if ($nom === '') {
            $errors['nom_client'] = "Saisissez votre nom.";
        } elseif (mb_strlen($nom) > NOM_MAX) {
            $errors['nom_client'] = "Le nom ne doit pas dépasser " . NOM_MAX . " caractères.";
        }

        [$plate, $plateError] = $this->checkPlate($post['immatriculation'] ?? '');
        if ($plateError) {
            $errors['immatriculation'] = $plateError;
        } else {
            // R1 : un véhicule ne peut pas charger sur deux bornes en même temps
            $stmt = $this->db->prepare("SELECT id_session FROM session_recharge WHERE immatriculation = :p AND statut = 'en_cours' LIMIT 1");
            $stmt->execute(['p' => $plate]);
            if ($id = $stmt->fetchColumn()) {
                $errors['immatriculation'] = "Ce véhicule a déjà une recharge en cours (session n°$id). Terminez-la d'abord.";
            }
        }
        if ($errors) {
            return $errors;
        }

        $this->db->beginTransaction();
        $stmt = $this->db->prepare('SELECT statut FROM borne_recharge WHERE id_borne = :id FOR UPDATE');
        $stmt->execute(['id' => $idBorne]);
        $borne = $stmt->fetch();
        if (!$borne || $borne['statut'] !== 'disponible') {
            $this->db->rollBack();
            return ['general' => "Cette borne n'est plus disponible."];
        }

        $this->db->prepare(
            "INSERT INTO session_recharge (id_borne, user_id, nom_client, immatriculation, date_debut, statut)
             VALUES (:id_borne, :uid, :nom, :plate, NOW(), 'en_cours')"
        )->execute(['id_borne' => $idBorne, 'uid' => (int) $_SESSION['user_id'], 'nom' => $nom, 'plate' => $plate]);
        $this->lastId = (int) $this->db->lastInsertId();

        $this->db->prepare("UPDATE borne_recharge SET statut = 'occupee' WHERE id_borne = :id")
                 ->execute(['id' => $idBorne]);
        $this->db->commit();
        return [];
    }

    // ================= TERMINER UNE SESSION =================
    /** @return array<string,string> erreurs indexées par champ (vide = session terminée) */
    public function end(int $idSession, array $post): array
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['general' => "Jeton de sécurité invalide. Réessayez."];
        }
        $session = $this->findById($idSession);
        if (!$session || $session->getStatut() !== 'en_cours') {
            return ['general' => "Cette session n'est pas en cours."];
        }

        $energie = str_replace(',', '.', trim($post['energie_kwh'] ?? ''));
        if (!is_numeric($energie) || (float) $energie <= 0 || (float) $energie > 9999) {
            return ['energie_kwh' => "Saisissez l'énergie consommée en kWh (ex : 24,5)."];
        }
        $kwh = round((float) $energie, 2);
        $fin = (string) $this->db->query('SELECT NOW()')->fetchColumn();

        // R2 : une borne ne peut pas délivrer plus que puissance x durée
        if (CONTROLE_COHERENCE) {
            $minutes = max(1, (int) ceil((strtotime($fin) - strtotime($session->getDateDebut())) / 60));
            $max = round($session->getPuissanceKw() * ($minutes / 60) * COHERENCE_MARGE, 2);
            if ($kwh > $max) {
                return ['energie_kwh' => "Valeur incohérente : une borne de " . $session->getPuissanceKw() . " kW ne peut pas délivrer plus de "
                    . number_format($max, 2, ',', '') . " kWh en " . duree_fr($minutes) . "."];
            }
        }

        $this->finaliser($session, $fin, $kwh, true);
        return [];
    }

    /** Calcule le montant (R3 + R4), enregistre la session comme terminée et libère la borne. */
    private function finaliser(SessionModel $session, string $fin, float $kwh, bool $avecRemise): void
    {
        $brut   = $this->calculerMontantBrut($session->getDateDebut(), $fin, $kwh, $session->getTarifKwh());
        $remise = $avecRemise ? $this->remiseFidelite($session->getImmatriculation()) : 0.0;
        $total  = round($brut * (1 - $remise / 100), 3);

        $this->db->beginTransaction();
        $this->db->prepare(
            "UPDATE session_recharge
             SET date_fin = :fin, energie_kwh = :kwh, montant_brut = :brut, remise_pct = :remise, montant_total = :total, statut = 'terminee'
             WHERE id_session = :id"
        )->execute(['fin' => $fin, 'kwh' => $kwh, 'brut' => $brut, 'remise' => $remise, 'total' => $total, 'id' => $session->getId()]);
        $this->db->prepare("UPDATE borne_recharge SET statut = 'disponible' WHERE id_borne = :id AND statut = 'occupee'")
                 ->execute(['id' => $session->getIdBorne()]);
        $this->db->commit();
    }

    // ================= R6 : CLÔTURE ADMINISTRATIVE D'UNE SESSION OUBLIÉE =================
    /** @return array<string,string> */
    public function forceClose(int $idSession, array $post): array
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['general' => "Jeton de sécurité invalide. Réessayez."];
        }
        $session = $this->findById($idSession);
        if (!$session || $session->getStatut() !== 'en_cours') {
            return ['general' => "Cette session n'est pas en cours."];
        }
        if (!$session->isOubliee()) {
            return ['general' => "Cette session a moins de " . SESSION_OUBLIEE_HEURES . " h : elle n'est pas considérée comme oubliée."];
        }

        // Forfait : X heure(s) à pleine puissance, sans remise
        $fin = date('Y-m-d H:i:s', strtotime($session->getDateDebut()) + CLOTURE_FORFAIT_HEURES * 3600);
        $kwh = round($session->getPuissanceKw() * CLOTURE_FORFAIT_HEURES, 2);
        $this->finaliser($session, $fin, $kwh, false);
        return [];
    }

    // ================= R5 : SIMULATEUR DE RECHARGE =================
    /**
     * Estime énergie, durée et coût sur chaque borne disponible (tarif de l'heure actuelle).
     * @param BorneModel[] $bornes
     * @return array [erreurs par champ, résultats triés du moins cher au plus cher]
     */
    public function simuler(array $get, array $bornes): array
    {
        $errors   = [];
        $capacite = str_replace(',', '.', trim($get['capacite'] ?? ''));
        $actuel   = str_replace(',', '.', trim($get['niveau_actuel'] ?? ''));
        $cible    = str_replace(',', '.', trim($get['niveau_cible'] ?? ''));

        if (!is_numeric($capacite) || $capacite < 10 || $capacite > 200) {
            $errors['capacite'] = "La capacité de la batterie doit être comprise entre 10 et 200 kWh.";
        }
        if (!is_numeric($actuel) || $actuel < 0 || $actuel > 99) {
            $errors['niveau_actuel'] = "Le niveau actuel doit être compris entre 0 et 99 %.";
        }
        if (!is_numeric($cible) || $cible < 1 || $cible > 100) {
            $errors['niveau_cible'] = "Le niveau cible doit être compris entre 1 et 100 %.";
        } elseif (!isset($errors['niveau_actuel']) && (float) $cible <= (float) $actuel) {
            $errors['niveau_cible'] = "Le niveau cible doit être supérieur au niveau actuel.";
        }
        if ($errors) {
            return [$errors, []];
        }

        $energie = round((float) $capacite * ((float) $cible - (float) $actuel) / 100 / RENDEMENT_CHARGE, 2);
        $type    = $get['type_prise'] ?? '';
        $debut   = date('Y-m-d H:i:s');

        $resultats = [];
        foreach ($bornes as $b) {
            if ($b->getStatut() !== 'disponible' || ($type !== '' && $b->getTypePrise() !== $type)) {
                continue;
            }
            $minutes = (int) ceil($energie / $b->getPuissanceKw() * 60);
            $fin     = date('Y-m-d H:i:s', strtotime($debut) + $minutes * 60);
            $resultats[] = [
                'borne'   => $b,
                'energie' => $energie,
                'minutes' => $minutes,
                'cout'    => $this->calculerMontantBrut($debut, $fin, $energie, $b->getTarifKwh()),
            ];
        }
        usort($resultats, fn($a, $b) => $a['cout'] <=> $b['cout']);
        return [[], $resultats];
    }

    // ================= STATISTIQUES (admin) =================
    public function getStats(): array
    {
        $total = $this->db->query(
            "SELECT COUNT(*) AS nb, COALESCE(SUM(energie_kwh), 0) AS kwh, COALESCE(SUM(montant_total), 0) AS revenus,
                    COALESCE(SUM(COALESCE(montant_brut, montant_total) - montant_total), 0) AS remises
             FROM session_recharge WHERE statut = 'terminee'"
        )->fetch();
        $total['en_cours']  = (int) $this->db->query("SELECT COUNT(*) FROM session_recharge WHERE statut = 'en_cours'")->fetchColumn();
        $total['oubliees']  = (int) $this->db->query(
            "SELECT COUNT(*) FROM session_recharge WHERE statut = 'en_cours' AND TIMESTAMPDIFF(HOUR, date_debut, NOW()) >= " . (int) SESSION_OUBLIEE_HEURES
        )->fetchColumn();

        $parBorne = $this->db->query(
            "SELECT b.nom_parking, b.numero_borne, COUNT(s.id_session) AS nb,
                    COALESCE(SUM(s.energie_kwh), 0) AS kwh, COALESCE(SUM(s.montant_total), 0) AS revenus
             FROM borne_recharge b
             LEFT JOIN session_recharge s ON s.id_borne = b.id_borne AND s.statut = 'terminee'
             GROUP BY b.id_borne ORDER BY revenus DESC"
        )->fetchAll();

        $parMois = $this->db->query(
            "SELECT DATE_FORMAT(date_fin, '%Y-%m') AS mois, COUNT(*) AS nb,
                    SUM(energie_kwh) AS kwh, SUM(montant_total) AS revenus
             FROM session_recharge WHERE statut = 'terminee'
             GROUP BY mois ORDER BY mois DESC LIMIT 12"
        )->fetchAll();

        return ['total' => $total, 'par_borne' => $parBorne, 'par_mois' => $parMois];
    }
}
