<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/Config.php';

class AuthController
{
    public static function writeAudit(
        string $action,
        ?string $targetType = null,
        ?int $targetId = null,
        ?int $userId = null
    ): void {
        $ipAddress = is_string($_SERVER['REMOTE_ADDR'] ?? null)
            ? substr(trim((string) $_SERVER['REMOTE_ADDR']), 0, 45)
            : 'unknown';
        $statement = Database::get()->prepare(
            'INSERT INTO audit_log (user_id, action, target_type, target_id, ip_address)
             VALUES (:user_id, :action, :target_type, :target_id, :ip_address)'
        );
        $statement->execute([
            'user_id' => $userId,
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'ip_address' => $ipAddress,
        ]);
    }

    public static function writeMail(string $subject, string $address, string $body): void
    {
        $root = dirname(__DIR__);
        $storage = $root . '/storage';
        if (!is_dir($storage)) {
            mkdir($storage, 0775, true);
        }
        $line = sprintf(
            "[%s]\nÀ: %s\nObjet: %s\n%s\n\n",
            date('Y-m-d H:i:s'),
            $address,
            $subject,
            $body
        );
        file_put_contents($storage . '/mails.log', $line, FILE_APPEND | LOCK_EX);
    }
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

        $statement = Database::get()->prepare(
            'SELECT role, password_changed_at FROM user
             WHERE id = :id AND deleted_at IS NULL'
        );
        $statement->execute(['id' => (int) $_SESSION['user']['id']]);
        $account = $statement->fetch();
        if ($account === false) {
            unset($_SESSION['user']);
            Flight::redirect('/connexion?besoin=connexion');
            return false;
        }
        $_SESSION['user']['role'] = $account['role'];
        if (isset($_SESSION['user']['password_changed_at'])
            && $_SESSION['user']['password_changed_at'] !== ($account['password_changed_at'] ?? null)) {
            unset($_SESSION['user']);
            Flight::redirect('/connexion?besoin=connexion');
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
        $fieldErrors = [];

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
                $fieldErrors['name'] = end($errors);
            }
            if ($formData['artist_name'] === '') {
                $errors[] = 'Le nom du groupe ou de l’artiste est obligatoire.';
                $fieldErrors['artist_name'] = end($errors);
            }

            if (filter_var($formData['email'], FILTER_VALIDATE_EMAIL) === false) {
                $errors[] = 'L’adresse e-mail n’est pas valide.';
                $fieldErrors['email'] = end($errors);
            }

            if ($password === '') {
                $errors[] = 'Le mot de passe est obligatoire.';
                $fieldErrors['password'] = end($errors);
            } elseif ($password !== $passwordConfirmation) {
                $errors[] = 'Les deux mots de passe ne correspondent pas.';
                $fieldErrors['password_confirmation'] = end($errors);
            } elseif (strlen($password) > 72) {
                $errors[] = 'Le mot de passe ne doit pas dépasser 72 octets.';
                $fieldErrors['password'] = end($errors);
            } elseif ((function_exists('mb_strlen') ? mb_strlen($password, 'UTF-8') : strlen($password)) < 8) {
                $errors[] = 'Le mot de passe doit contenir au moins 8 caractères.';
                $fieldErrors['password'] = end($errors);
            }

            if ($errors === []) {
                $db = Database::get();
                $statement = $db->prepare('SELECT id FROM user WHERE email = :email');
                $statement->execute(['email' => $formData['email']]);

                if ($statement->fetch() !== false) {
                    $errors[] = 'Cette adresse e-mail est déjà utilisée.';
                    $fieldErrors['email'] = end($errors);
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
                        self::createEmailVerification($userId, $formData['email']);
                    } catch (PDOException $exception) {
                        if ($db->inTransaction()) {
                            $db->rollBack();
                        }
                        $errors[] = 'Le compte ou la fiche client n’a pas pu être créé.';
                        $fieldErrors['email'] = end($errors);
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
        $fieldErrors = [];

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
                self::writeAudit('connexion_echec', 'user', null, null);
                $errors[] = 'Adresse e-mail, mot de passe ou espace de connexion incorrect.';
                $fieldErrors['email'] = end($errors);
                $fieldErrors['password'] = end($errors);
                Flight::response()->status(422);
                require __DIR__ . '/../views/auth/login.php';
                return;
            }

            $statement = Database::get()->prepare(
                'SELECT id, name, email, password_hash, role, password_changed_at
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
                    'password_changed_at' => $user['password_changed_at'],
                ];
                $destination = $staffMode ? '/reservations?connexion=ok' : '/studios?connexion=ok';
                Flight::redirect($destination);
                return;
            }

