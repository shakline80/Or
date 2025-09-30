<?php
declare(strict_types=1);

/**
 * Session bootstrap with secure cookie settings.
 * Include this once, as early as possible (before output).
 */

if (session_status() !== PHP_SESSION_ACTIVE) {
    $secure   = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? '') === '443');
    $cookieParams = session_get_cookie_params();
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => $cookieParams['path'] ?: '/',
        'domain'   => $cookieParams['domain'] ?: '',
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_name('ods_session');
    session_start();

    // Basic session hardening
    if (!isset($_SESSION['_init'])) {
        $_SESSION['_init'] = time();
        $_SESSION['_ua']   = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 128);
        $_SESSION['_ip']   = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        session_regenerate_id(true);
    } else {
        // Rotate ID periodically
        if (($_SESSION['_init'] ?? 0) < (time() - 900)) {
            $_SESSION['_init'] = time();
            session_regenerate_id(true);
        }
    }

    // Flash bucket
    $_SESSION['_flash'] = $_SESSION['_flash'] ?? [];
}
