<?php
declare(strict_types=1);

use App\Auth;
use App\Database;

$pageTitle = 'My Availability • Origin Driving School';

/* ---------------- POST: save/clear (same as before) ---------------- */
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_once __DIR__ . '/../../includes/session.php';
    require_once __DIR__ . '/../../includes/functions.php';

    if (!Auth::check() || (Auth::user()['role'] ?? (Auth::user()['user_type'] ?? '')) !== 'instructor') {
        flash_set('error', 'Instructors only.');
        redirect('/auth/login');
    }

    if (function_exists('csrf_check') && !csrf_check($_POST['_token'] ?? '')) {
        flash_set('error', 'Security check failed. Please try again.');
        redirect('/instructor/availability');
    }

    $u = Auth::user();
    try {
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT instructor_id FROM instructors WHERE user_id = :uid LIMIT 1');
        $stmt->execute([':uid' => (int)($u['id'] ?? $u['user_id'] ?? 0)]);
        $iid = (int)($stmt->fetchColumn() ?: 0);
        if ($iid <= 0) { throw new RuntimeException('No instructor profile found.'); }

        $action = (string)($_POST['action'] ?? '');
        $dow    = (string)($_POST['day_of_week'] ?? '');
        $allowedDays = ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'];
        if (!in_array($dow, $allowedDays, true)) {
            throw new RuntimeException('Invalid day.');
        }

        if ($action === 'save') {
            $st = trim((string)($_POST['start_time'] ?? ''));
            $et = trim((string)($_POST['end_time'] ?? ''));
            if (!preg_match('/^\d{2}:\d{2}$/', $st) || !preg_match('/^\d{2}:\d{2}$/', $et)) {
                throw new RuntimeException('Invalid time format.');
            }
            if ($st >= $et) { throw new RuntimeException('Start must be before end.'); }

            // delete-then-insert upsert
            $pdo->prepare('DELETE FROM instructor_availability WHERE instructor_id=:iid AND day_of_week=:d')
                ->execute([':iid'=>$iid, ':d'=>$dow]);
            $pdo->prepare('INSERT INTO instructor_availability (instructor_id,day_of_week,start_time,end_time,created_at,updated_at)
                           VALUES (:iid,:d,:st,:et,NOW(),NOW())')
                ->execute([':iid'=>$iid, ':d'=>$dow, ':st'=>$st.':00', ':et'=>$et.':00']);

            flash_set('success', "Saved availability for {$dow}.");
        } elseif ($action === 'clear') {
            $pdo->prepare('DELETE FROM instructor_availability WHERE instructor_id=:iid AND day_of_week=:d')
                ->execute([':iid'=>$iid, ':d'=>$dow]);
            flash_set('success', "Cleared availability for {$dow}.");
        } else {
            throw new RuntimeException('Unknown action.');
        }
    } catch (Throwable $e) {
        if (function_exists('log_exception')) { log_exception($e, 'instructor/availability POST'); }
        flash_set('error', 'Update failed: ' . $e->getMessage());
    }
    redirect('/instructor/availability');
    exit;
}

/* ---------------- GET: render page ---------------- */
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/functions.php';

if (!Auth::check() || (Auth::user()['role'] ?? (Auth::user()['user_type'] ?? '')) !== 'instructor') {
    flash_set('error', 'Instructors only.');
    redirect('/auth/login');
}
$u = Auth::user();

$iid = 0;
try {
    $pdo = Database::pdo();
    $stmt = $pdo->prepare('SELECT instructor_id FROM instructors WHERE user_id = :uid LIMIT 1');
    $stmt->execute([':uid' => (int)($u['id'] ?? $u['user_id'] ?? 0)]);
    $iid = (int)($stmt->fetchColumn() ?: 0);
} catch (Throwable $e) {
    if (function_exists('log_exception')) { log_exception($e, 'instructor/availability resolve iid'); }
}

$slots = [];
$days  = ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'];

