<?php
require_once __DIR__ . '/../models/Engin.php';
require_once __DIR__ . '/../models/LocationEngin.php';

class AdminEnginController
{
    private Engin $enginModel;

    public function __construct()
    {
        $this->enginModel = new Engin();
    }

    // Liste de tous les engins (avec filtres)
    public function index(): void
    {
        $errors = [];

        $type = lireTexte($_GET, 'type');
        if ($type !== '' && !in_array($type, ['velo', 'trottinette'], true)) {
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

        $engins = $this->enginModel->getTous($type ?: null, $statut ?: null, $recherche ?: null);

        $pageTitle = 'Gestion des engins';
        $active    = 'engin';
        require __DIR__ . '/../views/back/engin/liste.php';
    }

    // Ajouter un engin (GET : formulaire, POST : traitement)
    public function ajouter(): void
    {
        $errors  = [];
        $valeurs = [
            'type' => 'velo', 'nom' => '', 'nom_parking' => '',
            'niveau_batterie' => '100', 'tarif_minute' => '', 'statut' => 'disponible',
        ];
        $statutModifiable = true;
        $engin = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrfValide()) {
                setFlash('erreur', "Session expirée, veuillez réessayer.");
                redirectAdmin('engin', 'ajouter');
            }

            [$errors, $valeurs] = validerEngin($_POST, true);

            if (empty($errors)) {
                $id = $this->enginModel->create($valeurs);
                setFlash('succes', "Engin « " . $valeurs['nom'] . " » ajouté (n° " . $id . ")." . $this->noteMaintenanceAuto($valeurs));
                redirectAdmin('engin', 'index');
            }
        }

        $pageTitle = 'Ajouter un engin';
        $active    = 'engin';
        $mode      = 'ajout';
        require __DIR__ . '/../views/back/engin/form.php';
    }

    // Modifier un engin (GET : formulaire, POST : traitement)
    public function modifier(): void
    {
        $id    = validerId($_GET['id'] ?? $_POST['id'] ?? null);
        $engin = $id ? $this->enginModel->getById($id) : false;

        if (!$engin) {
            setFlash('erreur', "Engin introuvable ou identifiant invalide.");
            redirectAdmin('engin', 'index');
        }

        // Un engin loué garde son statut (il change quand la location se termine)
        $statutModifiable = $engin['statut'] !== 'loue';
        $errors  = [];
        $valeurs = [
            'type'            => $engin['type'],
            'nom'             => $engin['nom'],
            'nom_parking'     => $engin['nom_parking'],
            'niveau_batterie' => (string) $engin['niveau_batterie'],
            'tarif_minute'    => number_format((float) $engin['tarif_minute'], 3, '.', ''),
            'statut'          => $engin['statut'],
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrfValide()) {
                setFlash('erreur', "Session expirée, veuillez réessayer.");
                redirectAdmin('engin', 'modifier', ['id' => $id]);
            }

            [$errors, $valeurs] = validerEngin($_POST, $statutModifiable);

            if (empty($errors)) {
                $this->enginModel->update($id, $valeurs);
                setFlash('succes', "Engin « " . $valeurs['nom'] . " » modifié." . $this->noteMaintenanceAuto($valeurs));
                redirectAdmin('engin', 'index');
            }
            if (!$statutModifiable) {
                $valeurs['statut'] = $engin['statut'];
            }
        }

        $pageTitle = 'Modifier un engin';
        $active    = 'engin';
        $mode      = 'edition';
        require __DIR__ . '/../views/back/engin/form.php';
    }

    // Message ajouté quand la règle "batterie faible => maintenance" a été appliquée
    private function noteMaintenanceAuto(array $valeurs): string
    {
        return !empty($valeurs['maintenance_auto'])
            ? " Batterie sous " . LocationEngin::BATTERIE_MIN . " % : l'engin a été placé automatiquement en maintenance."
            : '';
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
        $engin = $id ? $this->enginModel->getById($id) : false;

        if (!$engin) {
            setFlash('erreur', "Engin introuvable ou identifiant invalide.");
            redirectAdmin('engin', 'index');
        }
        if ($engin['statut'] === 'loue') {
            setFlash('erreur', "Impossible de supprimer « " . $engin['nom'] . " » : il est actuellement loué.");
            redirectAdmin('engin', 'index');
        }
        if ($this->enginModel->aDesLocations($id)) {
            setFlash('erreur', "Impossible de supprimer « " . $engin['nom'] . " » : il a un historique de locations. Passez-le plutôt en maintenance.");
            redirectAdmin('engin', 'index');
        }

        $this->enginModel->delete($id);
        setFlash('succes', "Engin « " . $engin['nom'] . " » supprimé.");
        redirectAdmin('engin', 'index');
    }
}
