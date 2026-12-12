<?php

declare(strict_types=1);

/**
 * Creates the database tables for the driver configured in .env.
 * Safe to run more than once.
 *
 *   php bin/migrate.php
 */

require dirname(__DIR__) . '/src/bootstrap.php';

use SmartSetter\Database;
use SmartSetter\Migrator;

try {
    $driver = Migrator::migrate();
} catch (Throwable $e) {
    fwrite(STDERR, 'Migration failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

echo "Database ready ({$driver})." . PHP_EOL;
if ($driver === 'sqlite') {
    echo 'File: ' . (SmartSetter\Env::get('SQLITE_PATH', 'storage/smart_setter.sqlite')) . PHP_EOL;
}
echo 'Next: php bin/create-user.php <username> <password> admin   (or php bin/seed-demo.php)' . PHP_EOL;
