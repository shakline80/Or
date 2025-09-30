<?php
declare(strict_types=1);

use App\Auth;

require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';

// Prefer Auth::logout if available
try {
    if (class_exists('\\App\\Auth') && method_exists(Auth::class, 'logout')) {
        Auth::logout();
    } else {
        // Fallback: destroy session
        if (session_status() !== PHP_SESSION_ACTIVE) session_start();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
    }
} catch (Throwable $e) {
    if (function_exists('log_exception')) { log_exception($e, 'auth/logout'); }
}

flash_set('success', 'You have been signed out.');
redirect('/auth/login');
