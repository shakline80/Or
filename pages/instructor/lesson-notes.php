<?php
declare(strict_types=1);

use App\Auth;
use App\Database;

$pageTitle = 'Lesson Notes • Origin Driving School';

/* --------------- POST: update a lesson note / status --------------- */
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_once __DIR__ . '/../../includes/session.php';
    require_once __DIR__ . '/../../includes/functions.php';

    if (!Auth::check() || (Auth::user()['role'] ?? (Auth::user()['user_type'] ?? '')) !== 'instructor') {
        flash_set('error', 'Instructors only.');
        redirect('/auth/login');
    }
    if (function_exists('csrf_check') && !csrf_check($_POST['_token'] ?? '')) {
        flash_set('error', 'Security check failed. Please try again.');
        redirect('/instructor/lesson-notes');
    }

    $lessonId = (int)($_POST['lesson_id'] ?? 0);
    $status   = trim((string)($_POST['status'] ?? ''));
    $notes    = trim((string)($_POST['notes'] ?? ''));

    if ($lessonId <= 0) {
        flash_set('error', 'Invalid lesson.');
        redirect('/instructor/lesson-notes');
    }

    try {
        $pdo = Database::pdo();

        // Ensure the lesson belongs to this instructor
        $u = Auth::user();
        $st = $pdo->prepare('SELECT i.instructor_id
                             FROM instructors i WHERE i.user_id=:uid LIMIT 1');
        $st->execute([':uid' => (int)($u['id'] ?? $u['user_id'] ?? 0)]);
        $iid = (int)($st->fetchColumn() ?: 0);

        $st = $pdo->prepare('SELECT COUNT(*) FROM lessons WHERE lesson_id=:lid AND instructor_id=:iid');
        $st->execute([':lid' => $lessonId, ':iid' => $iid]);
        if ((int)$st->fetchColumn() === 0) {
            throw new RuntimeException('You do not own this lesson.');
        }

        // Update
        $status = in_array($status, ['scheduled','confirmed','completed','cancelled'], true) ? $status : 'scheduled';
        $stmt = $pdo->prepare('UPDATE lessons SET status=:st, notes=:nt, updated_at=NOW() WHERE lesson_id=:lid');
        $stmt->execute([':st'=>$status, ':nt'=>$notes, ':lid'=>$lessonId]);

        flash_set('success', 'Lesson updated.');
    } catch (Throwable $e) {
        if (function_exists('log_exception')) { log_exception($e, 'instructor/lesson-notes POST'); }
        flash_set('error', 'Could not update lesson.');
    }
    redirect('/instructor/lesson-notes');
    exit;
}

/* --------------- GET: list recent lessons --------------- */
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/functions.php';

if (!Auth::check() || (Auth::user()['role'] ?? (Auth::user()['user_type'] ?? '')) !== 'instructor') {
    flash_set('error', 'Instructors only.');
    redirect('/auth/login');
}

$u = Auth::user();
$iid = 0;
$lessons = [];

try {
    $pdo = Database::pdo();
    $st = $pdo->prepare('SELECT instructor_id FROM instructors WHERE user_id = :uid LIMIT 1');
    $st->execute([':uid' => (int)($u['id'] ?? $u['user_id'] ?? 0)]);
    $iid = (int)($st->fetchColumn() ?: 0);

    if ($iid > 0) {
        $sql = 'SELECT l.lesson_id, l.start_time, l.end_time, l.status, l.notes,
                       s.student_id, u2.first_name, u2.last_name
                FROM lessons l
                JOIN students s ON s.student_id = l.student_id
                JOIN users u2   ON u2.user_id = s.user_id
                WHERE l.instructor_id = :iid
                ORDER BY l.start_time DESC
                LIMIT 50';
        $st = $pdo->prepare($sql);
        $st->execute([':iid' => $iid]);
        $lessons = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
} catch (Throwable $e) {
    if (function_exists('log_exception')) { log_exception($e, 'instructor/lesson-notes'); }
}
?>
<h1 class="mb-3">Lesson Notes</h1>
<?php require_once __DIR__ . '/../../includes/instructor-nav.php'; instructor_nav('lesson-notes'); ?>

<?php if (!$lessons): ?>
  <div class="alert alert-info">No lessons yet.</div>
<?php else: ?>
  <div class="table-responsive">
    <table class="table table-sm align-middle">
      <thead>
        <tr>
          <th>#</th><th>Date</th><th>Time</th><th>Student</th><th>Status</th><th>Notes</th><th>Update</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($lessons as $l): ?>
          <tr>
            <td><?= e((string)$l['lesson_id']) ?></td>
            <td><?= e(substr((string)$l['start_time'], 0, 10)) ?></td>
            <td><?= e(substr((string)$l['start_time'], 11, 5)) ?>–<?= e(substr((string)$l['end_time'], 11, 5)) ?></td>
            <td><?= e(($l['first_name'] ?? '').' '.($l['last_name'] ?? '')) ?> (#<?= e((string)$l['student_id']) ?>)</td>
            <td>
              <form method="post" class="d-flex gap-2">
                <?= function_exists('csrf_field') ? csrf_field() : '' ?>
                <input type="hidden" name="lesson_id" value="<?= e((string)$l['lesson_id']) ?>">
                <select name="status" class="form-select form-select-sm" style="max-width:140px">
                  <?php
                    $opts = ['scheduled','confirmed','completed','cancelled'];
                    $curr = (string)($l['status'] ?? 'scheduled');
                    foreach ($opts as $o) {
                        $sel = $o===$curr ? 'selected' : '';
                        echo '<option value="'.e($o).'" '.$sel.'>'.e(ucfirst($o)).'</option>';
                    }
                  ?>
                </select>
            </td>
            <td style="min-width:280px">
                <input type="text" name="notes" class="form-control form-control-sm" value="<?= e((string)($l['notes'] ?? '')) ?>" placeholder="Add lesson notes">
            </td>
            <td>
                <button class="btn btn-sm btn-primary">Save</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
