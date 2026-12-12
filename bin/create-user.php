<?php

declare(strict_types=1);

/**
 * Creates a user from the command line.
 *
 *   php bin/create-user.php <username> <password> <admin|faculty> [course,course,...]
 */

require dirname(__DIR__) . '/src/bootstrap.php';

use SmartSetter\Migrator;
use SmartSetter\Users;

if ($argc < 4) {
    fwrite(STDERR, "Usage: php bin/create-user.php <username> <password> <admin|faculty> [course,course,...]\n");
    exit(1);
}

[, $username, $password, $role] = $argv;
$courses = isset($argv[4]) ? array_filter(array_map('trim', explode(',', $argv[4]))) : [];

try {
    Migrator::migrate();
    $errors = Users::create($username, $password, $role, array_values($courses));
} catch (Throwable $e) {
    fwrite(STDERR, 'Failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

if ($errors) {
    fwrite(STDERR, implode(PHP_EOL, $errors) . PHP_EOL);
    exit(1);
}
echo "Created {$role} '{$username}'." . PHP_EOL;
