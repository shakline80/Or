<?php
declare(strict_types=1);

use App\Auth;
use App\Instructor;

$pageTitle = 'Book a Lesson • Origin Driving School';

// Guard
if (!Auth::check() || (Auth::user()['role'] ?? '') !== 'student') {
    flash_set('error', 'Please sign in as a student.');
    redirect('/auth/login');
}

// Fetch active instructors (best-effort if DB not ready)
$instructors = [];
try {
    if (class_exists(Instructor::class)) {
        $instructors = Instructor::allActive();
    }
} catch (\Throwable $e) {}
?>
<h1 class="mb-3">Book a Lesson</h1>
<form method="post" action="<?= e(url('/ajax/book-lesson.php')) ?>" class="needs-validation" novalidate id="bookForm">
  <?= csrf_field() ?>

  <div class="row g-3">
    <div class="col-md-6">
      <label class="form-label" for="instructor_id">Instructor</label>
      <select id="instructor_id" name="instructor_id" class="form-select" required>
        <option value="">Select instructor...</option>
        <?php foreach ($instructors as $i): ?>
          <option value="<?= e((string)$i['instructor_id']) ?>">
            <?= e(($i['instructor_id'] ?? '') . ' — ' . ($i['bio'] ?? 'Instructor')) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <div class="invalid-feedback">Please choose an instructor.</div>
    </div>
    <div class="col-md-3">
      <label class="form-label" for="date">Date</label>
      <input id="date" name="date" type="date" class="form-control" required>
      <div class="invalid-feedback">Please select a date.</div>
    </div>
    <div class="col-md-3">
      <label class="form-label" for="start_time">Start Time</label>
      <input id="start_time" name="start_time" type="time" class="form-control" required>
      <div class="invalid-feedback">Please select start time.</div>
    </div>
    <div class="col-md-3">
      <label class="form-label" for="end_time">End Time</label>
      <input id="end_time" name="end_time" type="time" class="form-control" required>
      <div class="invalid-feedback">Please select end time.</div>
    </div>
    <div class="col-md-3">
      <label class="form-label" for="course_id">Course (optional)</label>
      <input id="course_id" name="course_id" type="number" min="0" class="form-control">
    </div>
    <div class="col-md-3">
      <label class="form-label" for="vehicle_id">Vehicle (optional)</label>
      <input id="vehicle_id" name="vehicle_id" type="number" min="0" class="form-control">
    </div>
    <div class="col-md-12">
      <label class="form-label" for="notes">Notes (optional)</label>
      <textarea id="notes" name="notes" class="form-control" rows="3"></textarea>
    </div>
  </div>

  <div class="d-flex gap-2 mt-3">
    <button type="button" id="checkBtn" class="btn btn-outline-secondary">Check Availability</button>
    <button type="submit" class="btn btn-primary">Submit Booking</button>
  </div>
</form>

<script>
(function () {
  'use strict';
  const form = document.getElementById('bookForm');
  form.addEventListener('submit', function (e) {
    if (!form.checkValidity()) { e.preventDefault(); e.stopPropagation(); }
    form.classList.add('was-validated');
  });

  const btn = document.getElementById('checkBtn');
  btn?.addEventListener('click', async function () {
    const iid = document.getElementById('instructor_id').value;
    const date = document.getElementById('date').value;
    const st   = document.getElementById('start_time').value;
    const et   = document.getElementById('end_time').value;
    if (!iid || !date || !st || !et) { alert('Please choose instructor, date and times first.'); return; }
    const params = new URLSearchParams({ instructor_id: iid, date: date, start_time: st, end_time: et });
    const res = await fetch('<?= e(url('/ajax/check-availability.php')) ?>?' + params.toString(), { headers: { 'Accept': 'application/json' }});
    const data = await res.json();
    if (data.ok && data.available) alert('The selected slot is available.');
    else alert('Sorry, that slot is not available.');
  });
})();
</script>
