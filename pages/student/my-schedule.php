<?php
declare(strict_types=1);

use App\Auth;
use App\Lesson;
use App\Database;

$pageTitle = 'My Schedule • Origin Driving School';

// Guard
if (!Auth::check() || (Auth::user()['role'] ?? '') !== 'student') {
    flash_set('error', 'Please sign in as a student.');
    redirect('/auth/login');
}

$user = Auth::user();
$lessons = [];
try {
    // Example: fetch next 20 lessons for this student
    $pdo = Database::pdo();
    $stmt = $pdo->prepare('SELECT l.*, i.instructor_id
                           FROM lessons l
                           LEFT JOIN instructors i ON i.instructor_id = l.instructor_id
                           WHERE l.student_id = :sid
                           ORDER BY l.start_time DESC
                           LIMIT 20');
    $stmt->execute(['sid' => (int)$user['id']]);
    $lessons = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (\Throwable $e) {}
?>
<h1 class="mb-3">My Schedule</h1>
<?php if (empty($lessons)): ?>
  <div class="alert alert-info">No lessons found yet.</div>
<?php else: ?>
  <div class="table-responsive">
    <table class="table align-middle">
      <thead>
        <tr>
          <th>Date</th>
          <th>Start</th>
          <th>End</th>
          <th>Status</th>
          <th>Notes</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($lessons as $l): ?>
        <tr>
          <td><?= e(date('Y-m-d', strtotime($l['start_time']))) ?></td>
          <td><?= e(date('H:i', strtotime($l['start_time']))) ?></td>
          <td><?= e(date('H:i', strtotime($l['end_time']))) ?></td>
          <td><span class="badge bg-<?= e(($l['status'] ?? 'scheduled') === 'completed' ? 'success' : (($l['status'] ?? '') === 'cancelled' ? 'danger' : 'secondary')) ?>">
            <?= e(ucfirst($l['status'] ?? 'scheduled')) ?>
          </span></td>
          <td><?= e($l['notes'] ?? '') ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
