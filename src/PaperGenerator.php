<?php

declare(strict_types=1);

namespace SmartSetter;

/**
 * Builds a question paper from a course blueprint.
 *
 * The blueprint is an ordered list of slots (unit + level + marks). For each
 * slot one question with the same tag is drawn at random from the questions
 * that have not been used in an earlier paper. Slots are then grouped into
 * numbered questions (Q.1, Q.2, ...) following LAYOUT:
 *
 *   2-mark slots: groups of 7, attempt any 5     -> 10 marks
 *   4-mark slots: groups of 5, attempt any 3     -> 12 marks
 *   6-mark slots: groups of 3, attempt any 2     -> 12 marks
 *
 * With the usual 28-slot blueprint that is Q.1 .. Q.6 for 70 marks.
 */
final class PaperGenerator
{
    /** marks per slot => [slots per numbered question, how many the student attempts] */
    public const LAYOUT = [
        2 => ['group' => 7, 'attempt' => 5],
        4 => ['group' => 5, 'attempt' => 3],
        6 => ['group' => 3, 'attempt' => 2],
    ];

    /**
     * @return array{
     *   course:array{code:string,name:string},
     *   sections:list<array{number:int,attempt:int,marks_each:int,total:int,questions:list<array<string,mixed>>}>,
     *   max_marks:int,
     *   question_count:int
     * }
     * @throws PaperException
     */
    public static function generate(string $courseCode, bool $markUsed): array
    {
        $course = Courses::find($courseCode)
            ?? throw new PaperException('That course does not exist.');
        $slots = Courses::blueprint($courseCode);
        if (!$slots) {
            throw new PaperException('This course has no blueprint yet. An admin needs to define one first.');
        }

        $picked = self::pick($courseCode, $slots);

        $sections = [];
        $number = 0;
        foreach (self::chunk($slots) as $group) {
            $number++;
            $marksEach = $group[0]['marks'];
            $rule = self::LAYOUT[$marksEach];
            $attempt = min($rule['attempt'], count($group));
            $sections[] = [
                'number' => $number,
                'attempt' => $attempt,
                'marks_each' => $marksEach,
                'total' => $attempt * $marksEach,
                'questions' => array_map(static fn(array $s): array => $picked[$s['position']], $group),
            ];
        }

        if ($markUsed) {
            $ids = array_map(static fn(array $q): int => (int) $q['id'], $picked);
            Database::transaction(static function () use ($ids): void {
                foreach ($ids as $id) {
                    Questions::setUsed($id, true);
                }
            });
        }

        return [
            'course' => $course,
            'sections' => $sections,
            'max_marks' => array_sum(array_column($sections, 'total')),
            'question_count' => count($picked),
        ];
    }

    /**
     * Shows how a blueprint will be laid out, without touching any questions.
     *
     * @param list<array{position:int,unit:int,level:string,marks:int}> $slots
     * @return array{sections:list<array{number:int,slots:int,attempt:int,marks_each:int,total:int,complete:bool}>,max_marks:int,complete:bool}
     */
    public static function preview(array $slots): array
    {
        $sections = [];
        foreach (self::chunk($slots) as $i => $group) {
            $marks = $group[0]['marks'];
            $rule = self::LAYOUT[$marks];
            $attempt = min($rule['attempt'], count($group));
            $sections[] = [
                'number' => $i + 1,
                'slots' => count($group),
                'attempt' => $attempt,
                'marks_each' => $marks,
                'total' => $attempt * $marks,
                'complete' => count($group) === $rule['group'],
            ];
        }
        return [
            'sections' => $sections,
            'max_marks' => array_sum(array_column($sections, 'total')),
            'complete' => $sections !== [] && !in_array(false, array_column($sections, 'complete'), true),
        ];
    }

    /**
     * Chooses one distinct, unused question for every slot.
     *
     * @param list<array{position:int,unit:int,level:string,marks:int}> $slots
     * @return array<int,array<string,mixed>> question row per slot position
     */
    private static function pick(string $courseCode, array $slots): array
    {
        $byTag = [];
        foreach ($slots as $slot) {
            $byTag[Taxonomy::tag($slot['unit'], $slot['level'], $slot['marks'])][] = $slot['position'];
        }

        $picked = [];
        $problems = [];
        foreach ($byTag as $tag => $positions) {
            $t = Taxonomy::parseTag($tag);
            $pool = Database::all(
                'SELECT * FROM questions
                  WHERE course_code = ? AND unit = ? AND level = ? AND marks = ? AND is_used = 0',
                [$courseCode, $t['unit'], $t['level'], $t['marks']]
            );
            if (count($pool) < count($positions)) {
                $problems[] = sprintf(
                    '%s (unit %d, %s, %d marks): need %d, only %d available',
                    $tag,
                    $t['unit'],
                    Taxonomy::LEVELS[$t['level']],
                    $t['marks'],
                    count($positions),
                    count($pool)
                );
                continue;
            }
            shuffle($pool);
            foreach ($positions as $i => $position) {
                $picked[$position] = $pool[$i];
            }
        }

        if ($problems) {
            sort($problems);
            throw new PaperException(
                'Not enough unused questions to build this paper. Add more questions or reset the "used" flags.',
                $problems
            );
        }
        return $picked;
    }

    /**
     * Splits the slots into runs of equal marks, then into numbered questions.
     *
     * @param list<array{position:int,unit:int,level:string,marks:int}> $slots
     * @return list<list<array{position:int,unit:int,level:string,marks:int}>>
     */
    private static function chunk(array $slots): array
    {
        $groups = [];
        $run = [];
        foreach ($slots as $slot) {
            if ($run && $run[0]['marks'] !== $slot['marks']) {
                array_push($groups, ...self::split($run));
                $run = [];
            }
            $run[] = $slot;
        }
        if ($run) {
            array_push($groups, ...self::split($run));
        }
        return $groups;
    }

    /**
     * @param non-empty-list<array{position:int,unit:int,level:string,marks:int}> $run
     * @return list<list<array{position:int,unit:int,level:string,marks:int}>>
     */
    private static function split(array $run): array
    {
        $size = self::LAYOUT[$run[0]['marks']]['group'];
        return array_chunk($run, $size);
    }
}
