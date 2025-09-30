<?php
declare(strict_types=1);

use App\Database;

$pageTitle = 'About • Origin Driving School';

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/functions.php';

$stats = ['years'=>5,'passes'=>null,'instructors'=>null,'vehicles'=>null];
try {
    $pdo = Database::pdo();
    $stats['instructors'] = (int)$pdo->query('SELECT COUNT(*) FROM instructors')->fetchColumn();
    $stats['vehicles']    = (int)$pdo->query('SELECT COUNT(*) FROM vehicles')->fetchColumn();
    // “Passes” proxy: completed lessons
    $stats['passes']      = (int)$pdo->query("SELECT COUNT(*) FROM lessons WHERE status='completed'")->fetchColumn();
} catch (Throwable $e) {
    if (function_exists('log_exception')) { log_exception($e, 'public/about'); }
}
if (!function_exists('e')) { function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); } }
?>
<h1 class="mb-3">About Origin Driving School</h1>

<p class="lead">We help learners become confident, safe drivers. Our accredited instructors tailor each lesson to your experience and goals, using modern, dual-control vehicles.</p>

<div class="row g-3 my-4">
  <div class="col-6 col-md-3">
    <div class="card h-100 text-center">
      <div class="card-body">
        <div class="h2 mb-0"><?= e((string)$stats['years']) ?>+</div>
        <div class="text-muted">Years Serving</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="card h-100 text-center">
      <div class="card-body">
        <div class="h2 mb-0"><?= (int)($stats['instructors'] ?? 0) ?></div>
        <div class="text-muted">Instructors</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="card h-100 text-center">
      <div class="card-body">
        <div class="h2 mb-0"><?= (int)($stats['vehicles'] ?? 0) ?></div>
        <div class="text-muted">Vehicles</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="card h-100 text-center">
      <div class="card-body">
        <div class="h2 mb-0"><?= (int)($stats['passes'] ?? 0) ?></div>
        <div class="text-muted">Completed Lessons</div>
      </div>
    </div>
  </div>
</div>

<h4>Why choose us?</h4>
<ul>
  <li>Flexible scheduling across multiple branches</li>
  <li>Friendly, accredited instructors</li>
  <li>Modern dual-control vehicles</li>
  <li>Clear progress tracking towards your test goals</li>
</ul>

<div class="my-4 p-4 border rounded-3 bg-light">
  <h5 class="mb-2">Our Mission</h5>
  <p class="mb-0">To build safe, confident drivers through supportive coaching and quality instruction.</p>
</div>

<p class="text-muted">Questions? <a href="<?= e(url('/public/contact')) ?>">Contact us</a> any time—we’ll be happy to help.</p>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
