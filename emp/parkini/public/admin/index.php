<?php
// BACKOFFICE : http://localhost/parkini/public/admin/       (administration)
define('AREA', 'admin');
require dirname(__DIR__, 2) . '/core/bootstrap.php';

dispatch(
    [
        'dashboard' => 'DashboardController',
        'employe'   => 'EmployeController',
        'planning'  => 'PlanningController',
    ],
    dirname(__DIR__, 2) . '/controllers/admin',
    'dashboard',
    $_GET['c'] ?? 'dashboard',
    $_GET['a'] ?? 'index'
);
