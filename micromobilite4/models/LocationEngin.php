<?php
require_once __DIR__ . '/../config/database.php';

class LocationEngin
{
    private PDO $db;

    const BATTERIE_MIN = 15;

    // Règle métier : consommation de la batterie (% perdus par minute de location)
    const CONSOMMATION_PAR_MINUTE = ['trottinette' => 1.0, 'velo' => 0.5];
    // Règle métier : autonomie minimale (en minutes) exigée pour accepter une location
    const AUTONOMIE_MIN_TRAJET = 20;

    // Règle métier : durée maximale d'une location et surcharge au-delà
    const DUREE_MAX_MINUTES = 120;
    const COEF_SURCHARGE    = 1.5;   // minutes en dépassement facturées 1,5 x le tarif

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /* ---------------- Règles métiers : batterie ---------------- */

    // % de batterie perdus par minute pour ce type d'engin
    public static function tauxConsommation(string $type): float
    {
        return self::CONSOMMATION_PAR_MINUTE[$type] ?? 1.0;
    }

    // Autonomie estimée (en minutes) avec le niveau de batterie actuel
    public static function autonomieMinutes(string $type, int $niveau): int
    {
        return (int) floor(max(0, $niveau) / self::tauxConsommation($type));
    }

    // Retourne le motif de refus d'une location (batterie), ou null si l'engin peut être loué
    public static function motifRefus(array $engin): ?string
    {
        $niveau = (int) $engin['niveau_batterie'];
        if ($niveau < self::BATTERIE_MIN) {
            return 'Batterie faible';
        }
        if (self::autonomieMinutes($engin['type'], $niveau) < self::AUTONOMIE_MIN_TRAJET) {
            return 'Autonomie insuffisante';
        }
        return null;
    }

    /* ---------------- Règles métiers : durée maximale ---------------- */

    // Calcule le montant d'une location : tarif normal jusqu'à la durée maximale,
    // puis tarif majoré (COEF_SURCHARGE) pour les minutes en dépassement.
    // Retourne [montant total, part de surcharge].
    public static function calculerMontant(int $minutes, float $tarifMinute): array
    {
        $normales = min($minutes, self::DUREE_MAX_MINUTES);
        $retard   = max(0, $minutes - self::DUREE_MAX_MINUTES);

        $surcharge = round($retard * $tarifMinute * (self::COEF_SURCHARGE - 1), 3);
        $montant   = round(($normales + $retard) * $tarifMinute + $surcharge, 3);
        return [$montant, $surcharge];
    }

