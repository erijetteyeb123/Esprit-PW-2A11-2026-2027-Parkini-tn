<?php
// Contrôleur frontal : http://localhost:8000/index.php?c=employe&a=index
session_start();
$root = dirname(__DIR__);
require $root . '/core/helpers.php';
require $root . '/core/Database.php';
require $root . '/core/Controller.php';
foreach (['Employe', 'Planning'] as $m) require "$root/models/$m.php";

$routes = [
    'front'     => 'FrontController',
    'dashboard' => 'DashboardController',
    'employe'   => 'EmployeController',
    'planning'  => 'PlanningController',
];

$c = $_GET['c'] ?? 'front';
$a = $_GET['a'] ?? 'index';

if (!isset($routes[$c]) || !preg_match('/^[a-z]+$/', $a)) { http_response_code(404); exit('Page introuvable.'); }
require "$root/controllers/{$routes[$c]}.php";
$ctrl = new $routes[$c]();
if (!method_exists($ctrl, $a) || !(new ReflectionMethod($ctrl, $a))->isPublic()) { http_response_code(404); exit('Action introuvable.'); }

try {
    $ctrl->$a();
} catch (PDOException $ex) {
    http_response_code(500);
    exit('Erreur base de données : vérifiez config/config.php et importez sql/parkini_module6.sql.');
}
