<?php
declare(strict_types=1);

use App\Auth;
use App\Database;

$pageTitle = 'Manage Instructors • Origin Driving School';

/* ---------- Access guard ---------- */
if (!Auth::check() || (Auth::user()['role'] ?? (Auth::user()['user_type'] ?? '')) !== 'admin') {
    function_exists('flash_set') && flash_set('error', 'Admins only.');
    function_exists('redirect') ? redirect('/auth/login') : http_response_code(403);
    exit;
}

/* ---------- Helpers ---------- */
if (!function_exists('e')) {
    function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
}

$ok = null;
$err = null;
$pdo = null;

try {
    $pdo = Database::pdo();
} catch (Throwable $e) {
    $err = 'Database connection error.';
}

/* ---------- Handle POST actions ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$err) {
    if (function_exists('csrf_check') && !csrf_check($_POST['_token'] ?? '')) {
        $err = 'Invalid CSRF token.';
    } else {
        $action = $_POST['action'] ?? '';
        try {
            if ($action === 'create') {
                $uid    = (int)($_POST['user_id'] ?? 0);
                $status = trim((string)($_POST['status'] ?? 'active'));
                if ($uid <= 0 || !in_array($status, ['active','inactive','suspended'], true)) {
                    throw new RuntimeException('Invalid input.');
                }
                // Ensure user exists and is instructor type and not already linked
                $st = $pdo->prepare("SELECT user_id FROM users WHERE user_id=:uid AND user_type='instructor' LIMIT 1");
                $st->execute([':uid' => $uid]);
                if (!$st->fetch()) {
                    throw new RuntimeException('Selected user is not an instructor user.');
                }
                $st = $pdo->prepare('SELECT instructor_id FROM instructors WHERE user_id=:uid LIMIT 1');
                $st->execute([':uid' => $uid]);
                if ($st->fetch()) {
                    throw new RuntimeException('This user is already an instructor.');
                }
                $st = $pdo->prepare('INSERT INTO instructors (user_id,status,created_at) VALUES (:uid,:st,NOW())');
                $st->execute([':uid' => $uid, ':st' => $status]);
                $ok = 'Instructor added.';
            } elseif ($action === 'update') {
                $iid    = (int)($_POST['instructor_id'] ?? 0);
                $status = trim((string)($_POST['status'] ?? 'active'));
                if ($iid <= 0 || !in_array($status, ['active','inactive','suspended'], true)) {
                    throw new RuntimeException('Invalid input.');
                }
                $st = $pdo->prepare('UPDATE instructors SET status=:st, updated_at=NOW() WHERE instructor_id=:id');
                $st->execute([':st' => $status, ':id' => $iid]);
                $ok = 'Instructor updated.';
            } elseif ($action === 'delete') {
                $iid = (int)($_POST['instructor_id'] ?? 0);
                if ($iid <= 0) {
                    throw new RuntimeException('Invalid instructor id.');
                }
                $pdo->prepare('DELETE FROM instructors WHERE instructor_id=:id')->execute([':id' => $iid]);
                $ok = 'Instructor removed.';
            }
        } catch (Throwable $e) {
            $err = $e->getMessage() ?: 'Operation failed.';
        }
    }
}

/* ---------- Fetch data ---------- */
$instructors = [];
$availableUsers = []; // users with user_type='instructor' not in instructors

if (!$err) {
    try {
        // Existing instructors with their names and counts
        $sql = "SELECT i.instructor_id, i.status, i.created_at, i.updated_at,
                       u.user_id, u.first_name, u.last_name, u.email, u.phone,
                       (SELECT COUNT(*) FROM lessons l WHERE l.instructor_id=i.instructor_id) AS lesson_count
                FROM instructors i
                JOIN users u ON u.user_id=i.user_id
                ORDER BY i.status DESC, u.first_name, u.last_name";
        $instructors = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];

        // Users of type instructor not yet linked
        $sql2 = "SELECT u.user_id, u.first_name, u.last_name, u.email
                 FROM users u
                 WHERE u.user_type='instructor'
                   AND NOT EXISTS (SELECT 1 FROM instructors i WHERE i.user_id=u.user_id)
                 ORDER BY u.first_name, u.last_name";
        $availableUsers = $pdo->query($sql2)->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $e) {
        $err = 'Failed to load data.';
    }
}

