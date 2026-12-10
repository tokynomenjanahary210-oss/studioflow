<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/Database.php';

class AuthController
{
    public static function csrfToken(): string
    {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    public static function validCsrfToken(mixed $token): bool
    {
        return is_string($token)
            && isset($_SESSION['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], $token);
    }

    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        ini_set('session.use_strict_mode', '1');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    public static function requireSignedIn(): bool
    {
        if (!isset($_SESSION['user'])) {
            Flight::redirect('/connexion?besoin=connexion');
            return false;
        }

        return true;
    }

    public static function requireRoles(array $allowedRoles): bool
    {
        if (!self::requireSignedIn()) {
            return false;
        }

        if (!in_array($_SESSION['user']['role'], $allowedRoles, true)) {
            Flight::response()->status(403);
            require __DIR__ . '/../views/auth/forbidden.php';
            return false;
        }

        return true;
    }

    public function register(): void
    {
        if (isset($_SESSION['user'])) {
            Flight::redirect($_SESSION['user']['role'] === 'administrateur' ? '/clients' : '/studios');
            return;
        }

        $formData = ['name' => '', 'artist_name' => '', 'email' => '', 'phone' => ''];
        $errors = [];

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (!self::validCsrfToken($_POST['csrf_token'] ?? null)) {
                Flight::response()->status(403);
                require __DIR__ . '/../views/auth/forbidden.php';
                return;
            }

            foreach ($formData as $field => $defaultValue) {
                $value = $_POST[$field] ?? '';
                $formData[$field] = is_string($value) ? trim($value) : '';
            }
            $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
            $passwordConfirmation = is_string($_POST['password_confirmation'] ?? null)
                ? $_POST['password_confirmation']
                : '';

            if ($formData['name'] === '') {
                $errors[] = 'Ton nom de contact est obligatoire.';
            }
            if ($formData['artist_name'] === '') {
                $errors[] = 'Le nom du groupe ou de l’artiste est obligatoire.';
            }

            if (filter_var($formData['email'], FILTER_VALIDATE_EMAIL) === false) {
                $errors[] = 'L’adresse e-mail n’est pas valide.';
            }

            if ($password === '') {
                $errors[] = 'Le mot de passe est obligatoire.';
            } elseif ($password !== $passwordConfirmation) {
                $errors[] = 'Les deux mots de passe ne correspondent pas.';
            } elseif (strlen($password) > 72) {
                $errors[] = 'Le mot de passe ne doit pas dépasser 72 octets.';
            } elseif ((function_exists('mb_strlen') ? mb_strlen($password, 'UTF-8') : strlen($password)) < 8) {
                $errors[] = 'Le mot de passe doit contenir au moins 8 caractères.';
            }

            if ($errors === []) {
                $db = Database::get();
                $statement = $db->prepare('SELECT id FROM user WHERE email = :email');
                $statement->execute(['email' => $formData['email']]);

                if ($statement->fetch() !== false) {
                    $errors[] = 'Cette adresse e-mail est déjà utilisée.';
                } else {
                    $algorithm = in_array('argon2id', password_algos(), true)
                        ? PASSWORD_ARGON2ID
                        : PASSWORD_DEFAULT;
                    $passwordHash = password_hash($password, $algorithm);

                    try {
                        $db->beginTransaction();
                        $statement = $db->prepare(
                            'INSERT INTO user (name, email, password_hash)
                             VALUES (:name, :email, :password_hash)'
                        );
                        $statement->execute([
                            'name' => $formData['name'],
                            'email' => $formData['email'],
                            'password_hash' => $passwordHash,
                        ]);
                        $userId = (int) $db->lastInsertId();
                        $statement = $db->prepare(
                            'INSERT INTO customer (user_id, name, contact_name, email, phone)
                             VALUES (:user_id, :name, :contact_name, :email, :phone)'
                        );
                        $statement->execute([
                            'user_id' => $userId,
                            'name' => $formData['artist_name'],
                            'contact_name' => $formData['name'],
                            'email' => $formData['email'],
                            'phone' => $formData['phone'] !== '' ? $formData['phone'] : null,
                        ]);
                        $db->commit();
                    } catch (PDOException $exception) {
                        if ($db->inTransaction()) {
                            $db->rollBack();
                        }
                        $errors[] = 'Le compte ou la fiche client n’a pas pu être créé.';
                        Flight::response()->status(422);
                        require __DIR__ . '/../views/auth/register.php';
                        return;
                    }

                    Flight::redirect('/connexion?inscription=ok');
                    return;
                }
            }

            Flight::response()->status(422);
        }

        require __DIR__ . '/../views/auth/register.php';
    }

    public function login(): void
    {
        $this->handleLogin(false);
    }

    public function staffLogin(): void
    {
        $this->handleLogin(true);
    }

    private function handleLogin(bool $staffMode): void
    {
        $loginMode = $staffMode ? 'staff' : 'client';
        $loginAction = $staffMode ? '/connexion/equipe' : '/connexion';

        if (isset($_SESSION['user'])) {
            $destination = in_array($_SESSION['user']['role'], ['gestionnaire', 'administrateur'], true)
                ? '/reservations'
                : '/studios';
            Flight::redirect($destination);
            return;
        }

        $formData = ['email' => ''];
        $errors = [];

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (!self::validCsrfToken($_POST['csrf_token'] ?? null)) {
                Flight::response()->status(403);
                require __DIR__ . '/../views/auth/forbidden.php';
                return;
            }

            $email = $_POST['email'] ?? '';
            $password = $_POST['password'] ?? '';
            $formData['email'] = is_string($email) ? trim($email) : '';
            $password = is_string($password) ? $password : '';

            $emailKey = strtolower($formData['email']);
            $ipAddress = $this->loginAttemptIp();
            if ($this->loginAttemptCount($emailKey, $ipAddress) >= 5) {
                $errors[] = 'Adresse e-mail, mot de passe ou espace de connexion incorrect.';
                Flight::response()->status(422);
                require __DIR__ . '/../views/auth/login.php';
                return;
            }

            $statement = Database::get()->prepare(
                'SELECT id, name, email, password_hash, role
                 FROM user
                 WHERE email = :email AND deleted_at IS NULL'
            );
            $statement->execute(['email' => $formData['email']]);
            $user = $statement->fetch();

            $roleMatchesMode = $user !== false && (
                $staffMode
                    ? in_array($user['role'], ['gestionnaire', 'administrateur'], true)
                    : $user['role'] === 'utilisateur'
            );

            if ($user !== false && $roleMatchesMode && password_verify($password, $user['password_hash'])) {
                $this->clearLoginAttempts($emailKey, $ipAddress);
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id' => (int) $user['id'],
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'role' => $user['role'],
                ];
                $destination = $staffMode ? '/reservations?connexion=ok' : '/studios?connexion=ok';
                Flight::redirect($destination);
                return;
            }

            $this->recordLoginAttempt($emailKey, $ipAddress);
            $errors[] = 'Adresse e-mail, mot de passe ou espace de connexion incorrect.';
            Flight::response()->status(422);
        }

        require __DIR__ . '/../views/auth/login.php';
    }

