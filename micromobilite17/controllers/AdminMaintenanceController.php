<?php
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/LocationController.php';   // seuil de batterie (BATTERIE_MIN)

// Maintenance et recharge des engins. Tout est stocké sur l'engin :
// motif_maintenance + date_debut_maintenance (maintenance ouverte) et derniere_recharge.
// Un engin en "maintenance" SANS motif est en maintenance pour batterie faible uniquement.
class AdminMaintenanceController extends BaseController
{
    // Travaux proposés dans la liste déroulante du formulaire « Ouvrir une maintenance »
    public const TRAVAUX = [
        'Remplacement des freins',
        'Changement de pneu / crevaison',
        'Réparation de la chaîne ou de la transmission',
        'Remplacement de la batterie',
        'Réparation du moteur',
        'Réparation de l\'éclairage',
        'Réglage de la direction / du guidon',
        'Nettoyage et entretien général',
        'Contrôle de sécurité',
        'Autre intervention',
    ];

    // Vue d'ensemble : engins en maintenance et engins à batterie faible
    public function index(): void
    {
        $this->afficherListe();
    }

    // Affiche la liste ; $modal = formulaire à ouvrir en fenêtre modale par-dessus
    private function afficherListe(?array $modal = null): void
    {
        $enMaintenance   = $this->listerEnginsEnMaintenance();
        $batterieFaible  = $this->listerBatterieFaible();
        $batterieMin     = LocationController::BATTERIE_MIN;

        $pageTitle   = 'Maintenance et recharge';
        $currentPage = 'maintenance';
        require __DIR__ . '/../views/back/maintenance/liste.php';
    }

    // Ouvrir une maintenance (GET : formulaire, POST : traitement)
    public function ouvrir(): void
    {
        $errors = [];
        // Un engin loué ou déjà en maintenance (motif saisi) n'est pas proposé
        $engins = array_values(array_filter(
            $this->listerEngins(),
            fn($e) => $e->getStatut() !== 'loue' && $e->getMotifMaintenance() === null
        ));
        $valeurs = [
            'id_engin'    => (string) (validerId($_GET['id_engin'] ?? null) ?? ''),
            'description' => '',
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrfValide()) {
                setFlash('erreur', "Session expirée, veuillez réessayer.");
                redirectAdmin('maintenance', 'ouvrir');
            }

            $idEngin     = validerId($_POST['id_engin'] ?? null);
            $description = lireTexte($_POST, 'description');
            $valeurs = ['id_engin' => (string) ($idEngin ?? ''), 'description' => $description];

            $ids = array_map(fn($e) => $e->getIdEngin(), $engins);
            if ($idEngin === null || !in_array($idEngin, $ids, true)) {
                $errors['id_engin'] = "Choisissez un engin dans la liste (un engin loué ou déjà en maintenance ne peut pas être mis en maintenance).";
            }
            if ($description === '') {
                $errors['description'] = "Choisissez les travaux à effectuer dans la liste.";
            } elseif (!in_array($description, self::TRAVAUX, true)) {
                $errors['description'] = "Travaux invalides : choisissez une option de la liste.";
            }

            if (empty($errors)) {
                try {
                    $this->ouvrirMaintenance($idEngin, $description);
                    setFlash('succes', "Maintenance ouverte : l'engin est passé en maintenance.");
                    redirectAdmin('maintenance', 'index');
                } catch (Exception $e) {
                    $errors['id_engin'] = $e->getMessage();
                }
            }
        }