            $this->recordLoginAttempt($emailKey, $ipAddress);
            self::writeAudit('connexion_echec', 'user', null, $user !== false ? (int) $user['id'] : null);
            $errors[] = 'Adresse e-mail, mot de passe ou espace de connexion incorrect.';
            $fieldErrors['email'] = end($errors);
            $fieldErrors['password'] = end($errors);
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

    public function forgotPassword(): void
    {
        $formData = ['email' => ''];
        $sent = false;

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (!self::validCsrfToken($_POST['csrf_token'] ?? null)) {
                Flight::response()->status(403);
                require __DIR__ . '/../views/auth/forbidden.php';
                return;
            }
            $formData['email'] = is_string($_POST['email'] ?? null)
                ? trim((string) $_POST['email'])
                : '';
            $email = strtolower($formData['email']);
            $ipAddress = $this->loginAttemptIp();
            $db = Database::get();

            $count = $db->prepare(
                'SELECT COUNT(*) FROM password_reset_request
                 WHERE email = :email AND ip_address = :ip_address
                   AND created_at >= datetime(\'now\', \'-15 minutes\')'
            );
            $count->execute(['email' => $email, 'ip_address' => $ipAddress]);
            $requestAllowed = (int) $count->fetchColumn() < 3;

            $insertRequest = $db->prepare(
                'INSERT INTO password_reset_request (email, ip_address) VALUES (:email, :ip_address)'
            );
            $insertRequest->execute(['email' => $email, 'ip_address' => $ipAddress]);

            if ($requestAllowed) {
                $statement = $db->prepare(
                    'SELECT id FROM user WHERE email = :email AND deleted_at IS NULL'
                );
                $statement->execute(['email' => $formData['email']]);
                $user = $statement->fetch();
                if ($user !== false) {
                    $token = bin2hex(random_bytes(32));
                    $tokenHash = hash('sha256', $token);
                    $expiresAt = (new DateTimeImmutable('+30 minutes', new DateTimeZone('UTC')))->format('Y-m-d H:i:s');
                    $reset = $db->prepare(
                        'INSERT INTO password_reset (user_id, token_hash, expires_at)
                         VALUES (:user_id, :token_hash, :expires_at)'
                    );
                    $reset->execute([
                        'user_id' => (int) $user['id'],
                        'token_hash' => $tokenHash,
                        'expires_at' => $expiresAt,
                    ]);
                    $link = Config::baseUrl() . '/reinitialiser?token=' . urlencode($token);
                    self::writeMail(
                        'Réinitialisation du mot de passe StudioFlow',
                        $formData['email'],
                        "Voici ton lien de réinitialisation (valide 30 minutes) :\n" . $link
                    );
                }
            }
            $sent = true;
        }

        require __DIR__ . '/../views/auth/forgot.php';
    }

