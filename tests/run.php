<?php

declare(strict_types=1);

/**
 * Dependency-free test runner for the core logic (no browser, no framework).
 *
 *   php tests/run.php                       # uses a throw-away SQLite file
 *   DB_DRIVER=pgsql DB_NAME=... php tests/run.php   # against an empty PostgreSQL database
 */

if (!getenv('DB_DRIVER') || getenv('DB_DRIVER') === 'sqlite') {
    putenv('DB_DRIVER=sqlite');
    putenv('SQLITE_PATH=' . sys_get_temp_dir() . '/smart_setter_test_' . bin2hex(random_bytes(4)) . '.sqlite');
}
putenv('UPLOAD_DIR=' . sys_get_temp_dir() . '/smart_setter_uploads_' . bin2hex(random_bytes(4)));

require dirname(__DIR__) . '/src/bootstrap.php';

use SmartSetter\Courses;
use SmartSetter\Database;
use SmartSetter\Migrator;
use SmartSetter\PaperException;
use SmartSetter\PaperGenerator;
use SmartSetter\Questions;
use SmartSetter\Seeder;
use SmartSetter\Taxonomy;
use SmartSetter\Users;

$failed = 0;
function check(string $name, bool $ok, string $detail = ''): void
{
    global $failed;
    echo ($ok ? 'PASS ' : 'FAIL ') . $name . ($ok || $detail === '' ? '' : "  [{$detail}]") . PHP_EOL;
    if (!$ok) {
        $failed++;
    }
}

echo 'Driver: ' . Database::driver() . PHP_EOL;

/* ---- tags ---------------------------------------------------------------- */
check('parseTag accepts 2R4', Taxonomy::parseTag('2R4') === ['unit' => 2, 'level' => 'R', 'marks' => 4]);
check('parseTag is case-insensitive', Taxonomy::parseTag(' 6a6 ') === ['unit' => 6, 'level' => 'A', 'marks' => 6]);
check('parseTag rejects bad tags', Taxonomy::parseTag('7R2') === null && Taxonomy::parseTag('2X2') === null && Taxonomy::parseTag('2R3') === null);

/* ---- schema + seed ------------------------------------------------------- */
Migrator::migrate();
Migrator::migrate();
check('migrate is repeatable', Migrator::isMigrated());

$first = Seeder::demo();
check('seeder adds demo data', $first['users'] === 2 && $first['courses'] === 2 && $first['questions'] > 100, json_encode($first));
$second = Seeder::demo();
check('seeder is idempotent', $second['users'] === 0 && $second['courses'] === 0 && $second['questions'] === 0);

/* ---- blueprint ----------------------------------------------------------- */
$errors = Courses::saveBlueprint('demo501', '1R2, 9X9');
check('blueprint rejects invalid tags', count($errors) === 1 && str_contains($errors[0], '9X9'));
check('blueprint rejects empty input', Courses::saveBlueprint('demo501', '  ') !== []);
check('failed save leaves the old blueprint', count(Courses::blueprint('demo501')) === 28);

$preview = PaperGenerator::preview(Courses::blueprint('demo501'));
check('standard blueprint fills the layout', $preview['complete'] && $preview['max_marks'] === 70 && count($preview['sections']) === 6);

Courses::create('tmp101', 'Short course');
Courses::saveBlueprint('tmp101', '1R2,2R2,3R4');
$short = PaperGenerator::preview(Courses::blueprint('tmp101'));
check('short blueprint is flagged incomplete', !$short['complete']);
check('course codes are validated', Courses::create('Bad Code!', 'x') !== []);
check('duplicate course codes are refused', Courses::create('tmp101', 'again') !== []);

/* ---- paper generation ---------------------------------------------------- */
$unusedBefore = (int) Database::value('SELECT COUNT(*) FROM questions WHERE course_code = ? AND is_used = 0', ['demo501']);
$paper = PaperGenerator::generate('demo501', true);
check('paper is 70 marks over 6 questions', $paper['max_marks'] === 70 && count($paper['sections']) === 6);
check('paper uses 28 questions', $paper['question_count'] === 28);

$ids = [];
foreach ($paper['sections'] as $section) {
    foreach ($section['questions'] as $q) {
        $ids[] = $q['id'];
    }
}
check('no question appears twice in a paper', count($ids) === count(array_unique($ids)));

$unusedAfter = (int) Database::value('SELECT COUNT(*) FROM questions WHERE course_code = ? AND is_used = 0', ['demo501']);
check('chosen questions are marked used', $unusedBefore - $unusedAfter === 28);

$preview = PaperGenerator::generate('demo501', false);
check('preview mode leaves questions untouched', (int) Database::value('SELECT COUNT(*) FROM questions WHERE course_code = ? AND is_used = 0', ['demo501']) === $unusedAfter);

