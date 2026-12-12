<?php

declare(strict_types=1);

require dirname(__DIR__) . '/src/web.php';

use SmartSetter\Auth;

if (is_post()) {
    verify_csrf();
    Auth::logout();
    flash('success', 'You have been signed out.');
    redirect('login.php');
}

redirect('dashboard.php');
