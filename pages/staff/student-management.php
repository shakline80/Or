<?php
declare(strict_types=1);

use App\Auth;
use App\Database;
use PDO;

require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';

$pageTitle = 'Student Management • Origin Driving School';

if (!Auth::check() || (Auth::user()['role'] ?? (Auth::user()['user_type'] ?? '')) !== 'staff') {
    flash_set('error', 'Staff only.');
    redirect('/auth/login');
}

/* -------- POST: create student -------- */
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    try {
        if (function_exists('csrf_check') && !csrf_check($_POST['_token'] ?? '')) {
            throw new RuntimeException('Security check failed.');
        }
        $first = trim((string)($_POST['first_name'] ?? ''));
        $last  = trim((string)($_POST['last_name'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $license = trim((string)($_POST['license_number'] ?? ''));
        if ($first==='' || $last==='' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Please provide first name, last name, and a valid email.');
        }

        $pdo = Database::pdo();
        $pdo->beginTransaction();

        // Create user (role student)
        $passHash = password_hash('ChangeMe123!', PASSWORD_DEFAULT);
        $u = $pdo->prepare('INSERT INTO users (first_name,last_name,email,password_hash,user_type,created_at,updated_at)
                            VALUES (:f,:l,:e,:p,"student",NOW(),NOW())');
        $u->execute([':f'=>$first,':l'=>$last,':e'=>$email,':p'=>$passHash]);
        $userId = (int)$pdo->lastInsertId();

        // Create student row
        $s = $pdo->prepare('INSERT INTO students (user_id,license_number,license_status,created_at,updated_at)
                            VALUES (:uid,:lic,"valid",NOW(),NOW())');
        $s->execute([':uid'=>$userId,':lic'=>$license]);

        $pdo->commit();
        flash_set('success', 'Student created. Temporary password is "ChangeMe123!"');
    } catch (Throwable $e) {
        if (isset($pdo) && $pdo->inTransaction()) { $pdo->rollBack(); }
        if (function_exists('log_exception')) { log_exception($e, 'staff/student-management POST'); }
        flash_set('error', 'Could not create student: ' . $e->getMessage());
    }
    redirect('/staff/student-management');
    exit;
}

/* -------- GET: list students with optional search -------- */
$q = trim((string)($_GET['q'] ?? ''));
$students = [];
try {
    $pdo = Database::pdo();
    if ($q !== '') {
        $st = $pdo->prepare('SELECT s.student_id, u.first_name, u.last_name, u.email, s.license_number
                             FROM students s JOIN users u ON u.user_id=s.user_id
                             WHERE u.first_name LIKE :q OR u.last_name LIKE :q OR u.email LIKE :q OR s.license_number LIKE :q
                             ORDER BY u.first_name, u.last_name LIMIT 200');
        $st->execute([':q'=>"%{$q}%"]);
        $students = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } else {
        $students = $pdo->query('SELECT s.student_id, u.first_name, u.last_name, u.email, s.license_number
                                 FROM students s JOIN users u ON u.user_id=s.user_id
                                 ORDER BY u.first_name, u.last_name LIMIT 200')->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
} catch (Throwable $e) {
    if (function_exists('log_exception')) { log_exception($e, 'staff/student-management GET'); }
}

require_once __DIR__ . '/../../includes/header.php';
if (!function_exists('e')) { function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); } }
?>
<h1 class="mb-3">Student Management</h1>
<?php require_once __DIR__ . '/../../includes/staff-nav.php'; staff_nav('student-management'); ?>

<div class="card mb-4">
  <div class="card-body">
    <h5 class="card-title">Add New Student</h5>
    <form method="post" class="row g-2 needs-validation" novalidate>
      <?= function_exists('csrf_field') ? csrf_field() : '' ?>
      <div class="col-md-3"><label class="form-label">First name</label><input name="first_name" class="form-control" required></div>
      <div class="col-md-3"><label class="form-label">Last name</label><input name="last_name" class="form-control" required></div>
      <div class="col-md-3"><label class="form-label">Email</label><input name="email" type="email" class="form-control" required></div>
      <div class="col-md-3"><label class="form-label">License #</label><input name="license_number" class="form-control"></div>
      <div class="col-12"><button class="btn btn-primary mt-1">Create Student</button></div>
    </form>
  </div>
</div>

<form method="get" class="row g-2 mb-2">
  <div class="col-sm-8 col-md-5">
    <input type="text" class="form-control" name="q" value="<?= e($q) ?>" placeholder="Search by name, email, or license #">
  </div>
  <div class="col-auto">
    <button class="btn btn-outline-secondary">Search</button>
  </div>
  <?php if ($q !== ''): ?>
    <div class="col-auto">
      <a class="btn btn-outline-dark" href="<?= e(url('/staff/student-management')) ?>">Clear</a>
    </div>
  <?php endif; ?>
</form>

<div class="table-responsive">
  <table class="table table-compact align-middle">
    <thead><tr><th>#</th><th>Student</th><th>Email</th><th>License #</th></tr></thead>
    <tbody>
      <?php foreach ($students as $s): ?>
        <tr>
          <td><?= e((string)$s['student_id']) ?></td>
          <td><?= e(($s['first_name']??'').' '.($s['last_name']??'')) ?></td>
          <td><?= e((string)$s['email']) ?></td>
          <td><?= e((string)($s['license_number'] ?? '')) ?></td>
        </tr>
      <?php endforeach; if (!$students): ?>
        <tr><td colspan="4" class="text-muted">No students found.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<script>
(function(){
  'use strict';
  const forms = document.querySelectorAll('.needs-validation');
  Array.prototype.slice.call(forms).forEach(f=>{
    f.addEventListener('submit', e=>{
      if(!f.checkValidity()){ e.preventDefault(); e.stopPropagation(); }
      f.classList.add('was-validated');
    }, false);
  });
})();
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
