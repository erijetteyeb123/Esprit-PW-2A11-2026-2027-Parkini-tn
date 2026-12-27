<?php
require_once __DIR__ . '/../../controllers/rc/BorneController.php';
require_once __DIR__ . '/../../controllers/rc/SessionController.php';
$borneController   = new BorneController();
$sessionController = new SessionController();
$action = $_GET['p'] ?? 'bornes';

switch ($action) {

    case 'bornes':
        $bornes = $borneController->getAll();
        $mine   = $sessionController->ownedIds();
        $flash  = pull_flash();
        require __DIR__ . '/../../views/rc/front/recharge_bornes.php';
        break;

    case 'start':
        $borne = $borneController->findById((int) ($_GET['id_borne'] ?? $_POST['id_borne'] ?? 0));
        if (!$borne) {
            flash('error', 'Borne introuvable.');
            header('Location: index.php?action=rc&p=bornes');
            exit;
        }
        $errors = [];
        $old = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $sessionController->start($borne->getId(), $_POST);
            $old = ['nom_client' => $_POST['nom_client'] ?? '', 'immatriculation' => $_POST['immatriculation'] ?? ''];
            if (empty($errors)) {
                flash('success', 'Recharge démarrée. Terminez la session une fois votre véhicule débranché.');
                header('Location: index.php?action=rc&p=end&id_session=' . $sessionController->getLastId());
                exit;
            }
            $borne = $borneController->findById($borne->getId());
        }
        $csrfToken = $sessionController->getCsrfToken();
        require __DIR__ . '/../../views/rc/front/recharge_start.php';
        break;

    case 'end':
        $idSession = (int) ($_GET['id_session'] ?? $_POST['id_session'] ?? 0);
        $session = $sessionController->findById($idSession);
        if (!$session || !in_array($idSession, $sessionController->ownedIds(), true)) {
            flash('error', 'Session introuvable.');
            header('Location: index.php?action=rc&p=bornes');
            exit;
        }
        $errors = [];
        $old = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $sessionController->end($idSession, $_POST);
            $old = ['energie_kwh' => $_POST['energie_kwh'] ?? ''];
            if (empty($errors)) {
                flash('success', 'Session terminée. Voici votre facture.');
                header('Location: index.php?action=rc&p=end&id_session=' . $idSession);
                exit;
            }
            $session = $sessionController->findById($idSession);
        }
        $csrfToken = $sessionController->getCsrfToken();
        $flash     = pull_flash();
        require __DIR__ . '/../../views/rc/front/recharge_end.php';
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
                $mine = $sessionController->ownedIds();
                $sessions = array_values(array_filter($sessionController->getByPlate($plate), fn($s) => in_array($s->getId(), $mine, true)));
            }
        }
        require __DIR__ . '/../../views/rc/front/recharge_history.php';
        break;

    // R5 : simulateur de recharge (coût, durée, borne conseillée)
    case 'simulate':
        $errors = [];
        $results = [];
        $old = $_GET;
        if (isset($_GET['capacite'])) {
            [$errors, $results] = $sessionController->simuler($_GET, $borneController->getAll());
        }
        require __DIR__ . '/../../views/rc/front/recharge_simulate.php';
        break;

    default:
        http_response_code(404);
        echo '404 - Page not found';
        break;
}
