<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/Database.php';

class ProfileController
{
    public function index(): void
    {
        if (!AuthController::requireRoles(['utilisateur'])) {
            return;
        }

        $db = Database::get();
        $userId = (int) $_SESSION['user']['id'];
        $statement = $db->prepare(
            'SELECT name, contact_name, phone FROM customer
             WHERE user_id = :user_id AND deleted_at IS NULL'
        );
        $statement->execute(['user_id' => $userId]);
        $customer = $statement->fetch();

        $formData = $customer === false
            ? [
                'artist_name' => '',
                'contact_name' => $_SESSION['user']['name'],
                'phone' => '',
                'email' => $_SESSION['user']['email'],
            ]
            : [
                'artist_name' => $customer['name'],
                'contact_name' => $customer['contact_name'] ?? '',
                'phone' => $customer['phone'] ?? '',
                'email' => $_SESSION['user']['email'],
            ];
        $errors = [];

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            foreach ($formData as $field => $default) {
                $value = $_POST[$field] ?? '';
                $formData[$field] = is_string($value) ? trim($value) : $default;
            }

            if (!AuthController::validCsrfToken($_POST['csrf_token'] ?? null)) {
                Flight::response()->status(403);
                require __DIR__ . '/../views/auth/forbidden.php';
                return;
            }
            if ($formData['artist_name'] === '') {
                $errors[] = 'Le nom du groupe ou de l’artiste est obligatoire.';
            }
            if ($formData['contact_name'] === '') {
                $errors[] = 'Le nom de contact est obligatoire.';
            }
            if (filter_var($formData['email'], FILTER_VALIDATE_EMAIL) === false) {
                $errors[] = 'L’adresse e-mail n’est pas valide.';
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
                }
            }

            $currentPassword = is_string($_POST['current_password'] ?? null)
                ? $_POST['current_password']
                : '';
            $newPassword = is_string($_POST['new_password'] ?? null)
                ? $_POST['new_password']
                : '';
            $newPasswordConfirmation = is_string($_POST['new_password_confirmation'] ?? null)
                ? $_POST['new_password_confirmation']
                : '';
            $passwordRequested = $currentPassword !== '' || $newPassword !== '' || $newPasswordConfirmation !== '';
            $newPasswordHash = null;
            if ($passwordRequested) {
                $passwordStatement = $db->prepare(
                    'SELECT password_hash FROM user WHERE id = :id AND deleted_at IS NULL'
                );
                $passwordStatement->execute(['id' => $userId]);
                $passwordRow = $passwordStatement->fetch();
                if ($passwordRow === false || !password_verify($currentPassword, $passwordRow['password_hash'])) {
                    $errors[] = 'L’ancien mot de passe est incorrect.';
                }
                if ($newPassword === '') {
                    $errors[] = 'Le nouveau mot de passe est obligatoire.';
                } elseif (strlen($newPassword) > 72) {
                    $errors[] = 'Le nouveau mot de passe ne doit pas dépasser 72 octets.';
                } elseif ((function_exists('mb_strlen') ? mb_strlen($newPassword, 'UTF-8') : strlen($newPassword)) < 8) {
                    $errors[] = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
                } elseif ($newPassword !== $newPasswordConfirmation) {
                    $errors[] = 'La confirmation du nouveau mot de passe ne correspond pas.';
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
                        'UPDATE user SET email = :email WHERE id = :id'
                    );
                    $updateEmail->execute([
                        'email' => $formData['email'],
                        'id' => $userId,
                    ]);
                    if ($newPasswordHash !== null) {
                        $updatePassword = $db->prepare(
                            'UPDATE user SET password_hash = :password_hash WHERE id = :id'
                        );
                        $updatePassword->execute([
                            'password_hash' => $newPasswordHash,
                            'id' => $userId,
                        ]);
                    }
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
                    $db->commit();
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
