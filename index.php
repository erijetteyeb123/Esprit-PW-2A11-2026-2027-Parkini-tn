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
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'");

// 4. Contrôleur
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/AbonnementController.php';
$authController = new AuthController();
$abonnementController = new AbonnementController();

// 5. Routage
$action = $_GET['action'] ?? 'home';

switch ($action) {

    case 'home':
        if (AuthController::isAuthenticated()) {
            header('Location: index.php?action=' . (($_SESSION['role'] ?? '') === 'admin' ? 'admin' : 'dashboard'));
        } else {
            header('Location: index.php?action=login');
        }
        exit;

    case 'register':
        if (AuthController::isAuthenticated()) {
            header('Location: index.php?action=dashboard');
            exit;
        }
        $errors = [];
        $old = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $authController->register($_POST);
            $old = ['username' => $_POST['username'] ?? '', 'email' => $_POST['email'] ?? ''];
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
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $authController->login($_POST);
            if (empty($errors)) {
                $redirect = ($_SESSION['role'] ?? '') === 'admin' ? 'admin' : 'dashboard';
                header('Location: index.php?action=' . $redirect);
                exit;
            }
        }
        $csrfToken = $authController->getCsrfToken();
        require __DIR__ . '/views/login.php';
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
        require __DIR__ . '/views/admin_space.php';
        break;

    case 'formules':
        AuthController::requireAuth();
        $abonnementController->expireOldSubscriptions();
        $formules = $abonnementController->getFormules(($_SESSION['role'] ?? '') !== 'admin');
        $mesAbonnements = $abonnementController->getAbonnements((int) $_SESSION['user_id']);
        $csrfToken = $abonnementController->getCsrfToken();
        $errors = [];
        if (isset($_GET['subscribed'])) $success = 'Votre abonnement a bien été créé.';
        require __DIR__ . '/views/formules.php';
        break;

    case 'souscrire':
        AuthController::requireRole('user');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Méthode non autorisée.'); }
        $errors = $abonnementController->souscrire($_POST, (int) $_SESSION['user_id']);
        if (!$errors) { header('Location: index.php?action=formules&subscribed=1'); exit; }
        $formules = $abonnementController->getFormules(true);
        $mesAbonnements = $abonnementController->getAbonnements((int) $_SESSION['user_id']);
        $csrfToken = $abonnementController->getCsrfToken();
        require __DIR__ . '/views/formules.php';
        break;

    case 'admin_abonnements':
        AuthController::requireRole('admin');
        $user = $authController->findById((int) $_SESSION['user_id']);
        $csrfToken = $abonnementController->getCsrfToken();
        $errors = [];
        $formules = $abonnementController->getFormules();
        $abonnements = $abonnementController->getAbonnements();
        $editFormule = isset($_GET['edit']) ? $abonnementController->getFormule((int) $_GET['edit']) : null;
        require __DIR__ . '/views/admin_abonnements.php';
        break;

    case 'formule_save':
        AuthController::requireRole('admin');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Méthode non autorisée.'); }
        $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int) $_POST['id'] : null;
        $errors = $abonnementController->saveFormule($_POST, $id);
        if (!$errors) { header('Location: index.php?action=admin_abonnements&saved=1'); exit; }
        $user = $authController->findById((int) $_SESSION['user_id']);
        $csrfToken = $abonnementController->getCsrfToken(); $formules = $abonnementController->getFormules();
        $abonnements = $abonnementController->getAbonnements(); $editFormule = $id ? $abonnementController->getFormule($id) : null;
        require __DIR__ . '/views/admin_abonnements.php';
        break;

    case 'formule_delete':
        AuthController::requireRole('admin');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Méthode non autorisée.'); }
        $errors = $abonnementController->deleteFormule($_POST, (int) ($_POST['id'] ?? 0));
        if (!$errors) { header('Location: index.php?action=admin_abonnements&deleted=1'); exit; }
        $user = $authController->findById((int) $_SESSION['user_id']); $csrfToken = $abonnementController->getCsrfToken();
        $formules = $abonnementController->getFormules(); $abonnements = $abonnementController->getAbonnements(); $editFormule = null;
        require __DIR__ . '/views/admin_abonnements.php';
        break;

    case 'abonnement_statut':
        AuthController::requireRole('admin');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Méthode non autorisée.'); }
        $errors = $abonnementController->updateStatut($_POST, (int) ($_POST['id'] ?? 0));
        if (!$errors) { header('Location: index.php?action=admin_abonnements&status_updated=1'); exit; }
        header('Location: index.php?action=admin_abonnements&error=1'); exit;

    default:
        http_response_code(404);
        echo '404 - Page not found';
        break;
}
