<?php

declare(strict_types=1);

namespace SmartSetter;

final class Auth
{
    /** @var array<string,mixed>|null|false */
    private static array|null|false $user = false;

    public static function attempt(string $username, string $password): bool
    {
        $user = Users::findByUsername($username);
        // Always run a hash check so response time doesn't reveal valid usernames.
        $hash = $user['password_hash'] ?? '$2y$10$usesomesillystringforsaltusesomesillystringforsaltuseso';
        $ok = password_verify($password, $hash);
        if (!$user || !$ok) {
            return false;
        }
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        self::$user = false;
        return true;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        session_regenerate_id(true); // new id, old session data is discarded
        self::$user = null;
    }

    /** @return array{id:int,username:string,role:string}|null */
    public static function user(): ?array
    {
        if (self::$user === false) {
            self::$user = null;
            $id = $_SESSION['user_id'] ?? null;
            if (is_int($id)) {
                $row = Users::find($id);
                if ($row) {
                    self::$user = [
                        'id' => (int) $row['id'],
                        'username' => (string) $row['username'],
                        'role' => (string) $row['role'],
                    ];
                }
            }
        }
        return self::$user;
    }

    public static function isAdmin(): bool
    {
        return (self::user()['role'] ?? '') === 'admin';
    }

    /** @return array{id:int,username:string,role:string} */
    public static function requireLogin(): array
    {
        $user = self::user();
        if (!$user) {
            redirect('login.php');
        }
        return $user;
    }

    /** @return array{id:int,username:string,role:string} */
    public static function requireAdmin(): array
    {
        $user = self::requireLogin();
        if ($user['role'] !== 'admin') {
            http_response_code(403);
            exit('Admins only.');
        }
        return $user;
    }

    /**
     * Courses the current user may work with: all for admins,
     * only the allotted ones for faculty.
     *
     * @return list<array{code:string,name:string}>
     */
    public static function courses(): array
    {
        $user = self::requireLogin();
        if ($user['role'] === 'admin') {
            return Courses::all();
        }
        return Database::all(
            'SELECT c.code, c.name FROM courses c
               JOIN user_courses uc ON uc.course_code = c.code
              WHERE uc.user_id = ?
              ORDER BY c.code',
            [$user['id']]
        );
    }

    public static function canAccessCourse(string $code): bool
    {
        foreach (self::courses() as $course) {
            if ($course['code'] === $code) {
                return true;
            }
        }
        return false;
    }

    /** Stops the request with 403 unless the user may access this course. */
    public static function requireCourse(string $code): void
    {
        if (!self::canAccessCourse($code)) {
            http_response_code(403);
            exit('You do not have access to this course.');
        }
    }
}
