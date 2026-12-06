<?php
/**
 * controllers/AuthController.php
 * Connexion de l'administrateur (même table `users` et mêmes clés de session que le projet parkini).
 */
require_once __DIR__ . '/../config/database.php';

class AuthController
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    // ================= SESSION STATE =================
    public static function isAuthenticated(): bool
    {
        return !empty($_SESSION['user_id']);
    }

    public static function requireAuth(): void
    {
        if (!self::isAuthenticated()) {
            header('Location: index.php?action=login');
            exit;
        }
    }

    public static function requireRole(string $role): void
    {
        self::requireAuth();
        if (($_SESSION['role'] ?? null) !== $role) {
            http_response_code(403);
            die('Access denied: you do not have the required permissions.');
        }
    }

    // ================= CSRF =================
    public function getCsrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    private function verifyCsrfToken(?string $token): bool
    {
        return $token && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }

    // ================= LOGIN / LOGOUT =================
    /** @return array<string,string> erreurs indexées par champ (clé 'general' = erreur globale) */
    public function login(array $post, ?string $requiredRole = null): array
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['general' => "Jeton de sécurité invalide. Réessayez."];
        }

        $errors   = [];
        $email    = trim($post['email'] ?? '');
        $password = $post['password'] ?? '';

        if ($email === '') {
            $errors['email'] = "Saisissez votre adresse email.";
        }
        if ($password === '') {
            $errors['password'] = "Saisissez votre mot de passe.";
        }
        if ($errors) {
            return $errors;
        }

        $stmt = $this->db->prepare('SELECT id, username, password, role FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();
        if (!$user || !password_verify($password, $user['password'])) {
            return ['password' => "Email ou mot de passe incorrect."];
        }
        if ($requiredRole !== null && $user['role'] !== $requiredRole) {
            return ['email' => "Ce compte n'a pas accès à l'administration."];
        }

        session_regenerate_id(true);
        $_SESSION['user_id']       = (int) $user['id'];
        $_SESSION['username']      = $user['username'];
        $_SESSION['role']          = $user['role'];
        $_SESSION['last_activity'] = time();
        return [];
    }

    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }
}
