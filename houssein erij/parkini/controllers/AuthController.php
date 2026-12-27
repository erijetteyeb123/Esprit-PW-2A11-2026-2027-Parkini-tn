<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/avatar_helper.php';
require_once __DIR__ . '/../includes/profile_fields.php';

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

    // ================= ROLE CONTROL =================
    public static function hasRole(string $role): bool
    {
        return self::isAuthenticated() && ($_SESSION['role'] ?? null) === $role;
    }

    public static function requireRole(string $role): void
    {
        self::requireAuth();
        if (($_SESSION['role'] ?? null) !== $role) {
            http_response_code(403);
            die('Access denied: you do not have the required permissions.');
        }
    }

    // ================= DATA ACCESS (requêtes préparées) =================
    /** Vérifie si une valeur existe déjà pour la colonne 'email' ou 'username'. */
    private function existsBy(string $column, string $value, int $excludeId = 0): bool
    {
        if (!in_array($column, ['email', 'username'], true)) {
            return false;
        }
        $stmt = $this->db->prepare("SELECT id FROM users WHERE $column = :value AND id <> :id LIMIT 1");
        $stmt->execute(['value' => $value, 'id' => $excludeId]);
        return (bool) $stmt->fetch();
    }

    private function insertUser(UserModel $user): bool
    {
        $stmt = $this->db->prepare(
            'INSERT INTO users (username, email, nom, prenom, tel, password, role)
             VALUES (:username, :email, :nom, :prenom, :tel, :password, :role)'
        );
        return $stmt->execute([
            'username' => $user->getUsername(),
            'email'    => $user->getEmail(),
            'nom'      => $user->getNom(),
            'prenom'   => $user->getPrenom(),
            'tel'      => $user->getTel(),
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
        if (!$token || empty($_SESSION['csrf_token'])) {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $token);
    }

    // ================= REGISTER =================
    /** @return array<string,string> erreurs indexées par champ (clé 'general' = erreur globale) */
    public function register(array $post): array
    {
        $errors = [];

        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['general' => "Invalid security token. Please try again."];
        }

        $username = trim($post['username'] ?? '');
        $email = trim($post['email'] ?? '');
        $password = $post['password'] ?? '';
        $passwordConfirm = $post['password_confirm'] ?? '';
        $identity = validate_identity($post);
        $errors = $identity['errors'];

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

        if ($password === '') {
            $errors['password'] = "Password is required.";
        } elseif (strlen($password) < 8) {
            $errors['password'] = "Password must be at least 8 characters long.";
        }

        if ($passwordConfirm === '') {
            $errors['password_confirm'] = "Please confirm your password.";
        } elseif ($password !== $passwordConfirm) {
            $errors['password_confirm'] = "Passwords do not match.";
        }

        // Unicité (seulement si le format du champ est déjà valide)
        if (!isset($errors['username']) && $this->existsBy('username', $username)) {
            $errors['username'] = "This username is already taken.";
        }
        if (!isset($errors['email']) && $this->existsBy('email', $email)) {
            $errors['email'] = "This email is already registered.";
        }
        if (!empty($errors)) {
            return $errors;
        }

        $user = new UserModel();
        $user->setUsername($username);
        $user->setEmail($email);
        $user->setNom($identity['data']['nom']);
        $user->setPrenom($identity['data']['prenom']);
        $user->setTel($identity['data']['tel']);
        $user->setPassword(password_hash($password, PASSWORD_DEFAULT));
        $user->setRole('user'); // jamais choisi par le visiteur

        if (!$this->insertUser($user)) {
            $errors['general'] = "An error occurred while creating your account.";
        }
        return $errors;
    }

    // ================= LOGIN =================
    /** @return array<string,string> erreurs indexées par champ */
    public function login(array $post): array
    {
        $errors = [];

        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['general' => "Invalid security token. Please try again."];
        }

        $email    = trim($post['email'] ?? '');
        $password = $post['password'] ?? '';

        if ($email === '') {
            $errors['email'] = "Please enter your email address.";
        }
        if ($password === '') {
            $errors['password'] = "Please enter your password.";
        }
        if (!empty($errors)) {
            return $errors;
        }

        $user = $this->findByEmail($email);
        if (!$user || !password_verify($password, $user->getPassword())) {
            $errors['password'] = "Incorrect email or password.";
            return $errors;
        }

        session_regenerate_id(true);
        $_SESSION['user_id']       = $user->getId();
        $_SESSION['username']      = $user->getUsername();
        $_SESSION['role']          = $user->getRole();
        $_SESSION['last_activity'] = time();
        return [];
    }

    // ================= PROFIL (utilisateur connecté) =================
    /** Modifie username + email de l'utilisateur connecté. @return array<string,string> */
    public function updateProfile(int $userId, array $post): array
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['general' => "Invalid security token. Please try again."];
        }
        $identity = validate_identity($post);
        $errors   = $identity['errors'];
        $username = trim($post['username'] ?? '');
        $email    = trim($post['email'] ?? '');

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
        if (!isset($errors['username']) && $this->existsBy('username', $username, $userId)) {
            $errors['username'] = "This username is already taken.";
        }
        if (!isset($errors['email']) && $this->existsBy('email', $email, $userId)) {
            $errors['email'] = "This email is already registered.";
        }
        if (!empty($errors)) {
            return $errors;
        }

        $stmt = $this->db->prepare('UPDATE users SET username = :username, email = :email, nom = :nom, prenom = :prenom, tel = :tel WHERE id = :id');
        if (!$stmt->execute([
            'username' => $username, 'email' => $email, 'id' => $userId,
            'nom' => $identity['data']['nom'], 'prenom' => $identity['data']['prenom'], 'tel' => $identity['data']['tel'],
        ])) {
            return ['general' => "An error occurred while updating your profile."];
        }
        $_SESSION['username'] = $username;
        return [];
    }

    /** Change le mot de passe de l'utilisateur connecté. @return array<string,string> */
    public function changePassword(int $userId, array $post): array
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['general' => "Invalid security token. Please try again."];
        }
        $errors  = [];
        $current = $post['current_password'] ?? '';
        $new     = $post['new_password'] ?? '';
        $confirm = $post['new_password_confirm'] ?? '';

        $user = $this->findById($userId);
        if (!$user) {
            return ['general' => "User not found."];
        }

        if ($current === '') {
            $errors['current_password'] = "Please enter your current password.";
        } elseif (!password_verify($current, $user->getPassword())) {
            $errors['current_password'] = "Current password is incorrect.";
        }

        if ($new === '') {
            $errors['new_password'] = "Please enter a new password.";
        } elseif (strlen($new) < 8) {
            $errors['new_password'] = "Password must be at least 8 characters long.";
        } elseif ($new === $current) {
            $errors['new_password'] = "The new password must be different from the current one.";
        }

        if ($confirm === '') {
            $errors['new_password_confirm'] = "Please confirm your new password.";
        } elseif ($new !== $confirm) {
            $errors['new_password_confirm'] = "Passwords do not match.";
        }
        if (!empty($errors)) {
            return $errors;
        }

        $stmt = $this->db->prepare('UPDATE users SET password = :password WHERE id = :id');
        if (!$stmt->execute(['password' => password_hash($new, PASSWORD_DEFAULT), 'id' => $userId])) {
            return ['general' => "An error occurred while changing your password."];
        }
        session_regenerate_id(true);
        return [];
    }

    // ================= PHOTO DE PROFIL (stockée en fichier, sans colonne SQL) =================
    /** Supprime toutes les photos d'un utilisateur. */
    private function deleteAvatarsOf(int $userId): void
    {
        foreach (avatar_files_for_user($userId) as $f) {
            @unlink(avatar_dir() . $f);
        }
    }

    /**
     * Envoie / remplace la photo de profil de l'utilisateur connecté (n'importe quelle image JPG, PNG, WebP, GIF).
     * @param array $files le tableau $_FILES
     * @return array<string,string>
     */
    public function uploadAvatar(int $userId, array $post, array $files): array
    {
        $maxMb = avatar_max_mb();

        // Fichier plus gros que post_max_size : PHP vide $_POST et $_FILES
        if (empty($post) && empty($files) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            return ['avatar' => "The image is too large (max $maxMb MB)."];
        }
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['general' => "Invalid security token. Please try again."];
        }

        $file = $files['avatar'] ?? null;
        $code = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($code === UPLOAD_ERR_NO_FILE) {
            return ['avatar' => "Please choose an image."];
        }
        if ($code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE) {
            return ['avatar' => "The image is too large (max $maxMb MB)."];
        }
        if ($code !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            return ['avatar' => "Upload failed. Please try again."];
        }
        if ($file['size'] > avatar_max_bytes()) {
            return ['avatar' => "The image is too large (max $maxMb MB)."];
        }

        // On lit le contenu réel du fichier (pas son nom, ni le type envoyé par le navigateur)
        $info = @getimagesize($file['tmp_name']);
        if ($info === false) {
            return ['avatar' => "The file is not a valid image."];
        }
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
        if (!isset($allowed[$info['mime']])) {
            return ['avatar' => "Only JPG, PNG, WebP or GIF images are allowed."];
        }
        if ($info[0] > AVATAR_MAX_DIMENSION || $info[1] > AVATAR_MAX_DIMENSION) {
            return ['avatar' => "The image is too big (max " . AVATAR_MAX_DIMENSION . " x " . AVATAR_MAX_DIMENSION . " pixels)."];
        }

        if (!is_dir(avatar_dir())) {
            @mkdir(avatar_dir(), 0755, true);
        }
        // Nom généré par le serveur : aucun risque lié au nom d'origine
        $name = 'u' . $userId . '_' . bin2hex(random_bytes(8)) . '.' . $allowed[$info['mime']];
        if (!move_uploaded_file($file['tmp_name'], avatar_dir() . $name)) {
            return ['avatar' => "Could not save the image. Check the write permissions of the uploads/avatars/ folder."];
        }

        // On supprime les anciennes photos (toutes sauf la nouvelle)
        foreach (avatar_files_for_user($userId) as $f) {
            if ($f !== $name) {
                @unlink(avatar_dir() . $f);
            }
        }
        return [];
    }

    /** Supprime la photo de profil : l'image par défaut sera affichée. */
    public function removeAvatar(int $userId, array $post): array
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['general' => "Invalid security token. Please try again."];
        }
        $this->deleteAvatarsOf($userId);
        return [];
    }

    // ================= MOT DE PASSE OUBLIÉ =================
    /**
     * Étape 1 : l'utilisateur donne son email. Réponse volontairement identique que l'email existe ou non
     * (pour ne pas révéler quels comptes existent).
     * @return array{errors: array<string,string>, debug_link: ?string}
     */
    public function requestPasswordReset(array $post): array
    {
        $result = ['errors' => [], 'debug_link' => null];

        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            $result['errors']['general'] = "Invalid security token. Please try again.";
            return $result;
        }
        $email = trim($post['email'] ?? '');
        if ($email === '') {
            $result['errors']['email'] = "Please enter your email address.";
            return $result;
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $result['errors']['email'] = "Invalid email address.";
            return $result;
        }

        try {
            return $this->createResetLink($email, $result);
        } catch (PDOException $e) {
            error_log('Password reset error: ' . $e->getMessage());
            $result['errors']['general'] = MAIL_DEBUG
                ? "Database error: the table 'password_resets' is probably missing. Run migration_password_resets.sql in phpMyAdmin."
                : "Unable to process your request right now. Please try again later.";
            return $result;
        }
    }

    /** @return array{errors: array<string,string>, debug_link: ?string} */
    private function createResetLink(string $email, array $result): array
    {
        $user = $this->findByEmail($email);
        if (!$user) {
            return $result; // même réponse : aucune info sur l'existence du compte
        }

        // Anti-spam : un seul lien par minute et par compte
        $stmt = $this->db->prepare('SELECT created_at FROM password_resets WHERE user_id = :id ORDER BY id DESC LIMIT 1');
        $stmt->execute(['id' => $user->getId()]);
        $last = $stmt->fetchColumn();
        if ($last && (time() - strtotime((string) $last)) < 60) {
            return $result;
        }

        // Un seul lien actif par utilisateur
        $this->db->prepare('DELETE FROM password_resets WHERE user_id = :id')->execute(['id' => $user->getId()]);

        $token = bin2hex(random_bytes(32));                    // envoyé à l'utilisateur
        $hash  = hash('sha256', $token);                       // seul le hash est stocké en base
        $this->db->prepare(
            'INSERT INTO password_resets (user_id, token_hash, expires_at, created_at)
             VALUES (:user_id, :hash, :expires, :created)'
        )->execute([
            'user_id' => $user->getId(),
            'hash'    => $hash,
            'expires' => date('Y-m-d H:i:s', time() + RESET_TOKEN_TTL),
            'created' => date('Y-m-d H:i:s'),
        ]);

        $link = $this->baseUrl() . '/index.php?action=reset_password&token=' . $token;
        $this->sendResetEmail($user->getEmail(), $user->getUsername(), $link);

        if (MAIL_DEBUG) {
            @file_put_contents(
                __DIR__ . '/../storage/reset_links.log',
                '[' . date('Y-m-d H:i:s') . '] ' . $user->getEmail() . ' => ' . $link . PHP_EOL,
                FILE_APPEND | LOCK_EX
            );
            $result['debug_link'] = $link;
        }
        return $result;
    }

    /** URL de base du site : BASE_URL si défini, sinon détectée depuis la requête. */
    private function baseUrl(): string
    {
        if (BASE_URL !== '') {
            return rtrim(BASE_URL, '/');
        }
        $https  = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $folder = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
        return ($https ? 'https' : 'http') . '://' . $host . $folder;
    }

    private function sendResetEmail(string $to, string $username, string $link): void
    {
        $subject = 'Parkini TN - Reset your password';
        $minutes = (int) (RESET_TOKEN_TTL / 60);
        $body = "Hello $username,\r\n\r\n"
              . "We received a request to reset your password. Click the link below to choose a new one:\r\n\r\n"
              . "$link\r\n\r\n"
              . "This link is valid for $minutes minutes and can be used only once.\r\n"
              . "If you did not make this request, you can safely ignore this email.\r\n";
        $headers = 'From: ' . MAIL_FROM . "\r\n" . 'Content-Type: text/plain; charset=UTF-8';
        @mail($to, $subject, $body, $headers);
    }

    /** Le lien (token) est-il valide, non expiré ? Retourne l'id utilisateur ou null. */
    public function validateResetToken(string $token): ?int
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        try {
            $stmt = $this->db->prepare('SELECT user_id FROM password_resets WHERE token_hash = :hash AND expires_at > :now LIMIT 1');
            $stmt->execute(['hash' => hash('sha256', $token), 'now' => date('Y-m-d H:i:s')]);
            $id = $stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log('Password reset error: ' . $e->getMessage());
            return null;
        }
        return $id ? (int) $id : null;
    }

    /**
     * Étape 2 : l'utilisateur choisit un nouveau mot de passe via le lien reçu.
     * @return array<string,string>
     */
    public function resetPassword(string $token, array $post): array
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['general' => "Invalid security token. Please try again."];
        }
        $userId = $this->validateResetToken($token);
        if ($userId === null) {
            return ['general' => "This reset link is invalid or has expired. Please request a new one."];
        }

        $errors   = [];
        $password = $post['password'] ?? '';
        $confirm  = $post['password_confirm'] ?? '';

        if ($password === '') {
            $errors['password'] = "Password is required.";
        } elseif (strlen($password) < 8) {
            $errors['password'] = "Password must be at least 8 characters long.";
        }
        if ($confirm === '') {
            $errors['password_confirm'] = "Please confirm your password.";
        } elseif ($password !== $confirm) {
            $errors['password_confirm'] = "Passwords do not match.";
        }
        if (!empty($errors)) {
            return $errors;
        }

        $this->db->prepare('UPDATE users SET password = :password WHERE id = :id')
                 ->execute(['password' => password_hash($password, PASSWORD_DEFAULT), 'id' => $userId]);
        // Le lien est à usage unique : on supprime tous les liens de cet utilisateur
        $this->db->prepare('DELETE FROM password_resets WHERE user_id = :id')->execute(['id' => $userId]);
        return [];
    }

    // ================= LOGOUT =================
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
