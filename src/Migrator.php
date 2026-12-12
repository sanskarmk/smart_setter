<?php

declare(strict_types=1);

namespace SmartSetter;

use RuntimeException;

final class Migrator
{
    /** Creates any missing tables for the configured database driver. */
    public static function migrate(): string
    {
        $driver = Database::driver();
        $file = ROOT_PATH . "/database/schema/{$driver}.sql";
        $sql = is_file($file) ? file_get_contents($file) : false;
        if ($sql === false) {
            throw new RuntimeException("Schema file not found: {$file}");
        }
        Database::pdo()->exec($sql);
        return $driver;
    }

    public static function isMigrated(): bool
    {
        try {
            Database::value('SELECT COUNT(*) FROM users');
            return true;
        } catch (\Throwable) {
            return false;
        }
    }
}
