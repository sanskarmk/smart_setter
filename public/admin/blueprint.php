<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/src/web.php';
require dirname(__DIR__, 2) . '/templates/layout.php';

use SmartSetter\Auth;
use SmartSetter\Courses;
use SmartSetter\PaperGenerator;

Auth::requireAdmin();

$course = Courses::find(input('course'));
if (!$course) {
    flash('error', 'Choose a course first.');
    redirect('admin/courses.php');
}

$errors = [];
$text = Courses::blueprintText($course['code']);

if (is_post()) {
    verify_csrf();
    $text = input('blueprint');
    $errors = Courses::saveBlueprint($course['code'], $text);
    if (!$errors) {
        flash('success', 'Blueprint saved.');
        redirect('admin/blueprint.php?course=' . urlencode($course['code']));
    }
}

$preview = PaperGenerator::preview(Courses::blueprint($course['code']));

page_start('Blueprint: ' . $course['name'], 'courses');
render_errors($errors);
?>
<p class="muted"><a href="<?= e(url('admin/courses.php')) ?>">← All courses</a></p>

<div class="grid grid-2">
    <form class="card" method="post">
        <h2>Slots</h2>
        <p class="muted small">
            One tag per question in the paper, in order. A tag is <strong>unit</strong> (1-6) + <strong>level</strong>
            (<code>R</code> Remember, <code>U</code> Understand, <code>A</code> Apply) + <strong>marks</strong> (2, 4 or 6).
            For example <code>2R4</code> is a unit 2, Remember-level, 4-mark question.
        </p>
        <?= csrf_field() ?>
        <div class="field">
            <label for="blueprint">Blueprint <span id="blueprint-count" class="muted"></span></label>
            <textarea id="blueprint" name="blueprint" class="mono" rows="8" spellcheck="false"><?= e($text) ?></textarea>
            <div class="hint">Separate tags with commas or spaces.</div>
        </div>
        <button class="btn btn-primary" type="submit">Save blueprint</button>
    </form>

    <div class="card">
        <h2>Paper layout</h2>
        <?php if (!$preview['sections']): ?>
            <p class="muted">No blueprint saved yet.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Question</th><th class="num">Slots</th><th>Attempt</th><th class="num">Marks</th></tr></thead>
                    <tbody>
                    <?php foreach ($preview['sections'] as $s): ?>
                        <tr>
                            <td>Q.<?= (int) $s['number'] ?> <?= $s['complete'] ? '' : '<span class="badge badge-warn">short</span>' ?></td>
                            <td class="num"><?= (int) $s['slots'] ?> × <?= (int) $s['marks_each'] ?>m</td>
                            <td>any <?= (int) $s['attempt'] ?></td>
                            <td class="num"><?= (int) $s['total'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr><td colspan="3"><strong>Total</strong></td><td class="num"><strong><?= (int) $preview['max_marks'] ?></strong></td></tr>
                    </tbody>
                </table>
            </div>
            <?php if ($preview['complete']): ?>
                <div class="alert alert-success">This blueprint fits the standard layout.</div>
            <?php else: ?>
                <div class="alert alert-warn">
                    Some questions are short. The standard layout groups 2-mark slots in sevens, 4-mark slots in fives
                    and 6-mark slots in threes (7 + 15 + 6 slots = 70 marks). The paper will still generate.
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
<?php page_end(); ?>
