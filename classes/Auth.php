<?php
declare(strict_types=1);

namespace App;

use PDO;

final class Auth
{
    public static function attempt(string $email, string $password): bool
    {
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT user_id, email, password, first_name, last_name, user_type AS role, status FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !password_verify($password, $user['password'])) {
            return false;
        }
        if (($user['status'] ?? 'active') !== 'active') {
            return false;
        }

        // Store minimal payload in session
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $_SESSION['user'] = [
            'id'         => (int)$user['user_id'],
            'email'      => (string)$user['email'],
            'role'       => (string)$user['role'],
            'first_name' => (string)$user['first_name'],
            'last_name'  => (string)$user['last_name'],
        ];
        session_regenerate_id(true);
        return true;
    }

    public static function logout(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    public static function check(): bool
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        return isset($_SESSION['user']);
    }

    public static function user(): ?array
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        return $_SESSION['user'] ?? null;
    }

    public static function id(): ?int
    {
        $u = self::user();
        return $u ? (int)$u['id'] : null;
    }

    public static function hasRole(string $role): bool
    {
        $u = self::user();
        return $u && ($u['role'] ?? '') === $role;
    }
}
