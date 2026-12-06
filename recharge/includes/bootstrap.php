<?php
/**
 * includes/bootstrap.php - Démarrage commun au frontoffice (index.php) et au backoffice (backoffice/index.php).
 * Utilisé par frontoffice/index.php (utilisateur) et backoffice/index.php (admin) : deux parties indépendantes.
 */

// Chemin des assets, relatif aux deux dossiers (frontoffice/ et backoffice/)
const ASSETS = '../assets/';

// 1. Configuration sécurisée de la session
ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
// ini_set('session.cookie_secure', '1'); // à activer si HTTPS
session_start();

// 2. Expiration par inactivité (30 min)
$sessionLifetime = 1800;
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $sessionLifetime)) {
    $_SESSION = [];
    session_destroy();
    session_start();
}
$_SESSION['last_activity'] = time();

// 3. En-têtes HTTP de sécurité
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; media-src 'self'");

// 4. Contrôleurs
require_once __DIR__ . '/../controllers/AuthController.php';
require_once __DIR__ . '/../controllers/BorneController.php';
require_once __DIR__ . '/../controllers/SessionController.php';
$authController    = new AuthController();
$borneController   = new BorneController();
$sessionController = new SessionController();
