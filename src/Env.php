<?php

declare(strict_types=1);

namespace SmartSetter;

/**
 * Tiny .env reader. Real environment variables win over values in the file,
 * so the same code works with `DB_DRIVER=pgsql php -S ...` and with a .env file.
 */
final class Env
{
    /** @var array<string,string> */
    private static array $vars = [];

    public static function load(string $file): void
    {
        if (!is_file($file)) {
            return;
        }
        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
                continue;
            }
            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);

            if ($value !== '' && ($value[0] === '"' || $value[0] === "'")) {
                $quote = $value[0];
                $end = strrpos($value, $quote);
                $value = $end > 0 ? substr($value, 1, $end - 1) : substr($value, 1);
            } else {
                // strip trailing " # comment" on unquoted values
                $value = trim(preg_replace('/\s+#.*$/', '', $value) ?? $value);
            }
            self::$vars[$key] = $value;
        }
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        $fromEnv = getenv($key);
        if ($fromEnv !== false && $fromEnv !== '') {
            return $fromEnv;
        }
        $value = self::$vars[$key] ?? null;
        return ($value === null || $value === '') ? $default : $value;
    }
}
