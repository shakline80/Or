<?php
declare(strict_types=1);

/**
 * Origin Driving School — AJAX Bootstrap
 * Standardizes JSON responses, CORS, CSRF, rate limiting, and error handling.
 */

use App\Auth;

// ---------- Response & security headers ----------
header('Content-Type: application/json; charset=utf-8');

// Basic hardening headers (safe if host ignores)
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('X-Frame-Options: SAMEORIGIN');

// ---------- CORS (configure as you prefer) ----------
$allowedOrigins = [
    // add your domains here; keep localhost for local dev
    'http://localhost:8000',
    'http://127.0.0.1:8000',
    // 'https://yourdomain.com',
];
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin && in_array($origin, $allowedOrigins, true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Vary: Origin');
    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Allow-Headers: Content-Type, X-CSRF, X-Requested-With, Authorization');
    header('Access-Control-Allow-Methods: POST, OPTIONS');
}

// Preflight
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// ---------- Composer autoload ----------
$root = dirname(__DIR__);
$autoload = $root . '/vendor/autoload.php';
if (!is_file($autoload)) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Autoloader missing. Run composer install.', 'code' => 'NO_AUTOLOAD']);
    exit;
}
require $autoload;

// ---------- Session (Auth, CSRF, rate limit need it) ----------
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// ---------- Small JSON helpers ----------
if (!function_exists('json_ok')) {
    function json_ok(array $data = [], int $status = 200): never {
        http_response_code($status);
        echo json_encode(['ok' => true, 'data' => $data], JSON_UNESCAPED_UNICODE);
        exit;
    }
}
if (!function_exists('json_fail')) {
    function json_fail(string $message, string $code = 'BAD_REQUEST', int $status = 400, array $extra = []): never {
        http_response_code($status);
        $payload = ['ok' => false, 'error' => $message, 'code' => $code] + $extra;
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        exit;
    }
}

// ---------- Uncaught error/exception -> JSON ----------
set_error_handler(function (int $severity, string $message, string $file = '', int $line = 0): bool {
    if (!(error_reporting() & $severity)) return false;
    if (function_exists('log_error')) {
        log_error("AJAX PHP error: {$message} in {$file}:{$line}");
    }
    json_fail('Server error', 'SERVER_ERROR', 500);
});
set_exception_handler(function (Throwable $e): void {
    if (function_exists('log_exception')) {
        log_exception($e, 'ajax uncaught');
    }
    json_fail('Server exception', 'SERVER_ERROR', 500);
});

// ---------- Enforce POST (mutations) ----------
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method !== 'POST') {
    json_fail('Method not allowed', 'METHOD_NOT_ALLOWED', 405);
}

// ---------- Rate limiting (per IP + endpoint, sliding window) ----------
(function (): void {
    $ip       = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $endpoint = $_SERVER['SCRIPT_NAME'] ?? 'unknown';
    $key      = 'rate:' . sha1($ip . '|' . $endpoint);

    // Config: 30 requests / 60 seconds sliding window
    $maxRequests = 30;
    $windowSec   = 60;

    $now = time();
    $bucket = $_SESSION[$key] ?? [];
    // prune old
    $bucket = array_filter($bucket, fn($ts) => ($now - (int)$ts) < $windowSec);
    // apply
    if (count($bucket) >= $maxRequests) {
        $retry = $windowSec - ($now - min($bucket));
        json_fail('Rate limit exceeded. Try again later.', 'RATE_LIMIT', 429, ['retry_after' => max(1, $retry)]);
    }
    $bucket[] = $now;
    $_SESSION[$key] = $bucket;
})();

// ---------- Request body parsing (JSON or form) ----------
/**
 * Returns an associative array of request data:
 * - If Content-Type is JSON, parse php://input (and merge _POST as fallback)
 * - Otherwise, return $_POST
 */
if (!function_exists('request_data')) {
    function request_data(): array {
        $ct = $_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? '';
        $isJson = stripos($ct, 'application/json') !== false;
        $data = $_POST;

        if ($isJson) {
            $raw = file_get_contents('php://input') ?: '';
            if ($raw !== '') {
                $parsed = json_decode($raw, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($parsed)) {
                    // JSON takes precedence; merge-in _POST (without overwriting JSON)
                    $data = $parsed + $data;
                }
            }
        }
        // Normalize scalar values to strings
        foreach ($data as $k => $v) {
            if (is_scalar($v)) $data[$k] = trim((string)$v);
        }
        return $data;
    }
}

// ---------- CSRF check (soft if helper not present) ----------
$__REQ = request_data();
$csrfToken = $__REQ['_token'] ?? ($_SERVER['HTTP_X_CSRF'] ?? '');
if (function_exists('csrf_check') && !csrf_check((string)$csrfToken)) {
    json_fail('Invalid CSRF token', 'CSRF_INVALID', 419);
}

// ---------- Role guard ----------
if (!function_exists('require_role')) {
    /**
     * @param array<string> $roles Allowed roles: admin, staff, instructor, student
     * @return array Authenticated user array
     */
    function require_role(array $roles): array {
        if (!class_exists('\\App\\Auth') || !Auth::check()) {
            json_fail('Authentication required', 'AUTH_REQUIRED', 401);
        }
        $u = Auth::user();
        $role = $u['role'] ?? ($u['user_type'] ?? '');
        if (!in_array($role, $roles, true)) {
            json_fail('Forbidden', 'FORBIDDEN', 403);
        }
        return $u;
    }
}

// ---------- Field validator ----------
if (!function_exists('require_fields')) {
    /**
     * Ensure required keys exist and are non-empty (after trim) in $data.
     */
    function require_fields(array $data, array $keys): void {
        foreach ($keys as $k) {
            if (!array_key_exists($k, $data)) {
                json_fail("Missing field: {$k}", 'VALIDATION');
            }
            $val = $data[$k];
            if (!is_numeric($val) && trim((string)$val) === '') {
                json_fail("Empty field: {$k}", 'VALIDATION');
            }
        }
    }
}
