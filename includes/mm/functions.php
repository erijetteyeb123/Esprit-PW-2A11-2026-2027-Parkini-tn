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
    $_SESSION['mm_flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array
{
    if (isset($_SESSION['mm_flash'])) {
        $f = $_SESSION['mm_flash'];
        unset($_SESSION['mm_flash']);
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

// Message d'erreur placé sous un champ (id attendu par form-errors.js : <id>-error ; $prefixe sert aux champs des fenêtres modales, dont les id sont préfixés par « m- »)
function messageErreur(array $errors, string $champ, string $prefixe = ''): string
{
    if (!isset($errors[$champ])) {
        return '';
    }
    return '<div class="field-error" id="' . e($prefixe . $champ) . '-error" role="alert">' . e($errors[$champ]) . '</div>';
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

// "environ X min d'autonomie" (l'autonomie en minutes est calculée par le contrôleur)
function libelleAutonomie(int $minutes): string
{
    return 'environ ' . $minutes . ' min d\'autonomie';
}

// Durée en secondes -> "2 h 05 min" / "45 min"
function formaterDuree(int $secondes): string
{
    $minutes = max(0, intdiv($secondes, 60));
    $h = intdiv($minutes, 60);
    $m = $minutes % 60;
    return $h > 0 ? sprintf('%d h %02d min', $h, $m) : $m . ' min';
}

// Phrase de résumé après la fin d'une location (résultat de LocationController::terminerLocation)
function resumeFinLocation(array $r): string
{
    $txt = "Montant : " . number_format($r['montant'], 3) . " DT";
    if ($r['surcharge'] > 0) {
        $txt .= " (dont surcharge de retard : " . number_format($r['surcharge'], 3) . " DT)";
    }
    $txt .= ". Durée : " . $r['minutes'] . " min. Battery: -" . $r['conso'] . " % (reste " . $r['batterie'] . " %).";
    return $txt;
}

function redirect(string $controller, string $action, array $params = []): void
{
    $params = array_merge(['action' => 'mm', 'c' => $controller, 'a' => $action], $params);
    header('Location: index.php?' . http_build_query($params));
    exit;
}

/* ---------------------------------------------------------------
   Back office : CSRF, redirections, libellés
   --------------------------------------------------------------- */
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

function csrfValide(): bool
{
    $token = $_POST['csrf_token'] ?? '';
    return is_string($token) && isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function redirectAdmin(string $controller, string $action, array $params = []): void
{
    $params = array_merge(['action' => 'mm_admin', 'c' => $controller, 'a' => $action], $params);
    header('Location: index.php?' . http_build_query($params));
    exit;
}

function libelleStatutEngin(string $statut): string
{
    $libelles = ['disponible' => 'Available', 'loue' => 'Rented', 'maintenance' => 'Maintenance'];
    return $libelles[$statut] ?? $statut;
}

/* ---------------------------------------------------------------
   Contrôle de saisie d'un engin (formulaire admin)
   $batterieMin : seuil de batterie (règle métier du contrôleur Location).
   Retourne [erreurs, valeurs]. Si $statutModifiable est faux (engin loué),
   le statut n'est pas modifié ("statut" vaut alors null).
   --------------------------------------------------------------- */

// Contrôle du nom d'un parking. Retourne un message d'erreur ou null.
function validerNomParking(string $parking): ?string
{
    if ($parking === '') {
        return "Le nom du parking est obligatoire.";
    }
    if (mb_strlen($parking) < 2 || mb_strlen($parking) > 100) {
        return "Le nom du parking doit contenir entre 2 et 100 caractères.";
    }
    if (!preg_match("/^[\p{L}\p{N}][\p{L}\p{N} '\-\.,]*$/u", $parking)) {
        return "Le nom du parking contient des caractères non autorisés.";
    }
    return null;
}

// Contrôle du type d'engin (texte libre : "Vélo", "Trottinette", "Gyropode XL"...). Retourne un message d'erreur ou null.
function validerType(string $type): ?string
{
    if ($type === '') {
        return "Le type de l'engin est obligatoire.";
    }
    if (mb_strlen($type) < 2 || mb_strlen($type) > 40) {
        return "Le type doit contenir entre 2 et 40 caractères.";
    }
    if (!preg_match("/^[\p{L}\p{N}][\p{L}\p{N} '\-]*$/u", $type)) {
        return "Le type ne peut contenir que des lettres, des chiffres, des espaces, ' et -.";
    }
    if (slugType($type, false) === '') {
        return "Le type doit contenir au moins une lettre ou un chiffre latin.";
    }
    return null;
}

// Identifiant CSS d'un type : "Vélo" -> "velo", "Gyropode XL" -> "gyropode-xl" (minuscules ASCII, [a-z0-9-]).
// Sans caractère latin exploitable, retourne "autre" (sauf si $defaut est faux : retourne alors '').
function slugType(string $type, bool $defaut = true): string
{
    $sansAccents = strtr(mb_strtolower($type, 'UTF-8'), [
        'à' => 'a', 'â' => 'a', 'ä' => 'a', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ö' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
        'ç' => 'c', 'œ' => 'oe',
    ]);
    $slug = trim(preg_replace('/[^a-z0-9]+/', '-', $sansAccents), '-');
    if ($slug === '') {
        return $defaut ? 'autre' : '';
    }
    return $slug;
}

// Contrôle de la consommation de batterie (% perdus par minute). Retourne [erreur|null, valeur normalisée].
function validerConsommation(string $conso): array
{
    $conso = str_replace(',', '.', $conso);
    if ($conso === '') {
        return ["La consommation de batterie est obligatoire.", $conso];
    }
    if (!preg_match('/^\d{1,3}(\.\d{1,2})?$/', $conso) || (float) $conso <= 0) {
        return ["La consommation doit être un nombre positif avec 2 décimales maximum (ex : 0.5).", $conso];
    }
    if ((float) $conso > 100) {
        return ["La consommation ne peut pas dépasser 100 % par minute.", $conso];
    }
    return [null, $conso];
}

function validerEngin(array $source, bool $statutModifiable, int $batterieMin): array
{
    $errors = [];

    $type = lireTexte($source, 'type');
    $erreurType = validerType($type);
    if ($erreurType !== null) {
        $errors['type'] = $erreurType;
    }

    [$erreurConso, $conso] = validerConsommation(lireTexte($source, 'consommation_minute'));
    if ($erreurConso !== null) {
        $errors['consommation_minute'] = $erreurConso;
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
    $erreurParking = validerNomParking($parking);
    if ($erreurParking !== null) {
        $errors['nom_parking'] = $erreurParking;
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

    [$errCoord, $lat, $lng] = validerCoordonnees(lireTexte($source, 'latitude'), lireTexte($source, 'longitude'));
    $errors += $errCoord;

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
        && (int) $batterie < $batterieMin) {
        $statut = 'maintenance';
        $maintenanceAuto = true;
    }

    $valeurs = [
        'type'                => $type,
        'consommation_minute' => $conso,
        'nom'                 => $nom,
        'nom_parking'         => $parking,
        'latitude'            => $lat,
        'longitude'           => $lng,
        'niveau_batterie'     => $batterie,
        'tarif_minute'        => $tarif,
        'statut'              => $statut,
        'maintenance_auto'    => $maintenanceAuto,
    ];
    return [$errors, $valeurs];
}

/* ---------------------------------------------------------------
   Maintenance and recharge
   --------------------------------------------------------------- */

// Contrôle d'un texte libre (description, note). Retourne un message d'erreur ou null.
function validerTexteLibre(string $texte, bool $obligatoire, string $champ): ?string
{
    if ($texte === '') {
        return $obligatoire ? $champ . " est obligatoire." : null;
    }
    if (mb_strlen($texte) < 3 || mb_strlen($texte) > 255) {
        return $champ . " doit contenir entre 3 et 255 caractères.";
    }
    if (!preg_match("/^[\p{L}\p{N}][\p{L}\p{N} '\-\.,;:!?()\/%+&°]*$/u", $texte)) {
        return $champ . " contient des caractères non autorisés.";
    }
    return null;
}

// Coordonnées GPS : les deux champs sont vides, ou les deux sont valides.
// Retourne [erreurs, latitude, longitude] (valeurs normalisées avec un point décimal).
function validerCoordonnees(string $lat, string $lng): array
{
    $errors = [];
    $lat = str_replace(',', '.', $lat);
    $lng = str_replace(',', '.', $lng);

    if ($lat === '' && $lng === '') {
        return [$errors, '', ''];
    }
    $motif = '/^-?\d{1,3}(\.\d{1,6})?$/';
    if ($lat === '') {
        $errors['latitude'] = "Saisissez aussi la latitude (ou videz la longitude).";
    } elseif (!preg_match($motif, $lat) || abs((float) $lat) > 90) {
        $errors['latitude'] = "La latitude doit être un nombre entre -90 et 90 (6 décimales maximum).";
    }
    if ($lng === '') {
        $errors['longitude'] = "Saisissez aussi la longitude (ou videz la latitude).";
    } elseif (!preg_match($motif, $lng) || abs((float) $lng) > 180) {
        $errors['longitude'] = "La longitude doit être un nombre entre -180 et 180 (6 décimales maximum).";
    }
    return [$errors, $lat, $lng];
}

// Lien vers la carte OpenStreetMap (ouverture dans un nouvel onglet)
function urlCarte($lat, $lng): string
{
    $la = number_format((float) $lat, 6, '.', '');
    $ln = number_format((float) $lng, 6, '.', '');
    return 'https://www.openstreetmap.org/?mlat=' . $la . '&mlon=' . $ln . '#map=17/' . $la . '/' . $ln;
}

// Carte intégrée (iframe OpenStreetMap, sans JavaScript)
function urlCarteIntegree($lat, $lng): string
{
    $la = (float) $lat;
    $ln = (float) $lng;
    $d  = 0.004;
    $bbox = number_format($ln - $d, 6, '.', '') . ',' . number_format($la - $d, 6, '.', '') . ','
          . number_format($ln + $d, 6, '.', '') . ',' . number_format($la + $d, 6, '.', '');
    return 'https://www.openstreetmap.org/export/embed.html?bbox=' . $bbox
         . '&layer=mapnik&marker=' . number_format($la, 6, '.', '') . ',' . number_format($ln, 6, '.', '');
}
