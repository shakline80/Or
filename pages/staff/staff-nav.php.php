<?php
declare(strict_types=1);

/**
 * Reusable Staff quick navigation.
 * Usage on a staff page (below the <h1>):
 *   require_once __DIR__ . '/../../includes/staff-nav.php';
 *   staff_nav('dashboard'); // or 'students','scheduling','invoicing','communications'
 */

if (!function_exists('staff_nav')) {
    function staff_nav(string $active = ''): void
    {
        $isActive = static fn(string $key): string => $key === $active ? 'active' : '';

        // Safe fallbacks if helpers aren't loaded yet
        $url = function (string $path): string {
            return function_exists('url') ? url($path) : $path;
        };
        $e = function (?string $s): string {
            return function_exists('e') ? e((string)$s) : htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
        };

        ?>
        <nav class="mb-3">
          <div class="btn-group flex-wrap" role="group" aria-label="Staff navigation">
            <a class="btn btn-outline-secondary <?= $e($isActive('dashboard')) ?>" href="<?= $e($url('/staff/dashboard')) ?>">Dashboard</a>
            <a class="btn btn-outline-secondary <?= $e($isActive('students')) ?>" href="<?= $e($url('/staff/student-management')) ?>">Student Management</a>
            <a class="btn btn-outline-secondary <?= $e($isActive('scheduling')) ?>" href="<?= $e($url('/staff/scheduling')) ?>">Scheduling</a>
            <a class="btn btn-outline-secondary <?= $e($isActive('invoicing')) ?>" href="<?= $e($url('/staff/invoicing')) ?>">Invoicing</a>
            <a class="btn btn-outline-secondary <?= $e($isActive('communications')) ?>" href="<?= $e($url('/staff/communications')) ?>">Communications</a>
          </div>
        </nav>
        <?php
    }
}
