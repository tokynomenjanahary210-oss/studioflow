<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/Database.php';

class ReservationController
{
    public function index(): void
    {
        if (!AuthController::requireRoles(['utilisateur', 'gestionnaire', 'administrateur'])) {
            return;
        }

        $role = $_SESSION['user']['role'];
        $db = Database::get();
        if ($role === 'utilisateur') {
            $statement = $db->prepare(
                'SELECT o.id, o.status, o.starts_at, o.ends_at, o.session_date, o.origin,
                        c.name AS customer_name, c.contact_name, c.phone,
                        r.code AS room_code, b.code AS building_code,
                        GROUP_CONCAT(e.name, ", ") AS equipment_names
                 FROM orders AS o
                 JOIN customer AS c ON c.id = o.customer_id
                 LEFT JOIN room AS r ON r.id = o.room_id
                 LEFT JOIN building AS b ON b.id = r.building_id
                 LEFT JOIN order_equipment AS oe ON oe.order_id = o.id
                 LEFT JOIN equipment AS e ON e.id = oe.equipment_id
                 WHERE c.user_id = :user_id AND o.deleted_at IS NULL
                 GROUP BY o.id
                 ORDER BY COALESCE(o.starts_at, o.session_date) DESC, o.id DESC'
            );
            $statement->execute(['user_id' => (int) $_SESSION['user']['id']]);
        } else {
            $statement = $db->query(
                'SELECT o.id, o.status, o.starts_at, o.ends_at, o.session_date, o.origin,
                        c.name AS customer_name, c.contact_name, c.phone,
                        r.code AS room_code, b.code AS building_code,
                        GROUP_CONCAT(e.name, ", ") AS equipment_names
                 FROM orders AS o
                 JOIN customer AS c ON c.id = o.customer_id
                 LEFT JOIN room AS r ON r.id = o.room_id
                 LEFT JOIN building AS b ON b.id = r.building_id
                 LEFT JOIN order_equipment AS oe ON oe.order_id = o.id
                 LEFT JOIN equipment AS e ON e.id = oe.equipment_id
                 WHERE o.deleted_at IS NULL
                 GROUP BY o.id
                 ORDER BY COALESCE(o.starts_at, o.session_date) DESC, o.id DESC'
            );
        }
        $reservations = $statement->fetchAll();

        require __DIR__ . '/../views/reservations/index.php';
    }

