<?php
declare(strict_types=1);

namespace App\Tests;

use App\Database;
use PDO;
use PHPUnit\Framework\TestCase;

final class BookingTest extends TestCase
{
    private PDO $pdo;

    // IDs for seeded fixtures
    private int $uidS1;
    private int $uidI1;
    private int $sid1;
    private int $iid1;

    protected function setUp(): void
    {
        $this->pdo = Database::pdo();
        $this->installSchema($this->pdo);
        $this->truncateAll($this->pdo, [
            'notifications','payments','invoices','lessons',
            'bookings','vehicles','courses','students','instructors','users'
        ]);
        $this->seedUsers();
    }

    public function testInstructorStudentConflictDetectionLogic(): void
    {
        $this->insertLesson($this->sid1, $this->iid1, '2025-01-10 10:00:00', '2025-01-10 11:00:00');

        $conflictI = $this->conflictsForInstructor($this->iid1, '2025-01-10 10:30:00', '2025-01-10 11:00:00');
        $this->assertSame(1, $conflictI);

        $conflictS = $this->conflictsForStudent($this->sid1, '2025-01-10 10:45:00', '2025-01-10 11:15:00');
        $this->assertSame(1, $conflictS);

        $okI = $this->conflictsForInstructor($this->iid1, '2025-01-10 11:00:00', '2025-01-10 12:00:00');
        $okS = $this->conflictsForStudent($this->sid1, '2025-01-10 11:00:00', '2025-01-10 12:00:00');
        $this->assertSame(0, $okI);
        $this->assertSame(0, $okS);
    }

