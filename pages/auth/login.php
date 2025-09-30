<?php
declare(strict_types=1);

use App\Auth;
use App\Database;

// ----- Handle POST early -----
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_once __DIR__ . '/../../includes/session.php';
    require_once __DIR__ . '/../../includes/functions.php';

    if (function_exists('csrf_check') && !csrf_check($_POST['_token'] ?? '')) {
        flash_set('error', 'Security check failed. Please try again.');
        redirect('/auth/login');
    }

    $email = trim((string)($_POST['email'] ?? ''));
    $pass  = (string)($_POST['password'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $pass === '') {
        flash_set('error', 'Please enter a valid email and password.');
        redirect('/auth/login');
    }

    // Prefer App\Auth::attempt if available
    if (class_exists('\\App\\Auth') && method_exists(Auth::class, 'attempt')) {
        try {
            if (!Auth::attempt($email, $pass)) {
                flash_set('error', 'Invalid credentials or inactive account.');
                redirect('/auth/login');
            }
            // Redirect by role
            $u = Auth::user();
            $role = $u['role'] ?? ($u['user_type'] ?? 'student');
            $dest = match ($role) {
                'admin'      => '/admin/dashboard',
                'staff'      => '/staff/dashboard',
                'instructor' => '/instructor/dashboard',
                default      => '/student/dashboard',
            };
            flash_set('success', 'Welcome back!');
            redirect($dest);
            exit;
        } catch (Throwable $e) {
            if (function_exists('log_exception')) { log_exception($e, 'auth/login attempt'); }
            flash_set('error', 'Login failed. Please try again.');
            redirect('/auth/login');
        }
    }

    // Fallback: manual attempt
    try {
        $pdo = Database::pdo();
        $st = $pdo->prepare('SELECT user_id, email, password_hash, user_type, is_active, first_name, last_name
                              FROM users WHERE email = :em LIMIT 1');
        $st->execute([':em' => $email]);
        $u = $st->fetch(PDO::FETCH_ASSOC);

        if (!$u || !(bool)($u['is_active'] ?? 1) || !password_verify($pass, (string)($u['password_hash'] ?? ''))) {
            flash_set('error', 'Invalid credentials or inactive account.');
            redirect('/auth/login');
        }

        // Minimal login
        if (session_status() !== PHP_SESSION_ACTIVE) session_start();
        $_SESSION['user'] = [
            'id'    => (int)$u['user_id'],
            'email' => (string)$u['email'],
            'role'  => (string)($u['user_type'] ?? 'student'),
            'name'  => trim((string)($u['first_name'] ?? '').' '.(string)($u['last_name'] ?? '')),
        ];

        $role = $_SESSION['user']['role'];
        $dest = match ($role) {
            'admin'      => '/admin/dashboard',
            'staff'      => '/staff/dashboard',
            'instructor' => '/instructor/dashboard',
            default      => '/student/dashboard',
        };
        flash_set('success', 'Welcome back!');
        redirect($dest);
        exit;
    } catch (Throwable $e) {
        if (function_exists('log_exception')) { log_exception($e, 'auth/login manual'); }
        flash_set('error', 'Login failed. Please try again later.');
        redirect('/auth/login');
    }
}

// ----- GET: render -----
$pageTitle = 'Sign in • Origin Driving School';
require_once __DIR__ . '/../../includes/header.php';
if (!function_exists('e')) { function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); } }
?>
<h1 class="mb-3">Sign in</h1>

<form method="post" action="<?= e(url('/auth/login')) ?>" class="needs-validation" novalidate>
  <?= function_exists('csrf_field') ? csrf_field() : '' ?>

  <div class="mb-3">
    <label class="form-label" for="email">Email</label>
    <input class="form-control" id="email" name="email" type="email" required autofocus>
    <div class="invalid-feedback">Enter a valid email.</div>
  </div>

  <div class="mb-3">
    <label class="form-label" for="password">Password</label>
    <input class="form-control" id="password" name="password" type="password" required>
    <div class="invalid-feedback">Enter your password.</div>
  </div>

  <button class="btn btn-primary">Sign in</button>
  <a class="btn btn-link" href="<?= e(url('/auth/forgot-password')) ?>">Forgot password?</a>
  <a class="btn btn-link" href="<?= e(url('/auth/register')) ?>">Create account</a>
</form>

<script>
(function () {
  'use strict';
  const forms = document.querySelectorAll('.needs-validation');
  Array.prototype.slice.call(forms).forEach(function (form) {
    form.addEventListener('submit', function (event) {
      if (!form.checkValidity()) { event.preventDefault(); event.stopPropagation(); }
      form.classList.add('was-validated');
    }, false);
  });
})();
</script>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
