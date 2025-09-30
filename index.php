<?php
declare(strict_types=1);

/**
 * Origin Driving School — Root Front Controller
 *
 * This file bootstraps the app and routes friendly URLs to your /pages files.
 * Your /public/index.php already requires this file when the docroot is /public.
 */

use App\Auth;

// ===== Environment & errors (safe defaults for dev) =====
error_reporting(E_ALL);
ini_set('display_errors', '1');               // DEV ONLY — turn off in production
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/logs/error.log');

// Recommended timezone for AU (match your preference)
date_default_timezone_set('Australia/Sydney');

// ===== Composer autoload (loads classes + includes/functions.php) =====
$autoload = __DIR__ . '/vendor/autoload.php';
if (!is_file($autoload)) {
    http_response_code(500);
    echo 'Autoloader missing. Run <code>composer install</code>.';
    exit;
}
require $autoload;

// ===== Session early (Auth/flash helpers depend on it) =====
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// ===== Helpers presence (fallbacks if composer "files" not used) =====
if (!function_exists('e')) {
    function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
}
if (!function_exists('url')) {
    function url(string $path = '/'): string { return '/' . ltrim($path, '/'); }
}

// ===== Tiny router (path → page) =====
$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path    = rtrim($uriPath, '/') ?: '/';

/** Map of routes to page files (adjust freely) */
$routes = [
    // Public pages
    '/'               => __DIR__ . '/pages/public/home.php',
    '/about'          => __DIR__ . '/pages/public/about.php',
    '/courses'        => __DIR__ . '/pages/public/courses.php',
    '/contact'        => __DIR__ . '/pages/public/contact.php',

    // Auth
    '/auth/login'           => __DIR__ . '/pages/auth/login.php',
    '/auth/register'        => __DIR__ . '/pages/auth/register.php',
    '/auth/forgot-password' => __DIR__ . '/pages/auth/forgot-password.php',
    '/auth/logout'          => __DIR__ . '/pages/auth/logout.php',

    // Admin
    '/admin/dashboard'       => __DIR__ . '/pages/admin/dashboard.php',
    '/admin/manage-users'    => __DIR__ . '/pages/admin/manage-users.php',
    '/admin/manage-branches' => __DIR__ . '/pages/admin/manage-branches.php',
    '/admin/manage-courses'  => __DIR__ . '/pages/admin/manage-courses.php',
    '/admin/manage-vehicles' => __DIR__ . '/pages/admin/manage-vehicles.php',
    '/admin/reports'         => __DIR__ . '/pages/admin/reports.php',
    '/admin/settings'        => __DIR__ . '/pages/admin/settings.php',

    // Student
    '/student/dashboard'   => __DIR__ . '/pages/student/dashboard.php',
    '/student/my-courses'  => __DIR__ . '/pages/student/my-courses.php',
    '/student/book-lesson' => __DIR__ . '/pages/student/book-lesson.php',
    '/student/my-schedule' => __DIR__ . '/pages/student/my-schedule.php',
    '/student/my-invoices' => __DIR__ . '/pages/student/my-invoices.php',
    '/student/my-progress' => __DIR__ . '/pages/student/my-progress.php',
    '/student/profile'     => __DIR__ . '/pages/student/profile.php',

    // Instructor
    '/instructor/dashboard'        => __DIR__ . '/pages/instructor/dashboard.php',
    '/instructor/my-schedule'      => __DIR__ . '/pages/instructor/my-schedule.php',
    '/instructor/student-progress' => __DIR__ . '/pages/instructor/student-progress.php',
    '/instructor/lesson-notes'     => __DIR__ . '/pages/instructor/lesson-notes.php',
    '/instructor/availability'     => __DIR__ . '/pages/instructor/availability.php',

    // Staff
    '/staff/dashboard'            => __DIR__ . '/pages/staff/dashboard.php',
    '/staff/student-management'   => __DIR__ . '/pages/staff/student-management.php',
    '/staff/scheduling'           => __DIR__ . '/pages/staff/scheduling.php',
    '/staff/invoicing'            => __DIR__ . '/pages/staff/invoicing.php',
    '/staff/communications'       => __DIR__ . '/pages/staff/communications.php',
];

/**
 * Require a page safely with header/footer.
 */
function require_page(string $file): void
{
    if (!is_file($file)) {
        http_response_code(404);
        require __DIR__ . '/includes/header.php';
        echo '<div class="container"><div class="alert alert-warning mt-4">Page not found.</div></div>';
        require __DIR__ . '/includes/footer.php';
        return;
    }

    // The page can rely on $pageTitle if set beforehand.
    require __DIR__ . '/includes/header.php';
    require $file;
    require __DIR__ . '/includes/footer.php';
}

// ===== Route dispatch =====
if (isset($routes[$path])) {
    require_page($routes[$path]);
    exit;
}

// Optional: redirect trailing slash variants, e.g., /about/ → /about
if ($path !== '/' && substr($uriPath, -1) === '/') {
    $clean = rtrim($uriPath, '/');
    header('Location: ' . $clean, true, 301);
    exit;
}

// Default 404
http_response_code(404);
require __DIR__ . '/includes/header.php';
?>
<div class="container my-4">
  <div class="alert alert-warning">
    <strong>404</strong> — The page <code><?= e($uriPath) ?></code> was not found.
  </div>
  <a class="btn btn-primary" href="<?= e(url('/')) ?>">Back to Home</a>
</div>
<?php
require __DIR__ . '/includes/footer.php';
