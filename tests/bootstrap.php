<?php
declare(strict_types=1);

/**
 * PHPUnit bootstrap
 * - Loads Composer autoloader
 * - Sets error reporting
 * - Provides a minimal CONFIG shim for tests if needed
 */

error_reporting(E_ALL);
ini_set('display_errors', '1');

$autoload = __DIR__ . '/../vendor/autoload.php';
if (!is_file($autoload)) {
    fwrite(STDERR, "Run 'composer install' before running tests.\n");
    exit(1);
}
require $autoload;

// If your config files are required, you can stub minimal test config here:
$cfgFile = __DIR__ . '/../config/config.php';
if (!is_file($cfgFile)) {
    // Create a lightweight runtime test config (no write to disk)
    define('ODS_TEST_RUNTIME', true);
}
