<?php

declare(strict_types=1);

require dirname(__DIR__) . '/src/web.php';
require dirname(__DIR__) . '/templates/layout.php';

use SmartSetter\Auth;
use SmartSetter\Documents;
use SmartSetter\Uploads;

$user = Auth::requireLogin();
$courses = Auth::courses();
$codes = array_column($courses, 'code');
$errors = [];

if (is_post()) {
    verify_csrf();
    Auth::requireAdmin();
    $action = input('action');

    if ($action === 'upload') {
        $course = input('course');
        $kind = input('kind');
        $title = input('title');
        if (!in_array($course, $codes, true)) {
            $errors[] = 'Choose a course.';
        }
        if (!isset(Documents::KINDS[$kind])) {
            $errors[] = 'Choose a document type.';
        }
        if ($title === '' || mb_strlen($title) > 150) {
            $errors[] = 'Enter a title (up to 150 characters).';
        }
        if (!$errors) {
            try {
                $file = Uploads::savePdf($_FILES['file'] ?? []);
                Documents::create($course, $kind, $title, $file, $user['id']);
                flash('success', 'Document uploaded.');
                redirect('documents.php?course=' . urlencode($course));
            } catch (RuntimeException $e) {
                $errors[] = $e->getMessage();
            }
        }
    } elseif ($action === 'delete') {
        Documents::delete((int) input('id'));
        flash('success', 'Document deleted.');
        redirect('documents.php');
    }
}

$courseFilter = input('course');
$kindFilter = input('kind');
$docs = Documents::listFor($codes, in_array($courseFilter, $codes, true) ? $courseFilter : '', $kindFilter);

page_start('Documents', 'documents');
render_errors($errors);
?>
<form class="card filters" method="get">
    <div class="field" style="flex:2 1 220px">
        <label for="f-course">Course</label>
        <select id="f-course" name="course"><?= course_options($courses, $courseFilter, 'All courses') ?></select>
    </div>
    <div class="field">
        <label for="f-kind">Type</label>
        <select id="f-kind" name="kind">
            <option value="">All</option>
            <?php foreach (Documents::KINDS as $k => $label): ?><option value="<?= e($k) ?>" <?= $kindFilter === $k ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
        </select>
    </div>
    <div class="field" style="flex:0 0 auto"><button class="btn btn-primary" type="submit">Filter</button></div>
</form>

<?php if (!$docs): ?>
    <div class="card empty">No documents yet.<?= Auth::isAdmin() ? ' Upload one below.' : '' ?></div>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Title</th><th>Course</th><th>Type</th><th class="num">Size</th><th>Added</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($docs as $d): ?>
                <tr>
                    <td><strong><?= e($d['title']) ?></strong><div class="muted small"><?= e($d['original_name']) ?></div></td>
                    <td><span class="tag"><?= e($d['course_code']) ?></span> <span class="muted small"><?= e($d['course_name']) ?></span></td>
                    <td><span class="badge <?= $d['kind'] === 'curriculum' ? '' : 'badge-warn' ?>"><?= e(Documents::KINDS[$d['kind']] ?? $d['kind']) ?></span></td>
                    <td class="num"><?= e(format_bytes((int) $d['size_bytes'])) ?></td>
                    <td class="muted"><?= e(substr((string) $d['created_at'], 0, 10)) ?></td>
                    <td>
                        <div class="actions">
                            <a class="btn btn-sm" href="<?= e(url('document.php?id=' . (int) $d['id'])) ?>" target="_blank" rel="noopener">View</a>
                            <a class="btn btn-sm" href="<?= e(url('document.php?id=' . (int) $d['id'] . '&download=1')) ?>">Download</a>
                            <?php if (Auth::isAdmin()): ?>
                                <form class="inline" method="post" data-confirm="Delete this document?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                                    <button class="btn btn-sm btn-danger" type="submit">Delete</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php if (Auth::isAdmin()): ?>
<form class="card" method="post" enctype="multipart/form-data" style="max-width:760px">
    <h2>Upload a document</h2>
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="upload">
    <div class="row">
        <div class="field" style="flex:2 1 260px">
            <label for="u-course">Course</label>
            <select id="u-course" name="course" required><?= course_options($courses, input('course')) ?></select>
        </div>
        <div class="field">
            <label for="u-kind">Type</label>
            <select id="u-kind" name="kind" required>
                <?php foreach (Documents::KINDS as $k => $label): ?><option value="<?= e($k) ?>"><?= e($label) ?></option><?php endforeach; ?>
            </select>
        </div>
    </div>
    <div class="field">
        <label for="u-title">Title</label>
        <input type="text" id="u-title" name="title" maxlength="150" required placeholder="e.g. Advanced Java: curriculum 2026">
    </div>
    <div class="field">
        <label for="u-file">PDF file <span class="muted">(up to 10 MB)</span></label>
        <input type="file" id="u-file" name="file" accept="application/pdf" required>
    </div>
    <button class="btn btn-primary" type="submit">Upload</button>
</form>
<?php endif; ?>
<?php page_end(); ?>
