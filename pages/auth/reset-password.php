<?php
declare(strict_types=1);

use App\Database;

$pageTitle = 'Reset Password • Origin Driving School';

// Handle POST: apply new password
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_once __DIR__ . '/../../includes/session.php';
    require_once __DIR__ . '/../../includes/functions.php';

    if (function_exists('csrf_check') && !csrf_check($_POST['_token'] ?? '')) {
        flash_set('error', 'Security check failed. Please try again.');
        redirect('/auth/reset-password?token=' . urlencode((string)($_POST['token'] ?? '')));
    }

    $token = trim((string)($_POST['token'] ?? ''));
    $pw1   = (string)($_POST['password'] ?? '');
    $pw2   = (string)($_POST['password_confirm'] ?? '');

    if ($token === '') {
        flash_set('error', 'Invalid reset link.');
        redirect('/auth/forgot-password');
    }
    if ($pw1 === '' || $pw1 !== $pw2) {
        flash_set('error', 'Passwords do not match.');
        redirect('/auth/reset-password?token=' . urlencode($token));
    }
    if (strlen($pw1) < 8) {
        flash_set('error', 'Password must be at least 8 characters.');
        redirect('/auth/reset-password?token=' . urlencode($token));
    }

    // Validate and consume token
    if (!password_reset_validate($token)) {
        flash_set('error', 'This reset link is invalid or has expired.');
        redirect('/auth/forgot-password');
    }
    $ok = password_reset_consume($token, $pw1);
    if (!$ok) {
        flash_set('error', 'Could not reset password. Please request a new link.');
        redirect('/auth/forgot-password');
    }

    flash_set('success', 'Your password has been reset. You can now sign in.');
    redirect('/auth/login');
    exit;
}

// GET: render form, verify token for nicer UX (but don’t consume yet)
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/functions.php';
if (!function_exists('e')) { function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); } }

$token = trim((string)($_GET['token'] ?? ''));
$valid = $token !== '' ? password_reset_validate($token) : null;
?>
<h1 class="mb-3">Reset Password</h1>

<?php if (!$token): ?>
  <div class="alert alert-warning">Missing reset token. Please use the link sent to your email or <a href="<?= e(url('/auth/forgot-password')) ?>">request a new one</a>.</div>
<?php elseif (!$valid): ?>
  <div class="alert alert-danger">This reset link is invalid or has expired. <a href="<?= e(url('/auth/forgot-password')) ?>">Request a new link</a>.</div>
<?php endif; ?>

<form method="post" action="<?= e(url('/auth/reset-password')) ?>" class="needs-validation" novalidate>
  <?= function_exists('csrf_field') ? csrf_field() : '' ?>
  <input type="hidden" name="token" value="<?= e($token) ?>">

  <div class="mb-3">
    <label class="form-label" for="password">New password</label>
    <input id="password" name="password" type="password" class="form-control" minlength="8" required>
    <div class="form-text">At least 8 characters.</div>
    <div class="invalid-feedback">Please enter a valid password (min 8 characters).</div>
  </div>
  <div class="mb-3">
    <label class="form-label" for="password_confirm">Confirm password</label>
    <input id="password_confirm" name="password_confirm" type="password" class="form-control" minlength="8" required>
    <div class="invalid-feedback">Passwords must match.</div>
  </div>

  <button class="btn btn-primary" <?= !$valid ? 'disabled' : '' ?>>Reset password</button>
  <a class="btn btn-link" href="<?= e(url('/auth/login')) ?>">Back to login</a>
</form>

<script>
(function () {
  'use strict';
  const forms = document.querySelectorAll('.needs-validation');
  Array.prototype.slice.call(forms).forEach(function (form) {
    form.addEventListener('submit', function (event) {
      if (!form.checkValidity()) { event.preventDefault(); event.stopPropagation(); }
      const pw = form.querySelector('#password');
      const pc = form.querySelector('#password_confirm');
      if (pw && pc && pw.value !== pc.value) { event.preventDefault(); event.stopPropagation(); alert('Passwords do not match.'); }
      form.classList.add('was-validated');
    }, false);
  });
})();
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
