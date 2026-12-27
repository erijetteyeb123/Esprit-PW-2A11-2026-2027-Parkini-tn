<?php
/** Routeur du module Forum & Communauté. L'authentification et le rôle sont contrôlés par index.php. */
function fc_dispatch(string $zone): void
{
    $routes = $zone === 'admin' ? [
        'publication' => ['AdminPublicationController', ['index', 'statut', 'supprimer']],
        'commentaire' => ['AdminCommentaireController', ['index', 'supprimer']],
    ] : [
        'forum' => ['ForumController', ['index', 'voir', 'ajouter', 'modifier', 'supprimer', 'commenter', 'supprimerCommentaire', 'reagir']],
    ];

    $c = $_GET['c'] ?? ($zone === 'admin' ? 'publication' : 'forum');
    $a = $_GET['a'] ?? 'index';
    if (!is_string($c) || !is_string($a) || !isset($routes[$c]) || !in_array($a, $routes[$c][1], true)) {
        http_response_code(404);
        echo '404 - Page not found';
        return;
    }

    require_once __DIR__ . '/functions.php';
    require_once __DIR__ . '/../../controllers/fc/' . $routes[$c][0] . '.php';
    (new $routes[$c][0]())->$a();
}
