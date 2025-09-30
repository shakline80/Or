<?php
declare(strict_types=1);

use App\Database;

$pageTitle = 'Welcome • Origin Driving School';

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/functions.php';

// URL for hero image
$heroUrl = asset('/images/hero.jpg'); // Put your banner image at public/images/hero.jpg

// Pull a few featured courses if available
$courses = [];
try {
    $pdo = Database::pdo();
    $st  = $pdo->query('SELECT course_id, name, price, description FROM courses ORDER BY course_id ASC LIMIT 6');
    $courses = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $e) {
    if (function_exists('log_exception')) { log_exception($e, 'public/home courses'); }
}

// Simple stats (best-effort)
$stats = ['students'=>null,'instructors'=>null,'branches'=>null];
try {
    $pdo ??= Database::pdo();
    $stats['students']    = (int)$pdo->query('SELECT COUNT(*) FROM students')->fetchColumn();
    $stats['instructors'] = (int)$pdo->query('SELECT COUNT(*) FROM instructors')->fetchColumn();
    $stats['branches']    = (int)$pdo->query('SELECT COUNT(*) FROM branches')->fetchColumn();
} catch (Throwable $e) { /* optional */ }

if (!function_exists('e')) { function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); } }
?>

<!-- Hero banner with background image + overlay -->
<section class="hero-banner mb-4" style="--hero-url: url('<?= e($heroUrl) ?>')">
  <div class="container hero-inner">
    <div class="row align-items-center">
      <div class="col-lg-7 text-white">
        <h1 class="display-5 fw-bold mb-2">Learn to Drive with Confidence</h1>
        <p class="lead mb-3">Friendly, accredited instructors. Flexible scheduling. Modern vehicles. Get test-ready faster with Origin Driving School.</p>
        <div class="d-flex gap-2">
          <a class="btn btn-primary btn-lg" href="<?= e(url('/public/courses')) ?>">Browse Courses</a>
          <a class="btn btn-outline-light btn-lg" href="<?= e(url('/auth/register')) ?>">Create Account</a>
        </div>
      </div>
      <div class="col-lg-5 text-center mt-4 mt-lg-0">
        <img src="<?= e(asset('/images/logo.png')) ?>" alt="Origin Driving School" class="img-fluid hero-logo">
      </div>
    </div>
  </div>
</section>

<?php if ($stats['students'] !== null): ?>
<div class="row text-center g-3 mb-4">
  <div class="col-6 col-md-4">
    <div class="card h-100"><div class="card-body">
      <div class="display-6"><?= (int)$stats['students'] ?></div>
      <div class="text-muted">Students</div>
    </div></div>
  </div>
  <div class="col-6 col-md-4">
    <div class="card h-100"><div class="card-body">
      <div class="display-6"><?= (int)$stats['instructors'] ?></div>
      <div class="text-muted">Instructors</div>
    </div></div>
  </div>
  <div class="col-12 col-md-4">
    <div class="card h-100"><div class="card-body">
      <div class="display-6"><?= (int)$stats['branches'] ?></div>
      <div class="text-muted">Branches</div>
    </div></div>
  </div>
</div>
<?php endif; ?>

<h2 class="mb-3">Popular Courses</h2>
<div class="row g-3">
  <?php if ($courses): foreach ($courses as $c): ?>
    <div class="col-md-6 col-lg-4">
      <div class="card h-100 shadow-sm">
        <div class="card-body d-flex flex-column">
          <h5 class="card-title mb-1"><?= e((string)$c['name']) ?></h5>
          <div class="text-muted mb-2">$<?= e(number_format((float)($c['price'] ?? 0), 2)) ?></div>
          <p class="card-text flex-grow-1"><?= e((string)($c['description'] ?? 'Learn with professional guidance and tailored lessons.')) ?></p>
          <a class="btn btn-outline-primary mt-auto" href="<?= e(url('/public/courses')) ?>">View details</a>
        </div>
      </div>
    </div>
  <?php endforeach; else: ?>
    <div class="col-12"><div class="alert alert-info">Courses will appear here when added.</div></div>
  <?php endif; ?>
</div>

<div class="my-5 p-4 border rounded-3 bg-light">
  <div class="row align-items-center">
    <div class="col-md-8">
      <h4 class="mb-1">Ready to start?</h4>
      <p class="mb-0 text-muted">Create your account and book your first lesson in minutes.</p>
    </div>
    <div class="col-md-4 text-md-end mt-3 mt-md-0">
      <a class="btn btn-primary" href="<?= e(url('/auth/register')) ?>">Get Started</a>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