    public function create(string $roomId): void
    {
        if (!AuthController::requireRoles(['utilisateur'])) {
            return;
        }

        $roomId = filter_var($roomId, FILTER_VALIDATE_INT);
        if ($roomId === false || $roomId < 1) {
            $this->notFound();
            return;
        }

        $db = Database::get();
        $roomStatement = $db->prepare(
            'SELECT r.id, r.code, b.code AS building_code, b.name AS building_name
             FROM room AS r JOIN building AS b ON b.id = r.building_id
             WHERE r.id = :id AND r.is_active = 1 AND b.is_active = 1'
        );
        $roomStatement->execute(['id' => $roomId]);
        $room = $roomStatement->fetch();
        if ($room === false) {
            $this->notFound();
            return;
        }

        $customerStatement = $db->prepare(
            'SELECT id FROM customer WHERE user_id = :user_id AND deleted_at IS NULL'
        );
        $customerStatement->execute(['user_id' => (int) $_SESSION['user']['id']]);
        $customerId = $customerStatement->fetchColumn();
        if ($customerId === false) {
            Flight::redirect('/mon-compte?profil_requis=1');
            return;
        }

        $equipmentStatement = $db->prepare(
            'SELECT e.id, e.name, re.quantity
             FROM room_equipment AS re JOIN equipment AS e ON e.id = re.equipment_id
             WHERE re.room_id = :room_id AND e.is_active = 1
             ORDER BY e.name'
        );
        $equipmentStatement->execute(['room_id' => $roomId]);
        $equipment = $equipmentStatement->fetchAll();

        $formData = ['starts_at' => '', 'ends_at' => ''];
        $selectedEquipment = [];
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

            $timezone = new DateTimeZone('Indian/Antananarivo');
            $startsAt = DateTimeImmutable::createFromFormat('!Y-m-d\\TH:i', $formData['starts_at'], $timezone);
            $endsAt = DateTimeImmutable::createFromFormat('!Y-m-d\\TH:i', $formData['ends_at'], $timezone);
            $startValid = $startsAt !== false && $startsAt->format('Y-m-d\\TH:i') === $formData['starts_at'];
            $endValid = $endsAt !== false && $endsAt->format('Y-m-d\\TH:i') === $formData['ends_at'];

            if (!$startValid || !$endValid) {
                $errors[] = 'Indique une date et une heure de début et de fin valides.';
            } elseif ($endsAt <= $startsAt) {
                $errors[] = 'La fin de la réservation doit être après son début.';
            } elseif ($startsAt <= new DateTimeImmutable('now', $timezone)) {
                $errors[] = 'Choisis un horaire futur.';
            }

            $postedEquipment = $_POST['equipment'] ?? [];
            if (!is_array($postedEquipment)) {
                $errors[] = 'La sélection des instruments est invalide.';
                $postedEquipment = [];
            }
            foreach ($postedEquipment as $value) {
                $id = filter_var($value, FILTER_VALIDATE_INT);
                if ($id === false || $id < 1 || isset($selectedEquipment[$id])) {
                    $errors[] = 'La sélection des instruments est invalide.';
                    break;
                }
                $selectedEquipment[$id] = true;
            }

            if ($errors === [] && $selectedEquipment !== []) {
                $allowedIds = array_map(static fn (array $item): int => (int) $item['id'], $equipment);
                if (array_diff(array_keys($selectedEquipment), $allowedIds) !== []) {
                    $errors[] = 'Un instrument choisi n’est pas disponible dans cette salle.';
                }
            }

            if ($errors === []) {
                $startValue = $startsAt->format('Y-m-d H:i:s');
                $endValue = $endsAt->format('Y-m-d H:i:s');
                try {
                    $this->persistReservation(
                        $roomId,
                        (int) $customerId,
                        (int) $_SESSION['user']['id'],
                        'en_ligne',
                        $startsAt->format('Y-m-d'),
                        $startValue,
                        $endValue,
                        array_keys($selectedEquipment)
                    );
                    Flight::redirect('/reservations?created=1');
                    return;
                } catch (DomainException $exception) {
                    $errors[] = $exception->getMessage() === 'room_unavailable'
                        ? 'Cette salle est bloquée pour l’horaire choisi.'
                        : 'Cette salle est déjà réservée à tout ou partie de cet horaire.';
                } catch (PDOException $exception) {
                    $errors[] = 'La réservation n’a pas pu être enregistrée. Vérifie la disponibilité de la salle.';
                }
            }

            if ($errors !== []) {
                Flight::response()->status(422);
            }
        }

