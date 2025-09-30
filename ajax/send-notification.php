<?php
declare(strict_types=1);

use App\Database;

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

try {
    if (!function_exists('csrf_check') || !csrf_check($_POST['_token'] ?? '')) {
        echo json_encode(['ok' => false, 'message' => 'Invalid request (CSRF).']); exit;
    }

    $name = trim((string)($_POST['name'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $subject = trim((string)($_POST['subject'] ?? ''));
    $message = trim((string)($_POST['message'] ?? ''));

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $subject === '' || $message === '') {
        echo json_encode(['ok' => false, 'message' => 'Please complete all fields with a valid email.']); exit;
    }

    // Optional: store as notification to admins (if table exists)
    try {
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('INSERT INTO notifications (user_id, title, message, type, is_read, created_at)
                               VALUES (NULL, :title, :msg, "contact", 0, NOW())');
        $stmt->execute([
            ':title' => $subject . ' — from ' . $name . ' <' . $email . '>',
            ':msg'   => $message,
        ]);
    } catch (Throwable $inner) {
        // If notifications table not present, just log to file
        if (function_exists('log_exception')) { log_exception($inner, 'send-notification insert'); }
    }

    if (function_exists('log_access')) {
        log_access("contact message from {$name} <{$email}>: {$subject}");
    }
    echo json_encode(['ok' => true, 'message' => 'Thanks! We will get back to you shortly.']);
} catch (Throwable $e) {
    if (function_exists('log_exception')) { log_exception($e, 'ajax/send-notification'); }
    echo json_encode(['ok' => false, 'message' => 'Server error. Please try again later.']);
}
