<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/Database.php';

class RateController
{
    public function quote(): void
    {
        $roomId = filter_var($_GET['room_id'] ?? null, FILTER_VALIDATE_INT);
        $dateValue = is_string($_GET['date'] ?? null) ? $_GET['date'] : '';
        $durationHours = filter_var($_GET['hours'] ?? null, FILTER_VALIDATE_INT);
        $date = $this->validDate($dateValue);

        if ($roomId === false || $roomId < 1 || $date === null || $durationHours === false || $durationHours < 1) {
            $this->sendJson(['error' => 'Paramètres de tarif invalides.'], 400);
            return;
        }

        $postedServices = $_GET['services'] ?? [];
        if (!is_array($postedServices)) {
            $this->sendJson(['error' => 'La sélection des prestations est invalide.'], 400);
            return;
        }
        $selectedServices = [];
        foreach ($postedServices as $value) {
            $serviceId = filter_var($value, FILTER_VALIDATE_INT);
            if ($serviceId === false || $serviceId < 1 || isset($selectedServices[$serviceId])) {
                $this->sendJson(['error' => 'La sélection des prestations est invalide.'], 400);
                return;
            }
            $selectedServices[$serviceId] = true;
        }

        $db = Database::get();
        $roomStatement = $db->prepare(
            'SELECT building_id FROM room WHERE id = :id AND is_active = 1'
        );
        $roomStatement->execute(['id' => $roomId]);
        $buildingId = $roomStatement->fetchColumn();
        if ($buildingId === false) {
            $this->sendJson(['error' => 'Salle introuvable.'], 404);
            return;
        }

        $roomRate = $db->prepare(
            'SELECT price FROM room_rate
             WHERE room_id = :room_id AND valid_from <= :rate_date
               AND (valid_to IS NULL OR valid_to >= :rate_date)
             ORDER BY valid_from DESC LIMIT 1'
        );
        $roomRate->execute(['room_id' => $roomId, 'rate_date' => $date]);
        $price = $roomRate->fetchColumn();
        if ($price === false) {
            $buildingRate = $db->prepare(
                'SELECT price FROM building_rate
                 WHERE building_id = :building_id AND valid_from <= :rate_date
                   AND (valid_to IS NULL OR valid_to >= :rate_date)
                 ORDER BY valid_from DESC LIMIT 1'
            );
            $buildingRate->execute(['building_id' => (int) $buildingId, 'rate_date' => $date]);
            $price = $buildingRate->fetchColumn();
        }

        $roomTotal = null;
        if ($price !== false) {
            $price = (int) $price;
            if ($price > 0 && $durationHours > intdiv(PHP_INT_MAX, $price)) {
                $this->sendJson(['error' => 'Le montant dépasse la limite autorisée.'], 400);
                return;
            }
            $roomTotal = $price * $durationHours;
        }

        $serviceLines = [];
        $servicesTotal = 0;
        $serviceRate = $db->prepare(
            'SELECT s.name, sr.unit, sr.price FROM service AS s
             JOIN service_rate AS sr ON sr.service_id = s.id
             WHERE s.id = :id AND s.is_active = 1 AND sr.valid_from <= :rate_date
               AND (sr.valid_to IS NULL OR sr.valid_to >= :rate_date)
             ORDER BY sr.valid_from DESC LIMIT 1'
        );
        foreach (array_keys($selectedServices) as $serviceId) {
            $serviceRate->execute(['id' => $serviceId, 'rate_date' => $date]);
            $rate = $serviceRate->fetch();
            if ($rate === false) {
                $this->sendJson(['error' => 'Une prestation choisie n’a pas de tarif valide à cette date.'], 422);
                return;
            }
            $quantity = match ($rate['unit']) {
                'heure' => $durationHours,
                'jour' => intdiv($durationHours - 1, 24) + 1,
                default => 1,
            };
            $unitPrice = (int) $rate['price'];
            if ($unitPrice > 0 && $quantity > intdiv(PHP_INT_MAX, $unitPrice)) {
                $this->sendJson(['error' => 'Le montant dépasse la limite autorisée.'], 400);
                return;
            }
            $lineTotal = $unitPrice * $quantity;
            if ($servicesTotal > PHP_INT_MAX - $lineTotal) {
                $this->sendJson(['error' => 'Le montant dépasse la limite autorisée.'], 400);
                return;
            }
            $servicesTotal += $lineTotal;
            $serviceLines[] = [
                'name' => $rate['name'], 'unit' => $rate['unit'],
                'quantity' => $quantity, 'unit_price' => $unitPrice, 'total' => $lineTotal,
            ];
        }

        $total = null;
        if ($roomTotal !== null) {
            if ($roomTotal > PHP_INT_MAX - $servicesTotal) {
                $this->sendJson(['error' => 'Le montant dépasse la limite autorisée.'], 400);
                return;
            }
            $total = $roomTotal + $servicesTotal;
        }
        $this->sendJson([
            'configured' => $roomTotal !== null,
            'price_per_hour' => $price === false ? null : (int) $price,
            'hours' => $durationHours,
            'room_total' => $roomTotal,
            'services' => $serviceLines,
            'services_total' => $servicesTotal,
            'total_amount' => $total,
        ]);
    }

