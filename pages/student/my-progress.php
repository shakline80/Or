<?php
declare(strict_types=1);

use App\Auth;
use App\Database;

$pageTitle = 'My Progress • Origin Driving School';

// Guard
if (!Auth::check() || (Auth::user()['role'] ?? '') !== 'student') {
    flash_set('error', 'Please sign in as a student.');
    redirect('/auth/login');
}

$user = Auth::user();
$progress = [];
try {
    // Example: derive progress from completed lessons count
    $pdo = Database::pdo();
    $stmt = $pdo->prepare('SELECT COUNT(*) AS completed FROM lessons WHERE student_id = :sid AND status = "completed"');
    $stmt->execute(['sid' => (int)$user['id']]);
    $progress = $stmt->fetch(PDO::FETCH_ASSOC) ?: ['completed' => 0];
} catch (\Throwable $e) { $progress = ['completed' => 0]; }
?>
<h1 class="mb-3">My Progress</h1>
<p class="text-muted">Completed lessons: <strong><?= e((string)($progress['completed'] ?? 0)) ?></strong></p>
<p class="text-muted">More detailed milestone tracking can be added here.</p>
