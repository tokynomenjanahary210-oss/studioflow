<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/Database.php';

class ServiceController
{
    public function index(): void
    {
        if (!AuthController::requireRoles(['utilisateur', 'gestionnaire', 'administrateur'])) {
            return;
        }

        $db = Database::get();
        $errors = [];
        $serviceForm = ['category_id' => '', 'name' => '', 'description' => ''];
        $rateForm = ['service_id' => '', 'unit' => 'heure', 'price' => '', 'valid_from' => '', 'valid_to' => ''];
        $categoryForm = ['name' => '', 'description' => ''];
        $query = is_string($_GET['q'] ?? null) ? trim((string) $_GET['q']) : '';
        $categoryId = filter_var($_GET['category_id'] ?? null, FILTER_VALIDATE_INT);
        $categoryId = is_int($categoryId) && $categoryId > 0 ? $categoryId : null;
        $sort = is_string($_GET['sort'] ?? null) ? $_GET['sort'] : 'name';
        $direction = is_string($_GET['dir'] ?? null) && strtolower($_GET['dir']) === 'asc' ? 'ASC' : 'DESC';
        $page = filter_var($_GET['page'] ?? null, FILTER_VALIDATE_INT);
        $page = is_int($page) && $page > 0 ? $page : 1;
        $perPage = 10;

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (!in_array($_SESSION['user']['role'], ['gestionnaire', 'administrateur'], true)) {
                Flight::response()->status(403);
                require __DIR__ . '/../views/auth/forbidden.php';
                return;
            }
            foreach ($serviceForm as $field => $default) {
                $value = $_POST[$field] ?? '';
                $serviceForm[$field] = is_string($value) ? trim($value) : $default;
            }
            foreach ($rateForm as $field => $default) {
                $value = $_POST[$field] ?? '';
                $rateForm[$field] = is_string($value) ? trim($value) : $default;
            }
            foreach (['name', 'description'] as $field) {
                $value = $_POST[$field] ?? '';
                $categoryForm[$field] = is_string($value) ? trim($value) : '';
            }

            if (!AuthController::validCsrfToken($_POST['csrf_token'] ?? null)) {
                Flight::response()->status(403);
                require __DIR__ . '/../views/auth/forbidden.php';
                return;
            }

            $action = $_POST['action'] ?? '';
            if ($action === 'create_category') {
                if ($categoryForm['name'] === '' || strlen($categoryForm['name']) > 100) {
                    $errors[] = 'Le nom de la catégorie est obligatoire et ne doit pas dépasser 100 caractères.';
                }
                if ($errors === []) {
                    try {
                        $insert = $db->prepare(
                            'INSERT INTO category (name, description) VALUES (:name, :description)'
                        );
                        $insert->execute([
                            'name' => $categoryForm['name'],
                            'description' => $categoryForm['description'] !== '' ? $categoryForm['description'] : null,
                        ]);
                        Flight::redirect('/admin/prestations?categorie_creee=1');
                        return;
                    } catch (PDOException $exception) {
                        $errors[] = 'Cette catégorie existe déjà ou n’a pas pu être créée.';
                    }
                }
            } elseif ($action === 'update_category') {
                $updateCategoryId = filter_var($_POST['category_id_update'] ?? null, FILTER_VALIDATE_INT);
                if ($updateCategoryId === false || $updateCategoryId < 1) {
                    $errors[] = 'Catégorie invalide.';
                } elseif ($categoryForm['name'] === '' || strlen($categoryForm['name']) > 100) {
                    $errors[] = 'Le nom de la catégorie est obligatoire et ne doit pas dépasser 100 caractères.';
                } else {
                    try {
                        $update = $db->prepare(
                            'UPDATE category SET name = :name, description = :description WHERE id = :id'
                        );
                        $update->execute([
                            'name' => $categoryForm['name'],
                            'description' => $categoryForm['description'] !== '' ? $categoryForm['description'] : null,
                            'id' => $updateCategoryId,
                        ]);
                        Flight::redirect('/admin/prestations?categorie_modifiee=1');
                        return;
                    } catch (PDOException $exception) {
                        $errors[] = 'Cette catégorie existe déjà ou n’a pas pu être modifiée.';
                    }
                }
            } elseif ($action === 'create_service') {
                $categoryId = filter_var($serviceForm['category_id'], FILTER_VALIDATE_INT);
                if ($categoryId === false || $categoryId < 1) {
                    $errors[] = 'Choisis une catégorie.';
                }
                if ($serviceForm['name'] === '' || strlen($serviceForm['name']) > 100) {
                    $errors[] = 'Le nom est obligatoire et ne doit pas dépasser 100 caractères.';
                }
                if (strlen($serviceForm['description']) > 500) {
                    $errors[] = 'La description ne doit pas dépasser 500 caractères.';
                }
                if ($errors === []) {
                    try {
                        $statement = $db->prepare(
                            'INSERT INTO service (category_id, name, description)
                             VALUES (:category_id, :name, :description)'
                        );
                        $statement->execute([
                            'category_id' => $categoryId,
                            'name' => $serviceForm['name'],
                            'description' => $serviceForm['description'] !== '' ? $serviceForm['description'] : null,
                        ]);
                        Flight::redirect('/admin/prestations?service_cree=1');
                        return;
                    } catch (PDOException $exception) {
                        $errors[] = 'Cette prestation existe déjà dans cette catégorie ou n’a pas pu être créée.';
                    }
                }
            } elseif ($action === 'create_rate') {
                $serviceId = filter_var($rateForm['service_id'], FILTER_VALIDATE_INT);
                $price = filter_var($rateForm['price'], FILTER_VALIDATE_INT);
                $units = ['heure', 'titre', 'jour'];
                if ($serviceId === false || $serviceId < 1) {
                    $errors[] = 'Choisis une prestation.';
                }
                if (!in_array($rateForm['unit'], $units, true)) {
                    $errors[] = 'Choisis une unité valide.';
                }
                if ($price === false || $price < 0) {
                    $errors[] = 'Le tarif doit être un montant entier positif ou nul, en ariary.';
                }
                $validFrom = $this->validDate($rateForm['valid_from']);
                $validTo = $rateForm['valid_to'] === '' ? null : $this->validDate($rateForm['valid_to']);
                if ($validFrom === null) {
                    $errors[] = 'Indique une date de début de validité correcte.';
                }
                if ($rateForm['valid_to'] !== '' && $validTo === null) {
                    $errors[] = 'La date de fin de validité est incorrecte.';
                } elseif ($validFrom !== null && $validTo !== null && $validTo < $validFrom) {
                    $errors[] = 'La date de fin doit être égale ou postérieure à la date de début.';
                }

                if ($errors === []) {
                    $serviceCheck = $db->prepare('SELECT id FROM service WHERE id = :id AND is_active = 1');
                    $serviceCheck->execute(['id' => $serviceId]);
                    if ($serviceCheck->fetchColumn() === false) {
                        $errors[] = 'Cette prestation n’existe pas ou n’est pas active.';
                    }
                }

                if ($errors === []) {
                    $transactionStarted = false;
                    try {
                        $db->exec('BEGIN IMMEDIATE');
                        $transactionStarted = true;
                        $overlap = $db->prepare(
                            "SELECT 1 FROM service_rate
                             WHERE service_id = :service_id
                               AND valid_from <= :valid_to
                               AND COALESCE(valid_to, '9999-12-31') >= :valid_from
                             LIMIT 1"
                        );
                        $overlap->execute([
                            'service_id' => $serviceId,
                            'valid_from' => $validFrom,
                            'valid_to' => $validTo ?? '9999-12-31',
                        ]);
                        if ($overlap->fetchColumn() !== false) {
                            $db->exec('ROLLBACK');
                            $transactionStarted = false;
                            $errors[] = 'Un tarif existe déjà pour cette prestation sur une partie de ces dates.';
                        } else {
                            $insert = $db->prepare(
                                'INSERT INTO service_rate (service_id, unit, price, valid_from, valid_to)
                                 VALUES (:service_id, :unit, :price, :valid_from, :valid_to)'
                            );
                            $insert->execute([
                                'service_id' => $serviceId,
                                'unit' => $rateForm['unit'],
                                'price' => $price,
                                'valid_from' => $validFrom,
                                'valid_to' => $validTo,
                            ]);
                            $db->exec('COMMIT');
                            $transactionStarted = false;
                            Flight::redirect('/admin/prestations?tarif_cree=1');
                            return;
                        }
                    } catch (PDOException $exception) {
                        if ($transactionStarted) {
                            $db->exec('ROLLBACK');
                        }
                        $errors[] = 'Le tarif de la prestation n’a pas pu être enregistré.';
                    }
                }
            } else {
                $errors[] = 'Action invalide.';
            }

            Flight::response()->status(422);
        }