    private function loginAttemptIp(): string
    {
        $ipAddress = is_string($_SERVER['REMOTE_ADDR'] ?? null)
            ? trim((string) $_SERVER['REMOTE_ADDR'])
            : 'unknown';
        return strlen($ipAddress) > 45 ? substr($ipAddress, 0, 45) : $ipAddress;
    }

    private function loginAttemptCount(string $email, string $ipAddress): int
    {
        $statement = Database::get()->prepare(
            'SELECT COUNT(*)
             FROM login_attempt
             WHERE email = :email AND ip_address = :ip_address
               AND attempted_at >= datetime(\'now\', \'-10 minutes\')'
        );
        $statement->execute(['email' => $email, 'ip_address' => $ipAddress]);
        return (int) $statement->fetchColumn();
    }

    private function recordLoginAttempt(string $email, string $ipAddress): void
    {
        $statement = Database::get()->prepare(
            'INSERT INTO login_attempt (email, ip_address)
             VALUES (:email, :ip_address)'
        );
        $statement->execute(['email' => $email, 'ip_address' => $ipAddress]);
    }

    private function clearLoginAttempts(string $email, string $ipAddress): void
    {
        $statement = Database::get()->prepare(
            'DELETE FROM login_attempt
             WHERE email = :email AND ip_address = :ip_address'
        );
        $statement->execute(['email' => $email, 'ip_address' => $ipAddress]);
    }

    public function logout(): void
    {
        if (!self::validCsrfToken($_POST['csrf_token'] ?? null)) {
            Flight::response()->status(403);
            require __DIR__ . '/../views/auth/forbidden.php';
            return;
        }

        $staffMode = in_array($_SESSION['user']['role'] ?? '', ['gestionnaire', 'administrateur'], true);
        unset($_SESSION['user']);
        session_regenerate_id(true);
        Flight::redirect($staffMode ? '/connexion/equipe?deconnexion=ok' : '/connexion?deconnexion=ok');
    }
}
