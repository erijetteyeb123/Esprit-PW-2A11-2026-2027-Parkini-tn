<?php
/** Routeur du module Micro-mobilité. L'authentification et le rôle sont contrôlés par index.php. */
function mm_dispatch(string $zone): void
{
    $routes = $zone === 'admin' ? [
        'dashboard'   => ['AdminDashboardController',   ['index']],
        'engin'       => ['AdminEnginController',       ['index', 'ajouter', 'modifier', 'supprimer']],
        'maintenance' => ['AdminMaintenanceController', ['index', 'ouvrir', 'recharger', 'terminer']],
        'suivi'       => ['AdminSuiviController',       ['index', 'detail', 'deplacer', 'positions']],
        'location'    => ['AdminLocationController',    ['index', 'terminer']],
    ] : [
        'engin'    => ['EnginController',    ['index']],
        'location' => ['LocationController', ['louer', 'terminer', 'historique', 'position']],
    ];

    $c = $_GET['c'] ?? ($zone === 'admin' ? 'dashboard' : 'engin');
    $a = $_GET['a'] ?? ($zone === 'front' && $c === 'location' ? 'historique' : 'index');
    if (!is_string($c) || !is_string($a) || !isset($routes[$c]) || !in_array($a, $routes[$c][1], true)) {
        http_response_code(404);
        echo '404 - Page not found';
        return;
    }

    // Cartes : Leaflet est servi en local, seules les tuiles OpenStreetMap sont externes
    if ($zone === 'admin') {
        header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; "
             . "img-src 'self' data: blob: https://tile.openstreetmap.org; connect-src 'self' blob:; media-src 'self'");
    }

    require_once __DIR__ . '/functions.php';
    require_once __DIR__ . '/../../controllers/mm/' . $routes[$c][0] . '.php';
    (new $routes[$c][0]())->$a();
}

/** Nombre d'engins disponibles par parking (0 partout si la migration du module n'est pas importée). */
function mm_engins_par_parking(): array
{
    try {
        return Database::getConnexion()->query(
            "SELECT nom_parking, COUNT(*) FROM engin WHERE statut = 'disponible' GROUP BY nom_parking"
        )->fetchAll(PDO::FETCH_KEY_PAIR);
    } catch (PDOException $e) {
        error_log($e->getMessage());
        return [];
    }
}
