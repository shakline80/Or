<?php
declare(strict_types=1);

/**
 * Reusable Instructor quick navigation.
 * Usage: require_once __DIR__ . '/../../includes/instructor-nav.php'; instructor_nav('<key>');
 * Keys: 'dashboard' | 'schedule' | 'progress' | 'notes' | 'availability'
 */
if (!function_exists('instructor_nav')) {
    function instructor_nav(string $active = ''): void
    {
        $is = static fn(string $k): string => $k === $active ? 'active' : '';
        $url = function (string $path): string { return function_exists('url') ? url($path) : $path; };
        $e   = function (?string $s): string { return function_exists('e') ? e((string)$s) : htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); };
        ?>
        <nav class="mb-3">
          <div class="btn-group flex-wrap" role="group" aria-label="Instructor navigation">
            <a class="btn btn-outline-secondary <?= $e($is('dashboard')) ?>" href="<?= $e($url('/instructor/dashboard')) ?>">Dashboard</a>
            <a class="btn btn-outline-secondary <?= $e($is('schedule')) ?>" href="<?= $e($url('/instructor/my-schedule')) ?>">My Schedule</a>
            <a class="btn btn-outline-secondary <?= $e($is('progress')) ?>" href="<?= $e($url('/instructor/student-progress')) ?>">Student Progress</a>
            <a class="btn btn-outline-secondary <?= $e($is('notes')) ?>" href="<?= $e($url('/instructor/lesson-notes')) ?>">Lesson Notes</a>
            <a class="btn btn-outline-secondary <?= $e($is('availability')) ?>" href="<?= $e($url('/instructor/availability')) ?>">Availability</a>
          </div>
        </nav>
        <?php
    }
}
