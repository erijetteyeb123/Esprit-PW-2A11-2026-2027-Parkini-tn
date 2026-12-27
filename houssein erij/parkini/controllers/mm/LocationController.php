<?php
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../../models/mm/LocationEngin.php';

// Contrôleur front des locations. Il porte aussi les règles métiers de la location
// (batterie minimale, autonomie, durée maximale, surcharge), utilisées par les autres contrôleurs.
class LocationController extends BaseController
{
    /* ---------------- Règles métiers ---------------- */

    // Batterie minimale (%) pour louer / en dessous, l'engin passe en maintenance
    public const BATTERIE_MIN = 15;

    // Autonomie minimale (en minutes) exigée pour accepter une location
    public const AUTONOMIE_MIN_TRAJET = 20;

    // Durée maximale d'une location et surcharge au-delà
    public const DUREE_MAX_MINUTES = 120;
    public const COEF_SURCHARGE    = 1.5;   // minutes en dépassement facturées 1,5 x le tarif

    // Autonomie estimée (en minutes) = niveau de batterie / % perdus par minute
    public static function autonomieMinutes(float $consommationMinute, int $niveau): int
    {
        return (int) floor(max(0, $niveau) / max(0.01, $consommationMinute));
    }

    // Motif de refus d'une location (batterie), ou null si l'engin peut être loué
    public static function motifRefus(Engin $engin): ?string
    {
        $niveau = $engin->getNiveauBatterie();
        if ($niveau < self::BATTERIE_MIN) {
            return 'Batterie faible';
        }
        if (self::autonomieMinutes($engin->getConsommationMinute(), $niveau) < self::AUTONOMIE_MIN_TRAJET) {
            return 'Autonomie insuffisante';
        }
        return null;
    }

    // Renseigne sur l'engin les valeurs calculées affichées par les vues (autonomie, motif de refus)
    public static function renseignerEngin(Engin $engin): Engin
    {
        $engin->setAutonomieMinutes(self::autonomieMinutes($engin->getConsommationMinute(), $engin->getNiveauBatterie()));
        $engin->setMotifRefus(self::motifRefus($engin));
        return $engin;
    }

    // Montant d'une location : tarif normal jusqu'à la durée maximale, puis tarif majoré
    // pour les minutes en dépassement. Retourne [montant total, part de surcharge].
    public static function calculerMontant(int $minutes, float $tarifMinute): array
    {
        $normales = min($minutes, self::DUREE_MAX_MINUTES);
        $retard   = max(0, $minutes - self::DUREE_MAX_MINUTES);

        $surcharge = round($retard * $tarifMinute * (self::COEF_SURCHARGE - 1), 3);
        $montant   = round(($normales + $retard) * $tarifMinute + $surcharge, 3);
        return [$montant, $surcharge];
    }

    /* ---------------- Actions (routeur) ---------------- */

