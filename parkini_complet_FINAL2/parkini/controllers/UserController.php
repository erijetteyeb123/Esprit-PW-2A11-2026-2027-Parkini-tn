<?php
/**
 * controllers/UserController.php
 * Gestion des utilisateurs (CRUD) - réservé à l'administrateur.
 * Ajout / Consultation / Modification / Suppression
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../includes/profile_fields.php';

class UserController
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    // ================= CSRF (même jeton de session que AuthController) =================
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

    // ================= FLASH MESSAGES =================
    public static function flash(string $type, string $message): void
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }

    public static function pullFlash(): ?array
    {
        $f = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $f;
    }

    // ================= CONSULTATION =================
    /** @return UserModel[] */
    public function getAll(): array
    {
        $rows = $this->db->query('SELECT * FROM users ORDER BY id ASC')->fetchAll();
        return array_map(fn(array $r) => UserModel::fromArray($r), $rows);
    }

    public function findById(int $id): ?UserModel
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? UserModel::fromArray($row) : null;
    }

    private function countAdmins(): int
    {
        return (int) $this->db->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
    }

    /** Vérifie si une valeur est déjà prise pour 'email' ou 'username' (hors utilisateur $excludeId). */
    private function isTaken(string $column, string $value, int $excludeId = 0): bool
    {
        if (!in_array($column, ['email', 'username'], true)) {
            return false;
        }
        $stmt = $this->db->prepare("SELECT id FROM users WHERE $column = :value AND id <> :id LIMIT 1");
        $stmt->execute(['value' => $value, 'id' => $excludeId]);
        return (bool) $stmt->fetch();
    }

    // ================= VALIDATION =================
    /** @return array<string,string> erreurs indexées par champ */
    private function validate(array $post, bool $passwordRequired, int $excludeId = 0): array
    {
        $username = trim($post['username'] ?? '');
        $email    = trim($post['email'] ?? '');
        $password = $post['password'] ?? '';
        $confirm  = $post['password_confirm'] ?? '';
        $role     = $post['role'] ?? '';
        $errors   = validate_identity($post)['errors'];

        if ($username === '') {
            $errors['username'] = "Username is required.";
        } elseif (!preg_match('/^[a-zA-Z0-9_\-]{3,50}$/', $username)) {
            $errors['username'] = "Username must be 3 to 50 characters (letters, digits, _ or -).";
        }

        if ($email === '') {
            $errors['email'] = "Email address is required.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
            $errors['email'] = "Invalid email address.";
        }

        if (!in_array($role, ['user', 'admin'], true)) {
            $errors['role'] = "Invalid role.";
        }

        if ($passwordRequired || $password !== '') {
            if ($password === '') {
                $errors['password'] = "Password is required.";
            } elseif (strlen($password) < 8) {
                $errors['password'] = "Password must be at least 8 characters long.";
            }
            if ($confirm === '') {
                $errors['password_confirm'] = "Please confirm the password.";
            } elseif ($password !== $confirm) {
                $errors['password_confirm'] = "Passwords do not match.";
            }
        }

        if (!isset($errors['username']) && $this->isTaken('username', $username, $excludeId)) {
            $errors['username'] = "This username is already taken.";
        }
        if (!isset($errors['email']) && $this->isTaken('email', $email, $excludeId)) {
            $errors['email'] = "This email is already registered.";
        }
        return $errors;
    }

    // ================= AJOUT =================
    public function create(array $post): array
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['general' => "Invalid security token. Please try again."];
        }
        $errors = $this->validate($post, true);
        if ($errors) {
            return $errors;
        }

        $stmt = $this->db->prepare(
            'INSERT INTO users (username, email, nom, prenom, tel, password, role)
             VALUES (:username, :email, :nom, :prenom, :tel, :password, :role)'
        );
        $identity = validate_identity($post)['data'];
        $ok = $stmt->execute([
            'username' => trim($post['username']),
            'email'    => trim($post['email']),
            'nom'      => $identity['nom'],
            'prenom'   => $identity['prenom'],
            'tel'      => $identity['tel'],
            'password' => password_hash($post['password'], PASSWORD_DEFAULT),
            'role'     => $post['role'],
        ]);
        return $ok ? [] : ['general' => "An error occurred while creating the user."];
    }

    // ================= MODIFICATION =================
    public function update(int $id, array $post): array
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['general' => "Invalid security token. Please try again."];
        }
        $existing = $this->findById($id);
        if (!$existing) {
            return ['general' => "User not found."];
        }
        $errors = $this->validate($post, false, $id);
        if ($errors) {
            return $errors;
        }

        $newRole = $post['role'];
        // Empêche de perdre l'accès au backoffice
        if ($existing->getRole() === 'admin' && $newRole !== 'admin') {
            if ($id === (int) ($_SESSION['user_id'] ?? 0)) {
                return ['role' => "You cannot remove your own administrator role."];
            }
            if ($this->countAdmins() <= 1) {
                return ['role' => "There must be at least one administrator."];
            }
        }

        $identity = validate_identity($post)['data'];
        $params = [
            'username' => trim($post['username']),
            'email'    => trim($post['email']),
            'nom'      => $identity['nom'],
            'prenom'   => $identity['prenom'],
            'tel'      => $identity['tel'],
            'role'     => $newRole,
            'id'       => $id,
        ];
        $sql = 'UPDATE users SET username = :username, email = :email, nom = :nom, prenom = :prenom, tel = :tel, role = :role';
        if (($post['password'] ?? '') !== '') {
            $sql .= ', password = :password';
            $params['password'] = password_hash($post['password'], PASSWORD_DEFAULT);
        }
        $sql .= ' WHERE id = :id';

        if (!$this->db->prepare($sql)->execute($params)) {
            return ['general' => "An error occurred while updating the user."];
        }
        if ($id === (int) ($_SESSION['user_id'] ?? 0)) {
            $_SESSION['username'] = $params['username'];
        }
        return [];
    }

    // ================= SUPPRESSION =================
    public function delete(int $id, array $post): array
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Invalid security token. Please try again."];
        }
        if ($id === (int) ($_SESSION['user_id'] ?? 0)) {
            return ["You cannot delete your own account."];
        }
        $target = $this->findById($id);
        if (!$target) {
            return ["User not found."];
        }
        if ($target->getRole() === 'admin' && $this->countAdmins() <= 1) {
            return ["The last administrator cannot be deleted."];
        }
        $stmt = $this->db->prepare('DELETE FROM users WHERE id = :id');
        try {
            return $stmt->execute(['id' => $id]) ? [] : ["An error occurred while deleting the user."];
        } catch (PDOException $e) {
            if ((string) $e->getCode() === '23000') {
                return ["This user has subscription history and cannot be deleted."];
            }
            error_log($e->getMessage());
            return ["An error occurred while deleting the user."];
        }
    }
}
