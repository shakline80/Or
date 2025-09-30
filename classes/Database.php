<?php
declare(strict_types=1);

namespace App;

use PDO;
use PDOException;
use RuntimeException;

final class Database
{
    private static ?PDO $pdo = null;

    /**
     * Get (and lazily create) a shared PDO connection.
     */
    public static function pdo(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $cfgFile = __DIR__ . '/../config/database.php';
        if (!is_file($cfgFile)) {
            throw new RuntimeException("Database config not found at {$cfgFile}");
        }

        /** @var array{dsn:string,user:string,pass:string,options?:array} $cfg */
        $cfg = require $cfgFile;

        // Basic shape validation for clearer errors
        foreach (['dsn', 'user', 'pass'] as $key) {
            if (!isset($cfg[$key]) || !is_string($cfg[$key])) {
                throw new RuntimeException("Database config missing or invalid '{$key}'");
            }
        }
        $options = isset($cfg['options']) && is_array($cfg['options']) ? $cfg['options'] : [];

        try {
            self::$pdo = new PDO($cfg['dsn'], $cfg['user'], $cfg['pass'], $options);
        } catch (PDOException $e) {
            // Add DSN context without leaking passwords
            $ctx = sprintf("DSN=%s; user=%s", $cfg['dsn'], $cfg['user']);
            throw new PDOException("PDO connection failed ({$ctx}): " . $e->getMessage(), (int)$e->getCode(), $e);
        }

        return self::$pdo;
    }

    /**
     * Optional: quick connectivity check (e.g., in health endpoints).
     */
    public static function ping(): bool
    {
        try {
            $pdo = self::pdo();
            return (bool)$pdo->query('SELECT 1')->fetchColumn();
        } catch (\Throwable) {
            return false;
        }
    }

    // Prevent instantiation, cloning, and unserialize
    private function __construct() {}
    private function __clone() {}

    // For PHP 8+, declare the proper signature (returns void)
    public function __wakeup(): void
    {
        throw new RuntimeException('Unserialization of Database is not allowed');
    }
}
