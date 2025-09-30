<?php
declare(strict_types=1);

namespace App;

use PDO;

final class User
{
    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM users WHERE user_id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public static function findByEmail(string $email): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM users WHERE email = :email');
        $stmt->execute(['email' => $email]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public static function all(int $limit = 50, int $offset = 0): array
    {
        $sql = 'SELECT * FROM users ORDER BY user_id DESC LIMIT :lim OFFSET :off';
        $stmt = Database::pdo()->prepare($sql);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public static function create(array $data): int
    {
        $sql = 'INSERT INTO users (email, password, first_name, last_name, phone, address, date_of_birth, user_type, status, created_at)
                VALUES (:email, :password, :first_name, :last_name, :phone, :address, :dob, :user_type, :status, NOW())';
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute([
            'email'     => $data['email'],
            // Ensure the controller/form hashed it, else hash here:
            'password'  => password_get_info($data['password'])['algo'] ? $data['password'] : password_hash($data['password'], PASSWORD_DEFAULT),
            'first_name'=> $data['first_name'] ?? '',
            'last_name' => $data['last_name'] ?? '',
            'phone'     => $data['phone'] ?? null,
            'address'   => $data['address'] ?? null,
            'dob'       => $data['date_of_birth'] ?? null,
            'user_type' => $data['user_type'] ?? 'student',
            'status'    => $data['status'] ?? 'active',
        ]);
        return (int)Database::pdo()->lastInsertId();
    }

    public static function update(int $id, array $data): bool
    {
        $fields = [
            'email' => ':email',
            'first_name' => ':first_name',
            'last_name' => ':last_name',
            'phone' => ':phone',
            'address' => ':address',
            'date_of_birth' => ':dob',
            'user_type' => ':user_type',
            'status' => ':status',
        ];
        $set = [];
        foreach ($fields as $col => $param) { $set[] = "$col=$param"; }
        $sql = 'UPDATE users SET ' . implode(',', $set) . ', updated_at = NOW() WHERE user_id = :id';
        $stmt = Database::pdo()->prepare($sql);
        return $stmt->execute([
            'email'      => $data['email'],
            'first_name' => $data['first_name'] ?? '',
            'last_name'  => $data['last_name'] ?? '',
            'phone'      => $data['phone'] ?? null,
            'address'    => $data['address'] ?? null,
            'dob'        => $data['date_of_birth'] ?? null,
            'user_type'  => $data['user_type'] ?? 'student',
            'status'     => $data['status'] ?? 'active',
            'id'         => $id,
        ]);
    }

    public static function updatePassword(int $id, string $newPassword): bool
    {
        $stmt = Database::pdo()->prepare('UPDATE users SET password = :pw, updated_at = NOW() WHERE user_id = :id');
        return $stmt->execute([
            'pw' => password_hash($newPassword, PASSWORD_DEFAULT),
            'id' => $id,
        ]);
    }

    public static function delete(int $id): bool
    {
        $stmt = Database::pdo()->prepare('DELETE FROM users WHERE user_id = :id');
        return $stmt->execute(['id' => $id]);
    }
}
