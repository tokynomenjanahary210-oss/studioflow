<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/Database.php';

class CustomerController
{
    public function index(): void
    {
        if (!AuthController::requireRoles(['gestionnaire', 'administrateur'])) {
            return;
        }

        $db = Database::get();
        $perPage = 5;
        $requestedPage = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
        $page = is_int($requestedPage) && $requestedPage > 0 ? $requestedPage : 1;
        $query = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
        $sort = is_string($_GET['sort'] ?? null) ? $_GET['sort'] : 'id';
        $direction = is_string($_GET['dir'] ?? null) && strtolower($_GET['dir']) === 'asc' ? 'ASC' : 'DESC';
        $sortMap = [
            'id' => 'id',
            'name' => 'name',
            'contact_name' => 'contact_name',
            'email' => 'email',
            'phone' => 'phone',
        ];
        $orderExpression = $sortMap[$sort] ?? $sortMap['id'];

        $parameters = [];
        $where = 'deleted_at IS NULL';
        if ($query !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $query);
            $where .= ' AND (name LIKE :query ESCAPE \'\\\' OR contact_name LIKE :query ESCAPE \'\\\' OR email LIKE :query ESCAPE \'\\\' OR phone LIKE :query ESCAPE \'\\\' OR CAST(id AS TEXT) LIKE :query ESCAPE \'\\\')';
            $parameters['query'] = '%' . $escaped . '%';
        }

