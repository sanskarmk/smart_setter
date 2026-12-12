<?php

declare(strict_types=1);

namespace SmartSetter;

/**
 * Fixed vocabularies used across the app.
 *
 * A question "tag" combines three things, e.g. 2R4 = unit 2, Remember level, 4 marks.
 */
final class Taxonomy
{
    public const UNITS = [1, 2, 3, 4, 5, 6];
    public const MARKS = [2, 4, 6];

    public const LEVELS = [
        'R' => 'Remember',
        'U' => 'Understand',
        'A' => 'Apply',
    ];

    public const DEPARTMENTS = [
        'IT' => 'Information Technology',
        'CM' => 'Computer Engineering',
        'ETX' => 'Electronics and Telecommunication',
        'EE' => 'Electrical Engineering',
        'AU' => 'Automobile Engineering',
        'CE' => 'Civil Engineering',
        'TX' => 'Textile Manufacturing',
        'PT' => 'Packaging Technology',
        'TR' => 'Travel and Tourism',
    ];

    public const INSTRUCTIONS = [
        'All questions are compulsory.',
        'Illustrate your answers with neat sketches wherever necessary.',
        'Use of non-programmable electronic pocket calculators is permissible.',
        'Figures to the right indicate full marks.',
        'Assume suitable additional data if necessary.',
        'Mobile phones and other electronic gadgets are strictly prohibited inside the examination hall.',
    ];

    public static function tag(int $unit, string $level, int $marks): string
    {
        return $unit . $level . $marks;
    }

    /** @return array{unit:int,level:string,marks:int}|null */
    public static function parseTag(string $tag): ?array
    {
        if (!preg_match('/^([1-6])([RUA])([246])$/', strtoupper(trim($tag)), $m)) {
            return null;
        }
        return ['unit' => (int) $m[1], 'level' => $m[2], 'marks' => (int) $m[3]];
    }
}
