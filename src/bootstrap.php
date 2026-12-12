<?php

declare(strict_types=1);

/**
 * Shared bootstrap for the web app and the CLI scripts in bin/.
 */

define('ROOT_PATH', dirname(__DIR__));

spl_autoload_register(static function (string $class): void {
    $prefix = 'SmartSetter\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $file = ROOT_PATH . '/src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require ROOT_PATH . '/src/helpers.php';

SmartSetter\Env::load(ROOT_PATH . '/.env');
date_default_timezone_set(SmartSetter\Env::get('APP_TIMEZONE', 'UTC') ?? 'UTC');
