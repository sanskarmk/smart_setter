<?php

declare(strict_types=1);

namespace SmartSetter;

final class Courses
{
    /** @return list<array{code:string,name:string}> */
    public static function all(): array
    {
        return Database::all('SELECT code, name FROM courses ORDER BY code');
    }

    /** @return array{code:string,name:string}|null */
    public static function find(string $code): ?array
    {
        return Database::one('SELECT code, name FROM courses WHERE code = ?', [$code]);
    }

    /**
     * Courses with slot and question counts for the admin overview.
     *
     * @return list<array<string,mixed>>
     */
    public static function withStats(): array
    {
        return Database::all(
            'SELECT c.code, c.name,
                    (SELECT COUNT(*) FROM blueprint_slots b WHERE b.course_code = c.code) AS slots,
                    (SELECT COUNT(*) FROM questions q WHERE q.course_code = c.code) AS questions,
                    (SELECT COUNT(*) FROM questions q WHERE q.course_code = c.code AND q.is_used = 0) AS available
               FROM courses c
              ORDER BY c.code'
        );
    }

    /** @return list<string> validation errors */
    public static function create(string $code, string $name): array
    {
        $code = strtolower(trim($code));
        $name = trim($name);
        $errors = [];
        if (!preg_match('/^[a-z0-9_]{3,20}$/', $code)) {
            $errors[] = 'Course code must be 3-20 characters: lowercase letters, numbers or underscore.';
        }
        if ($name === '' || mb_strlen($name) > 120) {
            $errors[] = 'Enter a course name (up to 120 characters).';
        }
        if (!$errors && self::find($code)) {
            $errors[] = 'A course with that code already exists.';
        }
        if (!$errors) {
            Database::run('INSERT INTO courses (code, name) VALUES (?, ?)', [$code, $name]);
        }
        return $errors;
    }

    public static function delete(string $code): void
    {
        foreach (Database::all('SELECT image_path FROM questions WHERE course_code = ? AND image_path IS NOT NULL', [$code]) as $row) {
            Uploads::delete((string) $row['image_path']);
        }
        foreach (Database::all('SELECT stored_name FROM documents WHERE course_code = ?', [$code]) as $row) {
            Uploads::delete('documents/' . $row['stored_name']);
        }
        Database::run('DELETE FROM courses WHERE code = ?', [$code]);
    }

    /* ---- blueprint ---------------------------------------------------- */

    /** @return list<array{position:int,unit:int,level:string,marks:int}> */
    public static function blueprint(string $code): array
    {
        $rows = Database::all(
            'SELECT position, unit, level, marks FROM blueprint_slots WHERE course_code = ? ORDER BY position',
            [$code]
        );
        return array_map(static fn(array $r): array => [
            'position' => (int) $r['position'],
            'unit' => (int) $r['unit'],
            'level' => (string) $r['level'],
            'marks' => (int) $r['marks'],
        ], $rows);
    }

    /** "2R2,3R2,..." for the editor textarea. */
    public static function blueprintText(string $code): string
    {
        return implode(', ', array_map(
            static fn(array $s): string => Taxonomy::tag($s['unit'], $s['level'], $s['marks']),
            self::blueprint($code)
        ));
    }

    /**
     * Replaces the blueprint from a comma/space separated list of tags.
     *
     * @return list<string> validation errors
     */
    public static function saveBlueprint(string $code, string $text): array
    {
        $parts = preg_split('/[\s,;]+/', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $slots = [];
        $errors = [];
        foreach ($parts as $i => $part) {
            $parsed = Taxonomy::parseTag($part);
            if (!$parsed) {
                $errors[] = 'Invalid tag "' . $part . '" at position ' . ($i + 1) . '. Use unit 1-6, level R/U/A and marks 2/4/6, e.g. 2R4.';
                continue;
            }
            $slots[] = $parsed;
        }
        if (!$slots && !$errors) {
            $errors[] = 'Enter at least one slot.';
        }
        if ($errors) {
            return array_slice($errors, 0, 5);
        }
        Database::transaction(static function () use ($code, $slots): void {
            Database::run('DELETE FROM blueprint_slots WHERE course_code = ?', [$code]);
            foreach ($slots as $i => $s) {
                Database::run(
                    'INSERT INTO blueprint_slots (course_code, position, unit, level, marks) VALUES (?, ?, ?, ?, ?)',
                    [$code, $i + 1, $s['unit'], $s['level'], $s['marks']]
                );
            }
        });
        return [];
    }

    public static function resetUsed(string $code): int
    {
        return Database::run('UPDATE questions SET is_used = 0 WHERE course_code = ?', [$code]);
    }
}
