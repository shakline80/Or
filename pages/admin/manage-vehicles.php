<?php
declare(strict_types=1);

use App\Auth;
use App\Database;

$pageTitle = 'Manage Vehicles • Origin Driving School';

if (!Auth::check() || (Auth::user()['role'] ?? (Auth::user()['user_type'] ?? '')) !== 'admin') {
    function_exists('flash_set') && flash_set('error', 'Admins only.');
    function_exists('redirect') ? redirect('/auth/login') : http_response_code(403);
    exit;
}
if (!function_exists('e')) { function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); } }

$ok=null; $err=null;
try { $pdo = Database::pdo(); } catch (Throwable $e) { $err='DB error.'; }

// Branch list for select
$branches = [];
try { $branches = $pdo->query('SELECT branch_id,name FROM branches WHERE is_active=1 ORDER BY name')->fetchAll(PDO::FETCH_ASSOC) ?: []; } catch (Throwable $e) {}

if ($_SERVER['REQUEST_METHOD']==='POST' && $err===null) {
    if (function_exists('csrf_check') && !csrf_check($_POST['_token'] ?? '')) {
        $err='Invalid CSRF token.';
    } else {
        $action = $_POST['action'] ?? '';
        try {
            if ($action==='create') {
                $st=$pdo->prepare('INSERT INTO vehicles (branch_id,make,model,plate_number,transmission,status,created_at)
                                   VALUES (:b,:mk,:md,:pl,:tr,:st,NOW())');
                $st->execute([
                    ':b'=>(int)($_POST['branch_id'] ?? 0),
                    ':mk'=>trim((string)($_POST['make'] ?? '')),
                    ':md'=>trim((string)($_POST['model'] ?? '')),
                    ':pl'=>trim((string)($_POST['plate_number'] ?? '')),
                    ':tr'=>trim((string)($_POST['transmission'] ?? 'auto')),
                    ':st'=>trim((string)($_POST['status'] ?? 'active')),
                ]);
                $ok='Vehicle created.';
            } elseif ($action==='update') {
                $id=(int)($_POST['vehicle_id'] ?? 0);
                $st=$pdo->prepare('UPDATE vehicles SET branch_id=:b,make=:mk,model=:md,plate_number=:pl,transmission=:tr,status=:st,updated_at=NOW() WHERE vehicle_id=:id');
                $st->execute([
                    ':b'=>(int)($_POST['branch_id'] ?? 0),
                    ':mk'=>trim((string)($_POST['make'] ?? '')),
                    ':md'=>trim((string)($_POST['model'] ?? '')),
                    ':pl'=>trim((string)($_POST['plate_number'] ?? '')),
                    ':tr'=>trim((string)($_POST['transmission'] ?? 'auto')),
                    ':st'=>trim((string)($_POST['status'] ?? 'active')),
                    ':id'=>$id,
                ]);
                $ok='Vehicle updated.';
            } elseif ($action==='delete') {
                $id=(int)($_POST['vehicle_id'] ?? 0);
                $pdo->prepare('DELETE FROM vehicles WHERE vehicle_id=:id')->execute([':id'=>$id]);
                $ok='Vehicle deleted.';
            }
        } catch (Throwable $e) { $err='Operation failed.'; }
    }
}

$vehicles=[];
try {
    $vehicles = $pdo->query('SELECT v.*, b.name AS branch_name
                             FROM vehicles v LEFT JOIN branches b ON b.branch_id=v.branch_id
                             ORDER BY v.status DESC, b.name, v.make, v.model')->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $e) {}
?>
<h1 class="mb-3">Manage Vehicles</h1>
<?php if ($ok): ?><div class="alert alert-success"><?= e($ok) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>

<div class="card mb-4">
  <div class="card-header">Add Vehicle</div>
  <div class="card-body">
    <form method="post" class="row g-2">
      <?= function_exists('csrf_field') ? csrf_field() : '' ?>
      <input type="hidden" name="action" value="create">
      <div class="col-md-3">
        <select class="form-select" name="branch_id" required>
          <option value="">Branch…</option>
          <?php foreach ($branches as $b): ?>
            <option value="<?= e((string)$b['branch_id']) ?>"><?= e($b['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2"><input class="form-control" name="make" placeholder="Make" required></div>
      <div class="col-md-2"><input class="form-control" name="model" placeholder="Model" required></div>
      <div class="col-md-2"><input class="form-control" name="plate_number" placeholder="Plate #" required></div>
      <div class="col-md-1">
        <select class="form-select" name="transmission">
          <?php foreach (['auto','manual'] as $t): ?><option value="<?= e($t) ?>"><?= e(ucfirst($t)) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <select class="form-select" name="status">
          <?php foreach (['active','maintenance','retired'] as $s): ?><option value="<?= e($s) ?>"><?= e(ucfirst($s)) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="col-12"><button class="btn btn-primary">Add Vehicle</button></div>
    </form>
  </div>
</div>

<div class="table-responsive">
  <table class="table table-sm align-middle">
    <thead><tr><th>#</th><th>Branch</th><th>Make/Model</th><th>Plate</th><th>Trans</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach ($vehicles as $v): ?>
        <tr>
          <td><?= e((string)$v['vehicle_id']) ?></td>
          <td><?= e($v['branch_name'] ?? '-') ?></td>
          <td><?= e(($v['make'] ?? '').' '.($v['model'] ?? '')) ?></td>
          <td><?= e($v['plate_number'] ?? '') ?></td>
          <td><?= e(ucfirst((string)($v['transmission'] ?? ''))) ?></td>
          <td>
            <?php $st=(string)($v['status'] ?? 'active'); ?>
            <span class="badge text-bg-<?= $st==='active'?'success':($st==='maintenance'?'warning':'secondary') ?>"><?= e(ucfirst($st)) ?></span>
          </td>
          <td>
            <details>
              <summary class="btn btn-sm btn-outline-secondary">Edit</summary>
              <form method="post" class="row g-2 mt-2">
                <?= function_exists('csrf_field') ? csrf_field() : '' ?>
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="vehicle_id" value="<?= e((string)$v['vehicle_id']) ?>">
                <div class="col-md-3">
                  <select class="form-select" name="branch_id">
                    <?php foreach ($branches as $b): ?>
                      <option value="<?= e((string)$b['branch_id']) ?>" <?= (int)$v['branch_id']===(int)$b['branch_id']?'selected':'' ?>>
                        <?= e($b['name']) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-md-2"><input class="form-control" name="make" value="<?= e($v['make'] ?? '') ?>"></div>
                <div class="col-md-2"><input class="form-control" name="model" value="<?= e($v['model'] ?? '') ?>"></div>
                <div class="col-md-2"><input class="form-control" name="plate_number" value="<?= e($v['plate_number'] ?? '') ?>"></div>
                <div class="col-md-1">
                  <select class="form-select" name="transmission">
                    <?php foreach (['auto','manual'] as $t): ?>
                      <option value="<?= e($t) ?>" <?= ($v['transmission'] ?? '')===$t?'selected':'' ?>><?= e(ucfirst($t)) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-md-2">
                  <select class="form-select" name="status">
                    <?php foreach (['active','maintenance','retired'] as $s): ?>
                      <option value="<?= e($s) ?>" <?= ($v['status'] ?? '')===$s?'selected':'' ?>><?= e(ucfirst($s)) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-12"><button class="btn btn-sm btn-primary">Save</button></div>
              </form>
              <form method="post" onsubmit="return confirm('Delete this vehicle?');" class="mt-2">
                <?= function_exists('csrf_field') ? csrf_field() : '' ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="vehicle_id" value="<?= e((string)$v['vehicle_id']) ?>">
                <button class="btn btn-sm btn-outline-danger">Delete</button>
              </form>
            </details>
          </td>
        </tr>
      <?php endforeach; if (!$vehicles): ?>
        <tr><td colspan="7" class="text-muted">No vehicles.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>
