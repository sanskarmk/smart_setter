<?php

declare(strict_types=1);

require dirname(__DIR__) . '/src/web.php';
require dirname(__DIR__) . '/templates/layout.php';

use SmartSetter\Auth;
use SmartSetter\Courses;
use SmartSetter\Env;
use SmartSetter\PaperException;
use SmartSetter\PaperGenerator;
use SmartSetter\Taxonomy;

Auth::requireLogin();
$courses = Auth::courses();

$form = [
    'course' => input('course', $courses[0]['code'] ?? ''),
    'departments' => array_values(array_filter((array) ($_POST['departments'] ?? []), 'is_string')),
    'hours' => (int) input('hours', '3'),
    'session' => input('session', 'Term Examination ' . date('Y')),
    'mark_used' => !is_post() || input('mark_used') === '1',
];

$errors = [];
$details = [];
$paper = null;

if (is_post()) {
    verify_csrf();
    $form['departments'] = array_values(array_intersect($form['departments'], array_keys(Taxonomy::DEPARTMENTS)));
    if (!Auth::canAccessCourse($form['course'])) {
        $errors[] = 'Choose one of your courses.';
    }
    if (!$form['departments']) {
        $errors[] = 'Select at least one department.';
    }
    if ($form['hours'] < 1 || $form['hours'] > 6) {
        $errors[] = 'Time must be between 1 and 6 hours.';
    }
    if (mb_strlen($form['session']) > 80) {
        $errors[] = 'The session label is too long.';
    }
    if (!$errors) {
        try {
            $paper = PaperGenerator::generate($form['course'], $form['mark_used']);
        } catch (PaperException $e) {
            $errors[] = $e->getMessage();
            $details = $e->details;
        }
    }
}

/* ===== printable paper ================================================ */
if ($paper):
    $programmes = implode(' / ', array_map(static fn(string $k): string => Taxonomy::DEPARTMENTS[$k], $form['departments']));
    page_start('Question paper', 'papers');
    ?>
    <div class="paper-bar no-print">
        <button class="btn btn-primary" type="button" data-print>Print / Save as PDF</button>
        <form method="post" class="inline">
            <?= csrf_field() ?>
            <input type="hidden" name="course" value="<?= e($form['course']) ?>">
            <?php foreach ($form['departments'] as $d): ?><input type="hidden" name="departments[]" value="<?= e($d) ?>"><?php endforeach; ?>
            <input type="hidden" name="hours" value="<?= (int) $form['hours'] ?>">
            <input type="hidden" name="session" value="<?= e($form['session']) ?>">
            <?php if ($form['mark_used']): ?><input type="hidden" name="mark_used" value="1"><?php endif; ?>
            <button class="btn" type="submit">Regenerate</button>
        </form>
        <a class="btn" href="<?= e(url('papers.php?course=' . urlencode($form['course']))) ?>">Change options</a>
        <label class="choices" style="margin:0 0 0 .5rem"><input type="checkbox" data-toggle-tags> Hide question tags</label>
    </div>
    <?php if ($form['mark_used']): ?>
        <div class="alert alert-info no-print">The <?= $paper['question_count'] ?> questions in this paper are now marked as used and won't appear in the next paper. Regenerating draws a new set.</div>
    <?php endif; ?>

    <article class="paper">
        <h2 class="inst"><?= e(Env::get('INSTITUTE_NAME', 'Example Polytechnic')) ?></h2>
        <p class="sub"><?= e(Env::get('INSTITUTE_SUBTITLE', '')) ?></p>
        <p class="exam"><?= e(Env::get('EXAM_TITLE', 'Term Examination')) ?></p>
        <p style="text-align:right;margin:0"><b><?= e($form['session']) ?></b></p>
        <div class="meta">
            <div><b>Course code:</b> <?= e(strtoupper($paper['course']['code'])) ?></div>
            <div><b>Maximum marks:</b> <?= (int) $paper['max_marks'] ?></div>
            <div><b>Course name:</b> <?= e($paper['course']['name']) ?></div>
            <div><b>Time:</b> <?= (int) $form['hours'] ?> hour<?= $form['hours'] === 1 ? '' : 's' ?></div>
            <div style="grid-column:1/-1"><b>Programme:</b> Diploma in <?= e($programmes) ?></div>
        </div>
        <div class="enroll"><b>Enrolment no.:</b><span class="boxes"><?php for ($i = 0; $i < 10; $i++) echo '<i></i>'; ?></span></div>
        <hr>
        <b><u>Instructions</u></b>
        <ol class="rules">
            <?php foreach (Taxonomy::INSTRUCTIONS as $rule): ?><li><?= e($rule) ?></li><?php endforeach; ?>
        </ol>
        <hr>
        <table>
            <tbody>
            <?php foreach ($paper['sections'] as $section): ?>
                <tr class="q-head">
                    <td class="qno">Q.<?= (int) $section['number'] ?></td>
                    <td colspan="2">Attempt ANY <?= e(number_word($section['attempt'])) ?></td>
                    <td class="mk">(<?= (int) $section['total'] ?>)</td>
                </tr>
                <?php foreach ($section['questions'] as $i => $q): ?>
                    <tr>
                        <td></td>
                        <td class="sub"><?= e(chr(97 + $i)) ?>)</td>
                        <td>
                            <?= nl2br(e($q['body'])) ?>
                            <span class="tagnote">[<?= e(Taxonomy::tag((int) $q['unit'], (string) $q['level'], (int) $q['marks'])) ?>]</span>
                            <?php if ($q['image_path']): ?>
                                <img src="<?= e(url('question-image.php?id=' . (int) $q['id'])) ?>" alt="Figure for question <?= e(chr(97 + $i)) ?>">
                            <?php endif; ?>
                        </td>
                        <td class="mk" style="font-weight:400">(<?= (int) $q['marks'] ?>)</td>
                    </tr>
                <?php endforeach; ?>
            <?php endforeach; ?>
            </tbody>
        </table>
        <p style="text-align:center;margin-top:18px">*** End of paper ***</p>
    </article>
    <?php
    page_end();
    exit;
