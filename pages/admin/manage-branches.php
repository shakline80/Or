<?php
declare(strict_types=1);

use App\Auth;
use App\Database;

$pageTitle = 'Manage Branches • Origin Driving School';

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
                $st = $pdo->prepare('INSERT INTO branches (name,address_line1,city,state,postcode,phone,email,is_active,created_at)
                                     VALUES (:n,:a,:c,:s,:p,:ph,:em,:ia,NOW())');
                $st->execute([
                    ':n'=>trim((string)($_POST['name'] ?? '')),
                    ':a'=>trim((string)($_POST['address_line1'] ?? '')),
                    ':c'=>trim((string)($_POST['city'] ?? '')),
                    ':s'=>trim((string)($_POST['state'] ?? '')),
                    ':p'=>trim((string)($_POST['postcode'] ?? '')),
                    ':ph'=>trim((string)($_POST['phone'] ?? '')),
                    ':em'=>trim((string)($_POST['email'] ?? '')),
                    ':ia'=>isset($_POST['is_active'])?1:0,
                ]);
                $ok='Branch created.';
            } elseif ($action==='update') {
                $id=(int)($_POST['branch_id'] ?? 0);
                $st = $pdo->prepare('UPDATE branches SET name=:n,address_line1=:a,city=:c,state=:s,postcode=:p,phone=:ph,email=:em,is_active=:ia,updated_at=NOW() WHERE branch_id=:id');
                $st->execute([
                    ':n'=>trim((string)($_POST['name'] ?? '')),
                    ':a'=>trim((string)($_POST['address_line1'] ?? '')),
                    ':c'=>trim((string)($_POST['city'] ?? '')),
                    ':s'=>trim((string)($_POST['state'] ?? '')),
                    ':p'=>trim((string)($_POST['postcode'] ?? '')),
                    ':ph'=>trim((string)($_POST['phone'] ?? '')),
                    ':em'=>trim((string)($_POST['email'] ?? '')),
                    ':ia'=>isset($_POST['is_active'])?1:0,
                    ':id'=>$id,
                ]);
                $ok='Branch updated.';
            } elseif ($action==='delete') {
                $id=(int)($_POST['branch_id'] ?? 0);
                $pdo->prepare('DELETE FROM branches WHERE branch_id=:id')->execute([':id'=>$id]);
                $ok='Branch deleted.';
            }
        } catch (Throwable $e) { $err='Operation failed.'; }
    }
}

$branches=[];
try {
    $branches = $pdo->query('SELECT * FROM branches ORDER BY name')->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $e) {}
?>
<h1 class="mb-3">Manage Branches</h1>
<?php if ($ok): ?><div class="alert alert-success"><?= e($ok) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>

<div class="card mb-4">
  <div class="card-header">Create Branch</div>
  <div class="card-body">
    <form method="post" class="row g-2">
      <?= function_exists('csrf_field') ? csrf_field() : '' ?>
      <input type="hidden" name="action" value="create">
      <div class="col-md-4"><input class="form-control" required name="name" placeholder="Name"></div>
      <div class="col-md-4"><input class="form-control" name="address_line1" placeholder="Address"></div>
      <div class="col-md-2"><input class="form-control" name="city" placeholder="City"></div>
      <div class="col-md-1"><input class="form-control" name="state" placeholder="State"></div>
      <div class="col-md-1"><input class="form-control" name="postcode" placeholder="Postcode"></div>
      <div class="col-md-3"><input class="form-control" name="phone" placeholder="Phone"></div>
      <div class="col-md-3"><input class="form-control" type="email" name="email" placeholder="Email"></div>
      <div class="col-md-2 form-check mt-2 ms-2">
        <input class="form-check-input" type="checkbox" name="is_active" id="bactive" checked>
        <label class="form-check-label" for="bactive">Active</label>
      </div>
      <div class="col-12"><button class="btn btn-primary">Create</button></div>
    </form>
  </div>
</div>

<div class="table-responsive">
  <table class="table table-sm align-middle">
    <thead><tr><th>#</th><th>Name</th><th>Location</th><th>Phone</th><th>Email</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach ($branches as $b): ?>
        <tr>
          <td><?= e((string)$b['branch_id']) ?></td>
          <td><?= e($b['name'] ?? '') ?></td>
          <td><?= e(($b['address_line1'] ?? '').', '.($b['city'] ?? '').' '.($b['state'] ?? '').' '.($b['postcode'] ?? '')) ?></td>
          <td><?= e($b['phone'] ?? '') ?></td>
          <td><?= e($b['email'] ?? '') ?></td>
          <td><?= (int)($b['is_active'] ?? 0)===1 ? '<span class="badge text-bg-success">Active</span>' : '<span class="badge text-bg-danger">Inactive</span>' ?></td>
          <td>
            <details>
              <summary class="btn btn-sm btn-outline-secondary">Edit</summary>
              <form method="post" class="row g-2 mt-2">
                <?= function_exists('csrf_field') ? csrf_field() : '' ?>
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="branch_id" value="<?= e((string)$b['branch_id']) ?>">
                <div class="col-md-4"><input class="form-control" name="name" value="<?= e($b['name'] ?? '') ?>"></div>
                <div class="col-md-4"><input class="form-control" name="address_line1" value="<?= e($b['address_line1'] ?? '') ?>"></div>
                <div class="col-md-2"><input class="form-control" name="city" value="<?= e($b['city'] ?? '') ?>"></div>
                <div class="col-md-1"><input class="form-control" name="state" value="<?= e($b['state'] ?? '') ?>"></div>
                <div class="col-md-1"><input class="form-control" name="postcode" value="<?= e($b['postcode'] ?? '') ?>"></div>
                <div class="col-md-3"><input class="form-control" name="phone" value="<?= e($b['phone'] ?? '') ?>"></div>
                <div class="col-md-3"><input class="form-control" type="email" name="email" value="<?= e($b['email'] ?? '') ?>"></div>
                <div class="col-md-2 form-check mt-2 ms-2">
                  <input class="form-check-input" type="checkbox" name="is_active" id="ba<?= e((string)$b['branch_id']) ?>" <?= (int)($b['is_active'] ?? 0)===1?'checked':'' ?>>
                  <label class="form-check-label" for="ba<?= e((string)$b['branch_id']) ?>">Active</label>
                </div>
                <div class="col-12"><button class="btn btn-sm btn-primary">Save</button></div>
              </form>
              <form method="post" onsubmit="return confirm('Delete this branch?');" class="mt-2">
                <?= function_exists('csrf_field') ? csrf_field() : '' ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="branch_id" value="<?= e((string)$b['branch_id']) ?>">
                <button class="btn btn-sm btn-outline-danger">Delete</button>
              </form>
            </details>
          </td>
        </tr>
      <?php endforeach; if (!$branches): ?>
        <tr><td colspan="7" class="text-muted">No branches.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>
