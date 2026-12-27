<?php
declare(strict_types=1);
/**
 * backoffice/index.php - BACK OFFICE (partie administrateur)
 * Pages : login, logout, admin (dashboard), borne_*, sessions, session_close   (vues dans backoffice/)
 * Toutes les pages sauf login/logout exigent le rôle admin.
 * Totalement indépendant du frontoffice : aucun lien vers l'espace utilisateur.
 */
require __DIR__ . '/../includes/bootstrap.php';

$action = $_GET['action'] ?? 'admin';

// Garde unique : tout le backoffice est réservé à l'admin (sauf connexion / déconnexion)
if (!in_array($action, ['login', 'logout'], true)) {
    AuthController::requireRole('admin');
}

switch ($action) {

    // ---------- Connexion ----------
    case 'login':
        if (AuthController::isAuthenticated()) {
            header('Location: index.php?action=admin');
            exit;
        }
        $errors = [];
        $old = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $authController->login($_POST, 'admin');   // refuse les comptes non admin
            $old = ['email' => $_POST['email'] ?? ''];
            if (empty($errors)) {
                header('Location: index.php?action=admin');
                exit;
            }
        }
        $csrfToken = $authController->getCsrfToken();
        require __DIR__ . '/login.php';
        break;

    case 'logout':
        $authController->logout();
        header('Location: index.php?action=login');
        exit;

    // ---------- Dashboard ----------
    case 'admin':
        $stats = $sessionController->getStats();
        require __DIR__ . '/admin_recharge.php';
        break;

    // ---------- CRUD des bornes ----------
    case 'borne_list':
    case 'borne_create':
    case 'borne_edit':
        // La liste, l'ajout et la modification sont sur la MÊME page :
        // le formulaire s'ouvre dans une fenêtre (modale) au milieu de la liste.
        $modal = null;   // null = pas de fenêtre ouverte au chargement

        if ($action === 'borne_create') {
            $modal = ['mode' => 'create', 'target' => null, 'errors' => [], 'old' => []];
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $modal['errors'] = $borneController->create($_POST);
                $modal['old']    = $_POST;
                if (empty($modal['errors'])) {
                    flash('success', 'Borne ajoutée avec succès.');
                    header('Location: index.php?action=borne_list');
                    exit;
                }
            }
        }

        if ($action === 'borne_edit') {
            $id     = (int) ($_GET['id'] ?? 0);
            $target = $borneController->findById($id);
            if (!$target) {
                flash('error', 'Borne introuvable.');
                header('Location: index.php?action=borne_list');
                exit;
            }
            $modal = ['mode' => 'edit', 'target' => $target, 'errors' => [], 'old' => []];
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $modal['errors'] = $borneController->update($id, $_POST);
                $modal['old']    = $_POST;
                if (empty($modal['errors'])) {
                    flash('success', 'Borne modifiée avec succès.');
                    header('Location: index.php?action=borne_list');
                    exit;
                }
            }
        }

        $bornes    = $borneController->getAll();
        $csrfToken = $borneController->getCsrfToken();
        $flash     = pull_flash();
        require __DIR__ . '/bornes_list.php';
        break;

    case 'borne_delete':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            die('Method not allowed.');
        }
        $errors = $borneController->delete((int) ($_POST['id'] ?? 0), $_POST);
        flash(empty($errors) ? 'success' : 'error', empty($errors) ? 'Borne supprimée avec succès.' : $errors[0]);
        header('Location: index.php?action=borne_list');
        exit;

    // ---------- Sessions ----------
    case 'sessions':
        $sessions  = $sessionController->getAll();
        $csrfToken = $sessionController->getCsrfToken();
        $flash     = pull_flash();
        require __DIR__ . '/sessions_list.php';
        break;

    // R6 : clôture administrative d'une session oubliée
    case 'session_close':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            die('Method not allowed.');
        }
        $errors = $sessionController->forceClose((int) ($_POST['id'] ?? 0), $_POST);
        flash(empty($errors) ? 'success' : 'error', empty($errors) ? 'Session clôturée (forfait appliqué), la borne est libre.' : reset($errors));
        header('Location: index.php?action=sessions');
        exit;

    default:
        http_response_code(404);
        echo '404 - Page not found';
        break;
}