        $countStatement = $db->prepare('SELECT COUNT(*) FROM customer WHERE ' . $where);
        $countStatement->execute($parameters);
        $totalCustomers = (int) $countStatement->fetchColumn();
        $totalPages = max(1, (int) ceil($totalCustomers / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;

        $statement = $db->prepare(
            'SELECT id, name, contact_name, email, phone, created_at
             FROM customer
             WHERE ' . $where . '
             ORDER BY ' . $orderExpression . ' ' . $direction . ', id DESC
             LIMIT :limit OFFSET :offset'
        );
        foreach ($parameters as $key => $value) {
            $statement->bindValue(':' . $key, $value);
        }
        $statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();
        $customers = $statement->fetchAll();

        require __DIR__ . '/../views/customers/index.php';
    }

    public function show(string $id): void
    {
        if (!AuthController::requireRoles(['gestionnaire', 'administrateur'])) {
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

        $reservationStatement = Database::get()->prepare(
            'SELECT o.id, o.session_date, o.starts_at, o.ends_at, o.status, o.total_amount,
                    r.code AS room_code, b.code AS building_code,
                    (SELECT GROUP_CONCAT(e.name, ", ")
                     FROM order_equipment AS oe
                     JOIN equipment AS e ON e.id = oe.equipment_id
                     WHERE oe.order_id = o.id) AS equipment_names,
                    (SELECT GROUP_CONCAT(s.name, ", ")
                     FROM order_service AS os
                     JOIN service AS s ON s.id = os.service_id
                     WHERE os.order_id = o.id) AS service_names
             FROM orders AS o
             LEFT JOIN room AS r ON r.id = o.room_id
             LEFT JOIN building AS b ON b.id = r.building_id
             WHERE o.customer_id = :customer_id
               AND o.deleted_at IS NULL
             ORDER BY COALESCE(o.starts_at, o.session_date) DESC, o.id DESC'
        );
        $reservationStatement->execute(['customer_id' => $customerId]);
        $reservations = $reservationStatement->fetchAll();

        require __DIR__ . '/../views/customers/show.php';
    }

    public function create(): void
    {
        if (!AuthController::requireRoles(['gestionnaire', 'administrateur'])) {
            return;
        }

        $formData = [
            'name' => '',
            'contact_name' => '',
            'email' => '',
            'phone' => '',
        ];
        $errors = [];
        $fieldErrors = [];

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (!AuthController::validCsrfToken($_POST['csrf_token'] ?? null)) {
                Flight::response()->status(403);
                require __DIR__ . '/../views/auth/forbidden.php';
                return;
            }

            foreach ($formData as $field => $defaultValue) {
                $value = $_POST[$field] ?? '';
                $formData[$field] = is_string($value) ? trim($value) : '';
            }

            if ($formData['name'] === '') {
                $errors[] = 'Le nom du groupe ou de l’artiste est obligatoire.';
                $fieldErrors['name'] = end($errors);
            }

            if ($formData['email'] !== '' && filter_var($formData['email'], FILTER_VALIDATE_EMAIL) === false) {
                $errors[] = 'L’adresse e-mail n’est pas valide.';
                $fieldErrors['email'] = end($errors);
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
        if (!AuthController::requireRoles(['gestionnaire', 'administrateur'])) {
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
        $fieldErrors = [];

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (!AuthController::validCsrfToken($_POST['csrf_token'] ?? null)) {
                Flight::response()->status(403);
                require __DIR__ . '/../views/auth/forbidden.php';
                return;
            }

            foreach ($formData as $field => $currentValue) {
                $value = $_POST[$field] ?? '';
                $formData[$field] = is_string($value) ? trim($value) : '';
            }

            if ($formData['name'] === '') {
                $errors[] = 'Le nom du groupe ou de l’artiste est obligatoire.';
                $fieldErrors['name'] = end($errors);
            }

            if ($formData['email'] !== '' && filter_var($formData['email'], FILTER_VALIDATE_EMAIL) === false) {
                $errors[] = 'L’adresse e-mail n’est pas valide.';
                $fieldErrors['email'] = end($errors);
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

    public function deletedIndex(): void
    {
        if (!AuthController::requireRoles(['administrateur'])) {
            return;
        }
        $customers = Database::get()->query(
            'SELECT id, name, contact_name, email, phone, deleted_at
             FROM customer
             WHERE deleted_at IS NOT NULL
             ORDER BY deleted_at DESC, id DESC'
        )->fetchAll();
        require __DIR__ . '/../views/customers/deleted.php';
    }

    public function hardDelete(string $id): void
    {
        if (!AuthController::requireRoles(['administrateur'])) {
            return;
        }
        if (!AuthController::validCsrfToken($_POST['csrf_token'] ?? null)) {
            Flight::response()->status(403);
            require __DIR__ . '/../views/auth/forbidden.php';
            return;
        }
        $customerId = filter_var($id, FILTER_VALIDATE_INT);
        if ($customerId === false || $customerId < 1) {
            $this->notFound();
            return;
        }
        $db = Database::get();
        $count = $db->prepare(
            'SELECT COUNT(*) FROM orders WHERE customer_id = :customer_id'
        );
        $count->execute(['customer_id' => $customerId]);
        if ((int) $count->fetchColumn() > 0) {
            Flight::redirect('/clients/supprimes?suppression_bloquee=1');
            return;
        }
        $statement = $db->prepare(
            'DELETE FROM customer WHERE id = :id AND deleted_at IS NOT NULL'
        );
        $statement->execute(['id' => $customerId]);
        if ($statement->rowCount() > 0) {
            AuthController::writeAudit(
                'suppression_definitive',
                'customer',
                $customerId,
                (int) $_SESSION['user']['id']
            );
            Flight::redirect('/clients/supprimes?supprime=1');
            return;
        }
        $this->notFound();
    }

    public function delete(string $id): void
    {
        if (!AuthController::requireRoles(['administrateur'])) {
            return;
        }
        if (!AuthController::validCsrfToken($_POST['csrf_token'] ?? null)) {
            Flight::response()->status(403);
            require __DIR__ . '/../views/auth/forbidden.php';
            return;
        }

        $customerId = filter_var($id, FILTER_VALIDATE_INT);

        if ($customerId === false || $customerId < 1) {
            $this->notFound();
            return;
        }

        $db = Database::get();
        $activeStatement = $db->prepare(
            'SELECT COUNT(*)
             FROM orders
             WHERE customer_id = :customer_id
               AND deleted_at IS NULL
               AND status IN (\'en_attente\', \'confirmee\')'
        );
        $activeStatement->execute(['customer_id' => $customerId]);
        if ((int) $activeStatement->fetchColumn() > 0) {
            Flight::redirect('/clients/' . $customerId . '?suppression_bloquee=1');
            return;
        }

        $statement = $db->prepare(
            'UPDATE customer
             SET deleted_at = CURRENT_TIMESTAMP
             WHERE id = :id AND deleted_at IS NULL'
        );
        $statement->execute(['id' => $customerId]);

        if ($statement->rowCount() === 0) {
            $this->notFound();
            return;
        }
        AuthController::writeAudit(
            'suppression_logique',
            'customer',
            $customerId,
            (int) $_SESSION['user']['id']
        );

        Flight::redirect('/clients?deleted=1');
    }

    private function notFound(): void
    {
        Flight::response()->status(404);
        require __DIR__ . '/../views/customers/not_found.php';
    }
}
