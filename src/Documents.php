<?php

declare(strict_types=1);

namespace SmartSetter;

final class Documents
{
    public const KINDS = [
        'curriculum' => 'Curriculum',
        'sample_paper' => 'Sample paper',
    ];

    /**
     * @param list<string> $courseCodes limit to these courses
     * @return list<array<string,mixed>>
     */
    public static function listFor(array $courseCodes, string $courseFilter = '', string $kindFilter = ''): array
    {
        if (!$courseCodes) {
            return [];
        }
        $marks = implode(',', array_fill(0, count($courseCodes), '?'));
        $where = ["d.course_code IN ({$marks})"];
        $params = $courseCodes;
        if ($courseFilter !== '') {
            $where[] = 'd.course_code = ?';
            $params[] = $courseFilter;
        }
        if (isset(self::KINDS[$kindFilter])) {
            $where[] = 'd.kind = ?';
            $params[] = $kindFilter;
        }
        return Database::all(
            'SELECT d.*, c.name AS course_name
               FROM documents d JOIN courses c ON c.code = d.course_code
              WHERE ' . implode(' AND ', $where) . '
              ORDER BY d.created_at DESC, d.id DESC',
            $params
        );
    }

    /** @return array<string,mixed>|null */
    public static function find(int $id): ?array
    {
        return Database::one('SELECT * FROM documents WHERE id = ?', [$id]);
    }

    /** @param array{stored_name:string,original_name:string,mime:string,size:int} $file */
    public static function create(string $course, string $kind, string $title, array $file, int $uploadedBy): int
    {
        return Database::insert(
            'INSERT INTO documents (course_code, kind, title, stored_name, original_name, mime, size_bytes, uploaded_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$course, $kind, $title, $file['stored_name'], $file['original_name'], $file['mime'], $file['size'], $uploadedBy]
        );
    }

    public static function delete(int $id): void
    {
        $doc = self::find($id);
        if ($doc) {
            Uploads::delete('documents/' . $doc['stored_name']);
            Database::run('DELETE FROM documents WHERE id = ?', [$id]);
        }
    }
}