endif;

/* ===== options form =================================================== */
page_start('Generate paper', 'papers');
render_errors($errors);
if ($details): ?>
    <div class="alert alert-warn">
        <strong>Missing questions</strong>
        <ul><?php foreach ($details as $d): ?><li><?= e($d) ?></li><?php endforeach; ?></ul>
        <?php if (Auth::isAdmin()): ?>
            <form method="post" action="<?= e(url('admin/courses.php')) ?>" class="inline" data-confirm="Mark every question in this course as unused again?">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="reset_used">
                <input type="hidden" name="code" value="<?= e($form['course']) ?>">
                <button class="btn btn-sm" type="submit" style="margin-top:.5rem">Reset all "used" flags for this course</button>
            </form>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php if (!$courses): ?>
    <div class="card empty">No courses are available to you yet.</div>
<?php else: ?>
<form class="card" method="post" style="max-width:760px">
    <?= csrf_field() ?>
    <div class="field">
        <label for="course">Course</label>
        <select id="course" name="course" required><?= course_options($courses, $form['course']) ?></select>
        <?php $slots = $form['course'] !== '' ? count(Courses::blueprint($form['course'])) : 0; ?>
        <?php if ($form['course'] !== '' && $slots === 0): ?><div class="hint">This course has no blueprint yet.</div><?php endif; ?>
    </div>

    <div class="field">
        <label>Departments</label>
        <div class="choices">
            <?php foreach (Taxonomy::DEPARTMENTS as $code => $name): ?>
                <label><input type="checkbox" name="departments[]" value="<?= e($code) ?>" <?= in_array($code, $form['departments'], true) ? 'checked' : '' ?>> <?= e($name) ?></label>
            <?php endforeach; ?>
        </div>
        <div class="hint">Printed as "Diploma in …" on the paper.</div>
    </div>

    <div class="row">
        <div class="field">
            <label for="hours">Time (hours)</label>
            <select id="hours" name="hours">
                <?php for ($h = 1; $h <= 6; $h++): ?><option value="<?= $h ?>" <?= $form['hours'] === $h ? 'selected' : '' ?>><?= $h ?></option><?php endfor; ?>
            </select>
        </div>
        <div class="field" style="flex:2 1 260px">
            <label for="session">Session label</label>
            <input type="text" id="session" name="session" value="<?= e($form['session']) ?>" maxlength="80">
        </div>
    </div>

    <div class="field">
        <label class="choices"><input type="checkbox" name="mark_used" value="1" <?= $form['mark_used'] ? 'checked' : '' ?>> Mark the chosen questions as used</label>
        <div class="hint">Keeps them out of future papers. Untick to preview a paper without using up questions.</div>
    </div>

    <button class="btn btn-primary" type="submit">Generate paper</button>
</form>
<?php endif; ?>
<?php page_end(); ?>
