<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/Database.php';

class CustomerController
{
    public function index(): void
    {
        if (!AuthController::requireRoles(['administrateur'])) {
            return;
        }

        $db = Database::get();
        $perPage = 5;
        $requestedPage = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
        $page = is_int($requestedPage) && $requestedPage > 0 ? $requestedPage : 1;

        $totalCustomers = (int) $db->query(
            'SELECT COUNT(*) FROM customer WHERE deleted_at IS NULL'
        )->fetchColumn();
        $totalPages = max(1, (int) ceil($totalCustomers / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;

        $statement = $db->prepare(
            'SELECT id, name, contact_name, email, phone, created_at
             FROM customer
             WHERE deleted_at IS NULL
             ORDER BY id DESC
             LIMIT :limit OFFSET :offset'
        );
        $statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();
        $customers = $statement->fetchAll();

        require __DIR__ . '/../views/customers/index.php';
    }

    public function show(string $id): void
    {
        if (!AuthController::requireRoles(['administrateur'])) {
            return;
        }

        $customerId = filter_var($id, FILTER_VALIDATE_INT);

        if ($customerId === false || $customerId < 1) {
            $this->notFound();
            return;
        }

        $statement = Database::get()->prepare(
            'SELECT id, name, contact_name, email, phone, created_at
             FROM customer
             WHERE id = :id AND deleted_at IS NULL'
        );
        $statement->execute(['id' => $customerId]);
        $customer = $statement->fetch();

        if ($customer === false) {
            $this->notFound();
            return;
        }

        require __DIR__ . '/../views/customers/show.php';
    }

    public function create(): void
    {
        if (!AuthController::requireRoles(['administrateur'])) {
            return;
        }

        $formData = [
            'name' => '',
            'contact_name' => '',
            'email' => '',
            'phone' => '',
        ];
        $errors = [];

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            foreach ($formData as $field => $defaultValue) {
                $value = $_POST[$field] ?? '';
                $formData[$field] = is_string($value) ? trim($value) : '';
            }

            if ($formData['name'] === '') {
                $errors[] = 'Le nom du groupe ou de l’artiste est obligatoire.';
            }

            if ($formData['email'] !== '' && filter_var($formData['email'], FILTER_VALIDATE_EMAIL) === false) {
                $errors[] = 'L’adresse e-mail n’est pas valide.';
            }

            if ($errors === []) {
                $statement = Database::get()->prepare(
                    'INSERT INTO customer (name, contact_name, email, phone)
                     VALUES (:name, :contact_name, :email, :phone)'
                );
                $statement->execute([
                    'name' => $formData['name'],
                    'contact_name' => $formData['contact_name'] !== '' ? $formData['contact_name'] : null,
                    'email' => $formData['email'] !== '' ? $formData['email'] : null,
                    'phone' => $formData['phone'] !== '' ? $formData['phone'] : null,
                ]);

                Flight::redirect('/clients?created=1');
                return;
            }

            Flight::response()->status(422);
        }

        require __DIR__ . '/../views/customers/create.php';
    }

    public function edit(string $id): void
    {
        if (!AuthController::requireRoles(['administrateur'])) {
            return;
        }

        $customerId = filter_var($id, FILTER_VALIDATE_INT);

        if ($customerId === false || $customerId < 1) {
            $this->notFound();
            return;
        }

        $db = Database::get();
        $statement = $db->prepare(
            'SELECT id, name, contact_name, email, phone
             FROM customer
             WHERE id = :id AND deleted_at IS NULL'
        );
        $statement->execute(['id' => $customerId]);
        $customer = $statement->fetch();

        if ($customer === false) {
            $this->notFound();
            return;
        }

        $formData = [
            'name' => $customer['name'],
            'contact_name' => $customer['contact_name'] ?? '',
            'email' => $customer['email'] ?? '',
            'phone' => $customer['phone'] ?? '',
        ];
        $errors = [];

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            foreach ($formData as $field => $currentValue) {
                $value = $_POST[$field] ?? '';
                $formData[$field] = is_string($value) ? trim($value) : '';
            }

            if ($formData['name'] === '') {
                $errors[] = 'Le nom du groupe ou de l’artiste est obligatoire.';
            }

            if ($formData['email'] !== '' && filter_var($formData['email'], FILTER_VALIDATE_EMAIL) === false) {
                $errors[] = 'L’adresse e-mail n’est pas valide.';
            }

            if ($errors === []) {
                $statement = $db->prepare(
                    'UPDATE customer
                     SET name = :name, contact_name = :contact_name, email = :email, phone = :phone
                     WHERE id = :id AND deleted_at IS NULL'
                );
                $statement->execute([
                    'id' => $customerId,
                    'name' => $formData['name'],
                    'contact_name' => $formData['contact_name'] !== '' ? $formData['contact_name'] : null,
                    'email' => $formData['email'] !== '' ? $formData['email'] : null,
                    'phone' => $formData['phone'] !== '' ? $formData['phone'] : null,
                ]);

                Flight::redirect('/clients/' . $customerId . '?updated=1');
                return;
            }

            Flight::response()->status(422);
        }

        require __DIR__ . '/../views/customers/edit.php';
    }

    public function delete(string $id): void
    {
        if (!AuthController::requireRoles(['administrateur'])) {
            return;
        }

        $customerId = filter_var($id, FILTER_VALIDATE_INT);

        if ($customerId === false || $customerId < 1) {
            $this->notFound();
            return;
        }

        $statement = Database::get()->prepare(
            'UPDATE customer
             SET deleted_at = CURRENT_TIMESTAMP
             WHERE id = :id AND deleted_at IS NULL'
        );
        $statement->execute(['id' => $customerId]);

        if ($statement->rowCount() === 0) {
            $this->notFound();
            return;
        }

        Flight::redirect('/clients?deleted=1');
    }

    private function notFound(): void
    {
        Flight::response()->status(404);
        require __DIR__ . '/../views/customers/not_found.php';
    }
}
