<?php
declare(strict_types=1);

use App\Auth;
use App\Database;

$pageTitle = 'Manage Courses • Origin Driving School';

if (!Auth::check() || (Auth::user()['role'] ?? (Auth::user()['user_type'] ?? '')) !== 'admin') {
    function_exists('flash_set') && flash_set('error', 'Admins only.');
    function_exists('redirect') ? redirect('/auth/login') : http_response_code(403);
    exit;
}
if (!function_exists('e')) { function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); } }

$ok=null; $err=null;
try { $pdo = Database::pdo(); } catch (Throwable $e) { $err='DB error.'; }

if ($_SERVER['REQUEST_METHOD']==='POST' && $err===null) {
    if (function_exists('csrf_check') && !csrf_check($_POST['_token'] ?? '')) {
        $err='Invalid CSRF token.';
    } else {
        $action = $_POST['action'] ?? '';
        try {
            if ($action==='create') {
                $st=$pdo->prepare('INSERT INTO courses (name,description,duration_minutes,price,is_active,created_at)
                                   VALUES (:n,:d,:dur,:p,:ia,NOW())');
                $st->execute([
                    ':n'=>trim((string)($_POST['name'] ?? '')),
                    ':d'=>trim((string)($_POST['description'] ?? '')),
                    ':dur'=>(int)($_POST['duration_minutes'] ?? 60),
                    ':p'=>(float)($_POST['price'] ?? 0),
                    ':ia'=>isset($_POST['is_active'])?1:0,
                ]);
                $ok='Course created.';
            } elseif ($action==='update') {
                $id=(int)($_POST['course_id'] ?? 0);
                $st=$pdo->prepare('UPDATE courses SET name=:n,description=:d,duration_minutes=:dur,price=:p,is_active=:ia,updated_at=NOW() WHERE course_id=:id');
                $st->execute([
                    ':n'=>trim((string)($_POST['name'] ?? '')),
                    ':d'=>trim((string)($_POST['description'] ?? '')),
                    ':dur'=>(int)($_POST['duration_minutes'] ?? 60),
                    ':p'=>(float)($_POST['price'] ?? 0),
                    ':ia'=>isset($_POST['is_active'])?1:0,
                    ':id'=>$id,
                ]);
                $ok='Course updated.';
            } elseif ($action==='delete') {
                $id=(int)($_POST['course_id'] ?? 0);
                $pdo->prepare('DELETE FROM courses WHERE course_id=:id')->execute([':id'=>$id]);
                $ok='Course deleted.';
            }
        } catch (Throwable $e) { $err='Operation failed.'; }
    }
}

$courses=[];
try { $courses=$pdo->query('SELECT * FROM courses ORDER BY is_active DESC, name')->fetchAll(PDO::FETCH_ASSOC) ?: []; } catch (Throwable $e) {}
?>
<h1 class="mb-3">Manage Courses</h1>
<?php if ($ok): ?><div class="alert alert-success"><?= e($ok) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>

<div class="card mb-4">
  <div class="card-header">Create Course</div>
  <div class="card-body">
    <form method="post" class="row g-2">
      <?= function_exists('csrf_field') ? csrf_field() : '' ?>
      <input type="hidden" name="action" value="create">
      <div class="col-md-4"><input required class="form-control" name="name" placeholder="Course name"></div>
      <div class="col-md-3"><input class="form-control" type="number" min="15" step="15" name="duration_minutes" placeholder="Duration (mins)" value="60"></div>
      <div class="col-md-3"><input class="form-control" type="number" min="0" step="0.01" name="price" placeholder="Price"></div>
      <div class="col-md-2 form-check mt-2">
        <input class="form-check-input" type="checkbox" name="is_active" id="cactive" checked>
        <label class="form-check-label" for="cactive">Active</label>
      </div>
      <div class="col-12"><textarea class="form-control" name="description" placeholder="Description"></textarea></div>
      <div class="col-12"><button class="btn btn-primary">Create</button></div>
    </form>
  </div>
</div>

<div class="table-responsive">
  <table class="table table-sm align-middle">
    <thead><tr><th>#</th><th>Name</th><th>Duration</th><th>Price</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach ($courses as $c): ?>
        <tr>
          <td><?= e((string)$c['course_id']) ?></td>
          <td><?= e($c['name'] ?? '') ?></td>
          <td><?= e((string)($c['duration_minutes'] ?? 0)) ?> mins</td>
          <td>$<?= e(number_format((float)($c['price'] ?? 0),2)) ?></td>
          <td><?= (int)($c['is_active'] ?? 0)===1 ? '<span class="badge text-bg-success">Active</span>' : '<span class="badge text-bg-secondary">Inactive</span>' ?></td>
          <td>
            <details>
              <summary class="btn btn-sm btn-outline-secondary">Edit</summary>
              <form method="post" class="row g-2 mt-2">
                <?= function_exists('csrf_field') ? csrf_field() : '' ?>
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="course_id" value="<?= e((string)$c['course_id']) ?>">
                <div class="col-md-4"><input class="form-control" name="name" value="<?= e($c['name'] ?? '') ?>"></div>
                <div class="col-md-3"><input class="form-control" type="number" min="15" step="15" name="duration_minutes" value="<?= e((string)($c['duration_minutes'] ?? 60)) ?>"></div>
                <div class="col-md-3"><input class="form-control" type="number" min="0" step="0.01" name="price" value="<?= e((string)($c['price'] ?? 0)) ?>"></div>
                <div class="col-md-2 form-check mt-2">
                  <input class="form-check-input" type="checkbox" name="is_active" id="ca<?= e((string)$c['course_id']) ?>" <?= (int)($c['is_active'] ?? 0)===1?'checked':'' ?>>
                  <label class="form-check-label" for="ca<?= e((string)$c['course_id']) ?>">Active</label>
                </div>
                <div class="col-12"><textarea class="form-control" name="description" placeholder="Description"><?= e($c['description'] ?? '') ?></textarea></div>
                <div class="col-12"><button class="btn btn-sm btn-primary">Save</button></div>
              </form>
              <form method="post" onsubmit="return confirm('Delete this course?');" class="mt-2">
                <?= function_exists('csrf_field') ? csrf_field() : '' ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="course_id" value="<?= e((string)$c['course_id']) ?>">
                <button class="btn btn-sm btn-outline-danger">Delete</button>
              </form>
            </details>
          </td>
        </tr>
      <?php endforeach; if (!$courses): ?>
        <tr><td colspan="6" class="text-muted">No courses.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>
