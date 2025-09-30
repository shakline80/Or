<?php
declare(strict_types=1);

use App\Auth;
use App\User;
use App\Student;

$pageTitle = 'My Profile • Origin Driving School';

// Guard
if (!Auth::check() || (Auth::user()['role'] ?? '') !== 'student') {
    flash_set('error', 'Please sign in as a student.');
    redirect('/auth/login');
}

$user = Auth::user();
$student = [];
try {
    if (class_exists(Student::class)) {
        $student = Student::findByUserId((int)$user['id']) ?? [];
    }
} catch (\Throwable $e) {}
?>
<h1 class="mb-3">My Profile</h1>
<form method="post" action="<?= e(url('/ajax/update-profile.php')) ?>" class="needs-validation" novalidate>
  <?= csrf_field() ?>

  <div class="row g-3">
    <div class="col-md-6">
      <label class="form-label" for="first_name">First name</label>
      <input class="form-control" id="first_name" name="first_name" type="text" value="<?= e($user['first_name'] ?? '') ?>" required maxlength="100">
      <div class="invalid-feedback">Please enter your first name.</div>
    </div>
    <div class="col-md-6">
      <label class="form-label" for="last_name">Last name</label>
      <input class="form-control" id="last_name" name="last_name" type="text" value="<?= e($user['last_name'] ?? '') ?>" required maxlength="100">
      <div class="invalid-feedback">Please enter your last name.</div>
    </div>
  </div>

  <div class="row g-3 mt-1">
    <div class="col-md-6">
      <label class="form-label" for="email">Email</label>
      <input class="form-control" id="email" name="email" type="email" value="<?= e($user['email'] ?? '') ?>" required>
      <div class="invalid-feedback">Please enter a valid email.</div>
    </div>
    <div class="col-md-3">
      <label class="form-label" for="phone">Phone</label>
      <input class="form-control" id="phone" name="phone" type="text" value="<?= e($user['phone'] ?? '') ?>">
    </div>
    <div class="col-md-3">
      <label class="form-label" for="date_of_birth">Date of birth</label>
      <input class="form-control" id="date_of_birth" name="date_of_birth" type="date" value="<?= e($user['date_of_birth'] ?? '') ?>">
    </div>
  </div>

  <div class="mt-3">
    <label class="form-label" for="address">Address</label>
    <input class="form-control" id="address" name="address" type="text" value="<?= e($user['address'] ?? '') ?>">
  </div>

  <hr class="my-4">

  <h5>Licence & Emergency Details</h5>
  <div class="row g-3">
    <div class="col-md-4">
      <label class="form-label" for="license_number">Licence number</label>
      <input class="form-control" id="license_number" name="license_number" type="text" value="<?= e($student['license_number'] ?? '') ?>">
    </div>
    <div class="col-md-4">
      <label class="form-label" for="license_status">Licence status</label>
      <select class="form-select" id="license_status" name="license_status">
        <?php
          $statuses = ['none' => 'None', 'learner' => 'Learner', 'provisional' => 'Provisional', 'full' => 'Full'];
          $cur = (string)($student['license_status'] ?? 'none');
          foreach ($statuses as $val => $label):
        ?>
          <option value="<?= e($val) ?>" <?= $cur === $val ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-4">
      <label class="form-label" for="preferred_instructor_id">Preferred instructor ID</label>
      <input class="form-control" id="preferred_instructor_id" name="preferred_instructor_id" type="number" min="0" value="<?= e((string)($student['preferred_instructor_id'] ?? '')) ?>">
    </div>
    <div class="col-md-6">
      <label class="form-label" for="emergency_contact_name">Emergency contact name</label>
      <input class="form-control" id="emergency_contact_name" name="emergency_contact_name" type="text" value="<?= e($student['emergency_contact_name'] ?? '') ?>">
    </div>
    <div class="col-md-6">
      <label class="form-label" for="emergency_contact_phone">Emergency contact phone</label>
      <input class="form-control" id="emergency_contact_phone" name="emergency_contact_phone" type="text" value="<?= e($student['emergency_contact_phone'] ?? '') ?>">
    </div>
    <div class="col-12">
      <label class="form-label" for="medical_conditions">Medical conditions</label>
      <textarea class="form-control" id="medical_conditions" name="medical_conditions" rows="3"><?= e($student['medical_conditions'] ?? '') ?></textarea>
    </div>
  </div>

  <div class="mt-4">
    <button type="submit" class="btn btn-primary">Save changes</button>
  </div>
</form>

<script>
(function () {
  'use strict';
  const form = document.querySelector('.needs-validation');
  form.addEventListener('submit', function (event) {
    if (!form.checkValidity()) { event.preventDefault(); event.stopPropagation(); }
    form.classList.add('was-validated');
  }, false);
})();
</script>
