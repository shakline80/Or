<?php
/**
 * Database configuration for Origin Driving School
 * ------------------------------------------------
 * Returns a single associative array that your Database
 * class can consume to create a PDO connection.
 *
 * You can override any value with environment variables:
 *  - ODS_DB_HOST, ODS_DB_PORT, ODS_DB_NAME, ODS_DB_USER, ODS_DB_PASS
 *  - ODS_DB_CHARSET
 */

declare(strict_types=1);

// Lightweight env() helper without external deps
if (!function_exists('ods_env')) {
    function ods_env(string $key, ?string $default = null): ?string
    {
        $v = $_ENV[$key] ?? getenv($key);
        return ($v === false || $v === null || $v === '') ? $default : $v;
    }
}

$host    = ods_env('ODS_DB_HOST', '127.0.0.1');
$port    = ods_env('ODS_DB_PORT', '3307');
$dbname  = ods_env('ODS_DB_NAME', 'origin_driving_school');
$user    = ods_env('ODS_DB_USER', 'testuser');
$pass    = ods_env('ODS_DB_PASS', 'funwebdev');
$charset = ods_env('ODS_DB_CHARSET', 'utf8mb4');

return [
    'dsn'     => "mysql:host={$host};port={$port};dbname={$dbname};charset={$charset}",
    'user'    => $user,
    'pass'    => $pass,

    // Sensible PDO defaults
    'options' => [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES {$charset}",
    ],

    // Optional connection health check (used by your Database class)
    'ping_sql' => 'SELECT 1',
];
