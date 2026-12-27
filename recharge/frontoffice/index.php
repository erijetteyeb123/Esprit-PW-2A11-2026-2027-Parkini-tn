<?php
declare(strict_types=1);
/**
 * frontoffice/index.php - FRONT OFFICE (partie utilisateur / conducteur)
 * Pages : bornes, start, end, history, simulate
 * Totalement indépendant du backoffice : aucune page, aucun lien d'administration ici.
 */
require __DIR__ . '/../includes/bootstrap.php';

$action = $_GET['action'] ?? 'bornes';

switch ($action) {

    case 'bornes':
        $bornes = $borneController->getAll();
        $flash  = pull_flash();
        require __DIR__ . '/recharge_bornes.php';
        break;

    case 'start':
        $borne = $borneController->findById((int) ($_GET['id_borne'] ?? $_POST['id_borne'] ?? 0));
        if (!$borne) {
            flash('error', 'Borne introuvable.');
            header('Location: index.php?action=bornes');
            exit;
        }
        $errors = [];
        $old = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $sessionController->start($borne->getId(), $_POST);
            $old = ['nom_client' => $_POST['nom_client'] ?? '', 'immatriculation' => $_POST['immatriculation'] ?? ''];
            if (empty($errors)) {
                flash('success', 'Recharge démarrée. Terminez la session une fois votre véhicule débranché.');
                header('Location: index.php?action=end&id_session=' . $sessionController->getLastId());
                exit;
            }
            $borne = $borneController->findById($borne->getId());
        }
        $csrfToken = $sessionController->getCsrfToken();
        require __DIR__ . '/recharge_start.php';
        break;

    case 'end':
        $idSession = (int) ($_GET['id_session'] ?? $_POST['id_session'] ?? 0);
        $session = $sessionController->findById($idSession);
        if (!$session) {
            flash('error', 'Session introuvable.');
            header('Location: index.php?action=bornes');
            exit;
        }
        $errors = [];
        $old = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $sessionController->end($idSession, $_POST);
            $old = ['energie_kwh' => $_POST['energie_kwh'] ?? ''];
            if (empty($errors)) {
                flash('success', 'Session terminée. Voici votre facture.');
                header('Location: index.php?action=end&id_session=' . $idSession);
                exit;
            }
            $session = $sessionController->findById($idSession);
        }
        $csrfToken = $sessionController->getCsrfToken();
        $flash     = pull_flash();
        require __DIR__ . '/recharge_end.php';
        break;

    case 'history':
        $plateInput = trim($_GET['immatriculation'] ?? '');
        $errors = [];
        $sessions = [];
        if ($plateInput !== '') {
            [$plate, $plateError] = $sessionController->checkPlate($plateInput);
            if ($plateError) {
                $errors['immatriculation'] = $plateError;
            } else {
                $sessions = $sessionController->getByPlate($plate);
            }
        }
        require __DIR__ . '/recharge_history.php';
        break;

    // R5 : simulateur de recharge (coût, durée, borne conseillée)
    case 'simulate':
        $errors = [];
        $results = [];
        $old = $_GET;
        if (isset($_GET['capacite'])) {
            [$errors, $results] = $sessionController->simuler($_GET, $borneController->getAll());
        }
        require __DIR__ . '/recharge_simulate.php';
        break;

    default:
        http_response_code(404);
        echo '404 - Page not found';
        break;
}
