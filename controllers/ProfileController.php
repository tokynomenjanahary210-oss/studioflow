<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/Database.php';

class ProfileController
{
    public function index(): void
    {
        if (!AuthController::requireRoles(['utilisateur', 'gestionnaire', 'administrateur'])) {
            return;
        }

        $db = Database::get();
        $userId = (int) $_SESSION['user']['id'];
        $isStaff = in_array($_SESSION['user']['role'], ['gestionnaire', 'administrateur'], true);
        $nameStatement = $db->prepare(
            'SELECT name, email, pending_email, email_verified_at
             FROM user WHERE id = :id AND deleted_at IS NULL'
        );
        $nameStatement->execute(['id' => $userId]);
        $account = $nameStatement->fetch();
        if ($account === false) {
            AuthController::logout();
            return;
        }
        $statement = $db->prepare(
            'SELECT name, contact_name, phone FROM customer
             WHERE user_id = :user_id AND deleted_at IS NULL'
        );
        $statement->execute(['user_id' => $userId]);
        $customer = $statement->fetch();

        $formData = $customer === false
            ? [
                'name' => $account['name'],
                'artist_name' => '',
                'contact_name' => $_SESSION['user']['name'],
                'phone' => '',
                'email' => $account['email'],
            ]
            : [
                'name' => $account['name'],
                'artist_name' => $customer['name'],
                'contact_name' => $customer['contact_name'] ?? '',
                'phone' => $customer['phone'] ?? '',
                'email' => $account['email'],
            ];
        $errors = [];
        $fieldErrors = [];

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            foreach ($formData as $field => $default) {
                $value = $_POST[$field] ?? '';
                $formData[$field] = is_string($value) ? trim($value) : $default;
            }
            $formData['email'] = (string) $account['email'];

            if (!AuthController::validCsrfToken($_POST['csrf_token'] ?? null)) {
                Flight::response()->status(403);
                require __DIR__ . '/../views/auth/forbidden.php';
                return;
            }
            if ($formData['name'] === '') {
                $errors[] = 'Le nom est obligatoire.';
                $fieldErrors['name'] = end($errors);
            }
            if (!$isStaff && $formData['artist_name'] === '') {
                $errors[] = 'Le nom du groupe ou de l’artiste est obligatoire.';
                $fieldErrors['artist_name'] = end($errors);
            }
            if (!$isStaff && $formData['contact_name'] === '') {
                $errors[] = 'Le nom de contact est obligatoire.';
                $fieldErrors['contact_name'] = end($errors);
            }
<<<<<<< HEAD
=======
            if (filter_var($formData['email'], FILTER_VALIDATE_EMAIL) === false) {
                $errors[] = 'L’adresse e-mail n’est pas valide.';
                $fieldErrors['email'] = end($errors);
            } else {
                $emailCheck = $db->prepare(
                    'SELECT id FROM user
                     WHERE email = :email AND id <> :user_id AND deleted_at IS NULL'
                );
                $emailCheck->execute([
                    'email' => $formData['email'],
                    'user_id' => $userId,
                ]);
                if ($emailCheck->fetch() !== false) {
                    $errors[] = 'Cette adresse e-mail est déjà utilisée.';
                    $fieldErrors['email'] = end($errors);
                }
            }

>>>>>>> 3de25f5 (affichage des erreur dans les formulaire produit, client, inscription,connexion et profil)
            $currentPassword = is_string($_POST['current_password'] ?? null)
                ? $_POST['current_password']
                : '';
            $newPassword = is_string($_POST['new_password'] ?? null)
                ? $_POST['new_password']
                : '';
            $newPasswordConfirmation = is_string($_POST['new_password_confirmation'] ?? null)
                ? $_POST['new_password_confirmation']
                : '';
            $pendingEmail = is_string($_POST['pending_email'] ?? null)
                ? strtolower(trim((string) $_POST['pending_email']))
                : '';
            $emailChangeRequested = $pendingEmail !== '' && $pendingEmail !== strtolower((string) $account['email']);
            if ($emailChangeRequested) {
                if (filter_var($pendingEmail, FILTER_VALIDATE_EMAIL) === false) {
                    $errors[] = 'La nouvelle adresse e-mail n’est pas valide.';
                } else {
                    $emailCheck = $db->prepare(
                        'SELECT id FROM user
                         WHERE email = :email AND id <> :user_id AND deleted_at IS NULL'
                    );
                    $emailCheck->execute(['email' => $pendingEmail, 'user_id' => $userId]);
                    if ($emailCheck->fetch() !== false) {
                        $errors[] = 'Cette adresse e-mail est déjà utilisée.';
                    }
                    $passwordCheck = $db->prepare(
                        'SELECT password_hash FROM user WHERE id = :id AND deleted_at IS NULL'
                    );
                    $passwordCheck->execute(['id' => $userId]);
                    $passwordRow = $passwordCheck->fetch();
                    if ($passwordRow === false || !password_verify($currentPassword, $passwordRow['password_hash'])) {
                        $errors[] = 'Le mot de passe actuel est incorrect.';
                    }
                }
            }

            if ($emailChangeRequested && $currentPassword === '') {
                $errors[] = 'Saisis ton mot de passe actuel pour changer l’adresse e-mail.';
            }
            $passwordRequested = $newPassword !== '' || $newPasswordConfirmation !== '';
            $newPasswordHash = null;
            if ($passwordRequested) {
                $passwordStatement = $db->prepare(
                    'SELECT password_hash FROM user WHERE id = :id AND deleted_at IS NULL'
                );
                $passwordStatement->execute(['id' => $userId]);
                $passwordRow = $passwordStatement->fetch();
                if ($passwordRow === false || !password_verify($currentPassword, $passwordRow['password_hash'])) {
                    $errors[] = 'L’ancien mot de passe est incorrect.';
                    $fieldErrors['current_password'] = end($errors);
                }
                if ($newPassword === '') {
                    $errors[] = 'Le nouveau mot de passe est obligatoire.';
                    $fieldErrors['new_password'] = end($errors);
                } elseif (strlen($newPassword) > 72) {
                    $errors[] = 'Le nouveau mot de passe ne doit pas dépasser 72 octets.';
                    $fieldErrors['new_password'] = end($errors);
                } elseif ((function_exists('mb_strlen') ? mb_strlen($newPassword, 'UTF-8') : strlen($newPassword)) < 8) {
                    $errors[] = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
                    $fieldErrors['new_password'] = end($errors);
                } elseif ($newPassword !== $newPasswordConfirmation) {
                    $errors[] = 'La confirmation du nouveau mot de passe ne correspond pas.';
                    $fieldErrors['new_password_confirmation'] = end($errors);
                } else {
                    $algorithm = in_array('argon2id', password_algos(), true)
                        ? PASSWORD_ARGON2ID
                        : PASSWORD_DEFAULT;
                    $newPasswordHash = password_hash($newPassword, $algorithm);
                }
            }

            if ($errors === []) {
                try {
                    $db->beginTransaction();
                    $updateEmail = $db->prepare(
                        'UPDATE user SET name = :name WHERE id = :id'
                    );
                    $updateEmail->execute([
                        'name' => $formData['name'],
                        'id' => $userId,
                    ]);
                    if ($emailChangeRequested) {
                        $pending = $db->prepare(
                            'UPDATE user SET pending_email = :pending_email WHERE id = :id'
                        );
                        $pending->execute([
                            'pending_email' => $pendingEmail,
                            'id' => $userId,
                        ]);
                    }
                    if ($newPasswordHash !== null) {
                        $updatePassword = $db->prepare(
                            'UPDATE user
                             SET password_hash = :password_hash,
                                 password_changed_at = CURRENT_TIMESTAMP
                             WHERE id = :id'
                        );
                        $updatePassword->execute([
                            'password_hash' => $newPasswordHash,
                            'id' => $userId,
                        ]);
                    }
                    if (!$isStaff) {
                        $statement = $db->prepare(
                            'INSERT INTO customer (user_id, name, contact_name, email, phone)
                             VALUES (:user_id, :name, :contact_name, :email, :phone)
                             ON CONFLICT(user_id) DO UPDATE SET
                                name = excluded.name,
                                contact_name = excluded.contact_name,
                                email = excluded.email,
                                phone = excluded.phone,
                                deleted_at = NULL'
                        );
                        $statement->execute([
                            'user_id' => $userId,
                            'name' => $formData['artist_name'],
                            'contact_name' => $formData['contact_name'],
                            'email' => $formData['email'],
                            'phone' => $formData['phone'] !== '' ? $formData['phone'] : null,
                        ]);
                    }
                    $db->commit();
                    if ($newPasswordHash !== null) {
                        AuthController::writeAudit('modification_mot_de_passe', 'user', $userId, $userId);
                        $_SESSION['user']['password_changed_at'] = gmdate('Y-m-d H:i:s');
                    }
                    if ($emailChangeRequested) {
                        AuthController::createEmailVerification($userId, $pendingEmail);
                        AuthController::writeAudit('demande_changement_adresse_email', 'user', $userId, $userId);
                    }
                    $_SESSION['user']['name'] = $formData['name'];
                    $_SESSION['user']['email'] = $formData['email'];
                    Flight::redirect('/mon-compte?enregistre=1');
                    return;
                } catch (PDOException $exception) {
                    if ($db->inTransaction()) {
                        $db->rollBack();
                    }
                    $errors[] = 'Le profil n’a pas pu être enregistré. Réessaie.';
                    Flight::response()->status(422);
                }
            } else {
                Flight::response()->status(422);
            }
        }

        require __DIR__ . '/../views/profile/index.php';
    }
}
