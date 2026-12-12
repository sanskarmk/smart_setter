<?php

declare(strict_types=1);

require dirname(__DIR__) . '/src/web.php';
require dirname(__DIR__) . '/templates/layout.php';

use SmartSetter\Auth;
use SmartSetter\Questions;
use SmartSetter\Taxonomy;

Auth::requireLogin();
$courses = Auth::courses();

/* ---- POST actions: delete / toggle used -------------------------------- */
if (is_post()) {
    verify_csrf();
    $question = Questions::find((int) input('id'));
    if ($question) {
        Auth::requireCourse((string) $question['course_code']);
        if (input('action') === 'delete') {
            Questions::delete((int) $question['id']);
            flash('success', 'Question deleted.');
        } elseif (input('action') === 'toggle_used') {
            Questions::setUsed((int) $question['id'], !$question['is_used']);
            flash('success', $question['is_used'] ? 'Marked as unused.' : 'Marked as used.');
        }
        redirect('questions.php?' . http_build_query(array_filter([
            'course' => $question['course_code'],
            'unit' => input('unit'), 'level' => input('level'), 'marks' => input('marks'),
            'status' => input('status'), 'q' => input('q'), 'page' => input('page'),
        ])));
    }
    redirect('questions.php');
}

/* ---- list --------------------------------------------------------------- */
$course = input('course', $courses[0]['code'] ?? '');
if ($course !== '') {
    Auth::requireCourse($course);
}
$filters = [
    'unit' => (int) input('unit'),
    'level' => input('level'),
    'marks' => (int) input('marks'),
    'status' => input('status'),
    'q' => input('q'),
];
$page = max(1, (int) input('page', '1'));
$result = $course !== '' ? Questions::search($course, $filters, $page) : ['rows' => [], 'total' => 0];
$pages = max(1, (int) ceil($result['total'] / Questions::PER_PAGE));
$keep = array_filter(['course' => $course] + $filters);

page_start('Question bank', 'questions');
?>
<form class="card filters" method="get">
    <div class="field" style="flex:2 1 220px">
        <label for="course">Course</label>
        <select id="course" name="course"><?= course_options($courses, $course, 'Choose a course') ?></select>
    </div>
    <div class="field">
        <label for="unit">Unit</label>
        <select id="unit" name="unit">
            <option value="">All</option>
            <?php foreach (Taxonomy::UNITS as $u): ?><option value="<?= $u ?>" <?= $filters['unit'] === $u ? 'selected' : '' ?>><?= $u ?></option><?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="level">Level</label>
        <select id="level" name="level">
            <option value="">All</option>
            <?php foreach (Taxonomy::LEVELS as $k => $v): ?><option value="<?= $k ?>" <?= $filters['level'] === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="marks">Marks</label>
        <select id="marks" name="marks">
            <option value="">All</option>
            <?php foreach (Taxonomy::MARKS as $m): ?><option value="<?= $m ?>" <?= $filters['marks'] === $m ? 'selected' : '' ?>><?= $m ?></option><?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="status">Status</label>
        <select id="status" name="status">
            <option value="">Any</option>
            <option value="available" <?= $filters['status'] === 'available' ? 'selected' : '' ?>>Unused</option>
            <option value="used" <?= $filters['status'] === 'used' ? 'selected' : '' ?>>Used</option>
        </select>
    </div>
    <div class="field" style="flex:2 1 200px">
        <label for="q">Search</label>
        <input type="text" id="q" name="q" value="<?= e($filters['q']) ?>" placeholder="Words in the question">
    </div>
    <div class="field" style="flex:0 0 auto"><button class="btn btn-primary" type="submit">Filter</button></div>
</form>

<?php if (!$courses): ?>
    <div class="card empty">No courses are available to you yet.</div>
<?php else: ?>
    <div class="actions" style="margin-bottom:1rem">
        <a class="btn btn-primary" href="<?= e(url('question-form.php?course=' . urlencode($course))) ?>">+ Add question</a>
        <span class="muted"><?= $result['total'] ?> question<?= $result['total'] === 1 ? '' : 's' ?></span>
    </div>

    <?php if (!$result['rows']): ?>
        <div class="card empty">No questions match these filters.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th style="width:70px">Tag</th><th>Question</th><th>Sem</th><th>Author</th><th>Status</th><th style="width:210px"></th></tr></thead>
                <tbody>
                <?php foreach ($result['rows'] as $q): ?>
                    <tr>
                        <td><span class="tag"><?= e(Taxonomy::tag((int) $q['unit'], (string) $q['level'], (int) $q['marks'])) ?></span></td>
                        <td>
                            <?= nl2br(e($q['body'])) ?>
                            <?php if ($q['image_path']): ?>
                                <img class="q-img" src="<?= e(url('question-image.php?id=' . (int) $q['id'])) ?>" alt="Question figure">
                            <?php endif; ?>
                        </td>
                        <td><?= $q['semester'] !== null ? (int) $q['semester'] : '–' ?></td>
                        <td class="muted"><?= e($q['author'] ?? '–') ?></td>
                        <td><?= $q['is_used'] ? '<span class="badge badge-muted">Used</span>' : '<span class="badge badge-ok">Unused</span>' ?></td>
                        <td>
                            <div class="actions">
                                <a class="btn btn-sm" href="<?= e(url('question-form.php?id=' . (int) $q['id'])) ?>">Edit</a>
                                <form class="inline" method="post">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $q['id'] ?>">
                                    <input type="hidden" name="action" value="toggle_used">
                                    <?php foreach (['unit', 'level', 'marks', 'status', 'q', 'page'] as $k): ?>
                                        <input type="hidden" name="<?= $k ?>" value="<?= e(input($k)) ?>">
                                    <?php endforeach; ?>
                                    <button class="btn btn-sm" type="submit"><?= $q['is_used'] ? 'Reset' : 'Mark used' ?></button>
                                </form>
                                <form class="inline" method="post" data-confirm="Delete this question? This cannot be undone.">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $q['id'] ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <?php foreach (['unit', 'level', 'marks', 'status', 'q', 'page'] as $k): ?>
                                        <input type="hidden" name="<?= $k ?>" value="<?= e(input($k)) ?>">
                                    <?php endforeach; ?>
                                    <button class="btn btn-sm btn-danger" type="submit">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="pager">
            <span>Page <?= $page ?> of <?= $pages ?></span>
            <span class="actions">
                <?php if ($page > 1): ?><a class="btn btn-sm" href="?<?= e(http_build_query($keep + ['page' => $page - 1])) ?>">← Previous</a><?php endif; ?>
                <?php if ($page < $pages): ?><a class="btn btn-sm" href="?<?= e(http_build_query($keep + ['page' => $page + 1])) ?>">Next →</a><?php endif; ?>
            </span>
        </div>
    <?php endif; ?>
<?php endif; ?>
<?php page_end(); ?>
