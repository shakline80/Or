<?php
declare(strict_types=1);

namespace App\Tests;

use App\Database;
use PDO;
use PHPUnit\Framework\TestCase;

final class DatabaseTest extends TestCase
{
    private static ?PDO $pdo = null;

    public static function setUpBeforeClass(): void
    {
        self::$pdo = Database::pdo();
        self::installSchema(self::$pdo);
    }

    protected function setUp(): void
    {
        self::truncateAll(self::$pdo, [
            'notifications','payments','invoices','lessons',
            'bookings','vehicles','courses','students','instructors','users'
        ]);
    }

    public function testPdoConnectionReturnsPdo(): void
    {
        $pdo = Database::pdo();
        $this->assertInstanceOf(PDO::class, $pdo);
    }

    public function testCanCreateAndReadUser(): void
    {
        $sql = 'INSERT INTO users (first_name,last_name,email,password_hash,user_type,created_at,updated_at)
                VALUES ("Test","User","test@example.com","hash","student",CURRENT_TIMESTAMP,CURRENT_TIMESTAMP)';
        self::$pdo->exec($sql);

        $count = (int) self::$pdo->query("SELECT COUNT(*) FROM users WHERE email='test@example.com'")->fetchColumn();
        $this->assertSame(1, $count);
    }

    /* ----------------- helpers ----------------- */

    private static function installSchema(PDO $pdo): void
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

    private static function truncateAll(PDO $pdo, array $tables): void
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
