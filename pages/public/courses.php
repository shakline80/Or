<?php
declare(strict_types=1);

use App\Auth;
use App\Database;

$pageTitle = 'Courses • Origin Driving School';

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/functions.php';

$courses = [];
$error   = null;

try {
    $pdo = Database::pdo();

    // Support optional search/filter via query string (name contains)
    $q = trim((string)($_GET['q'] ?? ''));
    if ($q !== '') {
        $st = $pdo->prepare('SELECT course_id, name, price, description FROM courses WHERE name LIKE :q ORDER BY name');
        $st->execute([':q' => "%{$q}%"]);
        $courses = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } else {
        $st = $pdo->query('SELECT course_id, name, price, description FROM courses ORDER BY name');
        $courses = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
} catch (Throwable $e) {
    $error = 'Could not load courses at this time.';
    if (function_exists('log_exception')) { log_exception($e, 'public/courses'); }
}
if (!function_exists('e')) { function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); } }

// Determine the booking destination based on login/role
$toBooking = function (): string {
    if (class_exists('\\App\\Auth') && Auth::check()) {
        $role = Auth::user()['role'] ?? (Auth::user()['user_type'] ?? 'student');
        return match ($role) {
            'student'    => url('/student/book-lesson'),
            'instructor' => url('/instructor/dashboard'),
            'staff'      => url('/staff/scheduling'),
            'admin'      => url('/admin/manage-courses'),
            default      => url('/auth/login'),
        };
    }
    return url('/auth/login');
};
?>
<h1 class="mb-3">Courses</h1>

<form method="get" class="row g-2 mb-3">
  <div class="col-sm-8 col-md-6 col-lg-4">
    <input type="text" name="q" value="<?= e((string)($_GET['q'] ?? '')) ?>" class="form-control" placeholder="Search courses (e.g., Beginner)">
  </div>
  <div class="col-auto">
    <button class="btn btn-outline-secondary">Search</button>
  </div>
  <?php if (!empty($_GET['q'])): ?>
    <div class="col-auto">
      <a class="btn btn-outline-dark" href="<?= e(url('/public/courses')) ?>">Clear</a>
    </div>
  <?php endif; ?>
</form>

<?php if ($error): ?>
  <div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>

<div class="row g-3">
  <?php if ($courses): foreach ($courses as $c): ?>
    <div class="col-md-6 col-lg-4">
      <div class="card h-100 shadow-sm">
        <div class="card-body d-flex flex-column">
          <h5 class="card-title mb-1"><?= e((string)$c['name']) ?></h5>
          <div class="text-muted mb-2">$<?= e(number_format((float)($c['price'] ?? 0), 2)) ?></div>
          <p class="card-text flex-grow-1"><?= e((string)($c['description'] ?? 'Professional, tailored instruction to reach your goals.')) ?></p>
          <div class="d-flex gap-2 mt-auto">
            <a class="btn btn-primary" href="<?= e($toBooking()) ?>">Book now</a>
            <a class="btn btn-outline-secondary" href="<?= e(url('/public/contact')) ?>">Ask a question</a>
          </div>
        </div>
      </div>
    </div>
  <?php endforeach; else: ?>
    <div class="col-12">
      <div class="alert alert-info">No courses found. Please check back soon.</div>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
