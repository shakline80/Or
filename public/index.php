<?php
declare(strict_types=1);

/**
 * Origin Driving School — Public Front Controller
 *
 * This file is used when your web server's document root is set to /public.
 * It simply boots the actual application front controller located at the
 * project root: ../index.php
 */

// Ensure we’re running via PHP 8+ strict typing
error_reporting(E_ALL);

// Resolve the app root index.php
$rootIndex = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'index.php';

if (!is_file($rootIndex)) {
    // Fail loudly in development; in production you may want a plain 500 response
    http_response_code(500);
    echo 'Application bootstrap not found: ' . htmlspecialchars($rootIndex, ENT_QUOTES, 'UTF-8');
    exit;
}

// If PHP’s built-in server is used (php -S), let it serve static files directly.
if (PHP_SAPI === 'cli-server') {
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
    $full = __DIR__ . $path;
    if (is_file($full)) {
        return false; // serve the static file
    }
}

// Hand off to the real front controller at the project root.
// That file should include your config, session, router, header/footer, etc.
require $rootIndex;