    public function resetPassword(): void
    {
        $token = is_string($_GET['token'] ?? null) ? trim((string) $_GET['token']) : '';
        $formData = ['password' => '', 'password_confirmation' => ''];
        $errors = [];
        $validToken = $token !== '' && preg_match('/^[a-f0-9]{64}$/', $token) === 1;

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (!self::validCsrfToken($_POST['csrf_token'] ?? null)) {
                Flight::response()->status(403);
                require __DIR__ . '/../views/auth/forbidden.php';
                return;
            }
            $token = is_string($_POST['token'] ?? null) ? trim((string) $_POST['token']) : '';
            $validToken = $token !== '' && preg_match('/^[a-f0-9]{64}$/', $token) === 1;
            $formData['password'] = is_string($_POST['password'] ?? null) ? (string) $_POST['password'] : '';
            $formData['password_confirmation'] = is_string($_POST['password_confirmation'] ?? null)
                ? (string) $_POST['password_confirmation']
                : '';

            if ($formData['password'] === '') {
                $errors[] = 'Le nouveau mot de passe est obligatoire.';
            } elseif ($formData['password'] !== $formData['password_confirmation']) {
                $errors[] = 'Les deux mots de passe ne correspondent pas.';
            } elseif (strlen($formData['password']) > 72) {
                $errors[] = 'Le mot de passe ne doit pas dépasser 72 octets.';
            } elseif ((function_exists('mb_strlen') ? mb_strlen($formData['password'], 'UTF-8') : strlen($formData['password'])) < 8) {
                $errors[] = 'Le mot de passe doit contenir au moins 8 caractères.';
            }

            if ($errors === []) {
                $db = Database::get();
                $tokenHash = hash('sha256', $token);
                $statement = $db->prepare(
                    'SELECT pr.id, pr.user_id
                     FROM password_reset AS pr
                     JOIN user AS u ON u.id = pr.user_id
                     WHERE pr.token_hash = :token_hash
                       AND pr.used_at IS NULL
                       AND pr.expires_at >= datetime(\'now\')
                       AND u.deleted_at IS NULL'
                );
                $statement->execute(['token_hash' => $tokenHash]);
                $reset = $statement->fetch();
                if ($reset === false) {
                    $errors[] = 'Ce lien est expiré ou déjà utilisé.';
                    Flight::response()->status(422);
                } else {
                    try {
                        $db->beginTransaction();
                        $algorithm = in_array('argon2id', password_algos(), true)
                            ? PASSWORD_ARGON2ID
                            : PASSWORD_DEFAULT;
                        $hash = password_hash($formData['password'], $algorithm);
                        $update = $db->prepare(
                            'UPDATE user
                             SET password_hash = :hash,
                                 password_changed_at = CURRENT_TIMESTAMP
                             WHERE id = :id'
                        );
                        $update->execute(['hash' => $hash, 'id' => (int) $reset['user_id']]);
                        $use = $db->prepare(
                            'UPDATE password_reset SET used_at = CURRENT_TIMESTAMP
                             WHERE id = :id'
                        );
                        $use->execute(['id' => (int) $reset['id']]);
                        $invalidate = $db->prepare(
                            'UPDATE password_reset SET used_at = CURRENT_TIMESTAMP
                             WHERE user_id = :user_id AND used_at IS NULL'
                        );
                        $invalidate->execute(['user_id' => (int) $reset['user_id']]);
                        $db->commit();
                        self::writeAudit('reinitialisation_mot_de_passe', 'user', (int) $reset['user_id'], (int) $reset['user_id']);
                        Flight::redirect('/connexion?motdepasse=ok');
                        return;
                    } catch (PDOException $exception) {
                        if ($db->inTransaction()) {
                            $db->rollBack();
                        }
                        $errors[] = 'Le mot de passe n’a pas pu être réinitialisé.';
                        Flight::response()->status(422);
                    }
                }
            } else {
                Flight::response()->status(422);
            }
        }

        require __DIR__ . '/../views/auth/reset.php';
    }

    public static function createEmailVerification(int $userId, string $email): void
    {
        $token = bin2hex(random_bytes(32));
        $expiresAt = (new DateTimeImmutable('+30 minutes', new DateTimeZone('UTC')))->format('Y-m-d H:i:s');
        $statement = Database::get()->prepare(
            'INSERT INTO email_verification (user_id, email, token_hash, expires_at)
             VALUES (:user_id, :email, :token_hash, :expires_at)'
        );
        $statement->execute([
            'user_id' => $userId,
            'email' => $email,
            'token_hash' => hash('sha256', $token),
            'expires_at' => $expiresAt,
        ]);
        $link = Config::baseUrl() . '/verifier-email?token=' . urlencode($token);
        self::writeMail(
            'Vérification de l’adresse e-mail StudioFlow',
            $email,
            "Clique sur ce lien pour vérifier ton adresse (valide 30 minutes) :\n" . $link
        );
    }

