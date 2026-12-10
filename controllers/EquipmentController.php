<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/Database.php';

class EquipmentController
{
    public function index(): void
    {
        if (!AuthController::requireRoles(['administrateur'])) {
            return;
        }

        $db = Database::get();
        $errors = [];
        $formData = ['room_id' => '', 'equipment_id' => '', 'new_equipment' => '', 'quantity' => '1'];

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

            $roomId = filter_var($formData['room_id'], FILTER_VALIDATE_INT);
            $quantity = filter_var($formData['quantity'], FILTER_VALIDATE_INT);
            $equipmentId = $formData['equipment_id'] !== ''
                ? filter_var($formData['equipment_id'], FILTER_VALIDATE_INT)
                : null;

            if ($roomId === false || $roomId < 1) {
                $errors[] = 'Choisis une salle valide.';
            }
            if ($quantity === false || $quantity < 1 || $quantity > 99) {
                $errors[] = 'La quantité doit être comprise entre 1 et 99.';
            }
            if ($formData['new_equipment'] === '' && ($equipmentId === false || $equipmentId === null || $equipmentId < 1)) {
                $errors[] = 'Choisis un instrument existant ou indique un nouvel instrument.';
            }
            if ($formData['new_equipment'] !== '' && strlen($formData['new_equipment']) > 200) {
                $errors[] = 'Le nom de l’instrument ne doit pas dépasser 100 caractères.';
            }

            if ($errors === []) {
                $roomCheck = $db->prepare('SELECT id FROM room WHERE id = :id AND is_active = 1');
                $roomCheck->execute(['id' => $roomId]);
                if ($roomCheck->fetchColumn() === false) {
                    $errors[] = 'Cette salle n’existe pas ou n’est plus disponible.';
                }
            }

            if ($errors === [] && $formData['new_equipment'] === '') {
                $equipmentCheck = $db->prepare('SELECT id FROM equipment WHERE id = :id AND is_active = 1');
                $equipmentCheck->execute(['id' => $equipmentId]);
                if ($equipmentCheck->fetchColumn() === false) {
                    $errors[] = 'Cet instrument n’existe pas ou n’est plus disponible.';
                }
            }

            if ($errors === []) {
                try {
                    $db->beginTransaction();
                    if ($formData['new_equipment'] !== '') {
                        $createEquipment = $db->prepare(
                            'INSERT INTO equipment (name) VALUES (:name)'
                        );
                        $createEquipment->execute(['name' => $formData['new_equipment']]);
                        $equipmentId = (int) $db->lastInsertId();
                    }

                    $assign = $db->prepare(
                        'INSERT INTO room_equipment (room_id, equipment_id, quantity)
                         VALUES (:room_id, :equipment_id, :quantity)
                         ON CONFLICT(room_id, equipment_id)
                         DO UPDATE SET quantity = excluded.quantity'
                    );
                    $assign->execute([
                        'room_id' => $roomId,
                        'equipment_id' => $equipmentId,
                        'quantity' => $quantity,
                    ]);
                    $db->commit();
                    Flight::redirect('/admin/equipements?enregistre=1');
                    return;
                } catch (PDOException $exception) {
                    if ($db->inTransaction()) {
                        $db->rollBack();
                    }
                    $errors[] = 'Cet instrument existe déjà ou n’a pas pu être enregistré.';
                }
            }

            Flight::response()->status(422);
        }

        $rooms = $db->query(
            'SELECT r.id, r.code, b.code AS building_code
             FROM room AS r JOIN building AS b ON b.id = r.building_id
             WHERE r.is_active = 1 AND b.is_active = 1
             ORDER BY b.code, r.code'
        )->fetchAll();
        $equipment = $db->query(
            'SELECT id, name FROM equipment WHERE is_active = 1 ORDER BY name'
        )->fetchAll();
        $assignments = $db->query(
            'SELECT r.id AS room_id, r.code AS room_code, b.code AS building_code,
                    e.id AS equipment_id, e.name AS equipment_name, re.quantity
             FROM room_equipment AS re
             JOIN room AS r ON r.id = re.room_id
             JOIN building AS b ON b.id = r.building_id
             JOIN equipment AS e ON e.id = re.equipment_id
             WHERE r.is_active = 1 AND b.is_active = 1 AND e.is_active = 1
             ORDER BY b.code, r.code, e.name'
        )->fetchAll();

        require __DIR__ . '/../views/admin/equipment.php';
    }

    public function remove(string $roomId, string $equipmentId): void
    {
        if (!AuthController::requireRoles(['administrateur'])) {
            return;
        }
        if (!AuthController::validCsrfToken($_POST['csrf_token'] ?? null)) {
            Flight::response()->status(403);
            require __DIR__ . '/../views/auth/forbidden.php';
            return;
        }

        $roomId = filter_var($roomId, FILTER_VALIDATE_INT);
        $equipmentId = filter_var($equipmentId, FILTER_VALIDATE_INT);
        if ($roomId === false || $equipmentId === false || $roomId < 1 || $equipmentId < 1) {
            Flight::response()->status(404);
            require __DIR__ . '/../views/studios/not_found.php';
            return;
        }

        $statement = Database::get()->prepare(
            'DELETE FROM room_equipment WHERE room_id = :room_id AND equipment_id = :equipment_id'
        );
        $statement->execute(['room_id' => $roomId, 'equipment_id' => $equipmentId]);
        if ($statement->rowCount() > 0) {
            AuthController::writeAudit(
                'suppression_definitive',
                'room_equipment',
                $roomId,
                (int) $_SESSION['user']['id']
            );
        }
        Flight::redirect('/admin/equipements?misajour=1');
    }
}
