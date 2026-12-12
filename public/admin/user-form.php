<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/src/web.php';
require dirname(__DIR__, 2) . '/templates/layout.php';

use SmartSetter\Auth;
use SmartSetter\Courses;
use SmartSetter\Users;

$me = Auth::requireAdmin();

$id = (int) input('id');
$existing = $id ? Users::find($id) : null;
if ($id && !$existing) {
    http_response_code(404);
    exit('User not found.');
}

$courses = Courses::all();
$errors = [];
$values = [
    'username' => $existing['username'] ?? '',
    'role' => $existing['role'] ?? 'faculty',
    'courses' => $existing ? Users::courseCodes($id) : [],
];

if (is_post()) {
    verify_csrf();
    $values = [
        'username' => input('username'),
        'role' => input('role'),
        'courses' => array_values(array_filter((array) ($_POST['courses'] ?? []), 'is_string')),
    ];
    $password = (string) ($_POST['password'] ?? '');

    if ($existing && $id === $me['id'] && $values['role'] !== 'admin') {
        $errors[] = "You can't remove your own admin role.";
    } elseif ($existing && $existing['role'] === 'admin' && $values['role'] !== 'admin' && Users::adminCount() <= 1) {
        $errors[] = 'There must be at least one admin.';
    }
    if (!$errors) {
        $errors = $existing
            ? Users::update($id, $values['username'], $password, $values['role'], $values['courses'])
            : Users::create($values['username'], $password, $values['role'], $values['courses']);
    }
    if (!$errors) {
        flash('success', $existing ? 'User updated.' : 'User created.');
        redirect('admin/users.php');
    }
}

page_start($existing ? 'Edit user' : 'Add user', 'users');
render_errors($errors);
?>
<form class="card" method="post" style="max-width:640px" autocomplete="off">
    <?= csrf_field() ?>
    <?php if ($existing): ?><input type="hidden" name="id" value="<?= (int) $id ?>"><?php endif; ?>

    <div class="row">
        <div class="field">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" value="<?= e($values['username']) ?>" required autocomplete="off">
        </div>
        <div class="field">
            <label for="role">Role</label>
            <select id="role" name="role">
                <option value="faculty" <?= $values['role'] === 'faculty' ? 'selected' : '' ?>>Faculty: works on allotted courses</option>
                <option value="admin" <?= $values['role'] === 'admin' ? 'selected' : '' ?>>Admin: full access</option>
            </select>
        </div>
    </div>

    <div class="field">
        <label for="password">Password <?= $existing ? '<span class="muted">(leave blank to keep the current one)</span>' : '' ?></label>
        <input type="password" id="password" name="password" <?= $existing ? '' : 'required' ?> minlength="8" autocomplete="new-password">
        <div class="hint">At least 8 characters.</div>
    </div>

    <div class="field">
        <label>Allotted courses <span class="muted">(faculty only; admins can use every course)</span></label>
        <?php if (!$courses): ?>
            <div class="muted">No courses yet. Add some under Courses &amp; blueprints.</div>
        <?php else: ?>
            <div class="choices">
                <?php foreach ($courses as $c): ?>
                    <label><input type="checkbox" name="courses[]" value="<?= e($c['code']) ?>" <?= in_array($c['code'], $values['courses'], true) ? 'checked' : '' ?>> <?= e($c['code']) ?> · <?= e($c['name']) ?></label>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="actions">
        <button class="btn btn-primary" type="submit"><?= $existing ? 'Save changes' : 'Create user' ?></button>
        <a class="btn" href="<?= e(url('admin/users.php')) ?>">Cancel</a>
    </div>
</form>
<?php page_end(); ?>