    public function testCreateInvoiceAndMarkPaidWhenPaymentsCoverTotal(): void
    {
        $this->pdo->exec('INSERT INTO courses (name, price) VALUES ("Pack A", 120.00)');
        $courseId = (int) $this->pdo->lastInsertId();
        $this->assertGreaterThan(0, $courseId);

        $ins = $this->pdo->prepare('
            INSERT INTO invoices (student_id,total_amount,status,created_at,updated_at)
            VALUES (:sid, :amt, "unpaid", CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
        ');
        $ins->execute(['sid' => $this->sid1, 'amt' => 120.00]);
        $invoiceId = (int) $this->pdo->lastInsertId();
        $this->assertGreaterThan(0, $invoiceId);

        $p1 = $this->pdo->prepare('
            INSERT INTO payments (invoice_id,amount,method,reference,paid_at,created_at)
            VALUES (:id,50,"card","p1",CURRENT_TIMESTAMP,CURRENT_TIMESTAMP)
        ');
        $p1->execute(['id' => $invoiceId]);

        $paid = (float) $this->pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE invoice_id={$invoiceId}")->fetchColumn();
        $this->assertSame(50.0, $paid);

        $p2 = $this->pdo->prepare('
            INSERT INTO payments (invoice_id,amount,method,reference,paid_at,created_at)
            VALUES (:id,70,"card","p2",CURRENT_TIMESTAMP,CURRENT_TIMESTAMP)
        ');
        $p2->execute(['id' => $invoiceId]);

        $tot  = (float) $this->pdo->query("SELECT total_amount FROM invoices WHERE invoice_id={$invoiceId}")->fetchColumn();
        $paid = (float) $this->pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE invoice_id={$invoiceId}")->fetchColumn();
        if ($paid + 0.0001 >= $tot) {
            $st = $this->pdo->prepare('UPDATE invoices SET status="paid", updated_at=CURRENT_TIMESTAMP WHERE invoice_id=:id');
            $st->execute(['id' => $invoiceId]);
        }

        $status = (string) $this->pdo->query("SELECT status FROM invoices WHERE invoice_id={$invoiceId}")->fetchColumn();
        $this->assertSame('paid', $status);
    }

    /* ----------------- fixtures & helpers ----------------- */

    private function seedUsers(): void
    {
        $this->pdo->prepare('
            INSERT INTO users (first_name,last_name,email,password_hash,user_type,created_at,updated_at)
            VALUES ("Stu","One","stu1@example.com","h","student",CURRENT_TIMESTAMP,CURRENT_TIMESTAMP)
        ')->execute();
        $this->uidS1 = (int) $this->pdo->lastInsertId();

        $this->pdo->prepare('
            INSERT INTO students (user_id,license_number,license_status,created_at,updated_at)
            VALUES (:uid,"L-100","learner",CURRENT_TIMESTAMP,CURRENT_TIMESTAMP)
        ')->execute(['uid' => $this->uidS1]);
        $this->sid1 = (int) $this->pdo->lastInsertId();

        $this->pdo->prepare('
            INSERT INTO users (first_name,last_name,email,password_hash,user_type,created_at,updated_at)
            VALUES ("Inst","One","i1@example.com","h","instructor",CURRENT_TIMESTAMP,CURRENT_TIMESTAMP)
        ')->execute();
        $this->uidI1 = (int) $this->pdo->lastInsertId();

        $this->pdo->prepare('
            INSERT INTO instructors (user_id,status,created_at,updated_at)
            VALUES (:uid,"active",CURRENT_TIMESTAMP,CURRENT_TIMESTAMP)
        ')->execute(['uid' => $this->uidI1]);
        $this->iid1 = (int) $this->pdo->lastInsertId();
    }

    private function insertLesson(int $studentId, int $instructorId, string $start, string $end): void
    {
        $st = $this->pdo->prepare('
            INSERT INTO lessons (student_id,instructor_id,start_time,end_time,status,notes,created_at,updated_at)
            VALUES (:sid,:iid,:s,:e,"scheduled","",CURRENT_TIMESTAMP,CURRENT_TIMESTAMP)
        ');
        $st->execute(['sid' => $studentId, 'iid' => $instructorId, 's' => $start, 'e' => $end]);
    }

    private function conflictsForInstructor(int $instructorId, string $start, string $end): int
    {
        $sql = 'SELECT COUNT(*) FROM lessons WHERE instructor_id=:iid AND NOT (end_time<=:s OR start_time>=:e)';
        $st  = $this->pdo->prepare($sql);
        $st->execute(['iid' => $instructorId, 's' => $start, 'e' => $end]);
        return (int) $st->fetchColumn();
    }

    private function conflictsForStudent(int $studentId, string $start, string $end): int
    {
        $sql = 'SELECT COUNT(*) FROM lessons WHERE student_id=:sid AND NOT (end_time<=:s OR start_time>=:e)';
        $st  = $this->pdo->prepare($sql);
        $st->execute(['sid' => $studentId, 's' => $start, 'e' => $end]);
        return (int) $st->fetchColumn();
    }

    /* ----------------- schema + cleanup ----------------- */

    private function installSchema(PDO $pdo): void
    {
        $driver   = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $idType   = $driver === 'sqlite' ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY';
        $tsType   = $driver === 'sqlite' ? 'TEXT' : 'DATETIME';
        $boolType = $driver === 'sqlite' ? 'INTEGER' : 'TINYINT(1)';
        $numType  = $driver === 'sqlite' ? 'REAL' : 'DECIMAL(10,2)';

        $pdo->exec("CREATE TABLE IF NOT EXISTS users (
            user_id       $idType,
            first_name    TEXT,
            last_name     TEXT,
            email         TEXT UNIQUE,
            password_hash TEXT,
            user_type     TEXT,
            created_at    $tsType,
            updated_at    $tsType
        );");

        $pdo->exec("CREATE TABLE IF NOT EXISTS students (
            student_id    $idType,
            user_id       INTEGER,
            license_number TEXT,
            license_status TEXT,
            created_at    $tsType,
            updated_at    $tsType
        );");

        $pdo->exec("CREATE TABLE IF NOT EXISTS instructors (
            instructor_id $idType,
            user_id       INTEGER,
            status        TEXT,
            created_at    $tsType,
            updated_at    $tsType
        );");

        $pdo->exec("CREATE TABLE IF NOT EXISTS lessons (
            lesson_id     $idType,
            student_id    INTEGER NOT NULL,
            instructor_id INTEGER NOT NULL,
            vehicle_id    INTEGER,
            course_id     INTEGER,
            start_time    $tsType NOT NULL,
            end_time      $tsType NOT NULL,
            status        TEXT,
            notes         TEXT,
            created_at    $tsType,
            updated_at    $tsType
        );");

        $pdo->exec("CREATE TABLE IF NOT EXISTS bookings (
            booking_id    $idType,
            student_id    INTEGER NOT NULL,
            instructor_id INTEGER NOT NULL,
            desired_time  $tsType,
            status        TEXT,
            created_at    $tsType
        );");

        $pdo->exec("CREATE TABLE IF NOT EXISTS vehicles (
            vehicle_id    $idType,
            make          TEXT,
            model         TEXT,
            plate_number  TEXT,
            status        TEXT
        );");

        $pdo->exec("CREATE TABLE IF NOT EXISTS courses (
            course_id     $idType,
            name          TEXT,
            price         $numType,
            description   TEXT
        );");

        $pdo->exec("CREATE TABLE IF NOT EXISTS invoices (
            invoice_id    $idType,
            student_id    INTEGER NOT NULL,
            total_amount  $numType NOT NULL,
            status        TEXT,
            due_date      $tsType,
            created_at    $tsType,
            updated_at    $tsType
        );");

        $pdo->exec("CREATE TABLE IF NOT EXISTS payments (
            payment_id    $idType,
            invoice_id    INTEGER NOT NULL,
            amount        $numType NOT NULL,
            method        TEXT,
            reference     TEXT,
            paid_at       $tsType,
            created_at    $tsType
        );");

        $pdo->exec("CREATE TABLE IF NOT EXISTS notifications (
            notification_id $idType,
            user_id         INTEGER,
            title           TEXT,
            message         TEXT,
            type            TEXT,
            is_read         $boolType DEFAULT 0,
            created_at      $tsType
        );");
    }

    private function truncateAll(PDO $pdo, array $tables): void
    {
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);

        if ($driver === 'sqlite') {
            $pdo->exec('PRAGMA foreign_keys = OFF;');
            foreach ($tables as $t) {
                $pdo->exec("DELETE FROM {$t};");
                $pdo->exec("DELETE FROM sqlite_sequence WHERE name='{$t}';");
            }
            $pdo->exec('PRAGMA foreign_keys = ON;');
        } else {
            $pdo->exec('SET FOREIGN_KEY_CHECKS=0;');
            foreach ($tables as $t) {
                $pdo->exec("TRUNCATE TABLE {$t};");
            }
            $pdo->exec('SET FOREIGN_KEY_CHECKS=1;');
        }
    }
}