        $this->afficherListe(['vue' => __DIR__ . '/../views/back/maintenance/form_ouvrir.php', 'vars' => [
            'errM' => $errors, 'valeurs' => $valeurs, 'engins' => $engins, 'travaux' => self::TRAVAUX,
        ]]);
    }

    // Recharger la batterie d'un engin (GET : formulaire, POST : traitement)
    public function recharger(): void
    {
        $errors = [];
        // Un engin loué ne peut pas être rechargé, et un engin plein n'en a pas besoin
        $engins = array_values(array_filter(
            $this->listerEngins(),
            fn($e) => $e->getStatut() !== 'loue' && $e->getNiveauBatterie() < 100
        ));
        $valeurs = [
            'id_engin'     => (string) (validerId($_GET['id_engin'] ?? null) ?? ''),
            'niveau_cible' => '100',
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrfValide()) {
                setFlash('erreur', "Session expirée, veuillez réessayer.");
                redirectAdmin('maintenance', 'recharger');
            }

            $idEngin = validerId($_POST['id_engin'] ?? null);
            $niveau  = lireTexte($_POST, 'niveau_cible');
            $valeurs = ['id_engin' => (string) ($idEngin ?? ''), 'niveau_cible' => $niveau];

            $ids = array_map(fn($e) => $e->getIdEngin(), $engins);
            if ($idEngin === null || !in_array($idEngin, $ids, true)) {
                $errors['id_engin'] = "Choisissez un engin à recharger dans la liste.";
            }
            if ($niveau === '') {
                $errors['niveau_cible'] = "Le niveau cible est obligatoire.";
            } elseif (!ctype_digit($niveau) || (int) $niveau < 1 || (int) $niveau > 100) {
                $errors['niveau_cible'] = "Le niveau cible doit être un entier entre 1 et 100.";
            }

            if (empty($errors)) {
                try {
                    $r = $this->rechargerBatterie($idEngin, (int) $niveau);
                    setFlash('succes', "« " . $r['nom'] . " » rechargé de " . $r['avant'] . " % à " . $r['apres'] . " %."
                        . ($r['remis_disponible'] ? " L'engin est de nouveau disponible." : ''));
                    redirectAdmin('maintenance', 'index');
                } catch (Exception $e) {
                    $errors['niveau_cible'] = $e->getMessage();
                }
            }
        }

        $this->afficherListe(['vue' => __DIR__ . '/../views/back/maintenance/form_recharge.php', 'vars' => [
            'errM' => $errors, 'valeurs' => $valeurs, 'engins' => $engins, 'batterieMin' => LocationController::BATTERIE_MIN,
        ]]);
    }

    // Terminer la maintenance d'un engin (GET : formulaire avec note facultative, POST : traitement)
    public function terminer(): void
    {
        $id    = validerId($_GET['id'] ?? $_POST['id'] ?? null);
        $engin = $id ? $this->trouverEngin($id) : null;

        if (!$engin || $engin->getStatut() !== 'maintenance' || $engin->getMotifMaintenance() === null) {
            setFlash('erreur', "Maintenance introuvable ou déjà terminée.");
            redirectAdmin('maintenance', 'index');
        }

        $errors = [];
        $note   = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrfValide()) {
                setFlash('erreur', "Session expirée, veuillez réessayer.");
                redirectAdmin('maintenance', 'terminer', ['id' => $id]);
            }

            $note = lireTexte($_POST, 'note_fin');
            $erreurNote = validerTexteLibre($note, false, "La note");
            if ($erreurNote !== null) {
                $errors['note_fin'] = $erreurNote;
            } else {
                try {
                    $r = $this->terminerMaintenance($id);
                    if ($r['statut'] === 'disponible') {
                        setFlash('succes', "Maintenance terminée : « " . $r['nom'] . " » est de nouveau disponible."
                            . ($note !== '' ? " Note : " . $note : ''));
                    } else {
                        setFlash('erreur', "Maintenance terminée, mais la batterie de « " . $r['nom'] . " » est à "
                            . $r['batterie'] . " % (sous " . LocationController::BATTERIE_MIN . " %) : l'engin reste en maintenance, rechargez-le.");
                    }
                    redirectAdmin('maintenance', 'index');
                } catch (Exception $e) {
                    setFlash('erreur', $e->getMessage());
                    redirectAdmin('maintenance', 'index');
                }
            }
        }

        $this->afficherListe(['vue' => __DIR__ . '/../views/back/maintenance/form_terminer.php', 'vars' => [
            'errM' => $errors, 'engin' => $engin, 'note' => $note, 'batterieMin' => LocationController::BATTERIE_MIN,
        ]]);
    }

    /* ---------------- Accès aux données (SQL) et règles ---------------- */

    // Tous les engins (pour les listes déroulantes des formulaires)
    private function listerEngins(): array
    {
        $rows = $this->db->query("SELECT * FROM engin ORDER BY id_engin DESC")->fetchAll();
        return array_map([Engin::class, 'fromArray'], $rows);
    }

    // Engins en maintenance (avec ou sans motif), les maintenances ouvertes en premier
    private function listerEnginsEnMaintenance(): array
    {
        $rows = $this->db->query(
            "SELECT * FROM engin WHERE statut = 'maintenance'
             ORDER BY (motif_maintenance IS NOT NULL) DESC, date_debut_maintenance DESC, id_engin DESC"
        )->fetchAll();
        return array_map([Engin::class, 'fromArray'], $rows);
    }

    // Engins dont la batterie est sous le seuil (quel que soit leur statut)
    private function listerBatterieFaible(): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM engin WHERE niveau_batterie < :seuil ORDER BY niveau_batterie ASC, nom"
        );
        $stmt->execute([':seuil' => LocationController::BATTERIE_MIN]);
        return array_map([Engin::class, 'fromArray'], $stmt->fetchAll());
    }

    /**
     * Ouvre une maintenance : l'engin passe en "maintenance" avec un motif et une date de début
     * (impossible s'il est loué ou s'il a déjà une maintenance ouverte).
     */
    private function ouvrirMaintenance(int $idEngin, string $description): void
    {
        $this->db->beginTransaction();
        try {
            $engin = $this->verrouillerEngin($idEngin);
            if ($engin->getStatut() === 'loue') {
                throw new Exception("Impossible : « " . $engin->getNom() . " » est actuellement loué.");
            }
            if ($engin->getMotifMaintenance() !== null) {
                throw new Exception("Une maintenance est déjà en cours pour « " . $engin->getNom() . " ».");
            }

            $this->db->prepare(
                "UPDATE engin SET statut = 'maintenance', motif_maintenance = :motif, date_debut_maintenance = NOW()
                 WHERE id_engin = :id"
            )->execute([':motif' => $description, ':id' => $idEngin]);

            $this->db->commit();
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Termine la maintenance : motif et date de début sont effacés. L'engin redevient "disponible"
     * si sa batterie est suffisante, sinon il reste en "maintenance" jusqu'à une recharge.
     * Retourne : nom, statut final de l'engin, niveau de batterie.
     */
    private function terminerMaintenance(int $idEngin): array
    {
        $this->db->beginTransaction();
        try {
            $engin = $this->verrouillerEngin($idEngin);
            if ($engin->getStatut() !== 'maintenance' || $engin->getMotifMaintenance() === null) {
                throw new Exception("Cette maintenance n'est plus en cours.");
            }

            $niveau = $engin->getNiveauBatterie();
            $statut = $niveau >= LocationController::BATTERIE_MIN ? 'disponible' : 'maintenance';
            $this->db->prepare(
                "UPDATE engin SET statut = :s, motif_maintenance = NULL, date_debut_maintenance = NULL
                 WHERE id_engin = :id"
            )->execute([':s' => $statut, ':id' => $idEngin]);

            $this->db->commit();
            return ['nom' => $engin->getNom(), 'statut' => $statut, 'batterie' => $niveau];
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Recharge la batterie d'un engin jusqu'à $niveauCible (%). Impossible si l'engin est loué.
     * Si l'engin était en maintenance uniquement à cause d'une batterie faible (pas de motif)
     * et que le niveau atteint le seuil, il redevient "disponible".
     * Retourne : nom, avant, apres, statut final, remis_disponible.
     */
    private function rechargerBatterie(int $idEngin, int $niveauCible): array
    {
        $this->db->beginTransaction();
        try {
            $engin = $this->verrouillerEngin($idEngin);
            if ($engin->getStatut() === 'loue') {
                throw new Exception("Impossible : « " . $engin->getNom() . " » est actuellement loué.");
            }
            $avant = $engin->getNiveauBatterie();
            if ($niveauCible > 100) {
                throw new Exception("Le niveau cible ne peut pas dépasser 100 %.");
            }
            if ($niveauCible <= $avant) {
                throw new Exception("Le niveau cible doit être supérieur au niveau actuel (" . $avant . " %).");
            }

            $statut = $engin->getStatut();
            $remis  = false;
            if ($statut === 'maintenance' && $niveauCible >= LocationController::BATTERIE_MIN
                && $engin->getMotifMaintenance() === null) {
                $statut = 'disponible';
                $remis  = true;
            }

            $this->db->prepare(
                "UPDATE engin SET niveau_batterie = :n, statut = :s, derniere_recharge = NOW() WHERE id_engin = :id"
            )->execute([':n' => $niveauCible, ':s' => $statut, ':id' => $idEngin]);

            $this->db->commit();
            return ['nom' => $engin->getNom(), 'avant' => $avant, 'apres' => $niveauCible, 'statut' => $statut, 'remis_disponible' => $remis];
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    // Lit un engin en verrouillant sa ligne (transaction en cours)
    private function verrouillerEngin(int $idEngin): Engin
    {
        $engin = $this->trouverEngin($idEngin, true);
        if (!$engin) {
            throw new Exception("Engin introuvable.");
        }
        return $engin;
    }
}
