<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/src/web.php';
require dirname(__DIR__, 2) . '/templates/layout.php';

use SmartSetter\Auth;
use SmartSetter\Users;

$me = Auth::requireAdmin();

if (is_post()) {
    verify_csrf();
    $id = (int) input('id');
    $target = Users::find($id);
    if (input('action') === 'delete' && $target) {
        if ($id === $me['id']) {
            flash('error', "You can't delete your own account.");
        } elseif ($target['role'] === 'admin' && Users::adminCount() <= 1) {
            flash('error', 'There must be at least one admin.');
        } else {
            Users::delete($id);
            flash('success', 'User deleted.');
        }
    }
    redirect('admin/users.php');
}

$users = Users::all();
page_start('Users', 'users');
?>
<div class="actions" style="margin-bottom:1rem">
    <a class="btn btn-primary" href="<?= e(url('admin/user-form.php')) ?>">+ Add user</a>
</div>
<div class="table-wrap">
    <table>
        <thead><tr><th>Username</th><th>Role</th><th>Courses</th><th>Created</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td><strong><?= e($u['username']) ?></strong><?= (int) $u['id'] === $me['id'] ? ' <span class="muted small">(you)</span>' : '' ?></td>
                <td><span class="badge <?= $u['role'] === 'admin' ? '' : 'badge-muted' ?>"><?= e($u['role']) ?></span></td>
                <td><?= $u['role'] === 'admin' ? '<span class="muted">all</span>' : (int) $u['course_count'] ?></td>
                <td class="muted"><?= e(substr((string) $u['created_at'], 0, 10)) ?></td>
                <td>
                    <div class="actions">
                        <a class="btn btn-sm" href="<?= e(url('admin/user-form.php?id=' . (int) $u['id'])) ?>">Edit</a>
                        <?php if ((int) $u['id'] !== $me['id']): ?>
                            <form class="inline" method="post" data-confirm="Delete user <?= e($u['username']) ?>?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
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
<?php page_end(); ?>
