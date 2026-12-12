<?php

declare(strict_types=1);

require dirname(__DIR__) . '/src/web.php';
require dirname(__DIR__) . '/templates/layout.php';

use SmartSetter\Auth;
use SmartSetter\Courses;
use SmartSetter\Database;
use SmartSetter\Questions;

$user = Auth::requireLogin();
$stats = Questions::stats();
$courses = Auth::courses();

$perCourse = [];
foreach ($courses as $course) {
    $row = Database::one(
        'SELECT COUNT(*) AS total, COALESCE(SUM(CASE WHEN is_used = 0 THEN 1 ELSE 0 END), 0) AS available
           FROM questions WHERE course_code = ?',
        [$course['code']]
    );
    $perCourse[] = $course + [
        'total' => (int) $row['total'],
        'available' => (int) $row['available'],
        'slots' => count(Courses::blueprint($course['code'])),
    ];
}

page_start('Dashboard', 'dashboard');
?>
<div class="grid grid-4" style="margin-bottom:1.25rem">
    <div class="stat"><div class="num"><?= $stats['courses'] ?></div><div class="label">Courses</div></div>
    <div class="stat"><div class="num"><?= $stats['total'] ?></div><div class="label">Questions in the bank</div></div>
    <div class="stat"><div class="num"><?= $stats['available'] ?></div><div class="label">Unused, ready for papers</div></div>
    <div class="stat"><div class="num"><?= $stats['total'] - $stats['available'] ?></div><div class="label">Already used</div></div>
</div>

<div class="card">
    <h2>Your courses</h2>
    <?php if (!$perCourse): ?>
        <div class="empty">
            <?= Auth::isAdmin()
                ? 'No courses yet. Add one under Courses &amp; blueprints.'
                : 'No courses are assigned to you yet. Ask an admin to allot some.' ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Code</th><th>Course</th><th class="num">Blueprint slots</th><th class="num">Questions</th><th class="num">Unused</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($perCourse as $c): ?>
                    <tr>
                        <td><span class="tag"><?= e($c['code']) ?></span></td>
                        <td><?= e($c['name']) ?></td>
                        <td class="num"><?= $c['slots'] ?></td>
                        <td class="num"><?= $c['total'] ?></td>
                        <td class="num"><?= $c['available'] ?></td>
                        <td class="actions">
                            <a class="btn btn-sm" href="<?= e(url('questions.php?course=' . $c['code'])) ?>">Questions</a>
                            <a class="btn btn-sm btn-primary" href="<?= e(url('papers.php?course=' . $c['code'])) ?>">Generate paper</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="grid grid-2">
    <div class="card">
        <h2>How it works</h2>
        <ol style="margin:0;padding-left:1.1rem">
            <li>Add questions to a course, each tagged with a <strong>unit</strong>, a <strong>level</strong> (Remember / Understand / Apply) and <strong>marks</strong>.</li>
            <li>An admin defines the course <strong>blueprint</strong>: the list of slots a paper is built from.</li>
            <li>Generate a paper: one unused question is drawn at random for every slot, then it's ready to print.</li>
        </ol>
    </div>
    <div class="card">
        <h2>Quick actions</h2>
        <div class="actions">
            <a class="btn btn-primary" href="<?= e(url('question-form.php')) ?>">Add a question</a>
            <a class="btn" href="<?= e(url('papers.php')) ?>">Generate a paper</a>
            <a class="btn" href="<?= e(url('documents.php')) ?>">Browse documents</a>
        </div>
    </div>
</div>
<?php page_end(); ?>
