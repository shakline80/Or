<?php
declare(strict_types=1);

use App\Auth;
use App\Database;

$pageTitle = 'Manage Users • Origin Driving School';

if (!Auth::check() || (Auth::user()['role'] ?? (Auth::user()['user_type'] ?? '')) !== 'admin') {
    function_exists('flash_set') && flash_set('error', 'Admins only.');
    function_exists('redirect') ? redirect('/auth/login') : http_response_code(403);
    exit;
}

if (!function_exists('e')) {
    function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
}

$ok = null; $err = null;

try { $pdo = Database::pdo(); } catch (Throwable $e) { $err='DB error.'; }

$action = $_POST['action'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $err === null) {
    // Optionally validate CSRF:
    if (function_exists('csrf_check') && !csrf_check($_POST['_token'] ?? '')) {
        $err = 'Invalid CSRF token.';
    } else {
        try {
            if ($action === 'create') {
                $st = $pdo->prepare('INSERT INTO users (first_name,last_name,email,phone,password_hash,user_type,is_active,created_at)
                                     VALUES (:fn,:ln,:em,:ph,:pw,:ut,:ia,NOW())');
                $pwHash = password_hash($_POST['password'] ?: 'Password123!', PASSWORD_DEFAULT);
                $st->execute([
                    ':fn'=>trim((string)($_POST['first_name'] ?? '')),
                    ':ln'=>trim((string)($_POST['last_name'] ?? '')),
                    ':em'=>trim((string)($_POST['email'] ?? '')),
                    ':ph'=>trim((string)($_POST['phone'] ?? '')),
                    ':pw'=>$pwHash,
                    ':ut'=>trim((string)($_POST['user_type'] ?? 'student')),
                    ':ia'=>isset($_POST['is_active']) ? 1 : 0,
                ]);
                $ok = 'User created.';
            } elseif ($action === 'update') {
                $uid = (int)($_POST['user_id'] ?? 0);
                if ($uid > 0) {
                    $setPw = '';
                    $params = [
                        ':fn'=>trim((string)($_POST['first_name'] ?? '')),
                        ':ln'=>trim((string)($_POST['last_name'] ?? '')),
                        ':em'=>trim((string)($_POST['email'] ?? '')),
                        ':ph'=>trim((string)($_POST['phone'] ?? '')),
                        ':ut'=>trim((string)($_POST['user_type'] ?? 'student')),
                        ':ia'=>isset($_POST['is_active']) ? 1 : 0,
                        ':id'=>$uid,
                    ];
                    if (!empty($_POST['password'])) {
                        $setPw = ', password_hash = :pw';
                        $params[':pw'] = password_hash($_POST['password'], PASSWORD_DEFAULT);
                    }
                    $sql = "UPDATE users SET first_name=:fn,last_name=:ln,email=:em,phone=:ph,user_type=:ut,is_active=:ia{$setPw},updated_at=NOW() WHERE user_id=:id";
                    $st = $pdo->prepare($sql);
                    $st->execute($params);
                    $ok = 'User updated.';
                }
            } elseif ($action === 'delete') {
                $uid = (int)($_POST['user_id'] ?? 0);
                if ($uid > 0) {
                    $st = $pdo->prepare('DELETE FROM users WHERE user_id=:id');
                    $st->execute([':id'=>$uid]);
                    $ok = 'User deleted.';
                }
            }
        } catch (Throwable $e) {
            $err = 'Operation failed.';
        }
    }
}

// Fetch users
$roleFilter = trim((string)($_GET['role'] ?? ''));
$sql = 'SELECT user_id,first_name,last_name,email,phone,user_type,is_active,created_at FROM users';
$params = [];
if ($roleFilter !== '' && in_array($roleFilter, ['admin','staff','instructor','student'], true)) {
    $sql .= ' WHERE user_type=:r';
    $params[':r'] = $roleFilter;
}
$sql .= ' ORDER BY created_at DESC LIMIT 200';
$users = [];
try {
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $users = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $e) {}
?>
<h1 class="mb-3">Manage Users</h1>

<?php if ($ok): ?><div class="alert alert-success"><?= e($ok) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>

<form class="row g-2 align-items-end mb-3" method="get">
  <div class="col-auto">
    <label class="form-label">Role</label>
    <select class="form-select" name="role">
      <option value="">All</option>
      <?php foreach (['admin','staff','instructor','student'] as $r): ?>
        <option value="<?= e($r) ?>" <?= $roleFilter===$r?'selected':'' ?>><?= e(ucfirst($r)) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-auto"><button class="btn btn-outline-primary">Filter</button></div>
</form>

<div class="card mb-4">
  <div class="card-header">Create User</div>
  <div class="card-body">
    <form method="post" class="row g-2">
      <?= function_exists('csrf_field') ? csrf_field() : '' ?>
      <input type="hidden" name="action" value="create">
      <div class="col-md-3"><input required class="form-control" name="first_name" placeholder="First name"></div>
      <div class="col-md-3"><input required class="form-control" name="last_name" placeholder="Last name"></div>
      <div class="col-md-3"><input required class="form-control" type="email" name="email" placeholder="Email"></div>
      <div class="col-md-3"><input class="form-control" name="phone" placeholder="Phone"></div>
      <div class="col-md-3"><input class="form-control" type="password" name="password" placeholder="Password (optional)"></div>
      <div class="col-md-3">
        <select class="form-select" name="user_type">
          <?php foreach (['student','instructor','staff','admin'] as $r): ?>
            <option value="<?= e($r) ?>"><?= e(ucfirst($r)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2 form-check mt-2 ms-2">
        <input class="form-check-input" type="checkbox" name="is_active" id="uactive" checked>
        <label class="form-check-label" for="uactive">Active</label>
      </div>
      <div class="col-12"><button class="btn btn-primary">Create</button></div>
    </form>
  </div>
</div>

<div class="table-responsive">
  <table class="table table-sm align-middle">
    <thead><tr><th>#</th><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach ($users as $u): ?>
        <tr>
          <td><?= e((string)$u['user_id']) ?></td>
          <td><?= e(($u['first_name'] ?? '').' '.($u['last_name'] ?? '')) ?></td>
          <td><?= e($u['email'] ?? '') ?></td>
          <td><?= e($u['phone'] ?? '') ?></td>
          <td><span class="badge text-bg-secondary"><?= e($u['user_type'] ?? '') ?></span></td>
          <td><?= (int)$u['is_active']===1 ? '<span class="badge text-bg-success">Active</span>' : '<span class="badge text-bg-danger">Inactive</span>' ?></td>
          <td>
            <details>
              <summary class="btn btn-sm btn-outline-secondary">Edit</summary>
              <form method="post" class="row g-2 mt-2">
                <?= function_exists('csrf_field') ? csrf_field() : '' ?>
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="user_id" value="<?= e((string)$u['user_id']) ?>">
                <div class="col-md-3"><input class="form-control" name="first_name" value="<?= e($u['first_name'] ?? '') ?>"></div>
                <div class="col-md-3"><input class="form-control" name="last_name" value="<?= e($u['last_name'] ?? '') ?>"></div>
                <div class="col-md-3"><input class="form-control" type="email" name="email" value="<?= e($u['email'] ?? '') ?>"></div>
                <div class="col-md-3"><input class="form-control" name="phone" value="<?= e($u['phone'] ?? '') ?>"></div>
                <div class="col-md-3"><input class="form-control" type="password" name="password" placeholder="(leave to keep)"></div>
                <div class="col-md-3">
                  <select class="form-select" name="user_type">
                    <?php foreach (['student','instructor','staff','admin'] as $r): ?>
                      <option value="<?= e($r) ?>" <?= ($u['user_type'] ?? '')===$r?'selected':'' ?>><?= e(ucfirst($r)) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-md-2 form-check mt-2 ms-2">
                  <input class="form-check-input" type="checkbox" name="is_active" id="ia<?= e((string)$u['user_id']) ?>" <?= (int)$u['is_active']===1?'checked':'' ?>>
                  <label class="form-check-label" for="ia<?= e((string)$u['user_id']) ?>">Active</label>
                </div>
                <div class="col-12 d-flex gap-2">
                  <button class="btn btn-sm btn-primary">Save</button>
              </form>
              <form method="post" onsubmit="return confirm('Delete this user?');" class="d-inline">
                <?= function_exists('csrf_field') ? csrf_field() : '' ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="user_id" value="<?= e((string)$u['user_id']) ?>">
                <button class="btn btn-sm btn-outline-danger">Delete</button>
              </form>
            </details>
          </td>
        </tr>
      <?php endforeach; if (!$users): ?>
        <tr><td colspan="7" class="text-muted">No users found.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>
