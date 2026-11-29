<?php
session_start();
require_once __DIR__ . '/includes/functions.php';

// Routeur : index.php?controller=...&action=...
$routes = [
    'engin'    => 'EnginController',
    'location' => 'LocationController',
];

$controllerKey = $_GET['controller'] ?? 'engin';
$action        = $_GET['action'] ?? ($controllerKey === 'location' ? 'historique' : 'index');

if (!isset($routes[$controllerKey])) {
    http_response_code(404);
    die('Page introuvable.');
}

$className = $routes[$controllerKey];
require_once __DIR__ . '/controllers/' . $className . '.php';

$controller = new $className();

if (!method_exists($controller, $action) || !in_array($action, ['index', 'louer', 'terminer', 'historique'], true)) {
    http_response_code(404);
    die('Action introuvable.');
}

$controller->$action();
