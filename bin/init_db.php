<?php
declare(strict_types=1);

/**
 * Crée la base SQLite à partir de database/schema.sql puis database/seed.sql.
 * Usage : php bin/init_db.php
 * Attention : supprime et recrée database/studioflow.sqlite.
 */
require_once __DIR__ . '/../src/Database.php';

$root   = dirname(__DIR__);
$dbFile = Database::path();

if (file_exists($dbFile)) {
    unlink($dbFile);
}

$pdo = Database::get();
$pdo->exec(file_get_contents($root . '/database/schema.sql'));
$pdo->exec(file_get_contents($root . '/database/seed.sql'));

// Vérifications : intégrité des clés étrangères et nombre de lignes
$violations = $pdo->query('PRAGMA foreign_key_check')->fetchAll();
if ($violations) {
    fwrite(STDERR, "Erreur : clés étrangères invalides.\n");
    exit(1);
}

echo "Base créée : $dbFile\n";
foreach (['user', 'customer', 'category', 'product', 'orders', 'order_line'] as $table) {
    $n = $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
    echo str_pad($table, 12) . " : $n ligne(s)\n";
}
