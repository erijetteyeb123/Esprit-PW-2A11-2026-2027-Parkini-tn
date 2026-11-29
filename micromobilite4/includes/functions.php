<?php
function e($valeur): string
{
    return htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
}

/* ---------------------------------------------------------------
   Messages flash
   --------------------------------------------------------------- */
function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array
{
    if (isset($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

// Affiche le message flash (à appeler dans la carte de chaque vue)
function renderFlash(): void
{
    $flash = getFlash();
    if ($flash) {
        $classe = $flash['type'] === 'succes' ? 'alert-success' : 'alert-error';
        echo '<div class="alert ' . $classe . '" role="alert">' . e($flash['message']) . '</div>';
    }
}

/* ---------------------------------------------------------------
   Contrôle de saisie (côté serveur, en PHP)
   --------------------------------------------------------------- */

// Lit une valeur texte (GET/POST) : ignore les tableaux, supprime les espaces en trop
function lireTexte(array $source, string $cle): string
{
    $valeur = $source[$cle] ?? '';
    if (!is_string($valeur)) {
        return '';
    }
    return trim(preg_replace('/\s+/u', ' ', $valeur));
}

// Retourne un entier strictement positif, ou null si la valeur est invalide
function validerId($valeur): ?int
{
    if ((is_string($valeur) || is_int($valeur)) && ctype_digit((string) $valeur) && (int) $valeur > 0) {
        return (int) $valeur;
    }
    return null;
}

// Retourne un message d'erreur, ou null si le nom est valide
function validerNomClient(string $nom): ?string
{
    if ($nom === '') {
        return "Le nom est obligatoire.";
    }
    if (mb_strlen($nom) < 2) {
        return "Le nom doit contenir au moins 2 caractères.";
    }
    if (mb_strlen($nom) > 100) {
        return "Le nom ne doit pas dépasser 100 caractères.";
    }
    if (!preg_match("/^\p{L}[\p{L} '\-]*$/u", $nom)) {
        return "Le nom ne peut contenir que des lettres, des espaces, des apostrophes et des tirets.";
    }
    return null;
}

// Attributs HTML d'un champ en erreur
function attrsErreur(array $errors, string $champ): string
{
    return isset($errors[$champ]) ? ' class="has-error" aria-invalid="true"' : '';
}

// Message d'erreur placé sous un champ (id attendu par form-errors.js : <id>-error)
function messageErreur(array $errors, string $champ): string
{
    if (!isset($errors[$champ])) {
        return '';
    }
    return '<div class="field-error" id="' . e($champ) . '-error" role="alert">' . e($errors[$champ]) . '</div>';
}

/* ---------------------------------------------------------------
   Divers
   --------------------------------------------------------------- */

// Classe CSS de la jauge de batterie
function batterieClasse(int $niveau): string
{
    if ($niveau < 15) {
        return 'low';
    }
    return $niveau < 40 ? 'mid' : 'high';
}

// "environ X min d'autonomie" selon le type et le niveau de batterie
function libelleAutonomie(string $type, int $niveau): string
{
    return 'environ ' . LocationEngin::autonomieMinutes($type, $niveau) . ' min d\'autonomie';
}

// Durée en secondes -> "2 h 05 min" / "45 min"
function formaterDuree(int $secondes): string
{
    $minutes = max(0, intdiv($secondes, 60));
    $h = intdiv($minutes, 60);
    $m = $minutes % 60;
    return $h > 0 ? sprintf('%d h %02d min', $h, $m) : $m . ' min';
}

// Retard (en secondes) d'une location par rapport à la durée maximale
function dureeEnRetard(int $secondesEcoulees): int
{
    return max(0, $secondesEcoulees - LocationEngin::DUREE_MAX_MINUTES * 60);
}

// Phrase de résumé après la fin d'une location (résultat de LocationEngin::terminer)
function resumeFinLocation(array $r): string
{
    $txt = "Montant : " . number_format($r['montant'], 3) . " DT";
    if ($r['surcharge'] > 0) {
        $txt .= " (dont surcharge de retard : " . number_format($r['surcharge'], 3) . " DT)";
    }
    $txt .= ". Durée : " . $r['minutes'] . " min. Batterie : -" . $r['conso'] . " % (reste " . $r['batterie'] . " %).";
    return $txt;
}

function redirect(string $controller, string $action, array $params = []): void
{
    $params = array_merge(['controller' => $controller, 'action' => $action], $params);
    header('Location: index.php?' . http_build_query($params));
    exit;
}

/* ---------------------------------------------------------------
   Back office : CSRF, redirections, libellés
   --------------------------------------------------------------- */
function csrfToken(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrfToken()) . '">';
}

function csrfValide(): bool
{
    $token = $_POST['csrf'] ?? '';
    return is_string($token) && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

function redirectAdmin(string $controller, string $action, array $params = []): void
{
    $params = array_merge(['controller' => $controller, 'action' => $action], $params);
    header('Location: admin.php?' . http_build_query($params));
    exit;
}

function libelleType(string $type): string
{
    return $type === 'velo' ? 'Vélo' : 'Trottinette';
}

function libelleStatutEngin(string $statut): string
{
    $libelles = ['disponible' => 'Disponible', 'loue' => 'Loué', 'maintenance' => 'Maintenance'];
    return $libelles[$statut] ?? $statut;
}

/* ---------------------------------------------------------------
   Contrôle de saisie d'un engin (formulaire admin)
   Retourne [erreurs, valeurs]. Si $statutModifiable est faux (engin loué),
   le statut n'est pas modifié ("statut" vaut alors null).
   --------------------------------------------------------------- */
function validerEngin(array $source, bool $statutModifiable = true): array
{
    $errors = [];

    $type = lireTexte($source, 'type');
    if (!in_array($type, ['velo', 'trottinette'], true)) {
        $errors['type'] = "Choisissez un type : vélo ou trottinette.";
    }

    $nom = lireTexte($source, 'nom');
    if ($nom === '') {
        $errors['nom'] = "Le nom de l'engin est obligatoire.";
    } elseif (mb_strlen($nom) < 2 || mb_strlen($nom) > 100) {
        $errors['nom'] = "Le nom doit contenir entre 2 et 100 caractères.";
    } elseif (!preg_match("/^[\p{L}\p{N}][\p{L}\p{N} '\-\.]*$/u", $nom)) {
        $errors['nom'] = "Le nom contient des caractères non autorisés (lettres, chiffres, espace, ' - . seulement).";
    }

    $parking = lireTexte($source, 'nom_parking');
    if ($parking === '') {
        $errors['nom_parking'] = "Le nom du parking est obligatoire.";
    } elseif (mb_strlen($parking) < 2 || mb_strlen($parking) > 100) {
        $errors['nom_parking'] = "Le nom du parking doit contenir entre 2 et 100 caractères.";
    } elseif (!preg_match("/^[\p{L}\p{N}][\p{L}\p{N} '\-\.,]*$/u", $parking)) {
        $errors['nom_parking'] = "Le nom du parking contient des caractères non autorisés.";
    }

    $batterie = lireTexte($source, 'niveau_batterie');
    if ($batterie === '') {
        $errors['niveau_batterie'] = "Le niveau de batterie est obligatoire.";
    } elseif (!ctype_digit($batterie) || (int) $batterie > 100) {
        $errors['niveau_batterie'] = "Le niveau de batterie doit être un entier entre 0 et 100.";
    }

    $tarif = str_replace(',', '.', lireTexte($source, 'tarif_minute'));
    if ($tarif === '') {
        $errors['tarif_minute'] = "Le tarif par minute est obligatoire.";
    } elseif (!preg_match('/^\d{1,3}(\.\d{1,3})?$/', $tarif) || (float) $tarif <= 0) {
        $errors['tarif_minute'] = "Le tarif doit être un nombre positif avec 3 décimales maximum (ex : 0.250).";
    } elseif ((float) $tarif > 100) {
        $errors['tarif_minute'] = "Le tarif ne peut pas dépasser 100 DT par minute.";
    }

    $statut = null;
    if ($statutModifiable) {
        $statut = lireTexte($source, 'statut');
        if (!in_array($statut, ['disponible', 'maintenance'], true)) {
            $errors['statut'] = "Choisissez un statut : disponible ou maintenance.";
        }
    }

    // Règle métier : sous le seuil de batterie, l'engin passe automatiquement en maintenance
    $maintenanceAuto = false;
    if ($statut === 'disponible' && !isset($errors['niveau_batterie'])
        && (int) $batterie < LocationEngin::BATTERIE_MIN) {
        $statut = 'maintenance';
        $maintenanceAuto = true;
    }

    $valeurs = [
        'type'             => $type,
        'nom'              => $nom,
        'nom_parking'      => $parking,
        'niveau_batterie'  => $batterie,
        'tarif_minute'     => $tarif,
        'statut'           => $statut,
        'maintenance_auto' => $maintenanceAuto,
    ];
    return [$errors, $valeurs];
}