        $categories = $db->query(
            'SELECT id, name, description FROM category ORDER BY name'
        )->fetchAll();
        $where = ['1 = 1'];
        $parameters = [];
        if ($query !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $query);
            $where[] = '(s.name LIKE :query ESCAPE \'\\\' OR s.description LIKE :query ESCAPE \'\\\' OR c.name LIKE :query ESCAPE \'\\\')';
            $parameters['query'] = '%' . $escaped . '%';
        }
        if ($categoryId !== null) {
            $where[] = 's.category_id = :category_id';
            $parameters['category_id'] = $categoryId;
        }
        $sortMap = ['name' => 's.name', 'category' => 'c.name', 'status' => 's.is_active'];
        $orderExpression = $sortMap[$sort] ?? $sortMap['name'];
        $count = $db->prepare(
            'SELECT COUNT(*)
             FROM service AS s JOIN category AS c ON c.id = s.category_id
             WHERE ' . implode(' AND ', $where)
        );
        $count->execute($parameters);
        $totalServices = (int) $count->fetchColumn();
        $totalPages = max(1, (int) ceil($totalServices / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;
        $statement = $db->prepare(
            'SELECT s.id, s.name, s.description, s.is_active, c.name AS category_name
             FROM service AS s JOIN category AS c ON c.id = s.category_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY ' . $orderExpression . ' ' . $direction . ', s.id
             LIMIT :limit OFFSET :offset'
        );
        foreach ($parameters as $key => $value) {
            $statement->bindValue(':' . $key, $value);
        }
        $statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();
        $services = $statement->fetchAll();
        $rates = $db->query(
            'SELECT sr.id, sr.unit, sr.price, sr.valid_from, sr.valid_to,
                    s.name AS service_name, c.name AS category_name
             FROM service_rate AS sr
             JOIN service AS s ON s.id = sr.service_id
             JOIN category AS c ON c.id = s.category_id
             ORDER BY c.name, s.name, sr.valid_from DESC'
        )->fetchAll();

        require __DIR__ . '/../views/admin/services.php';
    }

    public function show(string $id): void
    {
        if (!AuthController::requireRoles(['utilisateur', 'gestionnaire', 'administrateur'])) {
            return;
        }
        $serviceId = filter_var($id, FILTER_VALIDATE_INT);
        if ($serviceId === false || $serviceId < 1) {
            $this->notFound();
            return;
        }
        $db = Database::get();
        $statement = $db->prepare(
            'SELECT s.id, s.name, s.description, s.is_active,
                    c.id AS category_id, c.name AS category_name
             FROM service AS s JOIN category AS c ON c.id = s.category_id
             WHERE s.id = :id'
        );
        $statement->execute(['id' => $serviceId]);
        $service = $statement->fetch();
        if ($service === false) {
            $this->notFound();
            return;
        }
        $ratesStatement = $db->prepare(
            'SELECT unit, price, valid_from, valid_to
             FROM service_rate WHERE service_id = :id
             ORDER BY valid_from DESC'
        );
        $ratesStatement->execute(['id' => $serviceId]);
        $rates = $ratesStatement->fetchAll();
        require __DIR__ . '/../views/admin/service_show.php';
    }

    public function edit(string $id): void
    {
        if (!AuthController::requireRoles(['gestionnaire', 'administrateur'])) {
            return;
        }
        $serviceId = filter_var($id, FILTER_VALIDATE_INT);
        if ($serviceId === false || $serviceId < 1) {
            $this->notFound();
            return;
        }
        $db = Database::get();
        $statement = $db->prepare(
            'SELECT id, category_id, name, description
             FROM service WHERE id = :id'
        );
        $statement->execute(['id' => $serviceId]);
        $service = $statement->fetch();
        if ($service === false) {
            $this->notFound();
            return;
        }
        $formData = [
            'category_id' => (string) $service['category_id'],
            'name' => (string) $service['name'],
            'description' => (string) ($service['description'] ?? ''),
        ];
        $errors = [];
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (!AuthController::validCsrfToken($_POST['csrf_token'] ?? null)) {
                Flight::response()->status(403);
                require __DIR__ . '/../views/auth/forbidden.php';
                return;
            }
            foreach ($formData as $field => $default) {
                $value = $_POST[$field] ?? '';
                $formData[$field] = is_string($value) ? trim($value) : $default;
            }
            $categoryId = filter_var($formData['category_id'], FILTER_VALIDATE_INT);
            if ($categoryId === false || $categoryId < 1) {
                $errors[] = 'Choisis une catégorie.';
            }
            if ($formData['name'] === '' || strlen($formData['name']) > 100) {
                $errors[] = 'Le nom est obligatoire et ne doit pas dépasser 100 caractères.';
            }
            if (strlen($formData['description']) > 500) {
                $errors[] = 'La description ne doit pas dépasser 500 caractères.';
            }
            if ($errors === []) {
                try {
                    $update = $db->prepare(
                        'UPDATE service
                         SET category_id = :category_id, name = :name, description = :description
                         WHERE id = :id'
                    );
                    $update->execute([
                        'category_id' => $categoryId,
                        'name' => $formData['name'],
                        'description' => $formData['description'] !== '' ? $formData['description'] : null,
                        'id' => $serviceId,
                    ]);
                    Flight::redirect('/admin/prestations/' . $serviceId . '?modifiee=1');
                    return;
                } catch (PDOException $exception) {
                    $errors[] = 'Cette prestation existe déjà dans cette catégorie.';
                }
            }
            Flight::response()->status(422);
        }
        $categories = $db->query('SELECT id, name FROM category ORDER BY name')->fetchAll();
        require __DIR__ . '/../views/admin/service_edit.php';
    }

    private function notFound(): void
    {
        Flight::response()->status(404);
        require __DIR__ . '/../views/studios/not_found.php';
    }

    public function toggle(string $id): void
    {
        if (!AuthController::requireRoles(['gestionnaire', 'administrateur'])) {
            return;
        }
        if (!AuthController::validCsrfToken($_POST['csrf_token'] ?? null)) {
            Flight::response()->status(403);
            require __DIR__ . '/../views/auth/forbidden.php';
            return;
        }

        $serviceId = filter_var($id, FILTER_VALIDATE_INT);
        if ($serviceId === false || $serviceId < 1) {
            Flight::response()->status(404);
            require __DIR__ . '/../views/studios/not_found.php';
            return;
        }
        $statement = Database::get()->prepare(
            'UPDATE service SET is_active = CASE WHEN is_active = 1 THEN 0 ELSE 1 END WHERE id = :id'
        );
        $statement->execute(['id' => $serviceId]);
        Flight::redirect('/admin/prestations?misajour=1');
    }

    private function validDate(string $value): ?string
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value ? $value : null;
    }
}
