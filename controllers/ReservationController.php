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
        $perPage = 10;
        $query = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
        $status = is_string($_GET['status'] ?? null) ? trim($_GET['status']) : '';
        $from = is_string($_GET['from'] ?? null) ? trim($_GET['from']) : '';
        $to = is_string($_GET['to'] ?? null) ? trim($_GET['to']) : '';
        $sort = is_string($_GET['sort'] ?? null) ? $_GET['sort'] : 'date';
        $direction = is_string($_GET['dir'] ?? null) && strtolower($_GET['dir']) === 'asc' ? 'ASC' : 'DESC';
        $requestedPage = filter_var($_GET['page'] ?? null, FILTER_VALIDATE_INT);
        $page = is_int($requestedPage) && $requestedPage > 0 ? $requestedPage : 1;

        $statuses = ['en_attente', 'confirmee', 'terminee', 'annulee'];
        if (!in_array($status, $statuses, true)) {
            $status = '';
        }
        $datePattern = '/^\d{4}-\d{2}-\d{2}$/';
        if (!preg_match($datePattern, $from)) {
            $from = '';
        }
        if (!preg_match($datePattern, $to)) {
            $to = '';
        }

        $sortMap = [
            'date' => 'COALESCE(o.starts_at, o.session_date)',
            'id' => 'o.id',
            'status' => 'o.status',
            'total' => 'o.total_amount',
        ];
        $orderExpression = $sortMap[$sort] ?? $sortMap['date'];

        $where = ['o.deleted_at IS NULL'];
        $parameters = [];
        if ($role === 'utilisateur') {
            $where[] = 'c.user_id = :user_id';
            $parameters['user_id'] = (int) $_SESSION['user']['id'];
        }
        if ($status !== '') {
            $where[] = 'o.status = :status';
            $parameters['status'] = $status;
        }
        if ($from !== '') {
            $where[] = 'COALESCE(o.starts_at, o.session_date) >= :from_date';
            $parameters['from_date'] = $from;
        }
        if ($to !== '') {
            $where[] = 'COALESCE(o.starts_at, o.session_date) < :to_date';
            $parameters['to_date'] = date('Y-m-d', strtotime($to . ' +1 day'));
        }
        if ($query !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $query);
            $where[] = '(CAST(o.id AS TEXT) LIKE :query ESCAPE \'\\\' OR c.name LIKE :query ESCAPE \'\\\' OR r.code LIKE :query ESCAPE \'\\\' OR b.code LIKE :query ESCAPE \'\\\')';
            $parameters['query'] = '%' . $escaped . '%';
        }
        $whereSql = implode(' AND ', $where);

        $countStatement = $db->prepare(
            'SELECT COUNT(DISTINCT o.id)
             FROM orders AS o
             JOIN customer AS c ON c.id = o.customer_id
             LEFT JOIN room AS r ON r.id = o.room_id
             LEFT JOIN building AS b ON b.id = r.building_id
             WHERE ' . $whereSql
        );
        $countStatement->execute($parameters);
        $totalReservations = (int) $countStatement->fetchColumn();
        $totalPages = max(1, (int) ceil($totalReservations / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;

        $dataSql = 'SELECT o.id, o.room_id, o.status, o.starts_at, o.ends_at, o.session_date, o.origin,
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
                    WHERE ' . $whereSql . '
                    GROUP BY o.id
                    ORDER BY ' . $orderExpression . ' ' . $direction . ', o.id DESC
                    LIMIT :limit OFFSET :offset';
        $statement = $db->prepare($dataSql);
        foreach ($parameters as $key => $value) {
            $statement->bindValue(':' . $key, $value);
        }
        $statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();
        $reservations = $statement->fetchAll();
        $filterParams = http_build_query(array_filter([
            'q' => $query,
            'status' => $status,
            'from' => $from,
            'to' => $to,
            'sort' => $sort,
            'dir' => strtolower($direction),
        ], static fn ($value): bool => $value !== '' && $value !== null));

        require __DIR__ . '/../views/reservations/index.php';
    }

    public function create(string $roomId): void
    {
        if (!AuthController::requireRoles(['utilisateur'])) {
            return;
        }
        $verification = Database::get()->prepare(
            'SELECT email_verified_at FROM user WHERE id = :id AND deleted_at IS NULL'
        );
        $verification->execute(['id' => (int) $_SESSION['user']['id']]);
        $verified = $verification->fetchColumn();
        if ($verified === false || $verified === null) {
            Flight::redirect('/mon-compte?verification_requise=1');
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
                        'room_rate_unavailable' => 'Aucun tarif de salle n’est configuré pour cette date. La réservation a été refusée.',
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
                        'room_rate_unavailable' => 'Aucun tarif de salle n’est configuré pour cette date. La réservation a été refusée.',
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

    public function show(string $id): void
    {
        if (!AuthController::requireRoles(['utilisateur', 'gestionnaire', 'administrateur'])) {
            return;
        }

        $reservationId = filter_var($id, FILTER_VALIDATE_INT);
        if ($reservationId === false || $reservationId < 1) {
            $this->notFound();
            return;
        }

        $db = Database::get();
        $role = $_SESSION['user']['role'];
        $sql = 'SELECT o.*,
                       c.name AS customer_name, c.contact_name, c.email AS customer_email, c.phone,
                       r.code AS room_code, r.name AS room_name,
                       b.code AS building_code, b.name AS building_name
                FROM orders AS o
                JOIN customer AS c ON c.id = o.customer_id
                LEFT JOIN room AS r ON r.id = o.room_id
                LEFT JOIN building AS b ON b.id = r.building_id
                WHERE o.id = :id AND o.deleted_at IS NULL';
        $parameters = ['id' => $reservationId];
        if ($role === 'utilisateur') {
            $sql .= ' AND c.user_id = :user_id';
            $parameters['user_id'] = (int) $_SESSION['user']['id'];
        }

        $statement = $db->prepare($sql);
        $statement->execute($parameters);
        $reservation = $statement->fetch();
        if ($reservation === false) {
            $this->notFound();
            return;
        }

        $equipmentStatement = $db->prepare(
            'SELECT e.id, e.name, oe.quantity
             FROM order_equipment AS oe
             JOIN equipment AS e ON e.id = oe.equipment_id
             WHERE oe.order_id = :order_id
             ORDER BY e.name'
        );
        $equipmentStatement->execute(['order_id' => $reservationId]);
        $equipment = $equipmentStatement->fetchAll();

        $serviceStatement = $db->prepare(
            'SELECT s.id, s.name, os.quantity, os.unit, os.unit_price, os.total_price
             FROM order_service AS os
             JOIN service AS s ON s.id = os.service_id
             WHERE os.order_id = :order_id
             ORDER BY s.name'
        );
        $serviceStatement->execute(['order_id' => $reservationId]);
        $services = $serviceStatement->fetchAll();

        $historyStatement = $db->prepare(
            'SELECT h.old_status, h.new_status, h.created_at, u.name AS user_name
             FROM order_status_history AS h
             LEFT JOIN user AS u ON u.id = h.user_id
             WHERE h.order_id = :order_id
             ORDER BY h.created_at ASC, h.id ASC'
        );
        $historyStatement->execute(['order_id' => $reservationId]);
        $statusHistory = $historyStatement->fetchAll();

        require __DIR__ . '/../views/reservations/show.php';
    }

    public function edit(string $id): void
    {
        if (!AuthController::requireRoles(['utilisateur', 'gestionnaire', 'administrateur'])) {
            return;
        }

        $reservationId = filter_var($id, FILTER_VALIDATE_INT);
        if ($reservationId === false || $reservationId < 1) {
            $this->notFound();
            return;
        }

        $db = Database::get();
        $role = $_SESSION['user']['role'];
        $sql = 'SELECT o.*, c.name AS customer_name
                FROM orders AS o
                JOIN customer AS c ON c.id = o.customer_id
                WHERE o.id = :id AND o.deleted_at IS NULL';
        $parameters = ['id' => $reservationId];
        if ($role === 'utilisateur') {
            $sql .= ' AND c.user_id = :user_id';
            $parameters['user_id'] = (int) $_SESSION['user']['id'];
        }
        $statement = $db->prepare($sql);
        $statement->execute($parameters);
        $reservation = $statement->fetch();
        if ($reservation === false) {
            $this->notFound();
            return;
        }
        if (!in_array($reservation['status'], ['en_attente', 'confirmee'], true)
            || $reservation['starts_at'] === null
            || $reservation['starts_at'] <= (new DateTimeImmutable('now', new DateTimeZone('Indian/Antananarivo')))->format('Y-m-d H:i:s')) {
            Flight::redirect('/reservations/' . $reservationId . '?modification_impossible=1');
            return;
        }

        $rooms = $db->query(
            'SELECT r.id, r.code, b.code AS building_code
             FROM room AS r JOIN building AS b ON b.id = r.building_id
             WHERE r.is_active = 1 AND b.is_active = 1
             ORDER BY b.code, r.code'
        )->fetchAll();
        $customers = $role === 'utilisateur'
            ? []
            : $db->query(
                'SELECT id, name, contact_name FROM customer
                 WHERE deleted_at IS NULL ORDER BY name'
            )->fetchAll();
        $equipment = $db->query(
            'SELECT re.room_id, e.id, e.name, re.quantity
             FROM room_equipment AS re
             JOIN equipment AS e ON e.id = re.equipment_id
             WHERE e.is_active = 1
             ORDER BY e.name'
        )->fetchAll();
        $services = $this->activeServices($db);

        $timezone = new DateTimeZone('Indian/Antananarivo');
        $formData = [
            'room_id' => (string) ($reservation['room_id'] ?? ''),
            'customer_id' => (string) $reservation['customer_id'],
            'origin' => (string) $reservation['origin'],
            'starts_at' => str_replace(' ', 'T', substr((string) $reservation['starts_at'], 0, 16)),
            'duration_hours' => '1',
        ];
        if ($reservation['starts_at'] !== null && $reservation['ends_at'] !== null) {
            $start = new DateTimeImmutable($reservation['starts_at'], $timezone);
            $end = new DateTimeImmutable($reservation['ends_at'], $timezone);
            $formData['duration_hours'] = (string) intdiv($end->getTimestamp() - $start->getTimestamp(), 3600);
        }

        $selectedEquipment = [];
        $equipmentRows = $db->prepare(
            'SELECT equipment_id FROM order_equipment WHERE order_id = :order_id'
        );
        $equipmentRows->execute(['order_id' => $reservationId]);
        foreach ($equipmentRows->fetchAll() as $row) {
            $selectedEquipment[(int) $row['equipment_id']] = true;
        }

        $selectedServices = [];
        $serviceRows = $db->prepare(
            'SELECT service_id FROM order_service WHERE order_id = :order_id'
        );
        $serviceRows->execute(['order_id' => $reservationId]);
        foreach ($serviceRows->fetchAll() as $row) {
            $selectedServices[(int) $row['service_id']] = true;
        }
        $errors = [];

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (!AuthController::validCsrfToken($_POST['csrf_token'] ?? null)) {
                Flight::response()->status(403);
                require __DIR__ . '/../views/auth/forbidden.php';
                return;
            }
            foreach (['room_id', 'customer_id', 'origin', 'starts_at', 'duration_hours'] as $field) {
                $value = $_POST[$field] ?? '';
                $formData[$field] = is_string($value) ? trim($value) : '';
            }

            $roomId = filter_var($formData['room_id'], FILTER_VALIDATE_INT);
            $roomIds = array_map(static fn (array $room): int => (int) $room['id'], $rooms);
            if ($roomId === false || !in_array($roomId, $roomIds, true)) {
                $errors[] = 'Choisis une salle disponible.';
            }
            $customerId = (int) $reservation['customer_id'];
            if ($role !== 'utilisateur') {
                $customerId = filter_var($formData['customer_id'], FILTER_VALIDATE_INT);
                $customerIds = array_map(static fn (array $customer): int => (int) $customer['id'], $customers);
                if ($customerId === false || !in_array($customerId, $customerIds, true)) {
                    $errors[] = 'Choisis un client existant.';
                }
            }
            $origin = $role === 'utilisateur'
                ? 'en_ligne'
                : $formData['origin'];
            if (!in_array($origin, ['en_ligne', 'presentiel', 'telephone'], true)) {
                $errors[] = 'Choisis une origine valide.';
            }

            $startsAt = DateTimeImmutable::createFromFormat('!Y-m-d\\TH:i', $formData['starts_at'], $timezone);
            $startValid = $startsAt !== false && $startsAt->format('Y-m-d\\TH:i') === $formData['starts_at'];
            $durationHours = filter_var($formData['duration_hours'], FILTER_VALIDATE_INT);
            if (!$startValid) {
                $errors[] = 'Indique une date et une heure valides.';
            } elseif ($startsAt <= new DateTimeImmutable('now', $timezone)) {
                $errors[] = 'Choisis un horaire futur.';
            }
            if ($durationHours === false || $durationHours < 1) {
                $errors[] = 'La duree doit etre un nombre entier superieur ou egal a 1.';
            }

            $selectedEquipment = [];
            $postedEquipment = $_POST['equipment'] ?? [];
            if (!is_array($postedEquipment)) {
                $errors[] = 'La selection des instruments est invalide.';
            } else {
                foreach ($postedEquipment as $value) {
                    $equipmentId = filter_var($value, FILTER_VALIDATE_INT);
                    if ($equipmentId === false || $equipmentId < 1 || isset($selectedEquipment[$equipmentId])) {
                        $errors[] = 'La selection des instruments est invalide.';
                        break;
                    }
                    $allowed = false;
                    foreach ($equipment as $item) {
                        if ((int) $item['room_id'] === (int) $roomId && (int) $item['id'] === $equipmentId) {
                            $allowed = true;
                            break;
                        }
                    }
                    if (!$allowed) {
                        $errors[] = 'Un instrument n appartient pas a la salle choisie.';
                        break;
                    }
                    $selectedEquipment[$equipmentId] = true;
                }
            }

            $selectedServices = [];
            $postedServices = $_POST['services'] ?? [];
            if (!is_array($postedServices)) {
                $errors[] = 'La selection des prestations est invalide.';
            } else {
                foreach ($postedServices as $value) {
                    $serviceId = filter_var($value, FILTER_VALIDATE_INT);
                    if ($serviceId === false || $serviceId < 1 || isset($selectedServices[$serviceId])) {
                        $errors[] = 'La selection des prestations est invalide.';
                        break;
                    }
                    $selectedServices[$serviceId] = true;
                }
            }

            if ($errors === []) {
                $endsAt = $startsAt->add(new DateInterval('PT' . $durationHours . 'H'));
                try {
                    $this->modifyReservation(
                        $reservationId,
                        (int) $_SESSION['user']['id'],
                        (int) $customerId,
                        (int) $roomId,
                        $origin,
                        $startsAt->format('Y-m-d'),
                        $startsAt->format('Y-m-d H:i:s'),
                        $endsAt->format('Y-m-d H:i:s'),
                        array_keys($selectedEquipment),
                        array_keys($selectedServices)
                    );
                    Flight::redirect('/reservations/' . $reservationId . '?modifiee=1');
                    return;
                } catch (DomainException $exception) {
                    $errors[] = match ($exception->getMessage()) {
                        'room_time_conflict' => 'Cette salle est deja reservee sur tout ou partie de cet horaire.',
                        'room_unavailable' => 'Cette salle est bloquee pour l horaire choisi.',
                        'service_rate_unavailable' => 'Une prestation choisie n a pas de tarif valide.',
                        'amount_overflow' => 'Le montant calcule depasse la limite autorisee.',
                        'room_rate_unavailable' => 'Aucun tarif de salle n est configure pour cette date.',
                        default => 'La modification n a pas pu etre enregistree.',
                    };
                } catch (PDOException $exception) {
                    $errors[] = 'La modification n a pas pu etre enregistree.';
                }
            }
            Flight::response()->status(422);
        }

        require __DIR__ . '/../views/reservations/edit.php';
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
        if ($reservationId === false || $reservationId < 1
            || !in_array($newStatus, ['confirmee', 'terminee', 'annulee'], true)) {
            $this->notFound();
            return;
        }

        $db = Database::get();
        $statement = $db->prepare(
            'SELECT status FROM orders WHERE id = :id AND deleted_at IS NULL'
        );
        $statement->execute(['id' => $reservationId]);
        $currentStatus = $statement->fetchColumn();
        if ($currentStatus === false) {
            $this->notFound();
            return;
        }

        $allowed = match ($currentStatus) {
            'en_attente' => in_array($newStatus, ['confirmee', 'annulee'], true),
            'confirmee' => in_array($newStatus, ['terminee', 'annulee'], true),
            default => false,
        };
        if (!$allowed) {
            Flight::redirect('/reservations?deja_traitee=1');
            return;
        }

        try {
            $db->beginTransaction();
            $update = $db->prepare(
                'UPDATE orders
                 SET status = :status,
                     status_changed_at = CURRENT_TIMESTAMP,
                     status_changed_by = :user_id
                 WHERE id = :id AND deleted_at IS NULL'
            );
            $update->execute([
                'status' => $newStatus,
                'user_id' => (int) $_SESSION['user']['id'],
                'id' => $reservationId,
            ]);
            if ($update->rowCount() === 0) {
                $db->rollBack();
                Flight::redirect('/reservations?deja_traitee=1');
                return;
            }
            $history = $db->prepare(
                'INSERT INTO order_status_history
                 (order_id, old_status, new_status, user_id)
                 VALUES (:order_id, :old_status, :new_status, :user_id)'
            );
            $history->execute([
                'order_id' => $reservationId,
                'old_status' => (string) $currentStatus,
                'new_status' => (string) $newStatus,
                'user_id' => (int) $_SESSION['user']['id'],
            ]);
            $db->commit();
        } catch (PDOException $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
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

        $db = Database::get();
        $statement = $db->prepare(
            'SELECT o.status
             FROM orders AS o
             JOIN customer AS c ON c.id = o.customer_id
             WHERE o.id = :id AND o.status = \'en_attente\' AND o.deleted_at IS NULL
               AND c.user_id = :user_id AND c.deleted_at IS NULL'
        );
        $statement->execute([
            'id' => $reservationId,
            'user_id' => (int) $_SESSION['user']['id'],
        ]);
        $currentStatus = $statement->fetchColumn();
        if ($currentStatus === false) {
            Flight::redirect('/reservations?annulation_impossible=1');
            return;
        }
        try {
            $db->beginTransaction();
            $update = $db->prepare(
                'UPDATE orders SET status = \'annulee\',
                     status_changed_at = CURRENT_TIMESTAMP,
                     status_changed_by = :user_id
                 WHERE id = :id AND status = \'en_attente\' AND deleted_at IS NULL'
            );
            $update->execute([
                'id' => $reservationId,
                'user_id' => (int) $_SESSION['user']['id'],
            ]);
            $updated = $update->rowCount() === 1;
            if ($updated) {
                $history = $db->prepare(
                    'INSERT INTO order_status_history
                     (order_id, old_status, new_status, user_id)
                     VALUES (:order_id, \'en_attente\', \'annulee\', :user_id)'
                );
                $history->execute([
                    'order_id' => $reservationId,
                    'user_id' => (int) $_SESSION['user']['id'],
                ]);
                $db->commit();
            } else {
                $db->rollBack();
            }
        } catch (PDOException $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $updated = false;
        }
        Flight::redirect($updated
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
        if ($statement->rowCount() > 0) {
            AuthController::writeAudit(
                'suppression_definitive',
                'availability_block',
                $blockId,
                (int) $_SESSION['user']['id']
            );
        }
        Flight::redirect('/reservations/indisponibilites?deleted=1');
    }

    private function modifyReservation(
        int $reservationId,
        int $userId,
        int $customerId,
        int $roomId,
        string $origin,
        string $sessionDate,
        string $startsAt,
        string $endsAt,
        array $equipmentIds,
        array $serviceIds
    ): void {
        $db = Database::get();
        $transactionStarted = false;
        try {
            $db->exec('BEGIN IMMEDIATE');
            $transactionStarted = true;

            $old = $db->prepare(
                'SELECT * FROM orders WHERE id = :id AND deleted_at IS NULL'
            );
            $old->execute(['id' => $reservationId]);
            $oldReservation = $old->fetch();
            if ($oldReservation === false) {
                throw new DomainException('reservation_not_found');
            }

            $conflict = $db->prepare(
                'SELECT 1 FROM orders
                 WHERE id <> :id AND room_id = :room_id
                   AND deleted_at IS NULL AND status <> \'annulee\'
                   AND :starts_at < ends_at AND :ends_at > starts_at
                 LIMIT 1'
            );
            $conflict->execute([
                'id' => $reservationId,
                'room_id' => $roomId,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
            ]);
            if ($conflict->fetchColumn() !== false) {
                throw new DomainException('room_time_conflict');
            }

            $blocked = $db->prepare(
                'SELECT 1 FROM availability_block
                 WHERE room_id = :room_id
                   AND :starts_at < ends_at AND :ends_at > starts_at
                 LIMIT 1'
            );
            $blocked->execute([
                'room_id' => $roomId,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
            ]);
            if ($blocked->fetchColumn() !== false) {
                throw new DomainException('room_unavailable');
            }

            $revision = $db->prepare(
                'INSERT INTO reservation_revision
                 (order_id, created_by, customer_id, room_id, starts_at, ends_at, origin,
                  status, building_rate_id, room_rate_id, price_per_hour, total_amount)
                 VALUES
                 (:order_id, :created_by, :customer_id, :room_id, :starts_at, :ends_at, :origin,
                  :status, :building_rate_id, :room_rate_id, :price_per_hour, :total_amount)'
            );
            $revision->execute([
                'order_id' => $reservationId,
                'created_by' => $userId,
                'customer_id' => (int) $oldReservation['customer_id'],
                'room_id' => $oldReservation['room_id'],
                'starts_at' => $oldReservation['starts_at'],
                'ends_at' => $oldReservation['ends_at'],
                'origin' => $oldReservation['origin'],
                'status' => $oldReservation['status'],
                'building_rate_id' => $oldReservation['building_rate_id'],
                'room_rate_id' => $oldReservation['room_rate_id'],
                'price_per_hour' => $oldReservation['price_per_hour'],
                'total_amount' => $oldReservation['total_amount'],
            ]);
            $revisionId = (int) $db->lastInsertId();

            $oldEquipment = $db->prepare(
                'SELECT equipment_id, quantity FROM order_equipment WHERE order_id = :order_id'
            );
            $oldEquipment->execute(['order_id' => $reservationId]);
            $copyEquipment = $db->prepare(
                'INSERT INTO reservation_revision_equipment
                 (revision_id, equipment_id, quantity) VALUES (:revision_id, :equipment_id, :quantity)'
            );
            foreach ($oldEquipment->fetchAll() as $item) {
                $copyEquipment->execute([
                    'revision_id' => $revisionId,
                    'equipment_id' => (int) $item['equipment_id'],
                    'quantity' => (int) $item['quantity'],
                ]);
            }

            $oldServices = $db->prepare(
                'SELECT * FROM order_service WHERE order_id = :order_id'
            );
            $oldServices->execute(['order_id' => $reservationId]);
            $copyService = $db->prepare(
                'INSERT INTO reservation_revision_service
                 (revision_id, service_id, service_rate_id, quantity, unit, unit_price, total_price)
                 VALUES
                 (:revision_id, :service_id, :service_rate_id, :quantity, :unit, :unit_price, :total_price)'
            );
            foreach ($oldServices->fetchAll() as $item) {
                $copyService->execute([
                    'revision_id' => $revisionId,
                    'service_id' => (int) $item['service_id'],
                    'service_rate_id' => $item['service_rate_id'],
                    'quantity' => (int) $item['quantity'],
                    'unit' => $item['unit'],
                    'unit_price' => (int) $item['unit_price'],
                    'total_price' => (int) $item['total_price'],
                ]);
            }

            $roomBuilding = $db->prepare(
                'SELECT building_id FROM room
                 WHERE id = :id AND is_active = 1'
            );
            $roomBuilding->execute(['id' => $roomId]);
            $buildingId = $roomBuilding->fetchColumn();
            if ($buildingId === false) {
                throw new DomainException('room_unavailable');
            }

            $bookingStart = new DateTimeImmutable($startsAt, new DateTimeZone('Indian/Antananarivo'));
            $bookingEnd = new DateTimeImmutable($endsAt, new DateTimeZone('Indian/Antananarivo'));
            $durationHours = intdiv($bookingEnd->getTimestamp() - $bookingStart->getTimestamp(), 3600);

            $roomRateId = null;
            $buildingRateId = null;
            $pricePerHour = null;
            $roomTotal = null;
            $roomRate = $db->prepare(
                'SELECT id, price FROM room_rate
                 WHERE room_id = :room_id AND valid_from <= :rate_date
                   AND (valid_to IS NULL OR valid_to >= :rate_date)
                 ORDER BY valid_from DESC LIMIT 1'
            );
            $roomRate->execute(['room_id' => $roomId, 'rate_date' => $sessionDate]);
            $rate = $roomRate->fetch();
            if ($rate !== false) {
                $roomRateId = (int) $rate['id'];
                $pricePerHour = (int) $rate['price'];
            } else {
                $buildingRate = $db->prepare(
                    'SELECT id, price FROM building_rate
                     WHERE building_id = :building_id AND valid_from <= :rate_date
                       AND (valid_to IS NULL OR valid_to >= :rate_date)
                     ORDER BY valid_from DESC LIMIT 1'
                );
                $buildingRate->execute([
                    'building_id' => (int) $buildingId,
                    'rate_date' => $sessionDate,
                ]);
                $rate = $buildingRate->fetch();
                if ($rate !== false) {
                    $buildingRateId = (int) $rate['id'];
                    $pricePerHour = (int) $rate['price'];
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
            $serviceRate = $db->prepare(
                'SELECT sr.id AS rate_id, sr.unit, sr.price
                 FROM service AS s JOIN service_rate AS sr ON sr.service_id = s.id
                 WHERE s.id = :service_id AND s.is_active = 1
                   AND sr.valid_from <= :rate_date
                   AND (sr.valid_to IS NULL OR sr.valid_to >= :rate_date)
                 ORDER BY sr.valid_from DESC LIMIT 1'
            );
            foreach ($serviceIds as $serviceId) {
                $serviceRate->execute(['service_id' => $serviceId, 'rate_date' => $sessionDate]);
                $rate = $serviceRate->fetch();
                if ($rate === false) {
                    throw new DomainException('service_rate_unavailable');
                }
                $quantity = match ($rate['unit']) {
                    'heure' => $durationHours,
                    'jour' => intdiv($durationHours - 1, 24) + 1,
                    default => 1,
                };
                $unitPrice = (int) $rate['price'];
                if ($unitPrice > 0 && $quantity > intdiv(PHP_INT_MAX, $unitPrice)) {
                    throw new DomainException('amount_overflow');
                }
                $totalPrice = $unitPrice * $quantity;
                if ($servicesTotal > PHP_INT_MAX - $totalPrice) {
                    throw new DomainException('amount_overflow');
                }
                $servicesTotal += $totalPrice;
                $serviceRecords[] = [
                    'service_id' => $serviceId,
                    'rate_id' => (int) $rate['rate_id'],
                    'unit' => $rate['unit'],
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'total_price' => $totalPrice,
                ];
            }
            $totalAmount = null;
            if ($roomTotal !== null) {
                if ($roomTotal > PHP_INT_MAX - $servicesTotal) {
                    throw new DomainException('amount_overflow');
                }
                $totalAmount = $roomTotal + $servicesTotal;
            } else {
                throw new DomainException('room_rate_unavailable');
            }

            $update = $db->prepare(
                'UPDATE orders
                 SET customer_id = :customer_id, room_id = :room_id, starts_at = :starts_at,
                     ends_at = :ends_at, session_date = :session_date, origin = :origin,
                     building_rate_id = :building_rate_id, room_rate_id = :room_rate_id,
                     price_per_hour = :price_per_hour, total_amount = :total_amount
                 WHERE id = :id'
            );
            $update->execute([
                'customer_id' => $customerId,
                'room_id' => $roomId,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'session_date' => $sessionDate,
                'origin' => $origin,
                'building_rate_id' => $buildingRateId,
                'room_rate_id' => $roomRateId,
                'price_per_hour' => $pricePerHour,
                'total_amount' => $totalAmount,
                'id' => $reservationId,
            ]);

            $deleteEquipment = $db->prepare(
                'DELETE FROM order_equipment WHERE order_id = :order_id'
            );
            $deleteEquipment->execute(['order_id' => $reservationId]);
            $deleteService = $db->prepare(
                'DELETE FROM order_service WHERE order_id = :order_id'
            );
            $deleteService->execute(['order_id' => $reservationId]);

            $insertEquipment = $db->prepare(
                'INSERT INTO order_equipment (order_id, equipment_id, quantity)
                 VALUES (:order_id, :equipment_id, 1)'
            );
            foreach ($equipmentIds as $equipmentId) {
                $insertEquipment->execute([
                    'order_id' => $reservationId,
                    'equipment_id' => $equipmentId,
                ]);
            }

            $insertService = $db->prepare(
                'INSERT INTO order_service
                 (order_id, service_id, service_rate_id, quantity, unit, unit_price, total_price)
                 VALUES
                 (:order_id, :service_id, :rate_id, :quantity, :unit, :unit_price, :total_price)'
            );
            foreach ($serviceRecords as $record) {
                $insertService->execute([
                    'order_id' => $reservationId,
                    'service_id' => $record['service_id'],
                    'rate_id' => $record['rate_id'],
                    'quantity' => $record['quantity'],
                    'unit' => $record['unit'],
                    'unit_price' => $record['unit_price'],
                    'total_price' => $record['total_price'],
                ]);
            }

            $db->exec('COMMIT');
            $transactionStarted = false;
        } catch (Throwable $exception) {
            if ($transactionStarted) {
                $db->exec('ROLLBACK');
            }
            throw $exception;
        }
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
            } else {
                throw new DomainException('room_rate_unavailable');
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