$matches = true;
foreach ($paper['sections'] as $section) {
    foreach ($section['questions'] as $q) {
        $matches = $matches && (int) $q['marks'] === $section['marks_each'];
    }
}
check('every question matches its section marks', $matches);

$ran = 0;
$message = '';
$details = [];
for ($i = 0; $i < 6; $i++) {
    try {
        PaperGenerator::generate('demo501', true);
        $ran++;
    } catch (PaperException $e) {
        $message = $e->getMessage();
        $details = $e->details;
        break;
    }
}
check('papers run out with a clear error', $message !== '' && $details !== [], "ran {$ran} more");
check('error lists the missing tags', (bool) preg_match('/^\d[RUA]\d \(unit/', $details[0] ?? ''));
$usedBefore = (int) Database::value('SELECT COUNT(*) FROM questions WHERE course_code = ? AND is_used = 1', ['demo501']);
try {
    PaperGenerator::generate('demo501', true);
} catch (PaperException) {
}
check(
    'failed generation marks nothing as used',
    (int) Database::value('SELECT COUNT(*) FROM questions WHERE course_code = ? AND is_used = 1', ['demo501']) === $usedBefore
);
Courses::resetUsed('demo501');
check('reset makes papers possible again', PaperGenerator::generate('demo501', false)['max_marks'] === 70);

try {
    PaperGenerator::generate('nope', false);
    check('unknown course is refused', false);
} catch (PaperException) {
    check('unknown course is refused', true);
}
try {
    Courses::create('empty01', 'No blueprint');
    PaperGenerator::generate('empty01', false);
    check('course without blueprint is refused', false);
} catch (PaperException) {
    check('course without blueprint is refused', true);
}

/* ---- questions ----------------------------------------------------------- */
[, $bad] = Questions::validate(['unit' => 9, 'level' => 'Z', 'marks' => 5, 'semester' => 99, 'body' => '']);
check('question validation catches every bad field', count($bad) === 5, (string) count($bad));
[$clean, $none] = Questions::validate(['unit' => '3', 'level' => 'u', 'marks' => '4', 'semester' => '', 'body' => '  Explain X. ']);
check('question validation normalises input', $none === [] && $clean['level'] === 'U' && $clean['semester'] === null && $clean['body'] === 'Explain X.');

$admin = Users::findByUsername('admin');
$qid = Questions::create('tmp101', $clean, null, (int) $admin['id']);
check('question can be created', Questions::find($qid)['body'] === 'Explain X.');
Questions::update($qid, ['unit' => 1, 'level' => 'R', 'marks' => 2, 'semester' => 3, 'body' => 'Changed'] , null, false);
check('question can be updated', Questions::find($qid)['body'] === 'Changed' && (int) Questions::find($qid)['unit'] === 1);
$found = Questions::search('tmp101', ['q' => 'chang'], 1);
check('search is case-insensitive', $found['total'] === 1);
Questions::delete($qid);
check('question can be deleted', Questions::find($qid) === null);

/* ---- users --------------------------------------------------------------- */
check('weak passwords are refused', Users::create('newuser', 'short', 'faculty', []) !== []);
check('bad usernames are refused', Users::create('no spaces!', 'long-enough-pw', 'faculty', []) !== []);
check('unknown roles are refused', Users::create('newuser', 'long-enough-pw', 'root', []) !== []);
check('user can be created', Users::create('newuser', 'long-enough-pw', 'faculty', ['demo404']) === []);
check('duplicate usernames are refused', Users::create('newuser', 'long-enough-pw', 'faculty', []) !== []);
$user = Users::findByUsername('newuser');
check('passwords are hashed', $user !== null && $user['password_hash'] !== 'long-enough-pw' && password_verify('long-enough-pw', $user['password_hash']));
check('course allotment is stored', Users::courseCodes((int) $user['id']) === ['demo404']);
Users::update((int) $user['id'], 'newuser', '', 'faculty', ['demo501', 'demo404', 'does-not-exist']);
check('update ignores unknown courses and keeps the password', Users::courseCodes((int) $user['id']) === ['demo404', 'demo501'] && password_verify('long-enough-pw', Users::findByUsername('newuser')['password_hash']));
Courses::delete('demo404');
check('deleting a course cascades', Users::courseCodes((int) $user['id']) === ['demo501'] && (int) Database::value('SELECT COUNT(*) FROM questions WHERE course_code = ?', ['demo404']) === 0);

echo PHP_EOL . ($failed === 0 ? 'All tests passed.' : "{$failed} test(s) failed.") . PHP_EOL;
exit($failed === 0 ? 0 : 1);
