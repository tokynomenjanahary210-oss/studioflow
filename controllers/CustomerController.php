<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/Database.php';

class CustomerController
{
    public function index(): void
    {
        $db = Database::get();

        $sql = "SELECT id, name, contact_name, email, phone, created_at
                FROM customer
                WHERE deleted_at IS NULL
                ORDER BY id DESC";

        $customers = $db->query($sql)->fetchAll();

        require __DIR__ . '/../views/customers/index.php';
    }
}
