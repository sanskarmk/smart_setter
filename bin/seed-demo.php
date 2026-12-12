<?php

declare(strict_types=1);

/**
 * Adds synthetic demo data (two users, two courses, ~120 questions, two PDFs).
 * Existing data is left alone, so it is safe to run again.
 *
 *   php bin/seed-demo.php
 */

require dirname(__DIR__) . '/src/bootstrap.php';

use SmartSetter\Env;
use SmartSetter\Migrator;
use SmartSetter\Seeder;

try {
    Migrator::migrate();
    $added = Seeder::demo();
} catch (Throwable $e) {
    fwrite(STDERR, 'Seeding failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

printf(
    "Added %d users, %d courses, %d questions, %d documents.\n",
    $added['users'],
    $added['courses'],
    $added['questions'],
    $added['documents']
);
echo PHP_EOL . "Demo logins (change or delete these before any real use):" . PHP_EOL;
echo '  admin    / ' . Env::get('SEED_ADMIN_PASSWORD', 'admin123') . PHP_EOL;
echo '  faculty  / ' . Env::get('SEED_FACULTY_PASSWORD', 'faculty123') . '   (course demo501 only)' . PHP_EOL;
