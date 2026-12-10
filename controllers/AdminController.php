<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/Database.php';

class AdminController
{
    public function roles(): void
    {
        if (!AuthController::requireRoles(['administrateur'])) {
            return;
        }
        $db = Database::get();
        $errors = [];

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (!AuthController::validCsrfToken($_POST['csrf_token'] ?? null)) {
                Flight::response()->status(403);
                require __DIR__ . '/../views/auth/forbidden.php';
                return;
            }
            $userId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
            $role = is_string($_POST['role'] ?? null) ? $_POST['role'] : '';
            if ($userId === false || $userId < 1 || !in_array($role, ['utilisateur', 'gestionnaire', 'administrateur'], true)) {
                $errors[] = 'Utilisateur ou rôle invalide.';
            } else {
                $current = $db->prepare(
                    'SELECT role FROM user WHERE id = :id AND deleted_at IS NULL'
                );
                $current->execute(['id' => $userId]);
                $oldRole = $current->fetchColumn();
                if ($oldRole === false) {
                    $errors[] = 'Utilisateur introuvable.';
                } elseif ($oldRole === 'administrateur' && $role !== 'administrateur') {
                    $adminCount = (int) $db->query(
                        "SELECT COUNT(*) FROM user WHERE role = 'administrateur' AND deleted_at IS NULL"
                    )->fetchColumn();
                    if ($adminCount <= 1) {
                        $errors[] = 'Impossible de retirer le dernier administrateur.';
                    }
                }
                if ($errors === []) {
                    $update = $db->prepare(
                        'UPDATE user SET role = :role WHERE id = :id AND deleted_at IS NULL'
                    );
                    $update->execute(['role' => $role, 'id' => $userId]);
                    AuthController::writeAudit(
                        'changement_role',
                        'user',
                        (int) $userId,
                        (int) $_SESSION['user']['id']
                    );
                    Flight::redirect('/admin/roles?modifie=1');
                    return;
                }
            }
            Flight::response()->status(422);
        }

        $users = $db->query(
            'SELECT id, name, email, role
             FROM user WHERE deleted_at IS NULL
             ORDER BY role, name'
        )->fetchAll();
        require __DIR__ . '/../views/admin/roles.php';
    }

    public function journal(): void
    {
        if (!AuthController::requireRoles(['administrateur'])) {
            return;
        }
        $db = Database::get();
        $action = is_string($_GET['action'] ?? null) ? trim((string) $_GET['action']) : '';
        $userId = filter_var($_GET['user_id'] ?? null, FILTER_VALIDATE_INT);
        $from = is_string($_GET['from'] ?? null) ? trim((string) $_GET['from']) : '';
        $to = is_string($_GET['to'] ?? null) ? trim((string) $_GET['to']) : '';
        $page = filter_var($_GET['page'] ?? null, FILTER_VALIDATE_INT);
        $page = is_int($page) && $page > 0 ? $page : 1;
        $perPage = 20;

        $where = ['1 = 1'];
        $parameters = [];
        if ($action !== '') {
            $where[] = 'a.action = :action';
            $parameters['action'] = $action;
        }
        if ($userId !== false && $userId > 0) {
            $where[] = 'a.user_id = :user_id';
            $parameters['user_id'] = $userId;
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
            $where[] = 'date(a.created_at) >= :from';
            $parameters['from'] = $from;
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            $where[] = 'date(a.created_at) <= :to';
            $parameters['to'] = $to;
        }
        $whereSql = implode(' AND ', $where);

        $count = $db->prepare('SELECT COUNT(*) FROM audit_log AS a WHERE ' . $whereSql);
        $count->execute($parameters);
        $total = (int) $count->fetchColumn();
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;

        $statement = $db->prepare(
            'SELECT a.*, u.name AS user_name
             FROM audit_log AS a
             LEFT JOIN user AS u ON u.id = a.user_id
             WHERE ' . $whereSql . '
             ORDER BY a.created_at DESC, a.id DESC
             LIMIT :limit OFFSET :offset'
        );
        foreach ($parameters as $key => $value) {
            $statement->bindValue(':' . $key, $value);
        }
        $statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();
        $entries = $statement->fetchAll();
        $users = $db->query(
            'SELECT id, name FROM user WHERE deleted_at IS NULL ORDER BY name'
        )->fetchAll();
        $actions = $db->query(
            'SELECT DISTINCT action FROM audit_log ORDER BY action'
        )->fetchAll();

        require __DIR__ . '/../views/admin/journal.php';
    }
}
