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
            ? ['artist_name' => '', 'contact_name' => $_SESSION['user']['name'], 'phone' => '']
            : [
                'artist_name' => $customer['name'],
                'contact_name' => $customer['contact_name'] ?? '',
                'phone' => $customer['phone'] ?? '',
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

            if ($errors === []) {
                try {
                    $db->beginTransaction();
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
                        'email' => $_SESSION['user']['email'],
                        'phone' => $formData['phone'] !== '' ? $formData['phone'] : null,
                    ]);
                    $db->commit();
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
