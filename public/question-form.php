<?php

declare(strict_types=1);

require dirname(__DIR__) . '/src/web.php';
require dirname(__DIR__) . '/templates/layout.php';

use SmartSetter\Auth;
use SmartSetter\Questions;
use SmartSetter\Taxonomy;
use SmartSetter\Uploads;

$user = Auth::requireLogin();
$courses = Auth::courses();

$id = (int) input('id');
$existing = $id ? Questions::find($id) : null;
if ($id && !$existing) {
    http_response_code(404);
    exit('Question not found.');
}
if ($existing) {
    Auth::requireCourse((string) $existing['course_code']);
}

$errors = [];
$values = $existing ?? [
    'course_code' => input('course', $courses[0]['code'] ?? ''),
    'unit' => '', 'level' => '', 'marks' => '', 'semester' => '', 'body' => '', 'image_path' => null,
];

if (is_post()) {
    verify_csrf();
    $courseCode = $existing ? (string) $existing['course_code'] : input('course');
    if (!$existing && !Auth::canAccessCourse($courseCode)) {
        $errors[] = 'Choose one of your courses.';
    }
    [$clean, $validation] = Questions::validate([
        'unit' => $_POST['unit'] ?? '', 'level' => $_POST['level'] ?? '', 'marks' => $_POST['marks'] ?? '',
        'semester' => $_POST['semester'] ?? '', 'body' => $_POST['body'] ?? '',
    ]);
    $errors = array_merge($errors, $validation);
    $values = array_merge($values, $clean, ['course_code' => $courseCode]);

    $newImage = null;
    if (!$errors) {
        try {
            $newImage = Uploads::saveImage($_FILES['image'] ?? []);
        } catch (RuntimeException $e) {
            $errors[] = $e->getMessage();
        }
    }

    if (!$errors) {
        if ($existing) {
            Questions::update($id, $clean, $newImage, input('remove_image') === '1');
            flash('success', 'Question updated.');
        } else {
            Questions::create($courseCode, $clean, $newImage, $user['id']);
            flash('success', 'Question added.');
        }
        redirect('questions.php?course=' . urlencode($courseCode));
    }
}

page_start($existing ? 'Edit question' : 'Add question', $existing ? 'questions' : 'question-new');
render_errors($errors);
?>
<?php if (!$courses): ?>
    <div class="card empty">No courses are available to you yet, so there is nowhere to add questions.</div>
<?php else: ?>
<form class="card" method="post" enctype="multipart/form-data" style="max-width:820px">
    <?= csrf_field() ?>
    <?php if ($existing): ?>
        <input type="hidden" name="id" value="<?= (int) $existing['id'] ?>">
        <p class="muted">Course: <span class="tag"><?= e($existing['course_code']) ?></span></p>
    <?php else: ?>
        <div class="field">
            <label for="course">Course</label>
            <select id="course" name="course" required><?= course_options($courses, (string) $values['course_code']) ?></select>
        </div>
    <?php endif; ?>

    <div class="field">
        <label for="body">Question</label>
        <textarea id="body" name="body" required maxlength="2000"><?= e($values['body']) ?></textarea>
    </div>

    <div class="row">
        <div class="field">
            <label for="unit">Unit</label>
            <select id="unit" name="unit" required>
                <option value="">Choose</option>
                <?php foreach (Taxonomy::UNITS as $u): ?><option value="<?= $u ?>" <?= (int) $values['unit'] === $u ? 'selected' : '' ?>>Unit <?= $u ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="level">Level</label>
            <select id="level" name="level" required>
                <option value="">Choose</option>
                <?php foreach (Taxonomy::LEVELS as $k => $v): ?><option value="<?= $k ?>" <?= $values['level'] === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="marks">Marks</label>
            <select id="marks" name="marks" required>
                <option value="">Choose</option>
                <?php foreach (Taxonomy::MARKS as $m): ?><option value="<?= $m ?>" <?= (int) $values['marks'] === $m ? 'selected' : '' ?>><?= $m ?> marks</option><?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="semester">Semester <span class="muted">(optional)</span></label>
            <input type="number" id="semester" name="semester" min="1" max="12" value="<?= e($values['semester'] ?? '') ?>">
        </div>
    </div>

    <div class="field">
        <label for="image">Figure <span class="muted">(optional, JPG/PNG/GIF/WebP up to 2 MB)</span></label>
        <input type="file" id="image" name="image" accept="image/*">
        <?php if (!empty($values['image_path']) && $existing): ?>
            <img class="q-img" src="<?= e(url('question-image.php?id=' . (int) $existing['id'])) ?>" alt="Current figure">
            <label class="choices" style="margin-top:.4rem"><input type="checkbox" name="remove_image" value="1"> Remove the current figure</label>
        <?php endif; ?>
        <img id="image-preview" class="q-img" alt="New figure preview" hidden>
    </div>

    <div class="actions">
        <button class="btn btn-primary" type="submit"><?= $existing ? 'Save changes' : 'Add question' ?></button>
        <a class="btn" href="<?= e(url('questions.php?course=' . urlencode((string) $values['course_code']))) ?>">Cancel</a>
    </div>
</form>
<?php endif; ?>
<?php page_end(); ?>
