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
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; media-src 'self'");

// 4. Contrôleur
require_once __DIR__ . '/controllers/AuthController.php';
$authController = new AuthController();
require_once __DIR__ . '/controllers/UserController.php';
$userController = new UserController();
require_once __DIR__ . '/controllers/EntretienController.php';
$entretienController = new EntretienController();
require_once __DIR__ . '/controllers/AuditController.php';
$auditController = new AuditController();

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
            $old = ['username' => $_POST['username'] ?? '', 'email' => $_POST['email'] ?? ''];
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
        AuthController::requireRole('admin');
        $user   = $authController->findById((int) $_SESSION['user_id']);
        $target = null;
        $errors = [];
        $old    = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $userController->create($_POST);
            $old = ['username' => $_POST['username'] ?? '', 'email' => $_POST['email'] ?? '', 'role' => $_POST['role'] ?? 'user'];
            if (empty($errors)) {
                UserController::flash('success', 'User created successfully.');
                header('Location: index.php?action=users');
                exit;
            }
        }
        $csrfToken = $userController->getCsrfToken();
        require __DIR__ . '/views/users_form.php';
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
            $old = ['username' => $_POST['username'] ?? '', 'email' => $_POST['email'] ?? '', 'role' => $_POST['role'] ?? 'user'];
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

    default:
        http_response_code(404);
        echo '404 - Page not found';
        break;

}
