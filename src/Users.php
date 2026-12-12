<?php

declare(strict_types=1);

namespace SmartSetter;

final class Users
{
    /** @return list<array<string,mixed>> */
    public static function all(): array
    {
        return Database::all(
            'SELECT u.id, u.username, u.role, u.created_at,
                    (SELECT COUNT(*) FROM user_courses uc WHERE uc.user_id = u.id) AS course_count
               FROM users u
              ORDER BY u.username'
        );
    }

    /** @return array<string,mixed>|null */
    public static function find(int $id): ?array
    {
        return Database::one('SELECT id, username, role, password_hash FROM users WHERE id = ?', [$id]);
    }

    /** @return array<string,mixed>|null */
    public static function findByUsername(string $username): ?array
    {
        return Database::one('SELECT id, username, role, password_hash FROM users WHERE username = ?', [$username]);
    }

    /** @return list<string> */
    public static function courseCodes(int $userId): array
    {
        return array_column(
            Database::all('SELECT course_code FROM user_courses WHERE user_id = ? ORDER BY course_code', [$userId]),
            'course_code'
        );
    }

    /**
     * @param list<string> $courseCodes
     * @return list<string> validation errors (empty on success)
     */
    public static function create(string $username, string $password, string $role, array $courseCodes): array
    {
        $errors = self::validate($username, $password, $role, true);
        if (!$errors && self::findByUsername($username)) {
            $errors[] = 'That username is already taken.';
        }
        if ($errors) {
            return $errors;
        }
        Database::transaction(function () use ($username, $password, $role, $courseCodes): void {
            $id = Database::insert(
                'INSERT INTO users (username, password_hash, role) VALUES (?, ?, ?)',
                [$username, password_hash($password, PASSWORD_DEFAULT), $role]
            );
            self::setCourses($id, $courseCodes);
        });
        return [];
    }

    /**
     * @param list<string> $courseCodes
     * @return list<string>
     */
    public static function update(int $id, string $username, string $password, string $role, array $courseCodes): array
    {
        $errors = self::validate($username, $password, $role, false);
        $existing = self::findByUsername($username);
        if (!$errors && $existing && (int) $existing['id'] !== $id) {
            $errors[] = 'That username is already taken.';
        }
        if ($errors) {
            return $errors;
        }
        Database::transaction(function () use ($id, $username, $password, $role, $courseCodes): void {
            Database::run('UPDATE users SET username = ?, role = ? WHERE id = ?', [$username, $role, $id]);
            if ($password !== '') {
                Database::run('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $id]);
            }
            self::setCourses($id, $courseCodes);
        });
        return [];
    }

    public static function setPassword(int $id, string $password): void
    {
        Database::run('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $id]);
    }

    public static function delete(int $id): void
    {
        Database::run('DELETE FROM users WHERE id = ?', [$id]);
    }

    public static function adminCount(): int
    {
        return (int) Database::value("SELECT COUNT(*) FROM users WHERE role = 'admin'");
    }

    /** @param list<string> $courseCodes */
    private static function setCourses(int $userId, array $courseCodes): void
    {
        Database::run('DELETE FROM user_courses WHERE user_id = ?', [$userId]);
        foreach (array_unique($courseCodes) as $code) {
            if (Courses::find($code)) {
                Database::run('INSERT INTO user_courses (user_id, course_code) VALUES (?, ?)', [$userId, $code]);
            }
        }
    }

    /** @return list<string> */
    private static function validate(string $username, string $password, string $role, bool $passwordRequired): array
    {
        $errors = [];
        if (!preg_match('/^[A-Za-z0-9._-]{3,40}$/', $username)) {
            $errors[] = 'Username must be 3-40 characters: letters, numbers, dot, dash or underscore.';
        }
        if (($passwordRequired || $password !== '') && strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters.';
        }
        if (!in_array($role, ['admin', 'faculty'], true)) {
            $errors[] = 'Choose a valid role.';
        }
        return $errors;
    }
}
