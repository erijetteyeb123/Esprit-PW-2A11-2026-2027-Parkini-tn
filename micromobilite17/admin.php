<?php
// Sessions sécurisées (workshop Sessions et Sécurité)
ini_set('session.cookie_httponly', '1');
ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_samesite', 'Lax');
session_start();
require_once __DIR__ . '/includes/functions.php';

// Routeur du back office : admin.php?controller=...&action=...
$routes = [
    'dashboard' => ['classe' => 'AdminDashboardController', 'actions' => ['index']],
    'engin'     => ['classe' => 'AdminEnginController',     'actions' => ['index', 'ajouter', 'modifier', 'supprimer']],
    'maintenance' => ['classe' => 'AdminMaintenanceController', 'actions' => ['index', 'ouvrir', 'recharger', 'terminer']],
    'suivi'     => ['classe' => 'AdminSuiviController',     'actions' => ['index', 'detail', 'deplacer', 'positions']],
    'location'  => ['classe' => 'AdminLocationController',  'actions' => ['index', 'terminer']],
];

$controllerKey = $_GET['controller'] ?? 'dashboard';
$action        = $_GET['action'] ?? 'index';

if (!is_string($controllerKey) || !is_string($action) || !isset($routes[$controllerKey])) {
    http_response_code(404);
    die('Page introuvable.');
}

$route = $routes[$controllerKey];
if (!in_array($action, $route['actions'], true)) {
    http_response_code(404);
    die('Action introuvable.');
}

require_once __DIR__ . '/controllers/' . $route['classe'] . '.php';

$controller = new $route['classe']();
$controller->$action();
