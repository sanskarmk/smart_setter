<?php

declare(strict_types=1);

/**
 * Bootstrap for browser requests: session, security headers, error handling.
 * Every page in public/ starts with: require dirname(__DIR__) . '/src/web.php';
 */

require __DIR__ . '/bootstrap.php';

use SmartSetter\Migrator;

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: same-origin');

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']),
]);
session_name('smartsetter');
session_start();

set_exception_handler(static function (Throwable $e): void {
    http_response_code(500);
    error_log((string) $e);
    $debug = (SmartSetter\Env::get('APP_ENV', 'local') === 'local');
    echo '<!DOCTYPE html><meta charset="utf-8"><title>Error</title>'
        . '<body style="font-family:system-ui;max-width:640px;margin:4rem auto;padding:0 1rem">'
        . '<h1>Something went wrong</h1>';
    if ($debug) {
        echo '<pre style="white-space:pre-wrap;background:#f6f6f6;padding:1rem;border-radius:8px">'
            . htmlspecialchars($e->getMessage(), ENT_QUOTES) . '</pre>';
    }
    echo '</body>';
});

// First run: if the tables don't exist yet, tell the user how to create them.
if (!Migrator::isMigrated()) {
    http_response_code(503);
    echo '<!DOCTYPE html><meta charset="utf-8"><title>Setup needed</title>'
        . '<body style="font-family:system-ui;max-width:640px;margin:4rem auto;padding:0 1rem">'
        . '<h1>Database not set up yet</h1>'
        . '<p>Run these commands in the project folder, then refresh:</p>'
        . '<pre style="background:#f6f6f6;padding:1rem;border-radius:8px">php bin/migrate.php\nphp bin/seed-demo.php   # optional demo data</pre></body>';
    exit;
}
