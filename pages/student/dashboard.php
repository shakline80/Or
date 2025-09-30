<?php
declare(strict_types=1);

use App\Auth;

$pageTitle = 'Student Dashboard • Origin Driving School';

// Guard: student only
if (!Auth::check() || (Auth::user()['role'] ?? '') !== 'student') {
    flash_set('error', 'Please sign in as a student.');
    redirect('/auth/login');
}

$user = Auth::user();
?>
<h1 class="mb-3">Welcome, <?= e($user['first_name'] ?? 'Student') ?></h1>

<div class="row g-4">
  <div class="col-md-4">
    <div class="card shadow-sm h-100">
      <div class="card-body">
        <h5 class="card-title">Book a Lesson</h5>
        <p class="text-muted">Choose an instructor and time that suits you.</p>
        <a class="btn btn-primary" href="<?= e(url('/student/book-lesson')) ?>">Book now</a>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card shadow-sm h-100">
      <div class="card-body">
        <h5 class="card-title">My Schedule</h5>
        <p class="text-muted">View upcoming and past lessons.</p>
        <a class="btn btn-outline-primary" href="<?= e(url('/student/my-schedule')) ?>">View schedule</a>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card shadow-sm h-100">
      <div class="card-body">
        <h5 class="card-title">Invoices</h5>
        <p class="text-muted">See invoices and payments.</p>
        <a class="btn btn-outline-primary" href="<?= e(url('/student/my-invoices')) ?>">View invoices</a>
      </div>
    </div>
  </div>
</div>

<div class="row g-4 mt-1">
  <div class="col-md-6">
    <div class="card shadow-sm h-100">
      <div class="card-body">
        <h5 class="card-title">Progress</h5>
        <p class="text-muted">Track your milestones and instructor notes.</p>
        <a class="btn btn-outline-secondary" href="<?= e(url('/student/my-progress')) ?>">View progress</a>
      </div>
    </div>
  </div>
  <div class="col-md-6">
    <div class="card shadow-sm h-100">
      <div class="card-body">
        <h5 class="card-title">Profile</h5>
        <p class="text-muted">Update your personal and licence details.</p>
        <a class="btn btn-outline-secondary" href="<?= e(url('/student/profile')) ?>">Edit profile</a>
      </div>
    </div>
  </div>
</div>
