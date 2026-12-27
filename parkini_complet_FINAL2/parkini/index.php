<?php
declare(strict_types=1);

// 1. Configuration sécurisée de la session
ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
// ini_set('session.cookie_secure', '1'); // à activer si HTTPS
session_start();

// 2. Expiration par inactivité (30 min)
$sessionLifetime = 1800;
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $sessionLifetime)) {
    $_SESSION = [];
    session_destroy();
    session_start();
}
$_SESSION['last_activity'] = time();

// 3. En-têtes HTTP de sécurité
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; connect-src 'self' blob:; media-src 'self'");

// 4. Contrôleur
require_once __DIR__ . '/includes/url_helper.php';
require_once __DIR__ . '/controllers/AuthController.php';
$authController = new AuthController();
require_once __DIR__ . '/controllers/UserController.php';
$userController = new UserController();
require_once __DIR__ . '/controllers/ParkingController.php';
$parkingController = new ParkingController();
require_once __DIR__ . '/controllers/ReservationController.php';
$reservationController = new ReservationController();
require_once __DIR__ . '/controllers/PaymentController.php';
$paymentController = new PaymentController($reservationController);
require_once __DIR__ . '/controllers/EntretienController.php';
$entretienController = new EntretienController();
require_once __DIR__ . '/controllers/AuditController.php';
$auditController = new AuditController();
require_once __DIR__ . '/controllers/SubscriptionController.php';
$subscriptionController = new SubscriptionController();
require_once __DIR__ . '/includes/subscription_helpers.php';
require_once __DIR__ . '/includes/mm/router.php';

/** Nom de la place sur le plan du parking (ex. A12), '' si le parking n'a pas de plan : ajouté au texte du QR code. */
function slot_label(ParkingController $pc, ReservationModel $r): string
{
    $pk   = $pc->findById($r->getIdParking());
    $plan = $pk ? $pk->getPlan() : null;
    foreach (($plan['slots'] ?? []) as $sl) {
        if ($sl['n'] === $r->getNumeroPlace()) {
            return (string) $sl['l'];
        }
    }
    return '';
}

// 5. Routage
$action = $_GET['action'] ?? 'home';

switch ($action) {

    case 'home':
        if (AuthController::isAuthenticated()) {
            header('Location: index.php?action=' . (($_SESSION['role'] ?? '') === 'admin' ? 'admin' : 'dashboard'));
            exit;
        }
        require __DIR__ . '/views/home.php'; // page d'accueil pour les visiteurs
        break;

    case 'register':
        if (AuthController::isAuthenticated()) {
            header('Location: index.php?action=dashboard');
            exit;
        }
        $errors = [];
        $old = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $authController->register($_POST);
            $old = ['username' => $_POST['username'] ?? '', 'email' => $_POST['email'] ?? '',
                    'nom' => $_POST['nom'] ?? '', 'prenom' => $_POST['prenom'] ?? '', 'tel' => $_POST['tel'] ?? ''];
            if (empty($errors)) {
                header('Location: index.php?action=login&registered=1');
                exit;
            }
        }
        $csrfToken = $authController->getCsrfToken();
        require __DIR__ . '/views/register.php';
        break;

    case 'login':
        if (AuthController::isAuthenticated()) {
            header('Location: index.php?action=dashboard');
            exit;
        }
        $errors = [];
        $old = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $authController->login($_POST);
            $old = ['email' => $_POST['email'] ?? ''];
            if (empty($errors)) {
                $redirect = ($_SESSION['role'] ?? '') === 'admin' ? 'admin' : 'dashboard';
                header('Location: index.php?action=' . $redirect);
                exit;
            }
        }
        $csrfToken = $authController->getCsrfToken();
        require __DIR__ . '/views/login.php';
        break;

    case 'forgot_password':
        if (AuthController::isAuthenticated()) {
            header('Location: index.php?action=dashboard');
            exit;
        }
        $errors = [];
        $old = [];
        $sent = false;
        $debugLink = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $res = $authController->requestPasswordReset($_POST);
            $errors = $res['errors'];
            $old = ['email' => $_POST['email'] ?? ''];
            if (empty($errors)) {
                $sent = true;
                $debugLink = $res['debug_link'];
            }
        }
        $csrfToken = $authController->getCsrfToken();
        require __DIR__ . '/views/forgot_password.php';
        break;

    case 'reset_password':
        if (AuthController::isAuthenticated()) {
            header('Location: index.php?action=dashboard');
            exit;
        }
        $token = (string) ($_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['token'] ?? '') : ($_GET['token'] ?? ''));
        $tokenValid = $authController->validateResetToken($token) !== null;
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $authController->resetPassword($token, $_POST);
            if (empty($errors)) {
                header('Location: index.php?action=login&reset=1');
                exit;
            }
            $tokenValid = $authController->validateResetToken($token) !== null;
        }
        $csrfToken = $authController->getCsrfToken();
        require __DIR__ . '/views/reset_password.php';
        break;

    case 'profile':
        AuthController::requireAuth();
        $user = $authController->findById((int) $_SESSION['user_id']);
        if (!$user) {
            $authController->logout();
            header('Location: index.php?action=login');
            exit;
        }
        $errors = [];
        $pwdErrors = [];
        $avatarErrors = [];
        $old = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $authController->updateProfile($user->getId(), $_POST);
            $old = ['username' => $_POST['username'] ?? '', 'email' => $_POST['email'] ?? '',
                    'nom' => $_POST['nom'] ?? '', 'prenom' => $_POST['prenom'] ?? '', 'tel' => $_POST['tel'] ?? ''];
            if (empty($errors)) {
                header('Location: index.php?action=profile&updated=1');
                exit;
            }
        }
        $csrfToken = $authController->getCsrfToken();
        require __DIR__ . '/views/profile.php';
        break;

    case 'upload_avatar':
    case 'remove_avatar':
        AuthController::requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?action=profile');
            exit;
        }
        $user = $authController->findById((int) $_SESSION['user_id']);
        if (!$user) {
            $authController->logout();
            header('Location: index.php?action=login');
            exit;
        }
        $avatarErrors = ($action === 'upload_avatar')
            ? $authController->uploadAvatar($user->getId(), $_POST, $_FILES)
            : $authController->removeAvatar($user->getId(), $_POST);
        if (empty($avatarErrors)) {
            header('Location: index.php?action=profile&avatar_updated=' . ($action === 'upload_avatar' ? '1' : '2'));
            exit;
        }
        $errors = [];
        $pwdErrors = [];
        $old = [];
        $user = $authController->findById($user->getId());
        $csrfToken = $authController->getCsrfToken();
        require __DIR__ . '/views/profile.php';
        break;

    case 'change_password':
        AuthController::requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?action=profile');
            exit;
        }
        $user = $authController->findById((int) $_SESSION['user_id']);
        if (!$user) {
            $authController->logout();
            header('Location: index.php?action=login');
            exit;
        }
        $pwdErrors = $authController->changePassword($user->getId(), $_POST);
        if (empty($pwdErrors)) {
            header('Location: index.php?action=profile&pwd_changed=1');
            exit;
        }
        $errors = [];
        $old = [];
        $csrfToken = $authController->getCsrfToken();
        require __DIR__ . '/views/profile.php';
        break;

    case 'logout':
        $authController->logout();
        header('Location: index.php?action=login');
        exit;

    // Frontoffice (role user)
    case 'dashboard':
        AuthController::requireAuth();
        $user = $authController->findById((int) $_SESSION['user_id']);
        if (!$user) {
            $authController->logout();
            header('Location: index.php?action=login');
            exit;
        }
        require __DIR__ . '/views/user_space.php';
        break;

    // Backoffice (role admin uniquement)
    case 'admin':
        AuthController::requireRole('admin');
        $user         = $authController->findById((int) $_SESSION['user_id']);
        $allUsers     = $authController->getAllUsers();
        $totalUsers   = $authController->countAllUsers();
        $totalAdmins  = $authController->countByRole('admin');
        $totalRegular = $authController->countByRole('user');
        $totalParkings = $parkingController->countAll();
        $resaStats     = $reservationController->stats();
        $resaCharts    = $reservationController->chartStats();
        $parkingCharts = $parkingController->countByStatut();
        $vpStats       = $paymentController->stats();          // paiements virtuels (SUCCESS / FAILED)
        $vpTransactions = $paymentController->getRecent(100);
        require __DIR__ . '/views/admin_space.php';
        break;
