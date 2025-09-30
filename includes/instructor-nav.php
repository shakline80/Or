<?php
declare(strict_types=1);

/**
 * Renders the instructor section navigation.
 * Usage:
 *   require_once __DIR__ . '/../../includes/instructor-nav.php';
 *   instructor_nav('schedule'); // or 'dashboard','student-progress','lesson-notes','availability'
 */
if (!function_exists('instructor_nav')) {
    function instructor_nav(string $active = ''): void {
        if (!function_exists('e')) { function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); } }
        if (!function_exists('url')) { function url(string $p='/'){ $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off') ? 'https' : 'http'; $host=$_SERVER['HTTP_HOST']??'localhost'; return $scheme.'://'.$host.'/'.ltrim($p,'/'); } }

        $items = [
            'dashboard'       => ['label' => 'Dashboard',       'href' => url('/instructor/dashboard')],
            'schedule'        => ['label' => 'My Schedule',     'href' => url('/instructor/my-schedule')],
            'student-progress'=> ['label' => 'Student Progress', 'href' => url('/instructor/student-progress')],
            'lesson-notes'    => ['label' => 'Lesson Notes',    'href' => url('/instructor/lesson-notes')],
            'availability'    => ['label' => 'Availability',    'href' => url('/instructor/availability')],
        ];
        echo '<ul class="nav nav-pills mb-3">';
        foreach ($items as $key => $it) {
            $cls = $key === $active ? 'nav-link active' : 'nav-link';
            echo '<li class="nav-item"><a class="' . e($cls) . '" href="' . e($it['href']) . '">' . e($it['label']) . '</a></li>';
        }
        echo '</ul>';
    }
}