        $staffMode = false;
        $rooms = [];
        $customers = [];
        require __DIR__ . '/../views/reservations/create.php';
    }

    public function createForStaff(): void
    {
        if (!AuthController::requireRoles(['gestionnaire', 'administrateur'])) {
            return;
        }

        $db = Database::get();
        $rooms = $db->query(
            'SELECT r.id, r.code, b.code AS building_code
             FROM room AS r JOIN building AS b ON b.id = r.building_id
             WHERE r.is_active = 1 AND b.is_active = 1 ORDER BY b.code, r.code'
        )->fetchAll();
        $customers = $db->query(
            'SELECT id, name, contact_name FROM customer
             WHERE deleted_at IS NULL ORDER BY name'
        )->fetchAll();
        $equipment = $db->query(
            'SELECT r.id AS room_id, r.code AS room_code, b.code AS building_code,
                    e.id, e.name, re.quantity
             FROM room_equipment AS re
             JOIN room AS r ON r.id = re.room_id
             JOIN building AS b ON b.id = r.building_id
             JOIN equipment AS e ON e.id = re.equipment_id
             WHERE r.is_active = 1 AND b.is_active = 1 AND e.is_active = 1
             ORDER BY b.code, r.code, e.name'
        )->fetchAll();

        $formData = [
            'room_id' => is_string($_GET['room_id'] ?? null) ? trim($_GET['room_id']) : '',
            'customer_id' => '',
            'origin' => 'presentiel',
            'starts_at' => '',
            'ends_at' => '',
        ];
        $room = false;
        $errors = [];
        $selectedEquipment = [];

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
        }

        $roomId = filter_var($formData['room_id'], FILTER_VALIDATE_INT);
        $roomById = [];
        foreach ($rooms as $availableRoom) {
            $roomById[(int) $availableRoom['id']] = $availableRoom;
        }
        if ($roomId !== false && isset($roomById[$roomId])) {
            $room = $roomById[$roomId];
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $customerId = filter_var($formData['customer_id'], FILTER_VALIDATE_INT);
            $customerById = [];
            foreach ($customers as $customer) {
                $customerById[(int) $customer['id']] = $customer;
            }
            if ($roomId === false || !isset($roomById[$roomId])) {
                $errors[] = 'Choisis une salle disponible.';
            }
            if ($customerId === false || !isset($customerById[$customerId])) {
                $errors[] = 'Choisis un client existant.';
            }
            if (!in_array($formData['origin'], ['presentiel', 'telephone'], true)) {
                $errors[] = 'Choisis une origine valide pour cette réservation.';
            }

            $timezone = new DateTimeZone('Indian/Antananarivo');
            $startsAt = DateTimeImmutable::createFromFormat('!Y-m-d\\TH:i', $formData['starts_at'], $timezone);
            $endsAt = DateTimeImmutable::createFromFormat('!Y-m-d\\TH:i', $formData['ends_at'], $timezone);
            $startValid = $startsAt !== false && $startsAt->format('Y-m-d\\TH:i') === $formData['starts_at'];
            $endValid = $endsAt !== false && $endsAt->format('Y-m-d\\TH:i') === $formData['ends_at'];
            if (!$startValid || !$endValid) {
                $errors[] = 'Indique une date et une heure de début et de fin valides.';
            } elseif ($endsAt <= $startsAt) {
                $errors[] = 'La fin doit être après le début.';
            } elseif ($startsAt <= new DateTimeImmutable('now', $timezone)) {
                $errors[] = 'Choisis un horaire futur.';
            }

            $postedEquipment = $_POST['equipment'] ?? [];
            if (!is_array($postedEquipment)) {
                $errors[] = 'La sélection des instruments est invalide.';
                $postedEquipment = [];
            }
            foreach ($postedEquipment as $equipmentRoomId => $equipmentIds) {
                $postedRoomId = filter_var((string) $equipmentRoomId, FILTER_VALIDATE_INT);
                if ($postedRoomId === false || $postedRoomId < 1) {
                    $errors[] = 'La sélection des instruments est invalide.';
                    continue;
                }
                if (!is_array($equipmentIds)) {
                    $errors[] = 'La sélection des instruments est invalide.';
                    continue;
                }
                foreach ($equipmentIds as $value) {
                    $id = filter_var($value, FILTER_VALIDATE_INT);
                    if ($id === false || $id < 1 || isset($selectedEquipment[$id])) {
                        $errors[] = 'La sélection des instruments est invalide.';
                        continue 2;
                    }
                    if ($postedRoomId !== $roomId) {
                        $errors[] = 'Les instruments doivent appartenir à la salle choisie.';
                    }
                    $selectedEquipment[$id] = true;
                }
            }

            if ($errors === [] && $selectedEquipment !== []) {
                $allowedIds = [];
                foreach ($equipment as $item) {
                    if ((int) $item['room_id'] === $roomId) {
                        $allowedIds[] = (int) $item['id'];
                    }
                }
                if (array_diff(array_keys($selectedEquipment), $allowedIds) !== []) {
                    $errors[] = 'Un instrument sélectionné n’appartient pas à cette salle.';
                }
            }

            if ($errors === []) {
                try {
                    $this->persistReservation(
                        (int) $roomId,
                        (int) $customerId,
                        (int) $_SESSION['user']['id'],
                        $formData['origin'],
                        $startsAt->format('Y-m-d'),
                        $startsAt->format('Y-m-d H:i:s'),
                        $endsAt->format('Y-m-d H:i:s'),
                        array_keys($selectedEquipment)
                    );
                    Flight::redirect('/reservations?created=1');
                    return;
                } catch (DomainException $exception) {
                    $errors[] = $exception->getMessage() === 'room_unavailable'
                        ? 'Cette salle est bloquée pour l’horaire choisi.'
                        : 'Cette salle est déjà réservée à tout ou partie de cet horaire.';
                } catch (PDOException $exception) {
                    $errors[] = 'La réservation n’a pas pu être enregistrée. Vérifie les informations et la disponibilité.';
                }
            }
            Flight::response()->status(422);
        }

        $staffMode = true;
        require __DIR__ . '/../views/reservations/create.php';
    }

    public function updateStatus(string $id): void
    {
        if (!AuthController::requireRoles(['gestionnaire', 'administrateur'])) {
            return;
        }
        if (!AuthController::validCsrfToken($_POST['csrf_token'] ?? null)) {
            Flight::response()->status(403);
            require __DIR__ . '/../views/auth/forbidden.php';
            return;
        }

        $reservationId = filter_var($id, FILTER_VALIDATE_INT);
        $newStatus = $_POST['status'] ?? '';
        if ($reservationId === false || $reservationId < 1 || !in_array($newStatus, ['confirmee', 'annulee'], true)) {
            $this->notFound();
            return;
        }

        $statement = Database::get()->prepare(
            'UPDATE orders SET status = :status
             WHERE id = :id AND deleted_at IS NULL AND status = \'en_attente\''
        );
        try {
            $statement->execute(['status' => $newStatus, 'id' => $reservationId]);
        } catch (PDOException $exception) {
            Flight::redirect('/reservations?conflit=1');
            return;
        }

        if ($statement->rowCount() === 0) {
            Flight::redirect('/reservations?deja_traitee=1');
            return;
        }

        Flight::redirect('/reservations?misajour=1');
    }

    private function persistReservation(
        int $roomId,
        int $customerId,
        int $userId,
        string $origin,
        string $sessionDate,
        string $startsAt,
        string $endsAt,
        array $equipmentIds
    ): int {
        $db = Database::get();
        $transactionStarted = false;
        try {
            $db->exec('BEGIN IMMEDIATE');
            $transactionStarted = true;

            $conflict = $db->prepare(
                'SELECT 1 FROM orders
                 WHERE room_id = :room_id AND deleted_at IS NULL AND status <> \'annulee\'
                   AND :starts_at < ends_at AND :ends_at > starts_at LIMIT 1'
            );
            $conflict->execute(['room_id' => $roomId, 'starts_at' => $startsAt, 'ends_at' => $endsAt]);
            if ($conflict->fetchColumn() !== false) {
                throw new DomainException('room_time_conflict');
            }

            $blocked = $db->prepare(
                'SELECT 1 FROM availability_block
                 WHERE room_id = :room_id AND :starts_at < ends_at AND :ends_at > starts_at LIMIT 1'
            );
            $blocked->execute(['room_id' => $roomId, 'starts_at' => $startsAt, 'ends_at' => $endsAt]);
            if ($blocked->fetchColumn() !== false) {
                throw new DomainException('room_unavailable');
            }

            $insert = $db->prepare(
                'INSERT INTO orders (customer_id, user_id, session_date, status, room_id, starts_at, ends_at, origin)
                 VALUES (:customer_id, :user_id, :session_date, \'en_attente\', :room_id, :starts_at, :ends_at, :origin)'
            );
            $insert->execute([
                'customer_id' => $customerId,
                'user_id' => $userId,
                'session_date' => $sessionDate,
                'room_id' => $roomId,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'origin' => $origin,
            ]);
            $reservationId = (int) $db->lastInsertId();

            if ($equipmentIds !== []) {
                $addEquipment = $db->prepare(
                    'INSERT INTO order_equipment (order_id, equipment_id, quantity)
                     VALUES (:order_id, :equipment_id, 1)'
                );
                foreach ($equipmentIds as $equipmentId) {
                    $addEquipment->execute(['order_id' => $reservationId, 'equipment_id' => $equipmentId]);
                }
            }

            $db->exec('COMMIT');
            return $reservationId;
        } catch (Throwable $exception) {
            if ($transactionStarted) {
                $db->exec('ROLLBACK');
            }
            throw $exception;
        }
    }

    private function notFound(): void
    {
        Flight::response()->status(404);
        require __DIR__ . '/../views/studios/not_found.php';
    }
}
