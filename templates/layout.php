<?php

declare(strict_types=1);

use SmartSetter\Auth;
use SmartSetter\Env;

/**
 * Opens the page chrome: <head>, sidebar, flash messages, <main>.
 * Pair every page_start() with a page_end().
 */
function page_start(string $title, string $active = ''): void
{
    $user = Auth::user();
    $app = Env::get('APP_NAME', 'SmartSetter');
    $nav = [
        ['dashboard.php', 'dashboard', 'Dashboard', false],
        ['questions.php', 'questions', 'Question bank', false],
        ['question-form.php', 'question-new', 'Add question', false],
        ['papers.php', 'papers', 'Generate paper', false],
        ['documents.php', 'documents', 'Documents', false],
        ['admin/courses.php', 'courses', 'Courses & blueprints', true],
        ['admin/users.php', 'users', 'Users', true],
    ];
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · <?= e($app) ?></title>
    <link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
</head>
<body>
<div class="shell">
    <aside class="sidebar">
        <a class="brand" href="<?= e(url('dashboard.php')) ?>">
            <span class="brand-mark">S</span>
            <span><?= e($app) ?></span>
        </a>
        <nav>
            <?php foreach ($nav as [$href, $key, $label, $adminOnly]): ?>
                <?php if ($adminOnly && !Auth::isAdmin()) {
                    continue;
                } ?>
                <?php if ($adminOnly && $key === 'courses'): ?><div class="nav-label">Admin</div><?php endif; ?>
                <a href="<?= e(url($href)) ?>" class="<?= $active === $key ? 'active' : '' ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-foot">
            <div class="who">
                <strong><?= e($user['username'] ?? '') ?></strong>
                <span class="badge"><?= e($user['role'] ?? '') ?></span>
            </div>
            <a href="<?= e(url('change-password.php')) ?>">Change password</a>
            <form method="post" action="<?= e(url('logout.php')) ?>">
                <?= csrf_field() ?>
                <button class="link-btn" type="submit">Log out</button>
            </form>
        </div>
    </aside>
    <main class="content">
        <header class="page-head">
            <h1><?= e($title) ?></h1>
        </header>
        <?php foreach (take_flashes() as $f): ?>
            <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
        <?php endforeach; ?>
<?php
}

function page_end(): void
{
    ?>
    </main>
</div>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
<?php
}

/** Renders a list of validation errors as an alert box. */
function render_errors(array $errors): void
{
    if (!$errors) {
        return;
    }
    echo '<div class="alert alert-error"><ul>';
    foreach ($errors as $error) {
        echo '<li>' . e($error) . '</li>';
    }
    echo '</ul></div>';
}

/** <option> list for a course <select>. @param list<array{code:string,name:string}> $courses */
function course_options(array $courses, string $selected = '', string $placeholder = 'Choose a course'): string
{
    $html = '<option value="">' . e($placeholder) . '</option>';
    foreach ($courses as $c) {
        $sel = $c['code'] === $selected ? ' selected' : '';
        $html .= '<option value="' . e($c['code']) . '"' . $sel . '>' . e($c['code']) . ' · ' . e($c['name']) . '</option>';
    }
    return $html;
}
