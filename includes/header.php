<?php
declare(strict_types=1);

/**
 * Global header.
 * Loads session + helpers, defines $pageTitle default,
 * outputs <head> and site navbar with logo.
 */

require_once __DIR__ . '/session.php';
require_once __DIR__ . '/functions.php';

$pageTitle = $pageTitle ?? 'Origin Driving School';
$u = auth_user();
$role = auth_role();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?></title>

  <!-- Favicon (optional) -->
  <link rel="icon" type="image/png" href="<?= e(asset('/images/logo.png')) ?>">

  <!-- CSS -->
  <link rel="stylesheet" href="<?= e(asset('/css/bootstrap.min.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('/css/style.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('/css/dashboard.css')) ?>">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container">
    <a class="navbar-brand d-flex align-items-center" href="<?= e(url('/')) ?>">
      <img src="<?= e(asset('/images/logo.png')) ?>" alt="Origin Driving School" width="36" height="36" class="me-2">
      <span>Origin Driving School</span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#topNav" aria-controls="topNav" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div id="topNav" class="collapse navbar-collapse">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item"><a class="nav-link" href="<?= e(url('/')) ?>">Home</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= e(url('/public/courses')) ?>">Courses</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= e(url('/public/contact')) ?>">Contact</a></li>

        <?php if ($u): ?>
          <?php if ($role === 'admin'): ?>
            <li class="nav-item"><a class="nav-link" href="<?= e(url('/admin/dashboard')) ?>">Admin</a></li>
          <?php elseif ($role === 'staff'): ?>
            <li class="nav-item"><a class="nav-link" href="<?= e(url('/staff/dashboard')) ?>">Staff</a></li>
          <?php elseif ($role === 'instructor'): ?>
            <li class="nav-item"><a class="nav-link" href<?= '="' . e(url('/instructor/dashboard')) . '"' ?>>Instructor</a></li>
          <?php else: ?>
            <li class="nav-item"><a class="nav-link" href="<?= e(url('/student/dashboard')) ?>">Student</a></li>
          <?php endif; ?>
          <li class="nav-item"><a class="nav-link" href="<?= e(url('/auth/logout')) ?>">Sign out</a></li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link" href="<?= e(url('/auth/login')) ?>">Sign in</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= e(url('/auth/register')) ?>">Register</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>

<main class="container py-3">
  <?php flash_render(); ?>