case 'users':
        AuthController::requireRole('admin');
        $user      = $authController->findById((int) $_SESSION['user_id']);
        $users     = $userController->getAll();
        $csrfToken = $userController->getCsrfToken();
        $flash     = UserController::pullFlash();
        require __DIR__ . '/views/users_list.php';
        break;

    case 'user_show':
        AuthController::requireRole('admin');
        $user   = $authController->findById((int) $_SESSION['user_id']);
        $target = $userController->findById((int) ($_GET['id'] ?? 0));
        if (!$target) {
            UserController::flash('error', 'User not found.');
            header('Location: index.php?action=users');
            exit;
        }
        require __DIR__ . '/views/users_show.php';
        break;

    case 'user_create':
        // Ajout : le formulaire est une modale de la liste (même fenêtre) ; on réaffiche la liste avec les erreurs éventuelles
        AuthController::requireRole('admin');
        $user   = $authController->findById((int) $_SESSION['user_id']);
        $errors = [];
        $old    = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $userController->create($_POST);
            if (empty($errors)) {
                UserController::flash('success', 'User created successfully.');
                header('Location: index.php?action=users');
                exit;
            }
            $old = ['username' => $_POST['username'] ?? '', 'email' => $_POST['email'] ?? '', 'role' => $_POST['role'] ?? 'user',
                    'nom' => $_POST['nom'] ?? '', 'prenom' => $_POST['prenom'] ?? '', 'tel' => $_POST['tel'] ?? ''];
        }
        $modalOpen = true;
        $users     = $userController->getAll();
        $csrfToken = $userController->getCsrfToken();
        $flash     = null;
        require __DIR__ . '/views/users_list.php';
        break;

    case 'user_edit':
        AuthController::requireRole('admin');
        $user   = $authController->findById((int) $_SESSION['user_id']);
        $id     = (int) ($_GET['id'] ?? 0);
        $target = $userController->findById($id);
        if (!$target) {
            UserController::flash('error', 'User not found.');
            header('Location: index.php?action=users');
            exit;
        }
        $errors = [];
        $old    = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $userController->update($id, $_POST);
            $old = ['username' => $_POST['username'] ?? '', 'email' => $_POST['email'] ?? '', 'role' => $_POST['role'] ?? 'user',
                    'nom' => $_POST['nom'] ?? '', 'prenom' => $_POST['prenom'] ?? '', 'tel' => $_POST['tel'] ?? ''];
            if (empty($errors)) {
                UserController::flash('success', 'User updated successfully.');
                header('Location: index.php?action=users');
                exit;
            }
        }
        $csrfToken = $userController->getCsrfToken();
        require __DIR__ . '/views/users_form.php';
        break;

    case 'user_delete':
        AuthController::requireRole('admin');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            die('Method not allowed.');
        }
        $errors = $userController->delete((int) ($_POST['id'] ?? 0), $_POST);
        UserController::flash(empty($errors) ? 'success' : 'error', empty($errors) ? 'User deleted.' : $errors[0]);
        header('Location: index.php?action=users');
        exit;

    // ================= MODULE 3 : Parkings & Réservations =================
    // ---- Backoffice : parkings (CRUD) ----
    case 'parkings':
        AuthController::requireRole('admin');
        $user      = $authController->findById((int) $_SESSION['user_id']);
        $parkings  = $parkingController->getAll();
        $csrfToken = $parkingController->getCsrfToken();
        $flash     = UserController::pullFlash();
        require __DIR__ . '/views/parkings_list.php';
        break;

    case 'parking_create':
    case 'parking_edit':
        AuthController::requireRole('admin');
        // Ajout : le formulaire est une modale de la liste (même fenêtre) ; on réaffiche la liste avec les erreurs éventuelles
        if ($action === 'parking_create') {
            $user   = $authController->findById((int) $_SESSION['user_id']);
            $errors = [];
            $old    = [];
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $errors = $parkingController->create($_POST);
                if (empty($errors)) {
                    UserController::flash('success', 'Parking créé avec succès.');
                    header('Location: index.php?action=parkings');
                    exit;
                }
                $old = [
                    'nom' => $_POST['nom'] ?? '', 'adresse' => $_POST['adresse'] ?? '',
                    'nombre_places' => $_POST['nombre_places'] ?? '', 'tarif_horaire' => $_POST['tarif_horaire'] ?? '',
                    'statut' => $_POST['statut'] ?? 'ouvert',
                ];
            }
            $modalOpen = true;
            $parkings  = $parkingController->getAll();
            $csrfToken = $parkingController->getCsrfToken();
            $flash     = null;
            require __DIR__ . '/views/parkings_list.php';
            break;
        }
        $user   = $authController->findById((int) $_SESSION['user_id']);
        $id     = (int) ($_GET['id'] ?? 0);
        $target = null;
        if ($action === 'parking_edit') {
            $target = $parkingController->findById($id);
            if (!$target) {
                UserController::flash('error', 'Parking introuvable.');
                header('Location: index.php?action=parkings');
                exit;
            }
        }
        $errors = [];
        $old    = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $target ? $parkingController->update($id, $_POST) : $parkingController->create($_POST);
            $old = [
                'nom' => $_POST['nom'] ?? '', 'adresse' => $_POST['adresse'] ?? '',
                'nombre_places' => $_POST['nombre_places'] ?? '', 'tarif_horaire' => $_POST['tarif_horaire'] ?? '',
                'statut' => $_POST['statut'] ?? 'ouvert',
            ];
            if (empty($errors)) {
                UserController::flash('success', $target ? 'Parking modifié avec succès.' : 'Parking créé avec succès.');
                header('Location: index.php?action=parkings');
                exit;
            }
        }
        $csrfToken = $parkingController->getCsrfToken();
        require __DIR__ . '/views/parkings_form.php';
        break;

    case 'parking_delete':
        AuthController::requireRole('admin');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            die('Method not allowed.');
        }
        $errors = $parkingController->delete((int) ($_POST['id'] ?? 0), $_POST);
        UserController::flash(empty($errors) ? 'success' : 'error', empty($errors) ? 'Parking supprimé.' : $errors[0]);
        header('Location: index.php?action=parkings');
        exit;

    // ---- Backoffice : réservations (CRUD, jointure avec parkings) ----
    case 'reservations':
        AuthController::requireRole('admin');
        $user         = $authController->findById((int) $_SESSION['user_id']);
        $fStatut      = (string) ($_GET['statut'] ?? '');
        $fQ           = trim((string) ($_GET['q'] ?? ''));
        $reservations = $reservationController->getAll($fStatut, $fQ);
        $parkings     = $parkingController->getAll(); // liste du formulaire d'ajout (modale)
        $csrfToken    = $reservationController->getCsrfToken();
        $flash        = UserController::pullFlash();
        require __DIR__ . '/views/reservations_list.php';
        break;

    case 'reservation_create':
    case 'reservation_edit':
        AuthController::requireRole('admin');
        // Ajout : le formulaire est une modale de la liste (même fenêtre) ; on réaffiche la liste avec les erreurs éventuelles
        if ($action === 'reservation_create') {
            $user   = $authController->findById((int) $_SESSION['user_id']);
            $errors = [];
            $old    = [];
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $errors = $reservationController->create($_POST, false);
                if (empty($errors)) {
                    UserController::flash('success', 'Réservation créée.');
                    header('Location: index.php?action=reservations');
                    exit;
                }
                $old = [
                    'id_parking' => $_POST['id_parking'] ?? '', 'nom_client' => $_POST['nom_client'] ?? '',
                    'numero_place' => $_POST['numero_place'] ?? '', 'date_debut' => $_POST['date_debut'] ?? '',
                    'date_fin' => $_POST['date_fin'] ?? '', 'mode_paiement' => $_POST['mode_paiement'] ?? 'carte',
                    'statut_paiement' => $_POST['statut_paiement'] ?? 'en_attente',
                ];
            }
            $modalOpen    = true;
            $parkings     = $parkingController->getAll();
            $fStatut      = '';
            $fQ           = '';
            $reservations = $reservationController->getAll();
            $csrfToken    = $reservationController->getCsrfToken();
            $flash        = null;
            require __DIR__ . '/views/reservations_list.php';
            break;
        }
        $user   = $authController->findById((int) $_SESSION['user_id']);
        $id     = (int) ($_GET['id'] ?? 0);
        $target = null;
        if ($action === 'reservation_edit') {
            $target = $reservationController->findById($id);
            if (!$target) {
                UserController::flash('error', 'Réservation introuvable.');
                header('Location: index.php?action=reservations');
                exit;
            }
        }
        $parkings = $parkingController->getAll();
        $errors = [];
        $old    = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $target ? $reservationController->update($id, $_POST) : $reservationController->create($_POST, false);
            $old = [
                'id_parking' => $_POST['id_parking'] ?? '', 'nom_client' => $_POST['nom_client'] ?? '',
                'numero_place' => $_POST['numero_place'] ?? '', 'date_debut' => $_POST['date_debut'] ?? '',
                'date_fin' => $_POST['date_fin'] ?? '', 'mode_paiement' => $_POST['mode_paiement'] ?? 'carte',
                'statut_paiement' => $_POST['statut_paiement'] ?? 'en_attente',
            ];
            if (empty($errors)) {
                UserController::flash('success', $target ? 'Réservation modifiée.' : 'Réservation créée.');
                header('Location: index.php?action=reservations');
                exit;
            }
        }
        $csrfToken = $reservationController->getCsrfToken();
        require __DIR__ . '/views/reservations_form.php';
        break;

    case 'reservation_cancel':
        AuthController::requireRole('admin');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            die('Method not allowed.');
        }
        $res = $reservationController->cancel((int) ($_POST['id'] ?? 0), $_POST);
        UserController::flash(empty($res['errors']) ? 'success' : 'error', empty($res['errors']) ? $res['message'] : $res['errors'][0]);
        header('Location: index.php?action=reservations');
        exit;

    case 'reservation_delete':
        AuthController::requireRole('admin');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            die('Method not allowed.');
        }
        $errors = $reservationController->delete((int) ($_POST['id'] ?? 0), $_POST);
        UserController::flash(empty($errors) ? 'success' : 'error', empty($errors) ? 'Réservation supprimée.' : $errors[0]);
        header('Location: index.php?action=reservations');
        exit;

    // ---- Frontoffice (utilisateur connecté) ----
    case 'parkings_front':
        AuthController::requireAuth();
        $q             = trim((string) ($_GET['q'] ?? ''));
        $onlyAvailable = !empty($_GET['dispo']);
        $parkings      = $parkingController->search($q, $onlyAvailable);
        $enginsDispo   = mm_engins_par_parking();
        $ratings       = $parkingController->getRatings();
        $flash         = UserController::pullFlash();
        require __DIR__ . '/views/parkings_front.php';
        break;

    case 'reservation_new':
        AuthController::requireAuth();
        $username = (string) ($_SESSION['username'] ?? '');
        $parkings = $parkingController->search();
        $errors   = [];
        $old      = ['id_parking' => $_GET['id_parking'] ?? ''];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Date et heure sont deux champs indépendants : on les recompose en « Y-m-dTH:i » pour le contrôleur (secours sans JavaScript)
            foreach (['date_debut', 'date_fin'] as $f) {
                $d = trim((string) ($_POST[$f . '_d'] ?? '')); $h = trim((string) ($_POST[$f . '_h'] ?? ''));
                if ($d !== '' && $h !== '') { $_POST[$f] = $d . 'T' . $h; }
                elseif (isset($_POST[$f . '_d']) || isset($_POST[$f . '_h'])) { $_POST[$f] = ''; }
            }
            // Seuls les 3 parkings affichés sont réservables
            $okIds = array_map(fn($pk) => (string) $pk->getId(), $parkings);
            if (!in_array((string) ($_POST['id_parking'] ?? ''), $okIds, true)) { $_POST['id_parking'] = ''; }
            $errors = $reservationController->create($_POST, true);
            $old = [
                'id_parking' => $_POST['id_parking'] ?? '', 'numero_place' => $_POST['numero_place'] ?? '',
                'date_debut' => $_POST['date_debut'] ?? '', 'date_fin' => $_POST['date_fin'] ?? '',
                'mode_paiement' => $_POST['mode_paiement'] ?? 'carte',
            ];
            if (empty($errors)) {
                // Réservation confirmée : on reste dans la page de réservation, qui affiche le plan du parking
                // avec le chemin ENTRÉE -> place (mode guidage). Le reçu (carte) reste accessible depuis cette page.
                $newR = $reservationController->findById($reservationController->getLastId());
                if (($_POST['mode_paiement'] ?? '') === 'carte' && $newR && $newR->getTicketToken() !== null) {
                    // Paiement en ligne : la place est réservée (rouge) pendant CARD_HOLD_MINUTES ; la facture s'ouvre pour régler par paiement virtuel
                    UserController::flash('success', 'Place réservée pendant ' . CARD_HOLD_MINUTES . ' minutes : réglez la facture pour confirmer la réservation.');
                    header('Location: index.php?action=pay&t=' . rawurlencode($newR->getTicketToken()));
                    exit;
                }
                UserController::flash('success', 'Réservation confirmée ! Paiement en espèces à régler sur place.');
                header('Location: index.php?action=reservation_new&guide=' . $reservationController->getLastId());
                exit;
            }
        }
        // Mode guidage : plan + chemin pour une réservation active (propriétaire ou administrateur)
        $guide = null;
        $flash = null;
        if (isset($_GET['guide']) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
            $g = $reservationController->findById((int) $_GET['guide']);
            $isAdminUser = ($_SESSION['role'] ?? '') === 'admin';
            if (!$g || $g->getStatut() !== 'active' || (!$isAdminUser && $g->getNomClient() !== $username)) {
                UserController::flash('error', 'Réservation introuvable ou déjà terminée.');
                header('Location: index.php?action=my_reservations');
                exit;
            }
            $gp    = $parkingController->findById($g->getIdParking());
            $guide = ['reservation' => $g, 'parking' => $gp, 'plan' => $gp ? $gp->getPlan() : null];
            $flash = UserController::pullFlash();
        }
        // Plans graphiques des parkings proposés (même page : le plan s'affiche selon le parking choisi)
        $plans = [];
        foreach ($parkings as $p) { /** @var ParkingModel $p */
            $pl = $p->getPlan();
            if ($pl) {
                $plans[$p->getId()] = $pl;
            }
        }
        $loyalty   = $reservationController->hasLoyaltyDiscount($username);
        $csrfToken = $reservationController->getCsrfToken();
        require __DIR__ . '/views/reservation_new.php';
        break;

    // État des places d'un parking (JSON) : interrogé par le plan de la page de réservation pour rester synchronisé avec MySQL
    case 'parking_places':
        AuthController::requireAuth();
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        $idP = (int) ($_GET['id_parking'] ?? 0);
        $pk  = $idP > 0 ? $parkingController->findById($idP) : null;
        if (!$pk) {
            http_response_code(404);
            echo json_encode(['error' => 'Parking introuvable']);
            break;
        }
        $st = $reservationController->getPlacesState($idP, $_GET['debut'] ?? null, $_GET['fin'] ?? null);
        echo json_encode([
            'id_parking' => $idP, 'statut' => $pk->getStatut(), 'places_disponibles' => $pk->getPlacesDisponibles(),
            'places' => (object) $st,
        ]);
        break;

    case 'my_reservations':
        AuthController::requireAuth();
        $reservations = $reservationController->getByClient((string) ($_SESSION['username'] ?? ''));
        $csrfToken    = $reservationController->getCsrfToken();
        $flash        = UserController::pullFlash();
        require __DIR__ . '/views/my_reservations.php';
        break;

    // Reçu de paiement + QR code (propriétaire de la réservation ou administrateur)
    case 'receipt':
        AuthController::requireAuth();
        $r = $reservationController->findById((int) ($_GET['id'] ?? 0));
        $isAdminUser = ($_SESSION['role'] ?? '') === 'admin';
        if (!$r || $r->getTicketToken() === null || $r->getRefPaiement() === null
            || (!$isAdminUser && $r->getNomClient() !== (string) ($_SESSION['username'] ?? ''))) {
            UserController::flash('error', 'Reçu introuvable.');
            header('Location: index.php?action=' . ($isAdminUser ? 'reservations' : 'my_reservations'));
            exit;
        }
        $state     = $reservationController->ticketState($r);
        $tx         = $paymentController->findSuccessByReservation($r->getId());   // type de carte + 4 derniers chiffres (null si paiement manuel)
        $qrText     = receipt_qr_text($r, $tx, slot_label($parkingController, $r));   // le QR contient « PAIEMENT REUSSI » + les données du paiement (lisible sans internet)
        $urlWarning = public_url_warning();
        $backUrl   = 'index.php?action=' . ($isAdminUser ? 'reservations' : 'my_reservations');
        $flash     = UserController::pullFlash();
        require __DIR__ . '/views/receipt.php';
        break;

    // REÇU ouvert en scannant le QR code (publique : protégée par un jeton secret de 128 bits) : uniquement le reçu, jamais le formulaire de carte
    case 'ticket':
        $r = $reservationController->findByToken((string) ($_GET['t'] ?? ''));
        if (!$r) {
            http_response_code(404);
        }
        $state = $r ? $reservationController->ticketState($r) : null;
        $tx    = ($r && $r->getStatutPaiement() === 'paye') ? $paymentController->findSuccessByReservation($r->getId()) : null;
        header('Cache-Control: no-store');
        require __DIR__ . '/views/ticket.php';
        break;

    // ---- Paiement en ligne VIRTUEL : facture + formulaire de carte (pages publiques protégées par le jeton secret du QR code) ----
    //  pay       : affiche la facture (vraies données de la réservation), le QR code et, si la réservation est à payer, le formulaire.
    //  pay_start : reçoit le formulaire « Pay Now » (POST). Succès => redirection vers pay (un rafraîchissement ne renvoie jamais le formulaire).
    //              Échec de validation => la facture est réaffichée avec les erreurs, sans rien confirmer.
    case 'pay':
    case 'pay_start':
        $tok       = (string) ($_POST['t'] ?? $_GET['t'] ?? '');
        $r         = $reservationController->findByToken($tok);
        $payNotice = null;
        $payErrors = [];
        $payOld    = [];
        if ($action === 'pay_start') {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                header('Location: index.php?action=pay&t=' . rawurlencode($tok));
                exit;
            }
            if (!$r) {
                http_response_code(404);
            } elseif (!$reservationController->isValidCsrf($_POST['csrf_token'] ?? null)) {
                $payNotice = ['type' => 'error', 'message' => 'Session expirée ou requête invalide. Rechargez la page puis réessayez.'];
            } else {
                $res = $paymentController->pay($r, $_POST);
                if ($res['status'] === 'success' || $res['status'] === 'already') {
                    header('Location: index.php?action=pay&t=' . rawurlencode($tok));
                    exit;
                }
                $payErrors = $res['errors'];
                $payNotice = ['type' => 'error', 'message' => $res['message']];
                // On ne remet dans le formulaire que le nom et la date : jamais le numéro de carte ni le CVV
                $payOld    = ['card_name' => (string) ($_POST['card_name'] ?? ''), 'card_expiry' => (string) ($_POST['card_expiry'] ?? '')];
                $r         = $reservationController->findById($r->getId()) ?? $r;
            }
        }
        if (!$r && $action === 'pay') {
            http_response_code(404);
        }
        $payState   = $r ? $paymentController->pageState($r) : 'inconnu';
        $tx         = ($r && $r->getStatutPaiement() === 'paye') ? $paymentController->findSuccessByReservation($r->getId()) : null;
        $isOwner    = $r && (($_SESSION['username'] ?? '') === $r->getNomClient() || ($_SESSION['role'] ?? '') === 'admin');
        // QR code : uniquement APRÈS le paiement ; il contient le message « PAIEMENT REUSSI » et les données du paiement
        $qrText     = ($r && $payState === 'paye' && $r->getTicketToken() !== null) ? receipt_qr_text($r, $tx, slot_label($parkingController, $r)) : '';   // « PAIEMENT REUSSI » + données du paiement
        $urlWarning = public_url_warning();
        $csrfToken  = $reservationController->getCsrfToken();
        $flash      = UserController::pullFlash();
        header('Cache-Control: no-store');
        require __DIR__ . '/views/pay.php';
        break;

    case 'reservation_cancel_front':
        AuthController::requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?action=my_reservations');
            exit;
        }
        $res = $reservationController->cancel((int) ($_POST['id'] ?? 0), $_POST, (string) ($_SESSION['username'] ?? ''));
        UserController::flash(empty($res['errors']) ? 'success' : 'error', empty($res['errors']) ? $res['message'] : $res['errors'][0]);
        header('Location: index.php?action=my_reservations');
        exit;

    case 'review_add':
        AuthController::requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?action=my_reservations');
            exit;
        }
        $errors = $reservationController->addReview((int) ($_POST['id'] ?? 0), $_POST, (string) ($_SESSION['username'] ?? ''));
        UserController::flash(empty($errors) ? 'success' : 'error', empty($errors) ? 'Merci pour votre avis !' : reset($errors));
        header('Location: index.php?action=my_reservations');
        exit;

    // ================= MODULE 6 : Micro-mobilité =================
    case 'mm':
        AuthController::requireAuth();
        mm_dispatch('front');
        break;

    case 'mm_admin':
        AuthController::requireRole('admin');
        mm_dispatch('admin');
        break;

    // ===================== Module Audit Entretien =====================
    // ---- Frontoffice (utilisateur connecté, lecture seule) ----
    case 'maintenance':
        AuthController::requireAuth();
        $user      = $authController->findById((int) $_SESSION['user_id']);
        $q         = trim((string) ($_GET['q'] ?? ''));
        $statut    = (string) ($_GET['statut'] ?? '');
        $entretiens = $entretienController->getAll($q, $statut);
        require __DIR__ . '/views/maintenance_front.php';
        break;

    case 'maintenance_show':
        AuthController::requireAuth();
        $user      = $authController->findById((int) $_SESSION['user_id']);
        $entretien = $entretienController->findById((int) ($_GET['id'] ?? 0));
        if (!$entretien) {
            http_response_code(404);
            echo '404 - Maintenance not found';
            break;
        }
        $audits    = $entretienController->getAudits($entretien->getId());
        $csrfToken = $auditController->getCsrfToken();
        $flash     = UserController::pullFlash();
        require __DIR__ . '/views/maintenance_front_show.php';
        break;

    // ---- Frontoffice : l'utilisateur crée / modifie / supprime SES audits ----
    case 'audit_my_create':
    case 'audit_my_edit':
        AuthController::requireAuth();
        $user   = $authController->findById((int) $_SESSION['user_id']);
        if (!$user) {
            $authController->logout();
            header('Location: index.php?action=login');
            exit;
        }
        $target = null;
        if ($action === 'audit_my_edit') {
            $id     = (int) ($_GET['id'] ?? 0);
            $target = $auditController->findOwned($id, $user->getId());
            if (!$target) {
                http_response_code(403);
                echo '403 - You can only edit your own audits.';
                break;
            }
            $idEntretien = $target->getIdEntretien();
        } else {
            $idEntretien = (int) ($_POST['id_entretien'] ?? $_GET['id_entretien'] ?? 0);
        }
        $entretien = $entretienController->findById($idEntretien);
        if (!$entretien) {
            http_response_code(404);
            echo '404 - Maintenance not found';
            break;
        }
        $errors = [];
        $old    = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $_POST['id_entretien'] = $idEntretien;
            $errors = $target
                ? $auditController->updateByUser($target->getId(), $user->getId(), $user->getUsername(), $_POST)
                : $auditController->createByUser($user->getId(), $user->getUsername(), $_POST);
            $old = $_POST;
            if (empty($errors)) {
                UserController::flash('success', $target ? 'Your audit was updated.' : 'Thank you, your audit was saved.');
                header('Location: index.php?action=maintenance_show&id=' . $idEntretien);
                exit;
            }
        }
        $csrfToken = $auditController->getCsrfToken();
        require __DIR__ . '/views/audit_front_form.php';
        break;

    case 'audit_my_delete':
        AuthController::requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            die('Method not allowed.');
        }
        $back   = (int) ($_POST['id_entretien'] ?? 0);
        $errors = $auditController->deleteByUser((int) ($_POST['id'] ?? 0), (int) $_SESSION['user_id'], $_POST);
        UserController::flash(empty($errors) ? 'success' : 'error', empty($errors) ? 'Your audit was deleted.' : $errors[0]);
        header('Location: index.php?action=maintenance_show&id=' . $back);
        exit;

    // ---- Backoffice : entretiens ----
    case 'entretiens':
        AuthController::requireRole('admin');
        $user       = $authController->findById((int) $_SESSION['user_id']);
        $q          = trim((string) ($_GET['q'] ?? ''));
        $statut     = (string) ($_GET['statut'] ?? '');
        $entretiens = $entretienController->getAll($q, $statut);
        $csrfToken  = $entretienController->getCsrfToken();
        $flash      = UserController::pullFlash();
        require __DIR__ . '/views/entretiens_list.php';
        break;

    case 'entretien_show':
        AuthController::requireRole('admin');
        $user   = $authController->findById((int) $_SESSION['user_id']);
        $target = $entretienController->findById((int) ($_GET['id'] ?? 0));
        if (!$target) {
            UserController::flash('error', 'Maintenance not found.');
            header('Location: index.php?action=entretiens');
            exit;
        }
        $audits    = $entretienController->getAudits($target->getId());
        $csrfToken = $entretienController->getCsrfToken();
        require __DIR__ . '/views/entretiens_show.php';
        break;

    case 'entretien_create':
    case 'entretien_edit':
        AuthController::requireRole('admin');
        $user   = $authController->findById((int) $_SESSION['user_id']);
        $id     = (int) ($_GET['id'] ?? 0);
        $target = null;
        if ($action === 'entretien_edit') {
            $target = $entretienController->findById($id);
            if (!$target) {
                UserController::flash('error', 'Maintenance not found.');
                header('Location: index.php?action=entretiens');
                exit;
            }
        }
        $errors = [];
        $old    = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $target ? $entretienController->update($id, $_POST) : $entretienController->create($_POST);
            $old = $_POST;
            if (empty($errors)) {
                UserController::flash('success', $target ? 'Maintenance updated successfully.' : 'Maintenance created successfully.');
                header('Location: index.php?action=entretiens');
                exit;
            }
        }
        $csrfToken = $entretienController->getCsrfToken();
        require __DIR__ . '/views/entretiens_form.php';
        break;

    case 'entretien_delete':
        AuthController::requireRole('admin');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            die('Method not allowed.');
        }
        $errors = $entretienController->delete((int) ($_POST['id'] ?? 0), $_POST);
        UserController::flash(empty($errors) ? 'success' : 'error', empty($errors) ? 'Maintenance deleted (and its audits).' : $errors[0]);
        header('Location: index.php?action=entretiens');
        exit;

    // ---- Backoffice : audits ----
    case 'audits':
        AuthController::requireRole('admin');
        $user       = $authController->findById((int) $_SESSION['user_id']);
        $q          = trim((string) ($_GET['q'] ?? ''));
        $conformite = (string) ($_GET['conformite'] ?? '');
        $audits     = $auditController->getAll($q, $conformite);
        $stats      = $auditController->getStats();
        $csrfToken  = $auditController->getCsrfToken();
        $flash      = UserController::pullFlash();
        require __DIR__ . '/views/audits_list.php';
        break;

    case 'audit_show':
        AuthController::requireRole('admin');
        $user   = $authController->findById((int) $_SESSION['user_id']);
        $target = $auditController->findById((int) ($_GET['id'] ?? 0));
        if (!$target) {
            UserController::flash('error', 'Audit not found.');
            header('Location: index.php?action=audits');
            exit;
        }
        require __DIR__ . '/views/audits_show.php';
        break;

    case 'audit_create':
    case 'audit_edit':
        AuthController::requireRole('admin');
        $user   = $authController->findById((int) $_SESSION['user_id']);
        $id     = (int) ($_GET['id'] ?? 0);
        $target = null;
        if ($action === 'audit_edit') {
            $target = $auditController->findById($id);
            if (!$target) {
                UserController::flash('error', 'Audit not found.');
                header('Location: index.php?action=audits');
                exit;
            }
        }
        $errors = [];
        $old    = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $target ? $auditController->update($id, $_POST) : $auditController->create($_POST);
            $old = $_POST;
            if (empty($errors)) {
                UserController::flash('success', $target ? 'Audit updated successfully.' : 'Audit created successfully.');
                header('Location: index.php?action=audits');
                exit;
            }
        } elseif (!$target && isset($_GET['id_entretien'])) {
            $old = ['id_entretien' => (int) $_GET['id_entretien']]; // présélection depuis la fiche d'un entretien
        }
        $choices   = $entretienController->getChoices();
        $csrfToken = $auditController->getCsrfToken();
        require __DIR__ . '/views/audits_form.php';
        break;

    case 'audit_delete':
        AuthController::requireRole('admin');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            die('Method not allowed.');
        }
        $errors = $auditController->delete((int) ($_POST['id'] ?? 0), $_POST);
        UserController::flash(empty($errors) ? 'success' : 'error', empty($errors) ? 'Audit deleted.' : $errors[0]);
        header('Location: index.php?action=audits');
        exit;

    // ================= MODULE ABONNEMENTS =================
    case 'subscriptions':
        $formules = $subscriptionController->catalog();
        $flash = UserController::pullFlash();
        require __DIR__ . '/views/subscriptions_catalog.php';
        break;

    case 'subscription_pay':
        AuthController::requireAuth();
        $formule = $subscriptionController->plan((int) ($_GET['id'] ?? 0));
        if (!$formule || $formule['statut'] !== 'active') {
            UserController::flash('error', 'Cette formule est indisponible.');
            header('Location: index.php?action=subscriptions');
            exit;
        }
        $errors = [];
        $csrfToken = $subscriptionController->csrf();
        require __DIR__ . '/views/subscription_payment.php';
        break;

    case 'subscription_submit':
        AuthController::requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Méthode non autorisée.'); }
        $result = $subscriptionController->subscribe((int) $_SESSION['user_id'], $_POST, $_FILES);
        if ($result['id'] !== null) {
            header('Location: index.php?action=subscription_result&id=' . $result['id']);
            exit;
        }
        $formule = $subscriptionController->plan((int) ($_POST['formule_id'] ?? 0));
        if (!$formule || $formule['statut'] !== 'active') { UserController::flash('error', 'Cette formule est indisponible.'); header('Location: index.php?action=subscriptions'); exit; }
        $errors = $result['errors'];
        $csrfToken = $subscriptionController->csrf();
        require __DIR__ . '/views/subscription_payment.php';
        break;

    case 'subscription_result':
        AuthController::requireAuth();
        $subscription = $subscriptionController->one((int) ($_GET['id'] ?? 0));
        if (!$subscription || (int) $subscription['user_id'] !== (int) $_SESSION['user_id']) { http_response_code(404); exit('Souscription introuvable.'); }
        require __DIR__ . '/views/subscription_result.php';
        break;

    case 'my_subscriptions':
        AuthController::requireAuth();
        $subscriptions = $subscriptionController->mine((int) $_SESSION['user_id']);
        $csrfToken = $subscriptionController->csrf();
        $flash = UserController::pullFlash();
        require __DIR__ . '/views/my_subscriptions.php';
        break;

    case 'subscription_cancel':
        AuthController::requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Méthode non autorisée.'); }
        $id = (int) ($_POST['id'] ?? 0);
        $errors = $subscriptionController->cancel($id, (int) $_SESSION['user_id'], $_POST);
        UserController::flash($errors ? 'error' : 'success', $errors ? $errors[0] : 'Abonnement annulé. Vous pouvez choisir une autre formule.');
        header('Location: index.php?action=my_subscriptions');
        exit;

    case 'admin_subscriptions':
        AuthController::requireRole('admin');
        $user = $authController->findById((int) $_SESSION['user_id']);
        $subscriptions = $subscriptionController->all();
        $csrfToken = $subscriptionController->csrf();
        $flash = UserController::pullFlash();
        require __DIR__ . '/views/admin_subscriptions.php';
        break;

    case 'admin_subscription_show':
        AuthController::requireRole('admin');
        $user = $authController->findById((int) $_SESSION['user_id']);
        $subscription = $subscriptionController->one((int) ($_GET['id'] ?? 0));
        if (!$subscription) { UserController::flash('error', 'Souscription introuvable.'); header('Location: index.php?action=admin_subscriptions'); exit; }
        $csrfToken = $subscriptionController->csrf();
        $flash = UserController::pullFlash();
        require __DIR__ . '/views/admin_subscription_show.php';
        break;

    case 'admin_subscription_decide':
        AuthController::requireRole('admin');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Méthode non autorisée.'); }
        $id = (int) ($_POST['id'] ?? 0);
        $errors = $subscriptionController->decide($id, (string) ($_POST['decision'] ?? ''), $_POST);
        UserController::flash($errors ? 'error' : 'success', $errors ? $errors[0] : 'Statut du paiement mis à jour.');
        header('Location: index.php?action=admin_subscription_show&id=' . $id);
        exit;

    case 'admin_subscription_cancel':
        AuthController::requireRole('admin');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Méthode non autorisée.'); }
        $id = (int) ($_POST['id'] ?? 0);
        $errors = $subscriptionController->cancel($id, null, $_POST);
        UserController::flash($errors ? 'error' : 'success', $errors ? $errors[0] : 'Abonnement annulé par l’administration.');
        header('Location: index.php?action=admin_subscription_show&id=' . $id);
        exit;

    case 'admin_subscription_proof':
        AuthController::requireRole('admin');
        $subscription = $subscriptionController->one((int) ($_GET['id'] ?? 0));
        if (!$subscription || !$subscription['justificatif']) { http_response_code(404); exit('Justificatif introuvable.'); }
        $proofFile = __DIR__ . '/uploads/payments/' . basename($subscription['justificatif']);
        if (!is_file($proofFile)) { http_response_code(404); exit('Fichier introuvable.'); }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($proofFile);
        if (!in_array($mime, ['application/pdf', 'image/jpeg', 'image/png'], true)) { http_response_code(415); exit('Type de fichier non autorisé.'); }
        header('Content-Type: ' . $mime);
        header('Content-Disposition: inline; filename="justificatif-' . (int) $_GET['id'] . '.' . ($mime === 'application/pdf' ? 'pdf' : ($mime === 'image/png' ? 'png' : 'jpg')) . '"');
        header('Content-Length: ' . filesize($proofFile));
        readfile($proofFile);
        exit;

    case 'admin_formules':
        AuthController::requireRole('admin');
        $user = $authController->findById((int) $_SESSION['user_id']);
        $formules = $subscriptionController->plans();
        $csrfToken = $subscriptionController->csrf();
        $flash = UserController::pullFlash();
        require __DIR__ . '/views/admin_formules.php';
        break;

    case 'admin_formule_add':
    case 'admin_formule_edit':
        AuthController::requireRole('admin');
        $user = $authController->findById((int) $_SESSION['user_id']);
        $id = $action === 'admin_formule_edit' ? (int) ($_GET['id'] ?? 0) : null;
        $formule = $id ? $subscriptionController->plan($id) : null;
        if ($id && !$formule) { UserController::flash('error', 'Formule introuvable.'); header('Location: index.php?action=admin_formules'); exit; }
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $subscriptionController->createOrUpdatePlan($id, $_POST);
            if (!$errors) { UserController::flash('success', $id ? 'Formule modifiée.' : 'Formule créée.'); header('Location: index.php?action=admin_formules'); exit; }
        }
        $csrfToken = $subscriptionController->csrf();
        require __DIR__ . '/views/admin_formule_form.php';
        break;

    case 'admin_formule_delete':
        AuthController::requireRole('admin');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Méthode non autorisée.'); }
        $errors = $subscriptionController->deletePlan((int) ($_POST['id'] ?? 0), $_POST);
        UserController::flash($errors ? 'error' : 'success', $errors ? $errors[0] : 'Formule supprimée.');
        header('Location: index.php?action=admin_formules');
        exit;

    // ================= MODULE : Forum & Communauté =================
    case 'fc':
        AuthController::requireAuth();
        require_once __DIR__ . '/includes/fc/router.php';
        fc_dispatch('front');
        break;

    case 'fc_admin':
        AuthController::requireRole('admin');
        require_once __DIR__ . '/includes/fc/router.php';
        fc_dispatch('admin');
        break;

    // ================= Recharge électrique =================
    case 'rc':
        AuthController::requireAuth();
        require __DIR__ . '/includes/rc/front.php';
        break;

    case 'rc_admin':
        AuthController::requireRole('admin');
        require __DIR__ . '/includes/rc/back.php';
        break;

    default:
        http_response_code(404);
        echo '404 - Page not found';
        break;

}
