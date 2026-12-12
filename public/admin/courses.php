<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/src/web.php';
require dirname(__DIR__, 2) . '/templates/layout.php';

use SmartSetter\Auth;
use SmartSetter\Courses;

Auth::requireAdmin();
$errors = [];
$new = ['code' => '', 'name' => ''];

if (is_post()) {
    verify_csrf();
    $action = input('action');

    if ($action === 'create') {
        $new = ['code' => input('code'), 'name' => input('name')];
        $errors = Courses::create($new['code'], $new['name']);
        if (!$errors) {
            flash('success', 'Course created. Now define its blueprint.');
            redirect('admin/blueprint.php?course=' . urlencode(strtolower($new['code'])));
        }
    } elseif ($action === 'delete' && Courses::find(input('code'))) {
        Courses::delete(input('code'));
        flash('success', 'Course and all its questions deleted.');
        redirect('admin/courses.php');
    } elseif ($action === 'reset_used' && Courses::find(input('code'))) {
        $n = Courses::resetUsed(input('code'));
        flash('success', "All {$n} questions are marked as unused again.");
        redirect('admin/courses.php');
    }
}

$courses = Courses::withStats();
page_start('Courses & blueprints', 'courses');
render_errors($errors);
?>
<?php if (!$courses): ?>
    <div class="card empty">No courses yet. Add the first one below.</div>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Code</th><th>Name</th><th class="num">Blueprint slots</th><th class="num">Questions</th><th class="num">Unused</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($courses as $c): ?>
                <tr>
                    <td><span class="tag"><?= e($c['code']) ?></span></td>
                    <td><?= e($c['name']) ?></td>
                    <td class="num"><?= (int) $c['slots'] ?: '<span class="badge badge-warn">none</span>' ?></td>
                    <td class="num"><?= (int) $c['questions'] ?></td>
                    <td class="num"><?= (int) $c['available'] ?></td>
                    <td>
                        <div class="actions">
                            <a class="btn btn-sm" href="<?= e(url('admin/blueprint.php?course=' . urlencode($c['code']))) ?>">Blueprint</a>
                            <form class="inline" method="post" data-confirm="Mark every question in <?= e($c['code']) ?> as unused again?">
                                <?= csrf_field() ?><input type="hidden" name="action" value="reset_used"><input type="hidden" name="code" value="<?= e($c['code']) ?>">
                                <button class="btn btn-sm" type="submit">Reset used</button>
                            </form>
                            <form class="inline" method="post" data-confirm="Delete <?= e($c['code']) ?> together with all its questions and documents? This cannot be undone.">
                                <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="code" value="<?= e($c['code']) ?>">
                                <button class="btn btn-sm btn-danger" type="submit">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<form class="card" method="post" style="max-width:640px">
    <h2>Add a course</h2>
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="create">
    <div class="row">
        <div class="field">
            <label for="code">Course code</label>
            <input type="text" id="code" name="code" value="<?= e($new['code']) ?>" required pattern="[A-Za-z0-9_]{3,20}" placeholder="e.g. it501e">
            <div class="hint">3-20 letters, numbers or underscores. Stored in lowercase.</div>
        </div>
        <div class="field" style="flex:2 1 260px">
            <label for="name">Course name</label>
            <input type="text" id="name" name="name" value="<?= e($new['name']) ?>" required maxlength="120" placeholder="e.g. Advanced Java">
        </div>
    </div>
    <button class="btn btn-primary" type="submit">Add course</button>
</form>
<?php page_end(); ?>
