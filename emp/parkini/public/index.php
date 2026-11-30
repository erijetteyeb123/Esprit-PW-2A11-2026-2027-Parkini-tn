<?php
// FRONTOFFICE : http://localhost/parkini/public/            (espace employé)
define('AREA', 'front');
require dirname(__DIR__) . '/core/bootstrap.php';

dispatch(
    ['front' => 'FrontController'],
    dirname(__DIR__) . '/controllers/front',
    'front',
    'front',
    $_GET['a'] ?? 'index'
);