?>
<h1 class="mb-3">Manage Instructors</h1>

<?php if ($ok): ?><div class="alert alert-success"><?= e($ok) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>

<div class="card mb-4">
  <div class="card-header">Add Instructor</div>
  <div class="card-body">
    <form method="post" class="row g-2">
      <?= function_exists('csrf_field') ? csrf_field() : '' ?>
      <input type="hidden" name="action" value="create">
      <div class="col-md-6">
        <label class="form-label">User</label>
        <select class="form-select" name="user_id" required>
          <option value="">Select a user…</option>
          <?php foreach ($availableUsers as $u): ?>
            <option value="<?= e((string)$u['user_id']) ?>">
              <?= e(($u['first_name'] ?? '').' '.($u['last_name'] ?? '')) ?> — <?= e($u['email'] ?? '') ?>
            </option>
          <?php endforeach; ?>
        </select>
        <div class="form-text">Only users with role “instructor” not already linked appear here.</div>
      </div>
      <div class="col-md-3">
        <label class="form-label">Status</label>
        <select class="form-select" name="status">
          <?php foreach (['active','inactive','suspended'] as $st): ?>
            <option value="<?= e($st) ?>"><?= e(ucfirst($st)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3 d-flex align-items-end">
        <button class="btn btn-primary w-100">Add Instructor</button>
      </div>
    </form>
  </div>
</div>

<div class="table-responsive">
  <table class="table table-sm align-middle">
    <thead>
      <tr>
        <th>#</th>
        <th>Instructor</th>
        <th>Email</th>
        <th>Phone</th>
        <th>Status</th>
        <th>Lessons</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($instructors as $i): ?>
        <tr>
          <td><?= e((string)$i['instructor_id']) ?></td>
          <td><?= e(($i['first_name'] ?? '').' '.($i['last_name'] ?? '')) ?></td>
          <td><?= e($i['email'] ?? '') ?></td>
          <td><?= e($i['phone'] ?? '') ?></td>
          <td>
            <?php $st = (string)($i['status'] ?? 'active'); ?>
            <span class="badge text-bg-<?= $st==='active'?'success':($st==='suspended'?'warning':'secondary') ?>"><?= e(ucfirst($st)) ?></span>
          </td>
          <td><?= e((string)($i['lesson_count'] ?? 0)) ?></td>
          <td>
            <details>
              <summary class="btn btn-sm btn-outline-secondary">Edit</summary>
              <form method="post" class="row g-2 mt-2">
                <?= function_exists('csrf_field') ? csrf_field() : '' ?>
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="instructor_id" value="<?= e((string)$i['instructor_id']) ?>">
                <div class="col-md-5">
                  <input class="form-control" value="<?= e(($i['first_name'] ?? '').' '.($i['last_name'] ?? '')) ?>" disabled>
                </div>
                <div class="col-md-4">
                  <select class="form-select" name="status">
                    <?php foreach (['active','inactive','suspended'] as $stOpt): ?>
                      <option value="<?= e($stOpt) ?>" <?= $stOpt===$st?'selected':'' ?>><?= e(ucfirst($stOpt)) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-md-3">
                  <button class="btn btn-sm btn-primary w-100">Save</button>
                </div>
              </form>
              <form method="post" class="mt-2" onsubmit="return confirm('Remove this instructor record?');">
                <?= function_exists('csrf_field') ? csrf_field() : '' ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="instructor_id" value="<?= e((string)$i['instructor_id']) ?>">
                <button class="btn btn-sm btn-outline-danger">Delete</button>
              </form>
            </details>
          </td>
        </tr>
      <?php endforeach; if (!$instructors): ?>
        <tr><td colspan="7" class="text-muted">No instructors found.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>
