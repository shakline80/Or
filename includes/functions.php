<?php
declare(strict_types=1);

use App\Database;

/* -------------------------------
 * General helpers
 * ----------------------------- */

if (!function_exists('e')) {
    function e(?string $s): string {
        return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    }
}

/**
 * Determine the base URL for the app.
 * Works with your public/.htaccess front controller.
 */
if (!function_exists('base_url')) {
    function base_url(): string {
        // If you have a known base, you can hardcode it.
        // return 'http://localhost:8000';
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? '') === '443');
        $scheme = $https ? 'https' : 'http';
        $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
        // Public index is /public; our routes are virtual so just use host root
        return $scheme . '://' . $host;
    }
}

if (!function_exists('url')) {
    function url(string $path = '/'): string {
        $path = '/' . ltrim($path, '/');
        return rtrim(base_url(), '/') . $path;
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string {
        // Assets live under /public; web root points to /public via built-in server or vhost.
        // So at runtime, assets are referenced from / (not /public).
        $path = '/' . ltrim($path, '/');
        return rtrim(base_url(), '/') . $path;
    }
}

if (!function_exists('redirect')) {
    function redirect(string $path, int $code = 302): void {
        header('Location: ' . url($path), true, $code);
        exit;
    }
}

/* -------------------------------
 * Flash messaging
 * ----------------------------- */

if (!function_exists('flash_set')) {
    function flash_set(string $type, string $message): void {
        if (session_status() !== PHP_SESSION_ACTIVE) { require_once __DIR__ . '/session.php'; }
        $_SESSION['_flash'][] = ['type' => $type, 'msg' => $message];
    }
}

if (!function_exists('flash_pull_all')) {
    function flash_pull_all(): array {
        if (session_status() !== PHP_SESSION_ACTIVE) { require_once __DIR__ . '/session.php'; }
        $msgs = $_SESSION['_flash'] ?? [];
        $_SESSION['_flash'] = [];
        return $msgs;
    }
}

if (!function_exists('flash_render')) {
    function flash_render(): void {
        $msgs = flash_pull_all();
        if (!$msgs) { return; }
        foreach ($msgs as $m) {
            $type = match ($m['type']) {
                'success' => 'success',
                'error'   => 'danger',
                'warning' => 'warning',
                'info'    => 'info',
                default   => 'secondary',
            };
            echo '<div class="alert alert-' . e($type) . ' alert-dismissible fade show" role="alert">'
               . e($m['msg'])
               . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>'
               . '</div>';
        }
    }
}

/* -------------------------------
 * CSRF helpers
 * ----------------------------- */

if (!function_exists('csrf_token')) {
    function csrf_token(): string {
        if (session_status() !== PHP_SESSION_ACTIVE) { require_once __DIR__ . '/session.php'; }
        $_SESSION['_csrf'] = $_SESSION['_csrf'] ?? bin2hex(random_bytes(32));
        return $_SESSION['_csrf'];
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string {
        return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
    }
}

if (!function_exists('csrf_check')) {
    function csrf_check(?string $token): bool {
        if (session_status() !== PHP_SESSION_ACTIVE) { require_once __DIR__ . '/session.php'; }
        if (!$token || !isset($_SESSION['_csrf'])) { return false; }
        return hash_equals((string)$_SESSION['_csrf'], (string)$token);
    }
}

/* -------------------------------
 * Logging helpers
 * ----------------------------- */

if (!function_exists('log_write')) {
    function log_write(string $file, string $line): void {
        $dir = dirname(__DIR__) . '/logs';
        if (!is_dir($dir)) { @mkdir($dir, 0775, true); }
        $path = $dir . '/' . $file;
        $dt = (new DateTimeImmutable())->format('Y-m-d H:i:s');
        $ip = $_SERVER['REMOTE_ADDR'] ?? '-';
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '-';
        @file_put_contents($path, "[$dt] [$ip] [$ua] $line\n", FILE_APPEND);
    }
}

if (!function_exists('log_access')) {
    function log_access(string $line): void {
        log_write('access.log', $line);
    }
}

if (!function_exists('log_exception')) {
    function log_exception(Throwable $e, string $context = ''): void {
        $msg = ($context ? $context . ': ' : '') . $e->getMessage()
             . ' @ ' . $e->getFile() . ':' . $e->getLine();
        log_write('error.log', $msg . "\n" . $e->getTraceAsString());
    }
}

/* -------------------------------
 * Auth convenience (optional)
 * ----------------------------- */

if (!function_exists('auth_user')) {
    function auth_user(): ?array {
        if (session_status() !== PHP_SESSION_ACTIVE) { require_once __DIR__ . '/session.php'; }
        return $_SESSION['user'] ?? null;
    }
}

if (!function_exists('auth_role')) {
    function auth_role(): ?string {
        $u = auth_user();
        return $u['role'] ?? ($u['user_type'] ?? null);
    }
}

/* -------------------------------
 * Password reset helpers
 * (You already asked for these; keep here for completeness.)
 * ----------------------------- */

if (!function_exists('password_reset_create')) {
    function password_reset_create(string $email, int $ttlMinutes = 60): ?string {
        $email = trim($email);
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return null;
        }
        try {
            $pdo = Database::pdo();
            $st = $pdo->prepare('SELECT user_id, email FROM users WHERE email = :em LIMIT 1');
            $st->execute([':em' => $email]);
            $user = $st->fetch(PDO::FETCH_ASSOC);
            if (!$user) { return null; }

            $bytes = random_bytes(32);
            $token = rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
            $hash  = hash('sha256', $token);
            $expiresAt = (new DateTimeImmutable("+{$ttlMinutes} minutes"))->format('Y-m-d H:i:s');

            $pdo->prepare('DELETE FROM password_resets WHERE user_id = :uid OR expires_at < NOW()')->execute([':uid' => (int)$user['user_id']]);

            $pdo->prepare('INSERT INTO password_resets (user_id,email,token_hash,expires_at,created_at,request_ip,user_agent)
                           VALUES (:uid,:em,:th,:ex,NOW(),:ip,:ua)')
                ->execute([
                    ':uid' => (int)$user['user_id'],
                    ':em'  => (string)$user['email'],
                    ':th'  => $hash,
                    ':ex'  => $expiresAt,
                    ':ip'  => $_SERVER['REMOTE_ADDR'] ?? null,
                    ':ua'  => substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
                ]);

            return $token;
        } catch (Throwable $e) {
            log_exception($e, 'password_reset_create');
            return null;
        }
    }
}

if (!function_exists('password_reset_validate')) {
    function password_reset_validate(string $token): ?array {
        $token = trim($token);
        if ($token === '') return null;
        $hash = hash('sha256', $token);
        try {
            $pdo = Database::pdo();
            $sql = 'SELECT pr.*, u.user_id, u.email
                    FROM password_resets pr
                    JOIN users u ON u.user_id = pr.user_id
                    WHERE pr.token_hash = :th AND pr.used_at IS NULL AND pr.expires_at >= NOW()
                    LIMIT 1';
            $st = $pdo->prepare($sql);
            $st->execute([':th' => $hash]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (Throwable $e) {
            log_exception($e, 'password_reset_validate');
            return null;
        }
    }
}

if (!function_exists('password_reset_consume')) {
    function password_reset_consume(string $token, string $newPassword): bool {
        $token = trim($token);
        $hash  = hash('sha256', $token);
        if (strlen($newPassword) < 8) { return false; }

        try {
            $pdo = Database::pdo();
            $pdo->beginTransaction();

            $st = $pdo->prepare('SELECT * FROM password_resets WHERE token_hash = :th AND used_at IS NULL AND expires_at >= NOW() FOR UPDATE');
            $st->execute([':th' => $hash]);
            $pr = $st->fetch(PDO::FETCH_ASSOC);
            if (!$pr) { $pdo->rollBack(); return false; }

            $uid = (int)$pr['user_id'];
            $pwHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $pdo->prepare('UPDATE users SET password_hash=:pw, updated_at=NOW() WHERE user_id=:uid')
                ->execute([':pw' => $pwHash, ':uid' => $uid]);

            $pdo->prepare('UPDATE password_resets SET used_at=NOW() WHERE id=:id')
                ->execute([':id' => (int)$pr['id']]);
            $pdo->prepare('DELETE FROM password_resets WHERE user_id=:uid AND used_at IS NULL')
                ->execute([':uid' => $uid]);

            $pdo->commit();
            log_access("password reset ok for user_id={$uid}");
            return true;
        } catch (Throwable $e) {
            if ($pdo && $pdo->inTransaction()) { $pdo->rollBack(); }
            log_exception($e, 'password_reset_consume');
            return false;
        }
    }
}
