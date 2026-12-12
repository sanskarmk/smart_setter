<?php

declare(strict_types=1);

require dirname(__DIR__) . '/src/web.php';
require dirname(__DIR__) . '/templates/layout.php';

use SmartSetter\Auth;
use SmartSetter\Users;

$user = Auth::requireLogin();
$errors = [];

if (is_post()) {
    verify_csrf();
    $current = (string) ($_POST['current'] ?? '');
    $new = (string) ($_POST['new'] ?? '');
    $repeat = (string) ($_POST['repeat'] ?? '');

    $row = Users::find($user['id']);
    if (!$row || !password_verify($current, (string) $row['password_hash'])) {
        $errors[] = 'Your current password is not correct.';
    }
    if (strlen($new) < 8) {
        $errors[] = 'The new password must be at least 8 characters.';
    }
    if ($new !== $repeat) {
        $errors[] = 'The new passwords do not match.';
    }
    if (!$errors) {
        Users::setPassword($user['id'], $new);
        flash('success', 'Password updated.');
        redirect('dashboard.php');
    }
}

page_start('Change password');
render_errors($errors);
?>
<div class="card" style="max-width:480px">
    <form method="post">
        <?= csrf_field() ?>
        <div class="field">
            <label for="current">Current password</label>
            <input type="password" id="current" name="current" required autocomplete="current-password">
        </div>
        <div class="field">
            <label for="new">New password</label>
            <input type="password" id="new" name="new" required minlength="8" autocomplete="new-password">
            <div class="hint">At least 8 characters.</div>
        </div>
        <div class="field">
            <label for="repeat">Repeat new password</label>
            <input type="password" id="repeat" name="repeat" required autocomplete="new-password">
        </div>
        <button class="btn btn-primary" type="submit">Update password</button>
    </form>
</div>
<?php page_end(); ?>