    /**
     * Démarre une location. Retourne l'id de la location ou lève une Exception.
     */
    public function louer(int $idEngin, string $nomClient): int
    {
        $this->db->beginTransaction();
        try {
            // Verrou pour éviter que deux clients louent le même engin
            $stmt = $this->db->prepare("SELECT * FROM engin WHERE id_engin = :id FOR UPDATE");
            $stmt->execute([':id' => $idEngin]);
            $engin = $stmt->fetch();

            if (!$engin) {
                throw new Exception("Engin introuvable.");
            }
            if ($engin['statut'] === 'loue') {
                $locataire = $this->getLocataireActuel($idEngin);
                throw new Exception($locataire
                    ? "Cet engin est déjà loué par " . $locataire . "."
                    : "Cet engin n'est plus disponible.");
            }
            if ($engin['statut'] !== 'disponible') {
                throw new Exception("Cet engin n'est pas disponible.");
            }
            $motif = self::motifRefus($engin);
            if ($motif !== null) {
                $autonomie = self::autonomieMinutes($engin['type'], (int) $engin['niveau_batterie']);
                throw new Exception("Location refusée : " . mb_strtolower($motif) . " (autonomie d'environ "
                    . $autonomie . " min, minimum requis : " . self::AUTONOMIE_MIN_TRAJET . " min).");
            }

            $ins = $this->db->prepare(
                "INSERT INTO location_engin (id_engin, nom_client, date_debut, statut)
                 VALUES (:id_engin, :nom_client, NOW(), 'en_cours')"
            );
            $ins->execute([':id_engin' => $idEngin, ':nom_client' => $nomClient]);
            $idLocation = (int) $this->db->lastInsertId();

            $upd = $this->db->prepare("UPDATE engin SET statut = 'loue' WHERE id_engin = :id");
            $upd->execute([':id' => $idEngin]);

            $this->db->commit();
            return $idLocation;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Termine une location :
     *  - calcule le montant (minutes x tarif, avec surcharge au-delà de la durée maximale)
     *  - fait baisser la batterie selon la durée (trottinette 1 %/min, vélo 0,5 %/min)
     *  - libère l'engin, ou le passe en "maintenance" si la batterie tombe sous BATTERIE_MIN
     * Retourne un tableau : montant, surcharge, minutes, conso, batterie, maintenance.
     */
    public function terminer(int $idLocation, string $nomClient): array
    {
        $this->db->beginTransaction();
        try {
            // Durée calculée par MySQL (même horloge que NOW() utilisé au démarrage)
            $stmt = $this->db->prepare(
                "SELECT l.*, e.tarif_minute, e.type, e.niveau_batterie,
                        TIMESTAMPDIFF(SECOND, l.date_debut, NOW()) AS secondes
                 FROM location_engin l
                 JOIN engin e ON e.id_engin = l.id_engin
                 WHERE l.id_location = :id AND l.nom_client = :client
                 FOR UPDATE"
            );
            $stmt->execute([':id' => $idLocation, ':client' => $nomClient]);
            $loc = $stmt->fetch();

            if (!$loc) {
                throw new Exception("Location introuvable.");
            }
            if ($loc['statut'] !== 'en_cours') {
                throw new Exception("Cette location est déjà terminée.");
            }

            $minutes = max(1, (int) ceil(max(0, (int) $loc['secondes']) / 60));
            [$montant, $surcharge] = self::calculerMontant($minutes, (float) $loc['tarif_minute']);

            // Consommation de la batterie (jamais sous 0 %)
            $niveauAvant = (int) $loc['niveau_batterie'];
            $conso       = (int) round($minutes * self::tauxConsommation($loc['type']));
            $niveauApres = max(0, $niveauAvant - $conso);
            $conso       = $niveauAvant - $niveauApres;
            $maintenance = $niveauApres < self::BATTERIE_MIN;

            $upd = $this->db->prepare(
                "UPDATE location_engin
                 SET date_fin = NOW(), montant = :montant, surcharge = :surcharge,
                     batterie_consommee = :conso, statut = 'terminee'
                 WHERE id_location = :id"
            );
            $upd->execute([
                ':montant'   => $montant,
                ':surcharge' => $surcharge,
                ':conso'     => $conso,
                ':id'        => $idLocation,
            ]);

            $eng = $this->db->prepare(
                "UPDATE engin SET niveau_batterie = :niveau, statut = :statut WHERE id_engin = :id"
            );
            $eng->execute([
                ':niveau' => $niveauApres,
                ':statut' => $maintenance ? 'maintenance' : 'disponible',
                ':id'     => $loc['id_engin'],
            ]);

            $this->db->commit();
            return [
                'montant'     => $montant,
                'surcharge'   => $surcharge,
                'minutes'     => $minutes,
                'conso'       => $conso,
                'batterie'    => $niveauApres,
                'maintenance' => $maintenance,
            ];
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Nom du client qui loue actuellement l'engin (null si aucune location en cours).
     */
    public function getLocataireActuel(int $idEngin): ?string
    {
        $stmt = $this->db->prepare(
            "SELECT nom_client FROM location_engin
             WHERE id_engin = :id AND statut = 'en_cours'
             ORDER BY date_debut DESC LIMIT 1"
        );
        $stmt->execute([':id' => $idEngin]);
        $nom = $stmt->fetchColumn();
        return $nom !== false ? (string) $nom : null;
    }

    /**
     * Liste des locations avec le nom du client (jointure Location_engin.id_engin = Engin.id_engin).
     * Filtres facultatifs : nom du client (partiel), statut de la location, type d'engin.
     * Les locations en cours viennent en premier.
     */
    public function getLocations(?string $filtreClient = null, ?string $statut = null, ?string $type = null): array
    {
        $sql = "SELECT l.*, e.type, e.nom, e.nom_parking,
                       TIMESTAMPDIFF(SECOND, l.date_debut, NOW()) AS secondes_ecoulees,
                       (l.statut = 'en_cours'
                        AND TIMESTAMPDIFF(SECOND, l.date_debut, NOW()) > " . self::seuilRetardSecondes() . ") AS en_retard
                FROM location_engin l
                JOIN engin e ON e.id_engin = l.id_engin
                WHERE 1 = 1";
        $params = [];
        if ($filtreClient !== null && $filtreClient !== '') {
            $sql .= " AND l.nom_client LIKE :client";
            $params[':client'] = '%' . addcslashes($filtreClient, '%_\\') . '%';
        }
        if ($statut) {
            $sql .= " AND l.statut = :statut";
            $params[':statut'] = $statut;
        }
        if ($type) {
            $sql .= " AND e.type = :type";
            $params[':type'] = $type;
        }
        $sql .= " ORDER BY (l.statut = 'en_cours') DESC, l.date_debut DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getById(int $id)
    {
        $stmt = $this->db->prepare("SELECT * FROM location_engin WHERE id_location = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    public function getStats(): array
    {
        $row = $this->db->query(
            "SELECT COUNT(*) AS total,
                    SUM(statut = 'en_cours') AS en_cours,
                    SUM(statut = 'terminee') AS terminees,
                    SUM(statut = 'en_cours'
                        AND TIMESTAMPDIFF(SECOND, date_debut, NOW()) > " . self::seuilRetardSecondes() . ") AS en_retard,
                    COALESCE(SUM(montant), 0) AS revenu
             FROM location_engin"
        )->fetch();
        return [
            'total'     => (int) ($row['total'] ?? 0),
            'en_cours'  => (int) ($row['en_cours'] ?? 0),
            'terminees' => (int) ($row['terminees'] ?? 0),
            'en_retard' => (int) ($row['en_retard'] ?? 0),
            'revenu'    => (float) ($row['revenu'] ?? 0),
        ];
    }

    // Seuil (en secondes) au-delà duquel une location en cours est "en retard"
    private static function seuilRetardSecondes(): int
    {
        return self::DUREE_MAX_MINUTES * 60;
    }

    /**
     * Locations en cours qui dépassent la durée maximale (engins peut-être oubliés ou abandonnés).
     * Les plus anciennes d'abord.
     */
    public function getEnRetard(): array
    {
        $sql = "SELECT l.*, e.type, e.nom, e.nom_parking,
                       TIMESTAMPDIFF(SECOND, l.date_debut, NOW()) AS secondes_ecoulees
                FROM location_engin l
                JOIN engin e ON e.id_engin = l.id_engin
                WHERE l.statut = 'en_cours'
                  AND TIMESTAMPDIFF(SECOND, l.date_debut, NOW()) > " . self::seuilRetardSecondes() . "
                ORDER BY l.date_debut ASC";
        return $this->db->query($sql)->fetchAll();
    }
}
