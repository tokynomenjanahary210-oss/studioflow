<?php
declare(strict_types=1);

/**
 * Connexion PDO unique vers la base SQLite de StudioFlow.
 */
final class Database
{
    private static ?PDO $pdo = null;

    public static function path(): string
    {
        return dirname(__DIR__) . '/database/studioflow.sqlite';
    }

    public static function get(): PDO
    {
        if (self::$pdo === null) {
            $pdo = new PDO('sqlite:' . self::path());
            // Erreurs SQL = exceptions (jamais de message technique affiché à l'utilisateur)
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            // Obligatoire en SQLite : les clés étrangères sont désactivées par défaut
            $pdo->exec('PRAGMA foreign_keys = ON');
            self::$pdo = $pdo;
        }
        return self::$pdo;
    }
}
