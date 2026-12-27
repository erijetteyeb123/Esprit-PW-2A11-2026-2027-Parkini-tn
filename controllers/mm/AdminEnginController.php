<?php
require_once __DIR__ . '/EnginController.php';

// Back office des engins : réutilise les requêtes et règles du contrôleur front
class AdminEnginController extends EnginController
{
    // Liste de tous les engins (avec filtres)
    public function index(): void
    {
        $this->afficherListe();
    }

    // Affiche la liste (avec filtres) ; $modal = formulaire à ouvrir en fenêtre modale par-dessus
    private function afficherListe(?array $modal = null): void
    {
        $avecCarte = true;   // Leaflet : carte de choix de la position dans le formulaire
        $errors = [];
        $types  = $this->listerTypes();

        $type = lireTexte($_GET, 'type');
        if ($type !== '' && !in_array($type, $types, true)) {
            $errors['type'] = "Type invalide.";
            $type = '';
        }

        $statut = lireTexte($_GET, 'statut');
        if ($statut !== '' && !in_array($statut, ['disponible', 'loue', 'maintenance'], true)) {
            $errors['statut'] = "Statut invalide.";
            $statut = '';
        }

        $recherche = lireTexte($_GET, 'q');
        if ($recherche !== '') {
            if (mb_strlen($recherche) > 100) {
                $errors['q'] = "La recherche ne doit pas dépasser 100 caractères.";
                $recherche = '';
            } elseif (!preg_match("/^[\p{L}\p{N}][\p{L}\p{N} '\-\.,]*$/u", $recherche)) {
                $errors['q'] = "La recherche contient des caractères non autorisés.";
                $recherche = '';
            }
        }

        $engins = $this->listerTousLesEngins($type ?: null, $statut ?: null, $recherche ?: null);

        $pageTitle   = 'Gestion des engins';
        $currentPage = 'engin';
        require __DIR__ . '/../../views/mm/back/engin/liste.php';
    }

    // Ajouter un engin (GET : formulaire, POST : traitement)
    public function ajouter(): void
    {
        $errors  = [];
        $valeurs = [
            'type' => '', 'consommation_minute' => '1.00', 'nom' => '', 'nom_parking' => '', 'latitude' => '', 'longitude' => '',
            'niveau_batterie' => '100', 'tarif_minute' => '', 'statut' => 'disponible',
        ];
        $statutModifiable = true;
        $engin = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrfValide()) {
                setFlash('erreur', "Session expirée, veuillez réessayer.");
                redirectAdmin('engin', 'ajouter');
            }

            [$errors, $valeurs] = validerEngin($_POST, true, LocationController::BATTERIE_MIN);