    // Formulaire de location (GET) + traitement (POST)
    public function louer(): void
    {
        // Contrôle de l'identifiant de l'engin
        $idEngin = validerId($_GET['id'] ?? $_POST['id_engin'] ?? null);
        $engin   = $idEngin ? $this->trouverEngin($idEngin) : null;

        if (!$engin) {
            setFlash('erreur', "Engin introuvable ou identifiant invalide.");
            redirect('engin', 'index');
        }

        // Engin déjà loué : on indique qui l'a réservé
        if ($engin->getStatut() !== 'disponible') {
            $locataire = $this->locataireActuel($idEngin);
            setFlash('erreur', $locataire
                ? "Cet engin est déjà loué par " . $locataire . "."
                : "Cet engin n'est pas disponible.");
            redirect('engin', 'index');
        }

        // Règle métier : batterie trop faible / autonomie insuffisante pour un trajet minimum
        self::renseignerEngin($engin);
        $motif = $engin->getMotifRefus();
        if ($motif !== null) {
            setFlash('erreur', "Location impossible : " . mb_strtolower($motif) . " (" . libelleAutonomie($engin->getAutonomieMinutes()) . ").");
            redirect('engin', 'index');
        }

        $errors    = [];
        $nomClient = (string) ($_SESSION['username'] ?? '');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrfValide()) {
                setFlash('erreur', "Session expirée, veuillez réessayer.");
                redirect('engin', 'index');
            } else {
                try {
                    $this->demarrerLocation($idEngin, $nomClient);
                    setFlash('succes', "Location démarrée. Bon trajet, " . $nomClient . " !");
                    redirect('location', 'historique');
                } catch (Exception $e) {
                    setFlash('erreur', $e->getMessage());
                    redirect('engin', 'index');
                }
            }
        }

        // Le formulaire s'affiche en fenêtre modale par-dessus la liste des engins
        require_once __DIR__ . '/EnginController.php';
        (new EnginController())->afficherEngins(['vue' => __DIR__ . '/../../views/mm/front/location/form_louer.php', 'vars' => [
            'errM' => $errors, 'engin' => $engin, 'nomClient' => $nomClient,
            'dureeMaxMinutes' => self::DUREE_MAX_MINUTES, 'coefSurcharge' => self::COEF_SURCHARGE,
        ]]);
    }

    // Terminer une location (POST uniquement)
    public function terminer(): void
    {
        // GET : confirmation affichée en fenêtre modale par-dessus la liste des locations
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $id  = validerId($_GET['id_location'] ?? null);
            $loc = $id ? $this->trouverLocation($id) : null;
            if (!$loc || $loc->getStatut() !== 'en_cours' || !$this->estMaLocation($id)) {
                setFlash('erreur', "Location introuvable ou déjà terminée.");
                redirect('location', 'historique');
            }
            $this->afficherHistorique(['vue' => __DIR__ . '/../../views/mm/front/location/form_terminer.php', 'vars' => ['location' => $loc]]);
            return;
        }

        $idLocation = validerId($_POST['id_location'] ?? null);
        $nomClient  = (string) ($_SESSION['username'] ?? '');

        if (!csrfValide()) {
            setFlash('erreur', "Session expirée, veuillez réessayer.");
            redirect('location', 'historique');
        }
        if ($idLocation === null) {
            setFlash('erreur', "Identifiant de location invalide.");
            redirect('location', 'historique');
        }
        if (!$this->estMaLocation($idLocation)) {
            setFlash('erreur', "Location introuvable.");
            redirect('location', 'historique');
        }
        // nom enregistré à la location (le nom d'utilisateur a pu changer depuis)
        $nomClient = $this->trouverLocation($idLocation)->getNomClient();

        try {
            $resultat = $this->terminerLocation($idLocation, $nomClient);
            setFlash('succes', "Location de " . $nomClient . " terminée. " . resumeFinLocation($resultat));
        } catch (Exception $e) {
            setFlash('erreur', $e->getMessage());
        }

        redirect('location', 'historique');
    }

    // Suivi GPS en direct : le navigateur du client envoie sa position pendant la location (POST, réponse JSON).
    // La location est identifiée par son numéro + le nom du client (comme pour terminer une location).
    public function position(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['ok' => false, 'erreur' => "Méthode non autorisée."]);
            return;
        }

        $idLocation = validerId($_POST['id_location'] ?? null);
        $nomClient  = '';
        $latitude   = lireTexte($_POST, 'latitude');
        $longitude  = lireTexte($_POST, 'longitude');

        $erreur = null;
        if (!csrfValide()) {
            $erreur = "Session expirée, rechargez la page.";
        } elseif ($idLocation === null || !$this->estMaLocation($idLocation)) {
            $erreur = "Location introuvable.";
        } elseif ($latitude === '' || $longitude === '') {
            $erreur = "La latitude et la longitude sont obligatoires.";
        } else {
            [$erreursGps, $latitude, $longitude] = validerCoordonnees($latitude, $longitude);
            if (!empty($erreursGps)) {
                $erreur = reset($erreursGps);
            }
        }
        if ($erreur !== null) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'erreur' => $erreur]);
            return;
        }

        $nomClient = $this->trouverLocation($idLocation)->getNomClient();

        try {
            $this->enregistrerPositionLocation($idLocation, $nomClient, $latitude, $longitude);
            echo json_encode(['ok' => true, 'latitude' => (float) $latitude, 'longitude' => (float) $longitude]);
        } catch (Exception $e) {
            http_response_code(409);
            echo json_encode(['ok' => false, 'erreur' => $e->getMessage()]);
        }
    }

    // Liste de toutes les locations (avec le nom du client), filtre facultatif par nom
    public function historique(): void
    {
        $this->afficherHistorique();
    }

    // Affiche la liste ; $modal = formulaire à ouvrir en fenêtre modale par-dessus (voir includes/footer.php)
    private function afficherHistorique(?array $modal = null): void
    {
        $locations = $this->listerLocations(null, null, null, (int) $_SESSION['user_id']);

        $pageTitle   = 'Parkini TN - Micro-mobilité';
        $currentPage = 'location';
        require __DIR__ . '/../../views/mm/front/location/historique.php';
    }

    /* ---------------- Accès aux données (SQL) ---------------- */

    /**
     * Démarre une location. Retourne l'id de la location ou lève une Exception.
     */
    protected function demarrerLocation(int $idEngin, string $nomClient): int
    {
        $this->db->beginTransaction();
        try {
            // Verrou pour éviter que deux clients louent le même engin
            $engin = $this->trouverEngin($idEngin, true);

            if (!$engin) {
                throw new Exception("Engin introuvable.");
            }
            if ($engin->getStatut() === 'loue') {
                $locataire = $this->locataireActuel($idEngin);
                throw new Exception($locataire
                    ? "Cet engin est déjà loué par " . $locataire . "."
                    : "Cet engin n'est plus disponible.");
            }
            if ($engin->getStatut() !== 'disponible') {
                throw new Exception("Cet engin n'est pas disponible.");
            }
            $motif = self::motifRefus($engin);
            if ($motif !== null) {
                $autonomie = self::autonomieMinutes($engin->getConsommationMinute(), $engin->getNiveauBatterie());
                throw new Exception("Location refusée : " . mb_strtolower($motif) . " (autonomie d'environ "
                    . $autonomie . " min, minimum requis : " . self::AUTONOMIE_MIN_TRAJET . " min).");
            }

            $ins = $this->db->prepare(
                "INSERT INTO location_engin (id_engin, user_id, nom_client, date_debut, parking_depart, statut)
                 VALUES (:id_engin, :user_id, :nom_client, NOW(), :parking, 'en_cours')"
            );
            $ins->execute([':id_engin' => $idEngin, ':user_id' => (int) $_SESSION['user_id'], ':nom_client' => $nomClient, ':parking' => $engin->getNomParking()]);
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
     *  - fait baisser la batterie selon la durée (consommation de l'engin)
     *  - libère l'engin, ou le passe en "maintenance" si la batterie tombe sous BATTERIE_MIN
     *  - enregistre le parking d'arrivée (l'engin reste dans son parking)
     * Retourne un tableau : montant, surcharge, minutes, conso, batterie, maintenance, parking.
     */
    protected function terminerLocation(int $idLocation, string $nomClient): array
    {
        $this->db->beginTransaction();
        try {
            // Durée calculée par MySQL (même horloge que NOW() utilisé au démarrage)
            $stmt = $this->db->prepare(
                "SELECT l.*, e.tarif_minute, e.niveau_batterie, e.nom_parking, e.consommation_minute,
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
            $conso       = (int) round($minutes * (float) $loc['consommation_minute']);
            $niveauApres = max(0, $niveauAvant - $conso);
            $conso       = $niveauAvant - $niveauApres;
            $maintenance = $niveauApres < self::BATTERIE_MIN;

            $upd = $this->db->prepare(
                "UPDATE location_engin
                 SET date_fin = NOW(), montant = :montant, surcharge = :surcharge,
                     batterie_consommee = :conso, parking_arrivee = :arrivee, statut = 'terminee'
                 WHERE id_location = :id"
            );
            // L'engin reste dans son parking : c'est le parking d'arrivée de la location
            $parking = $loc['nom_parking'];
            $upd->execute([
                ':montant'   => $montant,
                ':surcharge' => $surcharge,
                ':conso'     => $conso,
                ':arrivee'   => $parking,
                ':id'        => $idLocation,
            ]);

            $eng = $this->db->prepare(
                "UPDATE engin SET niveau_batterie = :niveau, statut = :statut, date_position = NOW()
                 WHERE id_engin = :id"
            );
            $eng->execute([
                ':niveau'  => $niveauApres,
                ':statut'  => $maintenance ? 'maintenance' : 'disponible',
                ':id'      => $loc['id_engin'],
            ]);

            $this->db->commit();
            return [
                'montant'     => $montant,
                'surcharge'   => $surcharge,
                'minutes'     => $minutes,
                'conso'       => $conso,
                'batterie'    => $niveauApres,
                'maintenance' => $maintenance,
                'parking'     => $parking,
            ];
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    // Nom du client qui loue actuellement l'engin (null si aucune location en cours)
    // Enregistre la position GPS de l'engin loué (seulement pendant la location, pour le bon client)
    protected function enregistrerPositionLocation(int $idLocation, string $nomClient, string $latitude, string $longitude): void
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "SELECT id_engin, nom_client, statut FROM location_engin WHERE id_location = :id FOR UPDATE"
            );
            $stmt->execute([':id' => $idLocation]);
            $loc = $stmt->fetch();

            if (!$loc) {
                throw new Exception("Location introuvable.");
            }
            if ($loc['statut'] !== 'en_cours') {
                throw new Exception("Cette location est terminée : le suivi GPS est arrêté.");
            }
            if ($loc['nom_client'] !== $nomClient) {
                throw new Exception("Le nom du client ne correspond pas à cette location.");
            }

            $this->db->prepare(
                "UPDATE engin SET latitude = :lat, longitude = :lng, date_position = NOW() WHERE id_engin = :id"
            )->execute([':lat' => $latitude, ':lng' => $longitude, ':id' => $loc['id_engin']]);

            $this->db->commit();
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    protected function locataireActuel(int $idEngin): ?string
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
     * Liste des locations avec le nom du client (jointure location_engin.id_engin = engin.id_engin).
     * Filtres facultatifs : nom du client (partiel), statut de la location, type d'engin.
     * Les locations en cours viennent en premier.
     */
    protected function listerLocations(?string $filtreClient = null, ?string $statut = null, ?string $type = null, ?int $userId = null): array
    {
        $sql = "SELECT l.*, e.type, e.nom AS nom_engin, e.latitude AS engin_latitude, e.longitude AS engin_longitude,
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
        if ($userId !== null) {
            $sql .= " AND l.user_id = :uid";
            $params[':uid'] = $userId;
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
        return array_map([$this, 'hydraterLocation'], $stmt->fetchAll());
    }

    // La location appartient-elle au compte connecté ?
    private function estMaLocation(int $id): bool
    {
        $stmt = $this->db->prepare("SELECT 1 FROM location_engin WHERE id_location = :id AND user_id = :uid");
        $stmt->execute([':id' => $id, ':uid' => (int) ($_SESSION['user_id'] ?? 0)]);
        return (bool) $stmt->fetchColumn();
    }

    protected function trouverLocation(int $id): ?LocationEngin
    {
        $stmt = $this->db->prepare("SELECT * FROM location_engin WHERE id_location = :id");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ? LocationEngin::fromArray($row) : null;
    }

    // Statistiques des locations (tableau de bord)
    protected function statsLocations(): array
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

    /**
     * Locations en cours qui dépassent la durée maximale (engins peut-être oubliés ou abandonnés).
     * Les plus anciennes d'abord.
     */
    protected function listerEnRetard(): array
    {
        $sql = "SELECT l.*, e.type, e.nom AS nom_engin,
                       TIMESTAMPDIFF(SECOND, l.date_debut, NOW()) AS secondes_ecoulees
                FROM location_engin l
                JOIN engin e ON e.id_engin = l.id_engin
                WHERE l.statut = 'en_cours'
                  AND TIMESTAMPDIFF(SECOND, l.date_debut, NOW()) > " . self::seuilRetardSecondes() . "
                ORDER BY l.date_debut ASC";
        return array_map([$this, 'hydraterLocation'], $this->db->query($sql)->fetchAll());
    }

    // Seuil (en secondes) au-delà duquel une location en cours est "en retard"
    private static function seuilRetardSecondes(): int
    {
        return self::DUREE_MAX_MINUTES * 60;
    }

    // Ligne SQL -> entité, avec le dépassement de durée (en secondes) calculé ici
    private function hydraterLocation(array $row): LocationEngin
    {
        $loc = LocationEngin::fromArray($row);
        $loc->setSecondesRetard(max(0, $loc->getSecondesEcoulees() - self::seuilRetardSecondes()));
        return $loc;
    }
}