    public function verifyEmail(): void
    {
        $token = is_string($_GET['token'] ?? null) ? trim((string) $_GET['token']) : '';
        $message = 'Ce lien est invalide, expiré ou déjà utilisé.';
        $success = false;
        if (preg_match('/^[a-f0-9]{64}$/', $token) === 1) {
            $db = Database::get();
            $statement = $db->prepare(
                'SELECT id, user_id, email FROM email_verification
                 WHERE token_hash = :token_hash
                   AND used_at IS NULL
                   AND expires_at >= datetime(\'now\')'
            );
            $statement->execute(['token_hash' => hash('sha256', $token)]);
            $verification = $statement->fetch();
            if ($verification !== false) {
                $usedEmail = $db->prepare(
                    'SELECT id FROM user
                     WHERE email = :email AND id <> :user_id AND deleted_at IS NULL'
                );
                $usedEmail->execute([
                    'email' => $verification['email'],
                    'user_id' => (int) $verification['user_id'],
                ]);
                if ($usedEmail->fetch() === false) {
                    try {
                        $db->beginTransaction();
                        $updateUser = $db->prepare(
                            'UPDATE user
                             SET email = :email,
                                 pending_email = NULL,
                                 email_verified_at = CURRENT_TIMESTAMP
                             WHERE id = :id'
                        );
                        $updateUser->execute([
                            'email' => $verification['email'],
                            'id' => (int) $verification['user_id'],
                        ]);
                        $updateCustomer = $db->prepare(
                            'UPDATE customer SET email = :email
                             WHERE user_id = :user_id'
                        );
                        $updateCustomer->execute([
                            'email' => $verification['email'],
                            'user_id' => (int) $verification['user_id'],
                        ]);
                        $use = $db->prepare(
                            'UPDATE email_verification SET used_at = CURRENT_TIMESTAMP
                             WHERE id = :id'
                        );
                        $use->execute(['id' => (int) $verification['id']]);
                        $db->commit();
                        self::writeAudit('confirmation_adresse_email', 'user', (int) $verification['user_id'], (int) $verification['user_id']);
                        $message = 'Adresse e-mail vérifiée avec succès.';
                        $success = true;
                    } catch (PDOException $exception) {
                        if ($db->inTransaction()) {
                            $db->rollBack();
                        }
                        $message = 'La vérification n’a pas pu être enregistrée.';
                    }
                } else {
                    $message = 'Cette adresse est déjà utilisée par un autre compte.';
                }
            }
        }
        require __DIR__ . '/../views/auth/verify.php';
    }

    public function resendVerification(): void
    {
        if (!self::requireSignedIn()) {
            return;
        }
        if (!self::validCsrfToken($_POST['csrf_token'] ?? null)) {
            Flight::response()->status(403);
            require __DIR__ . '/../views/auth/forbidden.php';
            return;
        }
        $db = Database::get();
        $userId = (int) $_SESSION['user']['id'];
        $statement = $db->prepare('SELECT email FROM user WHERE id = :id AND deleted_at IS NULL');
        $statement->execute(['id' => $userId]);
        $user = $statement->fetch();
        if ($user !== false) {
            $count = $db->prepare(
                'SELECT COUNT(*) FROM email_verification
                 WHERE user_id = :user_id AND created_at >= datetime(\'now\', \'-15 minutes\')'
            );
            $count->execute(['user_id' => $userId]);
            if ((int) $count->fetchColumn() < 3) {
                self::createEmailVerification($userId, $user['email']);
            }
        }
        Flight::redirect('/mon-compte?verification=envoyee');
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