            if (empty($errors)) {
                $id = $this->creerEngin($valeurs);
                setFlash('succes', "Engin « " . $valeurs['nom'] . " » ajouté (n° " . $id . ")." . $this->noteMaintenanceAuto($valeurs));
                redirectAdmin('engin', 'index');
            }
        }

        $types       = $this->listerTypes();
        $consos      = $this->consommationsParType();
        $batterieMin = LocationController::BATTERIE_MIN;
        $this->afficherListe(['vue' => __DIR__ . '/../../views/mm/back/engin/form.php', 'vars' => [
            'errM' => $errors, 'valeurs' => $valeurs, 'types' => $types, 'parkingsConnus' => $this->parkingsConnus(), 'consos' => $consos, 'batterieMin' => $batterieMin,
            'mode' => 'ajout', 'engin' => $engin, 'statutModifiable' => $statutModifiable,
        ]]);
    }

    // Modifier un engin (GET : formulaire, POST : traitement)
    public function modifier(): void
    {
        $id    = validerId($_GET['id'] ?? $_POST['id'] ?? null);
        $engin = $id ? $this->trouverEngin($id) : null;

        if (!$engin) {
            setFlash('erreur', "Engin introuvable ou identifiant invalide.");
            redirectAdmin('engin', 'index');
        }

        // Un engin loué garde son statut (il change quand la location se termine)
        $statutModifiable = $engin->getStatut() !== 'loue';
        $errors  = [];
        $valeurs = [
            'type'            => $engin->getType(),
            'consommation_minute' => number_format($engin->getConsommationMinute(), 2, '.', ''),
            'nom'             => $engin->getNom(),
            'nom_parking'     => $engin->getNomParking(),
            'latitude'        => $engin->getLatitude() !== null ? number_format((float) $engin->getLatitude(), 6, '.', '') : '',
            'longitude'       => $engin->getLongitude() !== null ? number_format((float) $engin->getLongitude(), 6, '.', '') : '',
            'niveau_batterie' => (string) $engin->getNiveauBatterie(),
            'tarif_minute'    => number_format($engin->getTarifMinute(), 3, '.', ''),
            'statut'          => $engin->getStatut(),
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrfValide()) {
                setFlash('erreur', "Session expirée, veuillez réessayer.");
                redirectAdmin('engin', 'modifier', ['id' => $id]);
            }

            [$errors, $valeurs] = validerEngin($_POST, $statutModifiable, LocationController::BATTERIE_MIN);

            if (empty($errors)) {
                $this->modifierEngin($id, $valeurs);
                setFlash('succes', "Engin « " . $valeurs['nom'] . " » modifié." . $this->noteMaintenanceAuto($valeurs));
                redirectAdmin('engin', 'index');
            }
            if (!$statutModifiable) {
                $valeurs['statut'] = $engin->getStatut();
            }
        }

        $types       = $this->listerTypes();
        $consos      = $this->consommationsParType();
        $batterieMin = LocationController::BATTERIE_MIN;
        $this->afficherListe(['vue' => __DIR__ . '/../../views/mm/back/engin/form.php', 'vars' => [
            'errM' => $errors, 'valeurs' => $valeurs, 'types' => $types, 'parkingsConnus' => $this->parkingsConnus(), 'consos' => $consos, 'batterieMin' => $batterieMin,
            'mode' => 'edition', 'engin' => $engin, 'statutModifiable' => $statutModifiable,
        ]]);
    }

    // Supprimer un engin (POST uniquement)
    public function supprimer(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirectAdmin('engin', 'index');
        }
        if (!csrfValide()) {
            setFlash('erreur', "Session expirée, veuillez réessayer.");
            redirectAdmin('engin', 'index');
        }

        $id    = validerId($_POST['id'] ?? null);
        $engin = $id ? $this->trouverEngin($id) : null;

        if (!$engin) {
            setFlash('erreur', "Engin introuvable ou identifiant invalide.");
            redirectAdmin('engin', 'index');
        }
        if ($engin->getStatut() === 'loue') {
            setFlash('erreur', "Impossible de supprimer « " . $engin->getNom() . " » : il est actuellement loué.");
            redirectAdmin('engin', 'index');
        }
        if ($this->aDesLocations($id)) {
            setFlash('erreur', "Impossible de supprimer « " . $engin->getNom() . " » : il a un historique de locations. Passez-le plutôt en maintenance.");
            redirectAdmin('engin', 'index');
        }

        $this->db->prepare("DELETE FROM engin WHERE id_engin = :id")->execute([':id' => $id]);
        setFlash('succes', "Engin « " . $engin->getNom() . " » supprimé.");
        redirectAdmin('engin', 'index');
    }

    /* ---------------- Accès aux données (SQL) et règles ---------------- */

    // Consommation (% par minute) déjà utilisée pour chaque type : aide à la saisie du formulaire
    private function consommationsParType(): array
    {
        $rows = $this->db->query(
            "SELECT type, MIN(consommation_minute) AS conso FROM engin GROUP BY type ORDER BY type"
        )->fetchAll();
        $consos = [];
        foreach ($rows as $row) {
            $consos[$row['type']] = number_format((float) $row['conso'], 2, '.', '');
        }
        return $consos;
    }

    // Message ajouté quand la règle "batterie faible => maintenance" a été appliquée
    private function noteMaintenanceAuto(array $valeurs): string
    {
        return !empty($valeurs['maintenance_auto'])
            ? " Batterie sous " . LocationController::BATTERIE_MIN . " % : l'engin a été placé automatiquement en maintenance."
            : '';
    }

    /**
     * Tous les engins (tous statuts) avec filtres facultatifs.
     * "locataire" = client de la location en cours pour un engin loué.
     */
    protected function listerTousLesEngins(?string $type = null, ?string $statut = null, ?string $recherche = null): array
    {
        $sql = self::SELECT_ENGINS . " WHERE 1 = 1";
        $params = [];
        if ($type) {
            $sql .= " AND e.type = :type";
            $params[':type'] = $type;
        }
        if ($statut) {
            $sql .= " AND e.statut = :statut";
            $params[':statut'] = $statut;
        }
        if ($recherche) {
            $sql .= " AND (e.nom LIKE :q1 OR e.nom_parking LIKE :q2)";
            $like = '%' . addcslashes($recherche, '%_\\') . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
        }
        $sql .= " ORDER BY e.id_engin DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $this->hydraterEngins($stmt->fetchAll());
    }

    // Crée un engin (la date de position est renseignée à la création)
    protected function creerEngin(array $d): int
    {
        $lat = $this->coordonnee($d['latitude'] ?? null);
        $lng = $this->coordonnee($d['longitude'] ?? null);

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO engin (type, consommation_minute, nom, nom_parking, latitude, longitude,
                                    niveau_batterie, tarif_minute, statut, date_position)
                 VALUES (:type, :conso, :nom, :parking, :lat, :lng, :batterie, :tarif, :statut, NOW())"
            );
            $stmt->execute([
                ':type'     => $d['type'],
                ':conso'    => $d['consommation_minute'],
                ':nom'      => $d['nom'],
                ':parking'  => $d['nom_parking'],
                ':lat'      => $lat,
                ':lng'      => $lng,
                ':batterie' => (int) $d['niveau_batterie'],
                ':tarif'    => $d['tarif_minute'],
                ':statut'   => $d['statut'] ?? 'disponible',
            ]);
            $id = (int) $this->db->lastInsertId();
            $this->db->commit();
            return $id;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    // Met à jour un engin ; si sa position change, la date de position est mise à jour.
    // Un engin remis "disponible" n'a plus de maintenance ouverte (motif et date effacés).
    protected function modifierEngin(int $id, array $d): void
    {
        $lat = $this->coordonnee($d['latitude'] ?? null);
        $lng = $this->coordonnee($d['longitude'] ?? null);

        $this->db->beginTransaction();
        try {
            $ancien = $this->trouverEngin($id, true);

            $sql = "UPDATE engin
                    SET type = :type, consommation_minute = :conso, nom = :nom, nom_parking = :parking,
                        latitude = :lat, longitude = :lng,
                        niveau_batterie = :batterie, tarif_minute = :tarif";
            $params = [
                ':type'     => $d['type'],
                ':conso'    => $d['consommation_minute'],
                ':nom'      => $d['nom'],
                ':parking'  => $d['nom_parking'],
                ':lat'      => $lat,
                ':lng'      => $lng,
                ':batterie' => (int) $d['niveau_batterie'],
                ':tarif'    => $d['tarif_minute'],
                ':id'       => $id,
            ];
            // Le statut n'est modifié que s'il est fourni (un engin loué garde son statut)
            if (!empty($d['statut'])) {
                $sql .= ", statut = :statut";
                $params[':statut'] = $d['statut'];
                if ($d['statut'] === 'disponible') {
                    $sql .= ", motif_maintenance = NULL, date_debut_maintenance = NULL";
                }
            }
            if ($ancien && $this->positionChangee($ancien, $d['nom_parking'], $lat, $lng)) {
                $sql .= ", date_position = NOW()";
            }
            $sql .= " WHERE id_engin = :id";
            $this->db->prepare($sql)->execute($params);
            $this->db->commit();
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    protected function aDesLocations(int $id): bool
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM location_engin WHERE id_engin = :id");
        $stmt->execute([':id' => $id]);
        return (int) $stmt->fetchColumn() > 0;
    }

    // Vrai si le parking ou les coordonnées diffèrent de l'ancienne position
    private function positionChangee(Engin $ancien, string $parking, $lat, $lng): bool
    {
        if ($ancien->getNomParking() !== $parking) {
            return true;
        }
        foreach ([[$ancien->getLatitude(), $lat], [$ancien->getLongitude(), $lng]] as [$a, $b]) {
            if (($a === null) !== ($b === null)) {
                return true;
            }
            if ($a !== null && abs((float) $a - (float) $b) > 0.0000005) {
                return true;
            }
        }
        return false;
    }
}