try {
    if ($iid > 0) {
        $stmt = $pdo->prepare('SELECT day_of_week, start_time, end_time
                               FROM instructor_availability
                               WHERE instructor_id = :iid');
        $stmt->execute([':iid' => $iid]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $r) {
            $slots[$r['day_of_week']] = [
                substr((string)$r['start_time'], 0, 5),
                substr((string)$r['end_time'],   0, 5),
            ];
        }
    }
} catch (Throwable $e) {
    if (function_exists('log_exception')) { log_exception($e, 'instructor/availability load slots'); }
}
?>
<h1 class="mb-3">My Availability</h1>
<?php require_once __DIR__ . '/../../includes/instructor-nav.php'; instructor_nav('availability'); ?>

<p class="text-muted">Set your weekly recurring availability. Use “Check” to preview conflicts for a specific date/time range.</p>

<div class="row g-3">
<?php foreach ($days as $d): ?>
  <?php
    $st = $slots[$d][0] ?? '09:00';
    $et = $slots[$d][1] ?? '17:00';
  ?>
  <div class="col-md-6">
    <div class="card shadow-sm">
      <div class="card-body">
        <h5 class="card-title mb-2"><?= e($d) ?></h5>
        <form method="post" class="row g-2 align-items-end mb-2">
          <?= function_exists('csrf_field') ? csrf_field() : '' ?>
          <input type="hidden" name="day_of_week" value="<?= e($d) ?>">
          <div class="col-auto">
            <label class="form-label">Start</label>
            <input class="form-control" type="time" name="start_time" value="<?= e($st) ?>" required>
          </div>
          <div class="col-auto">
            <label class="form-label">End</label>
            <input class="form-control" type="time" name="end_time" value="<?= e($et) ?>" required>
          </div>
          <div class="col-auto d-flex gap-2">
            <button name="action" value="save" class="btn btn-outline-primary">Save</button>
            <button name="action" value="clear" class="btn btn-outline-danger" onclick="return confirm('Clear this day?')">Clear</button>
          </div>
        </form>

        <!-- Preview row -->
        <div class="row g-2 align-items-end">
          <div class="col-auto">
            <label class="form-label">Date</label>
            <!-- pick next date matching this weekday by default -->
            <?php
              $todayDow = date('D');
              $targetDow = $d;
              $daysAhead = (array_search($targetDow, ['Sun','Mon','Tue','Wed','Thu','Fri','Sat']) - array_search($todayDow, ['Sun','Mon','Tue','Wed','Thu','Fri','Sat']) + 7) % 7;
              if ($daysAhead === 0) { $daysAhead = 7; }
              $defaultDate = (new DateTimeImmutable('today'))->modify("+{$daysAhead} days")->format('Y-m-d');
            ?>
            <input type="date" class="form-control ods-date" value="<?= e($defaultDate) ?>">
          </div>
          <div class="col-auto">
            <label class="form-label">From</label>
            <input type="time" class="form-control ods-from" value="<?= e($st) ?>">
          </div>
          <div class="col-auto">
            <label class="form-label">To</label>
            <input type="time" class="form-control ods-to" value="<?= e($et) ?>">
          </div>
          <div class="col-auto">
            <label class="form-label">Duration (min)</label>
            <input type="number" class="form-control ods-dur" min="15" step="15" placeholder="e.g., 60">
          </div>
          <div class="col-auto">
            <button type="button" class="btn btn-secondary ods-check"
                    data-instructor="<?= e((string)$iid) ?>"
                    data-token="<?= e(csrf_token()) ?>"
                    >Check</button>
          </div>
        </div>
        <div class="mt-2 small" data-result></div>
      </div>
    </div>
  </div>
<?php endforeach; ?>
</div>

<script>
(function(){
  function rowEl(btn){ return btn.closest('.card-body'); }
  function val(el, sel){ const x = el.querySelector(sel); return x ? x.value : ''; }
  function setHTML(el, sel, html){ const t = el.querySelector(sel); if (t) t.innerHTML = html; }

  async function check(btn){
    const wrap = rowEl(btn);
    const date = val(wrap, '.ods-date');
    const from = val(wrap, '.ods-from');
    const to   = val(wrap, '.ods-to');
    const dur  = val(wrap, '.ods-dur');
    const iid  = btn.getAttribute('data-instructor');
    const tok  = btn.getAttribute('data-token');

    if(!date || !from || (!to && !dur)){ alert('Provide date & time (and end or duration).'); return; }

    const form = new URLSearchParams();
    form.set('_token', tok);
    form.set('instructor_id', iid);
    form.set('date', date);
    form.set('start_time', from);
    if (to) form.set('end_time', to);
    if (dur) form.set('duration_minutes', dur);

    setHTML(wrap, '[data-result]', '<span class="text-muted">Checking…</span>');

    try{
      const res = await fetch('<?= e(url('/ajax/check-availability.php')) ?>', {
        method: 'POST',
        headers: {'Content-Type':'application/x-www-form-urlencoded; charset=UTF-8'},
        body: form.toString()
      });
      const j = await res.json();
      render(j, wrap);
    }catch(e){
      setHTML(wrap, '[data-result]', '<span class="text-danger">Network error.</span>');
    }
  }

  function render(j, wrap){
    if(!j || !j.ok){
      setHTML(wrap, '[data-result]', '<span class="text-danger">'+(j?.message||'Error')+'</span>');
      return;
    }
    let html = '';
    html += '<div>Inside availability: ' + (j.inside_availability ? '<span class="badge bg-success">Yes</span>' : '<span class="badge bg-warning text-dark">No</span>') + '</div>';

    const iC = j.conflicts?.instructor || [];
    const sC = j.conflicts?.student || [];

    if (iC.length === 0 && sC.length === 0) {
      html += '<div class="mt-1"><span class="text-success">No conflicts found.</span></div>';
    } else {
      if (iC.length > 0) {
        html += '<div class="mt-1">Instructor conflicts:</div><ul class="mb-1">';
        iC.forEach(c => {
          html += '<li>#'+c.lesson_id+' '+escapeHtml(c.start)+'–'+escapeHtml(c.end)
               + (c.student ? ' with ' + escapeHtml(c.student) : '') + '</li>';
        });
        html += '</ul>';
      }
      if (sC.length > 0) {
        html += '<div class="mt-1">Student conflicts:</div><ul class="mb-1">';
        sC.forEach(c => {
          html += '<li>#'+c.lesson_id+' '+escapeHtml(c.start)+'–'+escapeHtml(c.end)+'</li>';
        });
        html += '</ul>';
      }
    }

    const sug = j.suggestions || [];
    if (sug.length > 0) {
      html += '<div class="mt-1">Suggestions:</div><ul class="mb-0">';
      sug.forEach(s => {
        html += '<li>'+escapeHtml(s.start)+' → '+escapeHtml(s.end)+'</li>';
      });
      html += '</ul>';
    }
    setHTML(wrap, '[data-result]', html);
  }

  function escapeHtml(s){ return (s||'').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m])); }

  document.addEventListener('click', function(ev){
    const btn = ev.target.closest('.ods-check');
    if (btn) { check(btn); }
  });
})();
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
