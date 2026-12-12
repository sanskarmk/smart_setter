<?php

declare(strict_types=1);

namespace SmartSetter;

/**
 * Loads a small, entirely synthetic demo data set: two courses with a
 * blueprint each, enough questions to generate several papers, two users
 * and a couple of PDFs. Never touches existing data except to add to it.
 */
final class Seeder
{
    /** unit => concepts, per demo course */
    private const COURSES = [
        'demo501' => [
            'name' => 'Advanced Java (demo)',
            'blueprint' => '1R2,3R2,3R2,5R2,6R2,1R2,2R2,1U4,5U4,4A4,2U4,2U4,3U4,6U4,4R4,5A4,3U4,4U4,1A4,1U4,5U4,6R4,4A6,6A6,3U6,2A6,5A6,6A6',
            'units' => [
                1 => ['JDBC driver types', 'the Connection interface', 'PreparedStatement', 'ResultSet navigation', 'transactions in JDBC', 'batch updates'],
                2 => ['the servlet life cycle', 'doGet and doPost', 'session tracking with cookies', 'HttpSession', 'RequestDispatcher', 'servlet filters'],
                3 => ['the JSP life cycle', 'JSP implicit objects', 'JSP directives', 'JSP action tags', 'the expression language', 'custom tags'],
                4 => ['sockets', 'ServerSocket', 'the URL class', 'TCP and UDP datagrams', 'InetAddress', 'URLConnection'],
                5 => ['the RMI architecture', 'stubs and skeletons', 'the RMI registry', 'remote interfaces', 'marshalling', 'RMI security'],
                6 => ['JavaBeans properties', 'bound properties', 'the MVC pattern', 'Hibernate basics', 'Spring dependency injection', 'annotations'],
            ],
        ],
        'demo404' => [
            'name' => 'Operating Systems (demo)',
            'blueprint' => '2R2,3R2,4R2,5R2,6R2,1R2,2R2,1U4,6A4,2U4,3U4,4U4,2R4,4U4,6U4,2A4,5R4,5U4,5U4,1R4,2U4,6U4,2A6,4A6,5A6,3U6,5A6,6R6',
            'units' => [
                1 => ['types of operating systems', 'system calls', 'kernel and user mode', 'operating system services', 'the boot process', 'monolithic and microkernel designs'],
                2 => ['process states', 'the process control block', 'context switching', 'threads', 'inter-process communication', 'processes versus threads'],
                3 => ['FCFS scheduling', 'SJF scheduling', 'round robin scheduling', 'priority scheduling', 'multilevel queues', 'pre-emption'],
                4 => ['paging', 'segmentation', 'virtual memory', 'page replacement', 'fragmentation', 'swapping'],
                5 => ['the conditions for deadlock', "the Banker's algorithm", 'semaphores', 'mutexes', 'the critical section problem', 'starvation'],
                6 => ['file allocation methods', 'directory structures', 'disk scheduling', 'RAID', 'file permissions', 'buffering and spooling'],
            ],
        ],
    ];

    private const TEMPLATES = [
        'R' => ['Define %s.', 'List the main points about %s.', 'State the purpose of %s.'],
        'U' => ['Explain %s with an example.', 'Describe how %s works.', 'Differentiate between %s and a closely related concept.'],
        'A' => ['Write a short program or algorithm that demonstrates %s.', 'Solve a simple problem using %s and show the steps.', 'Apply %s to a small scenario of your choice and justify the result.'],
    ];

    /** @return array{users:int,courses:int,questions:int,documents:int} */
    public static function demo(): array
    {
        $counts = ['users' => 0, 'courses' => 0, 'questions' => 0, 'documents' => 0];

        $adminPw = Env::get('SEED_ADMIN_PASSWORD', 'admin123') ?? 'admin123';
        $facultyPw = Env::get('SEED_FACULTY_PASSWORD', 'faculty123') ?? 'faculty123';

        Database::transaction(function () use (&$counts, $adminPw, $facultyPw): void {
            if (!Users::findByUsername('admin')) {
                Users::create('admin', $adminPw, 'admin', []);
                $counts['users']++;
            }

            foreach (self::COURSES as $code => $def) {
                if (!Courses::find($code)) {
                    Courses::create($code, $def['name']);
                    Courses::saveBlueprint($code, $def['blueprint']);
                    $counts['courses']++;
                    $counts['questions'] += self::seedQuestions($code, $def);
                }
            }

            if (!Users::findByUsername('faculty')) {
                Users::create('faculty', $facultyPw, 'faculty', ['demo501']);
                $counts['users']++;
            }
        });

        $counts['documents'] = self::seedDocuments();
        return $counts;
    }

    /** @param array{units:array<int,list<string>>,blueprint:string} $def */
    private static function seedQuestions(string $code, array $def): int
    {
        $admin = Users::findByUsername('admin');
        $authorId = $admin ? (int) $admin['id'] : 0;

        // how many slots need each tag, then seed enough for three papers
        $needs = [];
        foreach (Courses::blueprint($code) as $slot) {
            $tag = Taxonomy::tag($slot['unit'], $slot['level'], $slot['marks']);
            $needs[$tag] = ($needs[$tag] ?? 0) + 1;
        }

        $created = 0;
        foreach ($needs as $tag => $count) {
            $t = Taxonomy::parseTag($tag);
            $concepts = $def['units'][$t['unit']];
            $templates = self::TEMPLATES[$t['level']];
            for ($i = 0; $i < $count * 3; $i++) {
                $concept = $concepts[($i + $t['marks']) % count($concepts)];
                $text = sprintf($templates[$i % count($templates)], $concept);
                if ($t['marks'] === 6 && $t['level'] === 'U') {
                    $text .= ' Use a neat sketch where needed.';
                }
                Questions::create($code, [
                    'unit' => $t['unit'], 'level' => $t['level'], 'marks' => $t['marks'],
                    'semester' => 5, 'body' => $text,
                ], null, $authorId);
                $created++;
            }
        }
        return $created;
    }

    private static function seedDocuments(): int
    {
        $admin = Users::findByUsername('admin');
        if (!$admin || (int) Database::value('SELECT COUNT(*) FROM documents') > 0) {
            return 0;
        }
        $made = 0;
        $files = [
            ['demo501', 'curriculum', 'Advanced Java: sample curriculum', 'demo-curriculum.pdf'],
            ['demo501', 'sample_paper', 'Advanced Java: sample question paper', 'demo-sample-paper.pdf'],
        ];
        foreach ($files as [$course, $kind, $title, $file]) {
            $source = ROOT_PATH . '/database/demo/' . $file;
            if (!is_file($source) || !Courses::find($course)) {
                continue;
            }
            $relative = Uploads::importFile($source, 'documents', 'pdf');
            Documents::create($course, $kind, $title, [
                'stored_name' => basename($relative),
                'original_name' => $file,
                'mime' => 'application/pdf',
                'size' => (int) filesize($source),
            ], (int) $admin['id']);
            $made++;
        }
        return $made;
    }
}
