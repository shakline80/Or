<?php
declare(strict_types=1);

namespace App\Tests;

use App\Database;
use PDO;
use PHPUnit\Framework\TestCase;

final class UserTest extends TestCase
{
    private PDO $pdo;

    protected function setUp(): void
    {
        $this->pdo = Database::pdo();
        $this->installSchema($this->pdo);
        $this->truncateAll($this->pdo, [
            'students','instructors','users'
        ]);
    }

    public function testCreateStudentUserAndStudentRow(): void
    {
        $hash = password_hash('Secret123!', PASSWORD_DEFAULT);

        $u = $this->pdo->prepare('
            INSERT INTO users (first_name,last_name,email,password_hash,user_type,created_at,updated_at)
            VALUES (:f,:l,:e,:p,"student",CURRENT_TIMESTAMP,CURRENT_TIMESTAMP)
        ');
        $u->execute([':f'=>'Alice',':l'=>'Nguyen',':e'=>'alice@example.com',':p'=>$hash]);
        $uid = (int)$this->pdo->lastInsertId();
        $this->assertGreaterThan(0, $uid);

        $s = $this->pdo->prepare('
            INSERT INTO students (user_id,license_number,license_status,created_at,updated_at)
            VALUES (:uid,"L-200","learner",CURRENT_TIMESTAMP,CURRENT_TIMESTAMP)
        ');
        $s->execute([':uid'=>$uid]);
        $sid = (int)$this->pdo->lastInsertId();
        $this->assertGreaterThan(0, $sid);

        $email = (string)$this->pdo->query("SELECT email FROM users WHERE user_id={$uid}")->fetchColumn();
        $this->assertSame('alice@example.com', $email);
        $ph = (string)$this->pdo->query("SELECT password_hash FROM users WHERE user_id={$uid}")->fetchColumn();
        $this->assertTrue(password_verify('Secret123!', $ph));
    }

    public function testUniqueEmailConstraint(): void
    {
        $this->pdo->prepare('
            INSERT INTO users (first_name,last_name,email,password_hash,user_type,created_at,updated_at)
            VALUES ("Bob","Lee","bob@example.com","x","student",CURRENT_TIMESTAMP,CURRENT_TIMESTAMP)
        ')->execute();

        $this->expectException(\PDOException::class);
        $this->pdo->prepare('
            INSERT INTO users (first_name,last_name,email,password_hash,user_type,created_at,updated_at)
            VALUES ("Bobby","Li","bob@example.com","y","instructor",CURRENT_TIMESTAMP,CURRENT_TIMESTAMP)
        ')->execute();
    }

    public function testCreateInstructorUserAndRow(): void
    {
        $this->pdo->prepare('
            INSERT INTO users (first_name,last_name,email,password_hash,user_type,created_at,updated_at)
            VALUES ("Ian","Wong","ian@example.com","h","instructor",CURRENT_TIMESTAMP,CURRENT_TIMESTAMP)
        ')->execute();
        $uid = (int)$this->pdo->lastInsertId();

        $this->pdo->prepare('
            INSERT INTO instructors (user_id,status,created_at,updated_at)
            VALUES (:uid,"active",CURRENT_TIMESTAMP,CURRENT_TIMESTAMP)
        ')->execute([':uid'=>$uid]);

        $count = (int)$this->pdo->query("SELECT COUNT(*) FROM instructors WHERE user_id={$uid}")->fetchColumn();
        $this->assertSame(1, $count);
    }

    /* ----------------- schema + helpers ----------------- */

    private function installSchema(PDO $pdo): void
    {
        $driver   = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $idType   = $driver === 'sqlite' ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY';
        $tsType   = $driver === 'sqlite' ? 'TEXT' : 'DATETIME';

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
