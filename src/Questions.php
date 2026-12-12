<?php

declare(strict_types=1);

namespace SmartSetter;

final class Questions
{
    public const PER_PAGE = 20;

    /**
     * @param array{unit?:int,level?:string,marks?:int,q?:string,status?:string} $filters
     * @return array{rows:list<array<string,mixed>>,total:int}
     */
    public static function search(string $course, array $filters, int $page): array
    {
        [$where, $params] = self::where($course, $filters);
        $total = (int) Database::value("SELECT COUNT(*) FROM questions q WHERE {$where}", $params);
        $offset = max(0, ($page - 1) * self::PER_PAGE);
        $rows = Database::all(
            "SELECT q.*, u.username AS author
               FROM questions q
          LEFT JOIN users u ON u.id = q.author_id
              WHERE {$where}
              ORDER BY q.id DESC
              LIMIT " . self::PER_PAGE . " OFFSET {$offset}",
            $params
        );
        return ['rows' => $rows, 'total' => $total];
    }

    /**
     * @param array<string,mixed> $filters
     * @return array{0:string,1:list<mixed>}
     */
    private static function where(string $course, array $filters): array
    {
        $where = ['q.course_code = ?'];
        $params = [$course];
        if (!empty($filters['unit'])) {
            $where[] = 'q.unit = ?';
            $params[] = (int) $filters['unit'];
        }
        if (!empty($filters['level'])) {
            $where[] = 'q.level = ?';
            $params[] = (string) $filters['level'];
        }
        if (!empty($filters['marks'])) {
            $where[] = 'q.marks = ?';
            $params[] = (int) $filters['marks'];
        }
        if (($filters['status'] ?? '') === 'available') {
            $where[] = 'q.is_used = 0';
        } elseif (($filters['status'] ?? '') === 'used') {
            $where[] = 'q.is_used = 1';
        }
        if (($filters['q'] ?? '') !== '') {
            $where[] = 'LOWER(q.body) LIKE ?';
            $params[] = '%' . mb_strtolower((string) $filters['q']) . '%';
        }
        return [implode(' AND ', $where), $params];
    }

    /** @return array<string,mixed>|null */
    public static function find(int $id): ?array
    {
        return Database::one('SELECT * FROM questions WHERE id = ?', [$id]);
    }

    /**
     * Validates and normalises form input.
     *
     * @param array<string,mixed> $in
     * @return array{0:array<string,mixed>,1:list<string>} [clean values, errors]
     */
    public static function validate(array $in): array
    {
        $errors = [];
        $unit = (int) ($in['unit'] ?? 0);
        $level = strtoupper((string) ($in['level'] ?? ''));
        $marks = (int) ($in['marks'] ?? 0);
        $semester = ($in['semester'] ?? '') === '' ? null : (int) $in['semester'];
        $body = trim((string) ($in['body'] ?? ''));

        if (!in_array($unit, Taxonomy::UNITS, true)) {
            $errors[] = 'Choose a unit (1-6).';
        }
        if (!isset(Taxonomy::LEVELS[$level])) {
            $errors[] = 'Choose a level.';
        }
        if (!in_array($marks, Taxonomy::MARKS, true)) {
            $errors[] = 'Choose the marks (2, 4 or 6).';
        }
        if ($semester !== null && ($semester < 1 || $semester > 12)) {
            $errors[] = 'Semester must be between 1 and 12.';
        }
        if ($body === '') {
            $errors[] = 'Enter the question text.';
        } elseif (mb_strlen($body) > 2000) {
            $errors[] = 'The question is too long (limit 2000 characters).';
        }
        return [compact('unit', 'level', 'marks', 'semester', 'body'), $errors];
    }

    /** @param array<string,mixed> $v values from validate() */
    public static function create(string $course, array $v, ?string $imagePath, int $authorId): int
    {
        return Database::insert(
            'INSERT INTO questions (course_code, unit, level, marks, semester, body, image_path, author_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$course, $v['unit'], $v['level'], $v['marks'], $v['semester'], $v['body'], $imagePath, $authorId]
        );
    }

    /** @param array<string,mixed> $v */
    public static function update(int $id, array $v, ?string $newImagePath, bool $removeImage): void
    {
        $current = self::find($id);
        if (!$current) {
            return;
        }
        $image = $current['image_path'];
        if ($newImagePath !== null) {
            $image = $newImagePath;
        } elseif ($removeImage) {
            $image = null;
        }
        if ($image !== $current['image_path'] && $current['image_path']) {
            Uploads::delete((string) $current['image_path']);
        }
        Database::run(
            'UPDATE questions
                SET unit = ?, level = ?, marks = ?, semester = ?, body = ?, image_path = ?,
                    updated_at = CURRENT_TIMESTAMP
              WHERE id = ?',
            [$v['unit'], $v['level'], $v['marks'], $v['semester'], $v['body'], $image, $id]
        );
    }

    public static function delete(int $id): void
    {
        $q = self::find($id);
        if ($q && $q['image_path']) {
            Uploads::delete((string) $q['image_path']);
        }
        Database::run('DELETE FROM questions WHERE id = ?', [$id]);
    }

    public static function setUsed(int $id, bool $used): void
    {
        Database::run('UPDATE questions SET is_used = ? WHERE id = ?', [(int) $used, $id]);
    }

    /** @return array{total:int,available:int,courses:int} stats for the dashboard */
    public static function stats(): array
    {
        $courses = Auth::courses();
        if (!$courses) {
            return ['total' => 0, 'available' => 0, 'courses' => 0];
        }
        $marks = implode(',', array_fill(0, count($courses), '?'));
        $codes = array_column($courses, 'code');
        return [
            'total' => (int) Database::value("SELECT COUNT(*) FROM questions WHERE course_code IN ({$marks})", $codes),
            'available' => (int) Database::value("SELECT COUNT(*) FROM questions WHERE is_used = 0 AND course_code IN ({$marks})", $codes),
            'courses' => count($courses),
        ];
    }
}
