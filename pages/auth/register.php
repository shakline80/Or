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
        redirect('/auth/register');
    }

    $first = trim((string)($_POST['first_name'] ?? ''));
    $last  = trim((string)($_POST['last_name'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $phone = trim((string)($_POST['phone'] ?? ''));
    $pw1   = (string)($_POST['password'] ?? '');
    $pw2   = (string)($_POST['password_confirm'] ?? '');

    if ($first === '' || $last === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash_set('error', 'Please complete the form with a valid email.');
        redirect('/auth/register');
    }
    if ($pw1 === '' || $pw1 !== $pw2 || strlen($pw1) < 8) {
        flash_set('error', 'Passwords must match and be at least 8 characters.');
        redirect('/auth/register');
    }

    try {
        $pdo = Database::pdo();

        // Ensure unique email
        $st = $pdo->prepare('SELECT user_id FROM users WHERE email=:em LIMIT 1');
        $st->execute([':em' => $email]);
        if ($st->fetch()) {
            flash_set('error', 'That email is already registered.');
            redirect('/auth/login');
        }

        $pdo->beginTransaction();

        // Create user (default role: student)
        $st = $pdo->prepare('INSERT INTO users (first_name,last_name,email,phone,password_hash,user_type,is_active,created_at)
                             VALUES (:fn,:ln,:em,:ph,:pw,"student",1,NOW())');
        $st->execute([
            ':fn' => $first,
            ':ln' => $last,
            ':em' => $email,
            ':ph' => $phone,
            ':pw' => password_hash($pw1, PASSWORD_DEFAULT),
        ]);
        $uid = (int)$pdo->lastInsertId();

        // Create student profile
        $pdo->prepare('INSERT INTO students (user_id, created_at) VALUES (:uid, NOW())')
            ->execute([':uid' => $uid]);

        $pdo->commit();

        // Auto-login (prefer Auth if available)
        if (class_exists('\\App\\Auth') && method_exists(Auth::class, 'attempt')) {
            Auth::attempt($email, $pw1);
        } else {
            if (session_status() !== PHP_SESSION_ACTIVE) session_start();
            $_SESSION['user'] = ['id' => $uid, 'email' => $email, 'role' => 'student', 'name' => $first.' '.$last];
        }

        flash_set('success', 'Welcome! Your account is ready.');
        redirect('/student/dashboard');
        exit;
    } catch (Throwable $e) {
        if ($pdo && $pdo->inTransaction()) $pdo->rollBack();
        if (function_exists('log_exception')) { log_exception($e, 'auth/register'); }
        flash_set('error', 'Registration failed. Please try again.');
        redirect('/auth/register');
    }
}

// ----- GET: render -----
$pageTitle = 'Create account • Origin Driving School';
require_once __DIR__ . '/../../includes/header.php';
if (!function_exists('e')) { function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); } }
?>
<h1 class="mb-3">Create your account</h1>

<form method="post" action="<?= e(url('/auth/register')) ?>" class="needs-validation" novalidate>
  <?= function_exists('csrf_field') ? csrf_field() : '' ?>

  <div class="row g-2">
    <div class="col-md-6 mb-3">
      <label class="form-label" for="first_name">First name</label>
      <input class="form-control" id="first_name" name="first_name" required>
      <div class="invalid-feedback">Your first name is required.</div>
    </div>
    <div class="col-md-6 mb-3">
      <label class="form-label" for="last_name">Last name</label>
      <input class="form-control" id="last_name" name="last_name" required>
      <div class="invalid-feedback">Your last name is required.</div>
    </div>
  </div>

  <div class="mb-3">
    <label class="form-label" for="email">Email</label>
    <input class="form-control" id="email" name="email" type="email" required>
    <div class="invalid-feedback">Enter a valid email.</div>
  </div>

  <div class="mb-3">
    <label class="form-label" for="phone">Phone (optional)</label>
    <input class="form-control" id="phone" name="phone">
  </div>

  <div class="row g-2">
    <div class="col-md-6 mb-3">
      <label class="form-label" for="password">Password</label>
      <input class="form-control" id="password" name="password" type="password" minlength="8" required>
      <div class="form-text">At least 8 characters.</div>
      <div class="invalid-feedback">Minimum 8 characters.</div>
    </div>
    <div class="col-md-6 mb-3">
      <label class="form-label" for="password_confirm">Confirm password</label>
      <input class="form-control" id="password_confirm" name="password_confirm" type="password" minlength="8" required>
      <div class="invalid-feedback">Passwords must match.</div>
    </div>
  </div>

  <button class="btn btn-primary">Create account</button>
  <a class="btn btn-link" href="<?= e(url('/auth/login')) ?>">Back to sign in</a>
</form>

<script>
(function () {
  'use strict';
  const forms = document.querySelectorAll('.needs-validation');
  Array.prototype.slice.call(forms).forEach(function (form) {
    form.addEventListener('submit', function (event) {
      const pw  = form.querySelector('#password');
      const pc  = form.querySelector('#password_confirm');
      const ok  = form.checkValidity() && pw && pc && pw.value === pc.value;
      if (!ok) { event.preventDefault(); event.stopPropagation(); }
      form.classList.add('was-validated');
    }, false);
  });
})();
</script>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
