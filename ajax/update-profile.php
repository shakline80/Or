<?php
declare(strict_types=1);

use App\Database;

require __DIR__ . '/_bootstrap.php';

$u = require_role(['admin','staff','instructor','student']);
$r = request_data();

require_fields($r, ['user_id','first_name','last_name','email']);

$userId   = (int)$r['user_id'];
$first    = (string)$r['first_name'];
$last     = (string)$r['last_name'];
$phone    = (string)($r['phone'] ?? '');
$email    = (string)$r['email'];
$licenseN = (string)($r['license_number'] ?? '');
$licenseS = (string)($r['license_status'] ?? '');

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_fail('Invalid email', 'VALIDATION');
}

// Allow self, admin, staff
$role = $u['role'] ?? ($u['user_type'] ?? '');
$me   = (int)($u['id'] ?? $u['user_id'] ?? 0);
if (!in_array($role, ['admin','staff'], true) && $me !== $userId) {
    json_fail('Forbidden', 'FORBIDDEN', 403);
}

$pdo = Database::pdo();
$pdo->beginTransaction();

try {
    // Update users
    $st = $pdo->prepare('UPDATE users SET first_name=:fn,last_name=:ln,email=:em,phone=:ph,updated_at=NOW() WHERE user_id=:uid');
    $st->execute(['fn'=>$first,'ln'=>$last,'em'=>$email,'ph'=>$phone,'uid'=>$userId]);

    // Update student profile if exists and fields supplied
    if ($licenseN !== '' || $licenseS !== '') {
        $st = $pdo->prepare('SELECT student_id FROM students WHERE user_id=:uid LIMIT 1');
        $st->execute(['uid'=>$userId]);
        $sid = (int)($st->fetchColumn() ?: 0);

        if ($sid > 0) {
            $st2 = $pdo->prepare('UPDATE students SET
                license_number = COALESCE(NULLIF(:ln,""), license_number),
                license_status = COALESCE(NULLIF(:ls,""), license_status),
                updated_at = NOW()
                WHERE student_id=:sid');
            $st2->execute(['ln'=>$licenseN,'ls'=>$licenseS,'sid'=>$sid]);
        }
    }

    $pdo->commit();
    if (function_exists('log_access')) { log_access("profile updated user_id={$userId} by=" . $role); }
    json_ok(['user_id' => $userId]);
} catch (Throwable $e) {
    $pdo->rollBack();
    if (function_exists('log_exception')) { log_exception($e, 'update-profile'); }
    json_fail('Failed to update profile', 'SERVER_ERROR', 500);
}
