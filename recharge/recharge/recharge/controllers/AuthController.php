<?php
<<<<<<< HEAD
/**
 * controllers/AuthController.php
 * Connexion de l'administrateur (même table `users` et mêmes clés de session que le projet parkini).
 */
require_once __DIR__ . '/../config/database.php';
=======
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/UserModel.php';
>>>>>>> c881bb3754a67393672a83a1e6278c056e914dd5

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

<<<<<<< HEAD
=======
    // ================= ROLE CONTROL =================
    public static function hasRole(string $role): bool
    {
        return self::isAuthenticated() && ($_SESSION['role'] ?? null) === $role;
    }

>>>>>>> c881bb3754a67393672a83a1e6278c056e914dd5
    public static function requireRole(string $role): void
    {
        self::requireAuth();
        if (($_SESSION['role'] ?? null) !== $role) {
            http_response_code(403);
            die('Access denied: you do not have the required permissions.');
        }
    }

<<<<<<< HEAD
=======
    // ================= DATA ACCESS (requêtes préparées) =================
    private function existsByEmailOrUsername(string $email, string $username): bool
    {
        $stmt = $this->db->prepare('SELECT id FROM users WHERE email = :email OR username = :username LIMIT 1');
        $stmt->execute(['email' => $email, 'username' => $username]);
        return (bool) $stmt->fetch();
    }

    private function insertUser(UserModel $user): bool
    {
        $stmt = $this->db->prepare(
            'INSERT INTO users (username, email, password, role) VALUES (:username, :email, :password, :role)'
        );
        return $stmt->execute([
            'username' => $user->getUsername(),
            'email'    => $user->getEmail(),
            'password' => $user->getPassword(),
            'role'     => $user->getRole(),
        ]);
    }

    private function findByEmail(string $email): ?UserModel
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $row = $stmt->fetch();
        return $row ? UserModel::fromArray($row) : null;
    }

    public function findById(int $id): ?UserModel
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? UserModel::fromArray($row) : null;
    }

    /** @return UserModel[] */
    public function getAllUsers(): array
    {
        $rows = $this->db->query('SELECT * FROM users ORDER BY id ASC')->fetchAll();
        return array_map(fn(array $row) => UserModel::fromArray($row), $rows);
    }

    public function countByRole(string $role): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM users WHERE role = :role');
        $stmt->execute(['role' => $role]);
        return (int) $stmt->fetchColumn();
    }

    public function countAllUsers(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM users')->fetchColumn();
    }

>>>>>>> c881bb3754a67393672a83a1e6278c056e914dd5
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
<<<<<<< HEAD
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
=======
        if (!$token || empty($_SESSION['csrf_token'])) {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $token);
    }

    // ================= REGISTER =================
    public function register(array $post): array
    {
        $errors = [];

        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            $errors[] = "Invalid security token. Please try again.";
            return $errors;
        }

        $username = trim($post['username'] ?? '');
        $email = trim($post['email'] ?? '');
        $password = $post['password'] ?? '';
        $passwordConfirm = $post['password_confirm'] ?? '';

        if ($username === '' || $email === '' || $password === '') {
            $errors[] = "All fields are required.";
        }
        if (!preg_match('/^[a-zA-Z0-9_\-]{3,50}$/', $username)) {
            $errors[] = "Username must be 3 to 50 characters (letters, digits, _ or -).";
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Invalid email address.";
        }
        if (strlen($password) < 8) {
            $errors[] = "Password must be at least 8 characters long.";
        }
        if ($password !== $passwordConfirm) {
            $errors[] = "Passwords do not match.";
        }
        if (!empty($errors)) {
            return $errors;
        }

        if ($this->existsByEmailOrUsername($email, $username)) {
            $errors[] = "This email or username is already taken.";
            return $errors;
        }

        $user = new UserModel();
        $user->setUsername($username);
        $user->setEmail($email);
        $user->setPassword(password_hash($password, PASSWORD_DEFAULT));
        $user->setRole('user'); // jamais choisi par le visiteur

        if (!$this->insertUser($user)) {
            $errors[] = "An error occurred while creating your account.";
        }
        return $errors;
    }

    // ================= LOGIN =================
    public function login(array $post): array
    {
        $errors = [];

        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            $errors[] = "Invalid security token. Please try again.";
            return $errors;
        }

        $email    = trim($post['email'] ?? '');
        $password = $post['password'] ?? '';

        if ($email === '' || $password === '') {
            $errors[] = "Please enter your email and password.";
            return $errors;
        }

        $user = $this->findByEmail($email);
        if (!$user || !password_verify($password, $user->getPassword())) {
            $errors[] = "Incorrect email or password.";
            return $errors;
        }

        session_regenerate_id(true);
        $_SESSION['user_id']       = $user->getId();
        $_SESSION['username']      = $user->getUsername();
        $_SESSION['role']          = $user->getRole();
>>>>>>> c881bb3754a67393672a83a1e6278c056e914dd5
        $_SESSION['last_activity'] = time();
        return [];
    }

<<<<<<< HEAD
=======
    // ================= LOGOUT =================
>>>>>>> c881bb3754a67393672a83a1e6278c056e914dd5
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
