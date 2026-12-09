<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/Database.php';

class StudioController
{
    public function index(): void
    {
        $statement = Database::get()->query(
            'SELECT b.id, b.code, b.name, b.description,
                    b.sound_system_included, b.instruments_included,
                    b.technician_available, b.comfort_level,
                    COUNT(r.id) AS room_count
             FROM building AS b
             LEFT JOIN room AS r
                    ON r.building_id = b.id AND r.is_active = 1
             WHERE b.is_active = 1
             GROUP BY b.id
             ORDER BY b.code'
        );
        $buildings = $statement->fetchAll();

        require __DIR__ . '/../views/studios/index.php';
    }

    public function show(string $code): void
    {
        $statement = Database::get()->prepare(
            'SELECT id, code, name, description, sound_system_included,
                    instruments_included, technician_available, comfort_level
             FROM building
             WHERE code = :code AND is_active = 1'
        );
        $statement->execute(['code' => $code]);
        $building = $statement->fetch();

        if ($building === false) {
            Flight::response()->status(404);
            require __DIR__ . '/../views/studios/not_found.php';
            return;
        }

        $statement = Database::get()->prepare(
            'SELECT r.id, r.code, r.name, GROUP_CONCAT(e.name, ", ") AS equipment_names
             FROM room AS r
             LEFT JOIN room_equipment AS re ON re.room_id = r.id
             LEFT JOIN equipment AS e ON e.id = re.equipment_id AND e.is_active = 1
             WHERE r.building_id = :building_id AND r.is_active = 1
             GROUP BY r.id
             ORDER BY r.code'
        );
        $statement->execute(['building_id' => $building['id']]);
        $rooms = $statement->fetchAll();

        require __DIR__ . '/../views/studios/show.php';
    }
}
