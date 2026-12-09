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
                'SELECT o.id, o.room_id, o.status, o.starts_at, o.ends_at, o.session_date, o.origin,
                        o.price_per_hour, o.total_amount,
                        c.name AS customer_name, c.contact_name, c.phone,
                        r.code AS room_code, b.code AS building_code,
                        GROUP_CONCAT(e.name, ", ") AS equipment_names,
                        (SELECT GROUP_CONCAT(s.name, ", ") FROM order_service AS os
                         JOIN service AS s ON s.id = os.service_id WHERE os.order_id = o.id) AS service_names,
                        (SELECT SUM(os.total_price) FROM order_service AS os
                         WHERE os.order_id = o.id) AS service_total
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
                'SELECT o.id, o.room_id, o.status, o.starts_at, o.ends_at, o.session_date, o.origin,
                        o.price_per_hour, o.total_amount,
                        c.name AS customer_name, c.contact_name, c.phone,
                        r.code AS room_code, b.code AS building_code,
                        GROUP_CONCAT(e.name, ", ") AS equipment_names,
                        (SELECT GROUP_CONCAT(s.name, ", ") FROM order_service AS os
                         JOIN service AS s ON s.id = os.service_id WHERE os.order_id = o.id) AS service_names,
                        (SELECT SUM(os.total_price) FROM order_service AS os
                         WHERE os.order_id = o.id) AS service_total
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
        $services = $this->activeServices($db);

        $formData = ['starts_at' => '', 'duration_hours' => '1'];
        $selectedEquipment = [];
        $selectedServices = [];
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
            $startValid = $startsAt !== false && $startsAt->format('Y-m-d\\TH:i') === $formData['starts_at'];
            $durationHours = filter_var($formData['duration_hours'], FILTER_VALIDATE_INT);

            if (!$startValid) {
                $errors[] = 'Indique une date et une heure de début valides.';
            } elseif ($startsAt <= new DateTimeImmutable('now', $timezone)) {
                $errors[] = 'Choisis un horaire futur.';
            }
            if ($durationHours === false || $durationHours < 1) {
                $errors[] = 'La durée doit être un nombre entier d’heures supérieur ou égal à 1.';
            }
            $endsAt = null;
            if ($startValid && $durationHours !== false && $durationHours >= 1) {
                try {
                    $endsAt = $startsAt->add(new DateInterval('PT' . $durationHours . 'H'));
                } catch (Throwable $exception) {
                    $errors[] = 'Cette durée est trop grande.';
                }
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

            $postedServices = $_POST['services'] ?? [];
            if (!is_array($postedServices)) {
                $errors[] = 'La sélection des prestations est invalide.';
                $postedServices = [];
            }
            foreach ($postedServices as $value) {
                $serviceId = filter_var($value, FILTER_VALIDATE_INT);
                if ($serviceId === false || $serviceId < 1 || isset($selectedServices[$serviceId])) {
                    $errors[] = 'La sélection des prestations est invalide.';
                    break;
                }
                $selectedServices[$serviceId] = true;
            }
            if ($errors === [] && $selectedServices !== []) {
                $availableServiceIds = array_map(static fn (array $service): int => (int) $service['id'], $services);
                if (array_diff(array_keys($selectedServices), $availableServiceIds) !== []) {
                    $errors[] = 'Une prestation choisie n’est plus active.';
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
                        array_keys($selectedEquipment),
                        array_keys($selectedServices)
                    );
                    Flight::redirect('/reservations?created=1');
                    return;
                } catch (DomainException $exception) {
                    $errors[] = match ($exception->getMessage()) {
                        'room_unavailable' => 'Cette salle est bloquée pour l’horaire choisi.',
                        'invalid_booking_duration' => 'La durée doit être un nombre entier d’heures.',
                        'amount_overflow' => 'Le montant calculé dépasse la limite autorisée.',
                        'service_rate_unavailable' => 'Une prestation choisie n’a pas de tarif valide à cette date.',
                        default => 'Cette salle est déjà réservée à tout ou partie de cet horaire.',
                    };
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
            'duration_hours' => '1',
        ];
        $room = false;
        $services = $this->activeServices($db);
        $errors = [];
        $selectedEquipment = [];
        $selectedServices = [];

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
            $startValid = $startsAt !== false && $startsAt->format('Y-m-d\\TH:i') === $formData['starts_at'];
            $durationHours = filter_var($formData['duration_hours'], FILTER_VALIDATE_INT);
            if (!$startValid) {
                $errors[] = 'Indique une date et une heure de début valides.';
            } elseif ($startsAt <= new DateTimeImmutable('now', $timezone)) {
                $errors[] = 'Choisis un horaire futur.';
            }
            if ($durationHours === false || $durationHours < 1) {
                $errors[] = 'La durée doit être un nombre entier d’heures supérieur ou égal à 1.';
            }
            $endsAt = null;
            if ($startValid && $durationHours !== false && $durationHours >= 1) {
                try {
                    $endsAt = $startsAt->add(new DateInterval('PT' . $durationHours . 'H'));
                } catch (Throwable $exception) {
                    $errors[] = 'Cette durée est trop grande.';
                }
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

            $postedServices = $_POST['services'] ?? [];
            if (!is_array($postedServices)) {
                $errors[] = 'La sélection des prestations est invalide.';
                $postedServices = [];
            }
            foreach ($postedServices as $value) {
                $serviceId = filter_var($value, FILTER_VALIDATE_INT);
                if ($serviceId === false || $serviceId < 1 || isset($selectedServices[$serviceId])) {
                    $errors[] = 'La sélection des prestations est invalide.';
                    break;
                }
                $selectedServices[$serviceId] = true;
            }
            if ($errors === [] && $selectedServices !== []) {
                $availableServiceIds = array_map(static fn (array $service): int => (int) $service['id'], $services);
                if (array_diff(array_keys($selectedServices), $availableServiceIds) !== []) {
                    $errors[] = 'Une prestation choisie n’est plus active.';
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
                        array_keys($selectedEquipment),
                        array_keys($selectedServices)
                    );
                    Flight::redirect('/reservations?created=1');
                    return;
                } catch (DomainException $exception) {
                    $errors[] = match ($exception->getMessage()) {
                        'room_unavailable' => 'Cette salle est bloquée pour l’horaire choisi.',
                        'invalid_booking_duration' => 'La durée doit être un nombre entier d’heures.',
                        'amount_overflow' => 'Le montant calculé dépasse la limite autorisée.',
                        'service_rate_unavailable' => 'Une prestation choisie n’a pas de tarif valide à cette date.',
                        default => 'Cette salle est déjà réservée à tout ou partie de cet horaire.',
                    };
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

    public function cancelOwn(string $id): void
    {
        if (!AuthController::requireRoles(['utilisateur'])) {
            return;
        }
        if (!AuthController::validCsrfToken($_POST['csrf_token'] ?? null)) {
            Flight::response()->status(403);
            require __DIR__ . '/../views/auth/forbidden.php';
            return;
        }

        $reservationId = filter_var($id, FILTER_VALIDATE_INT);
        if ($reservationId === false || $reservationId < 1) {
            $this->notFound();
            return;
        }

        $statement = Database::get()->prepare(
            'UPDATE orders SET status = \'annulee\'
             WHERE id = :id AND status = \'en_attente\' AND deleted_at IS NULL
               AND customer_id IN (
                   SELECT id FROM customer
                   WHERE user_id = :user_id AND deleted_at IS NULL
               )'
        );
        $statement->execute([
            'id' => $reservationId,
            'user_id' => (int) $_SESSION['user']['id'],
        ]);
        Flight::redirect($statement->rowCount() === 1
            ? '/reservations?annulee=1'
            : '/reservations?annulation_impossible=1');
    }

    public function availabilityBlocks(): void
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
        $formData = ['room_id' => '', 'starts_at' => '', 'ends_at' => '', 'reason' => ''];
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

            $roomId = filter_var($formData['room_id'], FILTER_VALIDATE_INT);
            $roomIds = array_map(static fn (array $room): int => (int) $room['id'], $rooms);
            if ($roomId === false || !in_array($roomId, $roomIds, true)) {
                $errors[] = 'Choisis une salle disponible.';
            }
            if (strlen($formData['reason']) > 400) {
                $errors[] = 'Le motif ne doit pas dépasser 400 caractères.';
            }

            $timezone = new DateTimeZone('Indian/Antananarivo');
            $startsAt = DateTimeImmutable::createFromFormat('!Y-m-d\\TH:i', $formData['starts_at'], $timezone);
            $endsAt = DateTimeImmutable::createFromFormat('!Y-m-d\\TH:i', $formData['ends_at'], $timezone);
            $startValid = $startsAt !== false && $startsAt->format('Y-m-d\\TH:i') === $formData['starts_at'];
            $endValid = $endsAt !== false && $endsAt->format('Y-m-d\\TH:i') === $formData['ends_at'];
            if (!$startValid || !$endValid) {
                $errors[] = 'Indique une date et une heure valides.';
            } elseif ($endsAt <= $startsAt) {
                $errors[] = 'La fin doit être après le début.';
            } elseif ($startsAt <= new DateTimeImmutable('now', $timezone)) {
                $errors[] = 'Choisis un horaire futur.';
            }

            if ($errors === []) {
                $startValue = $startsAt->format('Y-m-d H:i:s');
                $endValue = $endsAt->format('Y-m-d H:i:s');
                $transactionStarted = false;
                try {
                    $db->exec('BEGIN IMMEDIATE');
                    $transactionStarted = true;

                    $booking = $db->prepare(
                        'SELECT 1 FROM orders
                         WHERE room_id = :room_id AND deleted_at IS NULL AND status <> \'annulee\'
                           AND :starts_at < ends_at AND :ends_at > starts_at LIMIT 1'
                    );
                    $booking->execute(['room_id' => $roomId, 'starts_at' => $startValue, 'ends_at' => $endValue]);
                    if ($booking->fetchColumn() !== false) {
                        throw new DomainException('booking_conflict');
                    }

                    $existingBlock = $db->prepare(
                        'SELECT 1 FROM availability_block
                         WHERE room_id = :room_id AND :starts_at < ends_at AND :ends_at > starts_at LIMIT 1'
                    );
                    $existingBlock->execute(['room_id' => $roomId, 'starts_at' => $startValue, 'ends_at' => $endValue]);
                    if ($existingBlock->fetchColumn() !== false) {
                        throw new DomainException('block_conflict');
                    }

                    $insert = $db->prepare(
                        'INSERT INTO availability_block (room_id, starts_at, ends_at, reason)
                         VALUES (:room_id, :starts_at, :ends_at, :reason)'
                    );
                    $insert->execute([
                        'room_id' => $roomId,
                        'starts_at' => $startValue,
                        'ends_at' => $endValue,
                        'reason' => $formData['reason'] !== '' ? $formData['reason'] : null,
                    ]);
                    $db->exec('COMMIT');
                    $transactionStarted = false;
                    Flight::redirect('/reservations/indisponibilites?created=1');
                    return;
                } catch (DomainException $exception) {
                    if ($transactionStarted) {
                        $db->exec('ROLLBACK');
                    }
                    $errors[] = $exception->getMessage() === 'booking_conflict'
                        ? 'Une réservation existe déjà sur cette période ; elle ne peut pas être bloquée.'
                        : 'Une indisponibilité existe déjà sur une partie de cette période.';
                } catch (PDOException $exception) {
                    if ($transactionStarted) {
                        $db->exec('ROLLBACK');
                    }
                    $errors[] = 'L’indisponibilité n’a pas pu être enregistrée.';
                }
            }

            if ($errors !== []) {
                Flight::response()->status(422);
            }
        }

        $blocks = $db->query(
            'SELECT ab.id, ab.starts_at, ab.ends_at, ab.reason,
                    r.code AS room_code, b.code AS building_code
             FROM availability_block AS ab
             JOIN room AS r ON r.id = ab.room_id
             JOIN building AS b ON b.id = r.building_id
             WHERE r.is_active = 1 AND b.is_active = 1
             ORDER BY ab.starts_at, b.code, r.code'
        )->fetchAll();
        require __DIR__ . '/../views/reservations/availability.php';
    }

    public function deleteAvailabilityBlock(string $id): void
    {
        if (!AuthController::requireRoles(['gestionnaire', 'administrateur'])) {
            return;
        }
        if (!AuthController::validCsrfToken($_POST['csrf_token'] ?? null)) {
            Flight::response()->status(403);
            require __DIR__ . '/../views/auth/forbidden.php';
            return;
        }

        $blockId = filter_var($id, FILTER_VALIDATE_INT);
        if ($blockId === false || $blockId < 1) {
            $this->notFound();
            return;
        }
        $statement = Database::get()->prepare('DELETE FROM availability_block WHERE id = :id');
        $statement->execute(['id' => $blockId]);
        Flight::redirect('/reservations/indisponibilites?deleted=1');
    }

    private function persistReservation(
        int $roomId,
        int $customerId,
        int $userId,
        string $origin,
        string $sessionDate,
        string $startsAt,
        string $endsAt,
        array $equipmentIds,
        array $serviceIds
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

            $roomBuilding = $db->prepare('SELECT building_id FROM room WHERE id = :id');
            $roomBuilding->execute(['id' => $roomId]);
            $buildingId = $roomBuilding->fetchColumn();
            if ($buildingId === false) {
                throw new DomainException('room_unavailable');
            }

            $bookingStart = new DateTimeImmutable($startsAt, new DateTimeZone('Indian/Antananarivo'));
            $bookingEnd = new DateTimeImmutable($endsAt, new DateTimeZone('Indian/Antananarivo'));
            $durationSeconds = $bookingEnd->getTimestamp() - $bookingStart->getTimestamp();
            if ($durationSeconds < 3600 || $durationSeconds % 3600 !== 0) {
                throw new DomainException('invalid_booking_duration');
            }
            $durationHours = intdiv($durationSeconds, 3600);

            $roomRateStatement = $db->prepare(
                'SELECT id, price FROM room_rate
                 WHERE room_id = :room_id AND valid_from <= :rate_date
                   AND (valid_to IS NULL OR valid_to >= :rate_date)
                 ORDER BY valid_from DESC LIMIT 1'
            );
            $roomRateStatement->execute(['room_id' => $roomId, 'rate_date' => $sessionDate]);
            $roomRate = $roomRateStatement->fetch();

            $buildingRateId = null;
            $roomRateId = null;
            $pricePerHour = null;
            $roomTotal = null;
            if ($roomRate !== false) {
                $roomRateId = (int) $roomRate['id'];
                $pricePerHour = (int) $roomRate['price'];
            } else {
                $buildingRateStatement = $db->prepare(
                    'SELECT id, price FROM building_rate
                     WHERE building_id = :building_id AND valid_from <= :rate_date
                       AND (valid_to IS NULL OR valid_to >= :rate_date)
                     ORDER BY valid_from DESC LIMIT 1'
                );
                $buildingRateStatement->execute(['building_id' => (int) $buildingId, 'rate_date' => $sessionDate]);
                $buildingRate = $buildingRateStatement->fetch();
                if ($buildingRate !== false) {
                    $buildingRateId = (int) $buildingRate['id'];
                    $pricePerHour = (int) $buildingRate['price'];
                }
            }
            if ($pricePerHour !== null) {
                if ($pricePerHour > 0 && $durationHours > intdiv(PHP_INT_MAX, $pricePerHour)) {
                    throw new DomainException('amount_overflow');
                }
                $roomTotal = $pricePerHour * $durationHours;
            }

            $serviceRecords = [];
            $servicesTotal = 0;
            $serviceRateStatement = $db->prepare(
                'SELECT s.name, sr.id AS rate_id, sr.unit, sr.price
                 FROM service AS s
                 JOIN service_rate AS sr ON sr.service_id = s.id
                 WHERE s.id = :service_id AND s.is_active = 1
                   AND sr.valid_from <= :rate_date
                   AND (sr.valid_to IS NULL OR sr.valid_to >= :rate_date)
                 ORDER BY sr.valid_from DESC LIMIT 1'
            );
            foreach ($serviceIds as $serviceId) {
                $serviceRateStatement->execute(['service_id' => $serviceId, 'rate_date' => $sessionDate]);
                $serviceRate = $serviceRateStatement->fetch();
                if ($serviceRate === false) {
                    throw new DomainException('service_rate_unavailable');
                }
                $quantity = match ($serviceRate['unit']) {
                    'heure' => $durationHours,
                    'jour' => intdiv($durationHours - 1, 24) + 1,
                    default => 1,
                };
                $unitPrice = (int) $serviceRate['price'];
                if ($unitPrice > 0 && $quantity > intdiv(PHP_INT_MAX, $unitPrice)) {
                    throw new DomainException('amount_overflow');
                }
                $serviceTotal = $unitPrice * $quantity;
                if ($servicesTotal > PHP_INT_MAX - $serviceTotal) {
                    throw new DomainException('amount_overflow');
                }
                $servicesTotal += $serviceTotal;
                $serviceRecords[] = [
                    'service_id' => (int) $serviceId,
                    'rate_id' => (int) $serviceRate['rate_id'],
                    'unit' => $serviceRate['unit'],
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'total_price' => $serviceTotal,
                ];
            }

            $totalAmount = null;
            if ($roomTotal !== null) {
                if ($roomTotal > PHP_INT_MAX - $servicesTotal) {
                    throw new DomainException('amount_overflow');
                }
                $totalAmount = $roomTotal + $servicesTotal;
            }

            $insert = $db->prepare(
                'INSERT INTO orders (customer_id, user_id, session_date, status, room_id, starts_at, ends_at, origin,
                                     building_rate_id, room_rate_id, price_per_hour, total_amount)
                 VALUES (:customer_id, :user_id, :session_date, \'en_attente\', :room_id, :starts_at, :ends_at, :origin,
                         :building_rate_id, :room_rate_id, :price_per_hour, :total_amount)'
            );
            $insert->execute([
                'customer_id' => $customerId,
                'user_id' => $userId,
                'session_date' => $sessionDate,
                'room_id' => $roomId,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'origin' => $origin,
                'building_rate_id' => $buildingRateId,
                'room_rate_id' => $roomRateId,
                'price_per_hour' => $pricePerHour,
                'total_amount' => $totalAmount,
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

            if ($serviceRecords !== []) {
                $addService = $db->prepare(
                    'INSERT INTO order_service (order_id, service_id, service_rate_id, quantity, unit, unit_price, total_price)
                     VALUES (:order_id, :service_id, :rate_id, :quantity, :unit, :unit_price, :total_price)'
                );
                foreach ($serviceRecords as $serviceRecord) {
                    $addService->execute([
                        'order_id' => $reservationId,
                        'service_id' => $serviceRecord['service_id'],
                        'rate_id' => $serviceRecord['rate_id'],
                        'quantity' => $serviceRecord['quantity'],
                        'unit' => $serviceRecord['unit'],
                        'unit_price' => $serviceRecord['unit_price'],
                        'total_price' => $serviceRecord['total_price'],
                    ]);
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

    private function activeServices(PDO $db): array
    {
        return $db->query(
            'SELECT s.id, s.name, s.description, c.name AS category_name
             FROM service AS s JOIN category AS c ON c.id = s.category_id
             WHERE s.is_active = 1 ORDER BY c.name, s.name'
        )->fetchAll();
    }
}
