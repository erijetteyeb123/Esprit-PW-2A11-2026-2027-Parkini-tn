<?php
// Chargé par les deux points d'entrée (front : public/index.php, back : public/admin/index.php)
// Chaque point d'entrée doit définir AREA ('front' ou 'admin') avant d'inclure ce fichier.
session_name(AREA === 'admin' ? 'parkini_admin' : 'parkini_front'); // sessions séparées
session_start();

$root = dirname(__DIR__);
require $root . '/core/helpers.php';
require $root . '/core/Database.php';
require $root . '/core/Controller.php';
require $root . '/models/Employe.php';
require $root . '/models/Planning.php';

/** Exécute le contrôleur demandé parmi la liste blanche $routes ['nom' => 'Classe'] */
function dispatch(array $routes, string $dir, string $defaultC, string $c, string $a): void
{
    if (!isset($routes[$c]) || !preg_match('/^[a-z]+$/', $a)) { http_response_code(404); exit('Page introuvable.'); }
    require $dir . '/' . $routes[$c] . '.php';
    $ctrl = new $routes[$c]();
    if (!method_exists($ctrl, $a) || !(new ReflectionMethod($ctrl, $a))->isPublic()) { http_response_code(404); exit('Action introuvable.'); }
    try {
        $ctrl->$a();
    } catch (PDOException $ex) {
        http_response_code(500);
        exit('Erreur base de données : vérifiez config/config.php et importez sql/parkini_module6.sql.');
    }
}