    public function index(): void
    {
        if (!AuthController::requireRoles(['administrateur'])) {
            return;
        }

        $db = Database::get();
        $buildings = $db->query(
            'SELECT id, code, name FROM building WHERE is_active = 1 ORDER BY code'
        )->fetchAll();
        $rooms = $db->query(
            'SELECT r.id, r.code, b.code AS building_code
             FROM room AS r JOIN building AS b ON b.id = r.building_id
             WHERE r.is_active = 1 AND b.is_active = 1 ORDER BY b.code, r.code'
        )->fetchAll();
        $rates = $db->query(
            'SELECT br.id, \'building\' AS scope, b.code AS target_code,
                    b.name AS target_name, br.price, br.valid_from, br.valid_to
             FROM building_rate AS br JOIN building AS b ON b.id = br.building_id
             UNION ALL
             SELECT rr.id, \'room\' AS scope, b.code || \' · \' || r.code AS target_code,
                    r.name AS target_name, rr.price, rr.valid_from, rr.valid_to
             FROM room_rate AS rr
             JOIN room AS r ON r.id = rr.room_id
             JOIN building AS b ON b.id = r.building_id
             ORDER BY scope, target_code, valid_from DESC'
        )->fetchAll();

        $formData = ['rate_target' => '', 'price' => '', 'valid_from' => '', 'valid_to' => ''];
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

            if (preg_match('/^(building|room):(\d+)$/', $formData['rate_target'], $targetMatch) !== 1) {
                $errors[] = 'Choisis un bâtiment ou une salle.';
                $scope = '';
                $targetId = 0;
            } else {
                $scope = $targetMatch[1];
                $targetId = (int) $targetMatch[2];
            }

            $price = filter_var($formData['price'], FILTER_VALIDATE_INT);
            if ($price === false || $price < 0) {
                $errors[] = 'Le tarif doit être un montant entier positif ou nul, en ariary.';
            }

            $validFrom = $this->validDate($formData['valid_from']);
            $validTo = $formData['valid_to'] === '' ? null : $this->validDate($formData['valid_to']);
            if ($validFrom === null) {
                $errors[] = 'Indique une date de début de validité correcte.';
            }
            if ($formData['valid_to'] !== '' && $validTo === null) {
                $errors[] = 'La date de fin de validité est incorrecte.';
            } elseif ($validFrom !== null && $validTo !== null && $validTo < $validFrom) {
                $errors[] = 'La date de fin doit être égale ou postérieure à la date de début.';
            }

            if ($errors === []) {
                $targetTable = $scope === 'building' ? 'building' : 'room';
                $targetStatement = $db->prepare("SELECT id FROM $targetTable WHERE id = :id AND is_active = 1");
                $targetStatement->execute(['id' => $targetId]);
                if ($targetStatement->fetchColumn() === false) {
                    $errors[] = 'Le bâtiment ou la salle choisi n’existe pas ou n’est plus actif.';
                }
            }

            if ($errors === []) {
                $rateTable = $scope === 'building' ? 'building_rate' : 'room_rate';
                $foreignKey = $scope === 'building' ? 'building_id' : 'room_id';
                $periodEnd = $validTo ?? '9999-12-31';
                $transactionStarted = false;
                try {
                    $db->exec('BEGIN IMMEDIATE');
                    $transactionStarted = true;
                    $overlap = $db->prepare(
                        "SELECT 1 FROM $rateTable
                         WHERE $foreignKey = :target_id
                           AND valid_from <= :valid_to
                           AND COALESCE(valid_to, '9999-12-31') >= :valid_from
                         LIMIT 1"
                    );
                    $overlap->execute([
                        'target_id' => $targetId,
                        'valid_from' => $validFrom,
                        'valid_to' => $periodEnd,
                    ]);
                    if ($overlap->fetchColumn() !== false) {
                        $db->exec('ROLLBACK');
                        $transactionStarted = false;
                        $errors[] = 'Un tarif existe déjà pour ce bâtiment ou cette salle sur une partie de ces dates.';
                    } else {
                        $insert = $db->prepare(
                            "INSERT INTO $rateTable ($foreignKey, price, valid_from, valid_to)
                             VALUES (:target_id, :price, :valid_from, :valid_to)"
                        );
                        $insert->execute([
                            'target_id' => $targetId,
                            'price' => $price,
                            'valid_from' => $validFrom,
                            'valid_to' => $validTo,
                        ]);
                        $db->exec('COMMIT');
                        $transactionStarted = false;
                        Flight::redirect('/admin/tarifs?created=1');
                        return;
                    }
                } catch (PDOException $exception) {
                    if ($transactionStarted) {
                        $db->exec('ROLLBACK');
                    }
                    $errors[] = 'Le tarif n’a pas pu être enregistré.';
                }
            }

            Flight::response()->status(422);
        }

        require __DIR__ . '/../views/admin/rates.php';
    }

    public function delete(string $scope, string $id): void
    {
        if (!AuthController::requireRoles(['administrateur'])) {
            return;
        }
        if (!AuthController::validCsrfToken($_POST['csrf_token'] ?? null)) {
            Flight::response()->status(403);
            require __DIR__ . '/../views/auth/forbidden.php';
            return;
        }

        $tables = ['building' => 'building_rate', 'room' => 'room_rate'];
        $rateId = filter_var($id, FILTER_VALIDATE_INT);
        if (!isset($tables[$scope]) || $rateId === false || $rateId < 1) {
            Flight::response()->status(404);
            require __DIR__ . '/../views/studios/not_found.php';
            return;
        }
        $statement = Database::get()->prepare('DELETE FROM ' . $tables[$scope] . ' WHERE id = :id');
        try {
            $statement->execute(['id' => $rateId]);
        } catch (PDOException $exception) {
            Flight::redirect('/admin/tarifs?utilise=1');
            return;
        }
        if ($statement->rowCount() > 0) {
            AuthController::writeAudit(
                'suppression_definitive',
                $scope === 'building' ? 'building_rate' : 'room_rate',
                $rateId,
                (int) $_SESSION['user']['id']
            );
        }
        Flight::redirect('/admin/tarifs?deleted=1');
    }

    private function validDate(string $value): ?string
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value ? $value : null;
    }

    private function sendJson(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($payload, JSON_THROW_ON_ERROR);
    }
}
