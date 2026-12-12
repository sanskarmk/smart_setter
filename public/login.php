<?php

declare(strict_types=1);

require dirname(__DIR__) . '/src/web.php';

use SmartSetter\Auth;
use SmartSetter\Env;

if (Auth::user()) {
    redirect('dashboard.php');
}

$error = '';
if (is_post()) {
    verify_csrf();
    if (Auth::attempt(input('username'), (string) ($_POST['password'] ?? ''))) {
        redirect('dashboard.php');
    }
    $error = 'Incorrect username or password.';
}

$app = Env::get('APP_NAME', 'SmartSetter');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in · <?= e($app) ?></title>
    <link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
</head>
<body>
<div class="login-wrap">
    <form class="login-card" method="post" autocomplete="on">
        <div class="brand"><span class="brand-mark">S</span><span><?= e($app) ?></span></div>
        <h1>Sign in</h1>
        <p class="muted small">Build question papers from your question bank.</p>
        <?php foreach (take_flashes() as $f): ?><div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div><?php endforeach; ?>
        <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
        <?= csrf_field() ?>
        <div class="field">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" value="<?= e(input('username')) ?>" required autofocus autocomplete="username">
        </div>
        <div class="field">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required autocomplete="current-password">
        </div>
        <button class="btn btn-primary" type="submit">Sign in</button>
    </form>
</div>
</body>
</html>
