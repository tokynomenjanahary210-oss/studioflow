<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/Database.php';

class ProductController
{
    private const UNITS = ['heure', 'titre', 'jour'];

    public function index(): void
    {
        if (!AuthController::requireRoles(['utilisateur', 'gestionnaire', 'administrateur'])) {
            return;
        }

        $db = Database::get();
        $query = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
        $category = filter_var($_GET['category'] ?? null, FILTER_VALIDATE_INT);
        $categoryId = $category !== false && $category > 0 ? $category : null;
        $sort = is_string($_GET['sort'] ?? null) ? $_GET['sort'] : 'category';
        $direction = is_string($_GET['dir'] ?? null) && strtolower($_GET['dir']) === 'desc' ? 'DESC' : 'ASC';
        $sortMap = [
            'category' => 'c.name',
            'name' => 'p.name',
            'price' => 'p.price',
            'stock' => 'p.stock',
        ];
        $orderBy = $sortMap[$sort] ?? $sortMap['category'];
        $conditions = ['p.deleted_at IS NULL'];
        $parameters = [];
        if ($categoryId !== null) {
            $conditions[] = 'p.category_id = :category_id';
            $parameters['category_id'] = $categoryId;
        }
        if ($query !== '') {
            $escapedQuery = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $query);
            $conditions[] = '(p.name LIKE :query ESCAPE \'\\\' OR p.description LIKE :query ESCAPE \'\\\' OR c.name LIKE :query ESCAPE \'\\\')';
            $parameters['query'] = '%' . $escapedQuery . '%';
        }
        $statement = $db->prepare(
            'SELECT p.id, p.name, p.description, p.price, p.unit, p.stock,
                    c.id AS category_id, c.name AS category_name
             FROM product AS p
             JOIN category AS c ON c.id = p.category_id
             WHERE ' . implode(' AND ', $conditions) . '
             ORDER BY ' . $orderBy . ' ' . $direction . ', p.id'
        );
        $statement->execute($parameters);
        $products = $statement->fetchAll();
        $categories = $db->query('SELECT id, name FROM category ORDER BY name')->fetchAll();
        $filterParams = http_build_query(array_filter([
            'q' => $query,
            'category' => $categoryId,
        ], static fn ($value): bool => $value !== '' && $value !== null));
        $sortUrl = static function (string $key) use ($sort, $direction, $query, $categoryId): string {
            $nextDirection = $sort === $key && $direction === 'ASC' ? 'desc' : 'asc';
            return '/produits?' . http_build_query(array_filter([
                'q' => $query,
                'category' => $categoryId,
                'sort' => $key,
                'dir' => $nextDirection,
            ], static fn ($value): bool => $value !== '' && $value !== null));
        };
        $canManage = in_array($_SESSION['user']['role'], ['gestionnaire', 'administrateur'], true);
        require __DIR__ . '/../views/products/index.php';
    }

    public function show(string $id): void
    {
        if (!AuthController::requireRoles(['utilisateur', 'gestionnaire', 'administrateur'])) {
            return;
        }

        $productId = filter_var($id, FILTER_VALIDATE_INT);
        if ($productId === false || $productId < 1) {
            $this->notFound();
            return;
        }

        $statement = Database::get()->prepare(
            'SELECT p.id, p.name, p.description, p.price, p.unit, p.stock,
                    c.name AS category_name
             FROM product AS p
             JOIN category AS c ON c.id = p.category_id
             WHERE p.id = :id AND p.deleted_at IS NULL'
        );
        $statement->execute(['id' => $productId]);
        $product = $statement->fetch();
        if ($product === false) {
            $this->notFound();
            return;
        }

        $canManage = in_array($_SESSION['user']['role'], ['gestionnaire', 'administrateur'], true);
        require __DIR__ . '/../views/products/show.php';
    }

    public function create(): void
    {
        if (!AuthController::requireRoles(['gestionnaire', 'administrateur'])) {
            return;
        }
        $this->form(null);
    }

    public function edit(string $id): void
    {
        if (!AuthController::requireRoles(['gestionnaire', 'administrateur'])) {
            return;
        }

        $productId = filter_var($id, FILTER_VALIDATE_INT);
        if ($productId === false || $productId < 1) {
            $this->notFound();
            return;
        }
        $statement = Database::get()->prepare(
            'SELECT id, category_id, name, description, price, unit, stock
             FROM product WHERE id = :id AND deleted_at IS NULL'
        );
        $statement->execute(['id' => $productId]);
        $product = $statement->fetch();
        if ($product === false) {
            $this->notFound();
            return;
        }
        $this->form($product);
    }

    private function form(?array $product): void
    {
        $db = Database::get();
        $isEdit = $product !== null;
        $productId = $isEdit ? (int) $product['id'] : null;
        $formData = $product === null
            ? ['category_id' => '', 'name' => '', 'description' => '', 'price' => '', 'unit' => 'heure', 'stock' => '0']
            : [
                'category_id' => (string) $product['category_id'],
                'name' => $product['name'],
                'description' => $product['description'] ?? '',
                'price' => (string) $product['price'],
                'unit' => $product['unit'],
                'stock' => (string) $product['stock'],
            ];
        $errors = [];
        $fieldErrors = [];
        $addError = static function (string $field, string $message) use (&$errors, &$fieldErrors): void {
            $errors[] = $message;
            $fieldErrors[$field] = $message;
        };

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            foreach ($formData as $field => $default) {
                $value = $_POST[$field] ?? $default;
                $formData[$field] = is_string($value) ? trim($value) : $default;
            }
            if (!AuthController::validCsrfToken($_POST['csrf_token'] ?? null)) {
                Flight::response()->status(403);
                require __DIR__ . '/../views/auth/forbidden.php';
                return;
            }

            $categoryId = filter_var($formData['category_id'], FILTER_VALIDATE_INT);
            $price = filter_var($formData['price'], FILTER_VALIDATE_INT);
            $stock = filter_var($formData['stock'], FILTER_VALIDATE_INT);
            if ($categoryId === false || $categoryId < 1) {
                $addError('category_id', 'Choisis une catégorie.');
            } else {
                $categoryCheck = $db->prepare('SELECT 1 FROM category WHERE id = :id');
                $categoryCheck->execute(['id' => $categoryId]);
                if ($categoryCheck->fetchColumn() === false) {
                    $addError('category_id', 'La catégorie choisie n’existe pas.');
                }
            }
            if ($formData['name'] === '' || strlen($formData['name']) > 120) {
                $addError('name', 'Le nom est obligatoire et ne doit pas dépasser 120 caractères.');
            }
            if (strlen($formData['description']) > 1000) {
                $addError('description', 'La description ne doit pas dépasser 1 000 caractères.');
            }
            if ($price === false || $price < 0) {
                $addError('price', 'Le prix doit être un montant entier positif ou nul, en ariary.');
            }
            if (!in_array($formData['unit'], self::UNITS, true)) {
                $addError('unit', 'Choisis une unité de facturation valide.');
            }
            if ($stock === false || $stock < 0) {
                $addError('stock', 'Le stock doit être un nombre entier positif ou nul.');
            }

            if ($errors === []) {
                if ($isEdit) {
                    $statement = $db->prepare(
                        'UPDATE product
                         SET category_id = :category_id, name = :name, description = :description,
                             price = :price, unit = :unit, stock = :stock
                         WHERE id = :id AND deleted_at IS NULL'
                    );
                    $statement->execute([
                        'category_id' => $categoryId,
                        'name' => $formData['name'],
                        'description' => $formData['description'] !== '' ? $formData['description'] : null,
                        'price' => $price,
                        'unit' => $formData['unit'],
                        'stock' => $stock,
                        'id' => $productId,
                    ]);
                    Flight::redirect('/produits/' . $productId . '?updated=1');
                    return;
                }

                $statement = $db->prepare(
                    'INSERT INTO product (category_id, name, description, price, unit, stock)
                     VALUES (:category_id, :name, :description, :price, :unit, :stock)'
                );
                $statement->execute([
                    'category_id' => $categoryId,
                    'name' => $formData['name'],
                    'description' => $formData['description'] !== '' ? $formData['description'] : null,
                    'price' => $price,
                    'unit' => $formData['unit'],
                    'stock' => $stock,
                ]);
                Flight::redirect('/produits?created=1');
                return;
            }
            Flight::response()->status(422);
        }

        $categories = $db->query('SELECT id, name FROM category ORDER BY name')->fetchAll();
        require __DIR__ . '/../views/products/form.php';
    }

    private function notFound(): void
    {
        Flight::response()->status(404);
        require __DIR__ . '/../views/studios/not_found.php';
    }
}
