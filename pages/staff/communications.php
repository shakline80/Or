<?php
declare(strict_types=1);

use App\Auth;
use App\Database;
use PDO;

// Bring in session + helpers BEFORE using flash/redirect
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';

$pageTitle = 'Communications • Origin Driving School';

/* ---------- Auth guard ---------- */
if (!class_exists('\\App\\Auth') || !Auth::check() || (Auth::user()['role'] ?? (Auth::user()['user_type'] ?? '')) !== 'staff') {
    flash_set('error', 'Staff only.');
    redirect('/auth/login');
}

/* ---------- POST: send notification ---------- */
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    try {
        if (function_exists('csrf_check') && !csrf_check($_POST['_token'] ?? '')) {
            throw new RuntimeException('Security check failed. Please try again.');
        }

        $pdo = Database::pdo();
        $userId  = (int)($_POST['user_id'] ?? 0);
        $title   = trim((string)($_POST['title'] ?? ''));
        $message = trim((string)($_POST['message'] ?? ''));
        $type    = trim((string)($_POST['type'] ?? 'info'));
        if ($userId <= 0 || $title === '' || $message === '') {
            throw new RuntimeException('Please complete all fields.');
        }

        $stmt = $pdo->prepare('
            INSERT INTO notifications (user_id, title, message, type, is_read, created_at)
            VALUES (:uid, :t, :m, :ty, 0, NOW())
        ');
        $stmt->execute([
            ':uid' => $userId,
            ':t'   => $title,
            ':m'   => $message,
            ':ty'  => $type,
        ]);

        flash_set('success', 'Notification sent.');
    } catch (Throwable $e) {
        if (function_exists('log_exception')) { log_exception($e, 'staff/communications POST'); }
        flash_set('error', 'Failed to send: ' . $e->getMessage());
    }
    // PRG pattern
    redirect('/staff/communications');
    exit;
}

/* ---------- GET: fetch data ---------- */
$users  = [];
$recent = [];
try {
    $pdo = Database::pdo();
    $users = $pdo->query('
        SELECT user_id, first_name, last_name, email
        FROM users
        ORDER BY user_id DESC
        LIMIT 200
    ')->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $recent = $pdo->query('
        SELECT n.notification_id, n.user_id, n.title, n.message, n.type, n.is_read, n.created_at,
               u.first_name, u.last_name, u.email
        FROM notifications n
        JOIN users u ON u.user_id = n.user_id
        ORDER BY n.notification_id DESC
        LIMIT 50
    ')->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $e) {
    if (function_exists('log_exception')) { log_exception($e, 'staff/communications GET'); }
}

// Render page (header/footer pull in CSS/JS/logo)
require_once __DIR__ . '/../../includes/header.php';

// Safety fallback for e()
if (!function_exists('e')) { function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); } }
?>
<h1 class="mb-3">Communications</h1>
<?php require_once __DIR__ . '/../../includes/staff-nav.php'; staff_nav('communications'); ?>

<div class="card mb-4">
  <div class="card-body">
    <h5 class="card-title">Send Notification</h5>
    <form method="post" class="row g-2 needs-validation" novalidate>
      <?= function_exists('csrf_field') ? csrf_field() : '' ?>
      <div class="col-md-4">
        <label class="form-label" for="user_id">Recipient</label>
        <select class="form-select" id="user_id" name="user_id" required>
          <option value="">Select user…</option>
          <?php foreach ($users as $u): ?>
            <option value="<?= e((string)$u['user_id']) ?>">
              <?= e(trim(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? ''))) ?> — <?= e((string)$u['email']) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <div class="invalid-feedback">Please select a recipient.</div>
      </div>

      <div class="col-md-3">
        <label class="form-label" for="type">Type</label>
        <select class="form-select" id="type" name="type" required>
          <option value="info">Info</option>
          <option value="success">Success</option>
          <option value="warning">Warning</option>
          <option value="danger">Danger</option>
        </select>
        <div class="invalid-feedback">Please choose a type.</div>
      </div>

      <div class="col-12">
        <label class="form-label" for="title">Title</label>
        <input class="form-control" id="title" name="title" required>
        <div class="invalid-feedback">Please enter a title.</div>
      </div>

      <div class="col-12">
        <label class="form-label" for="message">Message</label>
        <textarea class="form-control" id="message" name="message" rows="3" required></textarea>
        <div class="invalid-feedback">Please enter a message.</div>
      </div>

      <div class="col-12 mt-1">
        <button class="btn btn-primary">Send</button>
      </div>
    </form>
  </div>
</div>

<h5>Recent Notifications</h5>
<div class="table-responsive">
  <table class="table table-sm align-middle table-compact">
    <thead>
      <tr>
        <th>#</th>
        <th>To</th>
        <th>Title</th>
        <th>Type</th>
        <th>Read</th>
        <th>Created</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($recent as $n): ?>
        <tr>
          <td><?= e((string)$n['notification_id']) ?></td>
          <td><?= e(trim(($n['first_name'] ?? '') . ' ' . ($n['last_name'] ?? ''))) ?> — <?= e((string)$n['email']) ?></td>
          <td><?= e((string)($n['title'] ?? '')) ?></td>
          <td>
            <?php
              $t = (string)($n['type'] ?? 'info');
              $cls = match ($t) {
                'success' => 'status-badge status-completed',
                'warning' => 'status-badge status-confirmed',
                'danger'  => 'status-badge status-cancelled',
                default   => 'status-badge status-scheduled',
              };
            ?>
            <span class="<?= e($cls) ?>"><?= e(ucfirst($t)) ?></span>
          </td>
          <td><?= (int)($n['is_read'] ?? 0) ? 'Yes' : 'No' ?></td>
          <td><?= e((string)($n['created_at'] ?? '')) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$recent): ?>
        <tr><td colspan="6" class="text-muted">No notifications yet.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<script>
// Bootstrap client-side validation
(function(){
  'use strict';
  const forms = document.querySelectorAll('.needs-validation');
  Array.prototype.slice.call(forms).forEach(function (form) {
    form.addEventListener('submit', function (event) {
      if (!form.checkValidity()) { event.preventDefault(); event.stopPropagation(); }
      form.classList.add('was-validated');
    }, false);
  });
})();
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
