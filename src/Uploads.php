<?php

declare(strict_types=1);

namespace SmartSetter;

use RuntimeException;

/**
 * Stores uploaded files on disk (UPLOAD_DIR) and validates them.
 * The database only keeps the relative path, which keeps both SQLite and
 * PostgreSQL setups small and portable.
 */
final class Uploads
{
    private const IMAGE_TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];
    private const MAX_IMAGE_BYTES = 2 * 1024 * 1024;
    private const MAX_PDF_BYTES = 10 * 1024 * 1024;

    public static function baseDir(): string
    {
        $dir = Env::get('UPLOAD_DIR', 'storage/uploads') ?? 'storage/uploads';
        if (!str_starts_with($dir, '/') && !preg_match('/^[A-Za-z]:[\\\\\/]/', $dir)) {
            $dir = ROOT_PATH . '/' . $dir;
        }
        return rtrim($dir, '/\\');
    }

    /** Absolute path for a relative upload path, or null if it would escape the upload dir. */
    public static function path(string $relative): ?string
    {
        if ($relative === '' || str_contains($relative, '..') || str_contains($relative, "\0")) {
            return null;
        }
        return self::baseDir() . '/' . ltrim($relative, '/');
    }

    /**
     * Saves an uploaded question image.
     *
     * @param array<string,mixed> $file one entry of $_FILES
     * @return string|null relative path, or null when no file was chosen
     */
    public static function saveImage(array $file): ?string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        self::assertUploaded($file, self::MAX_IMAGE_BYTES);
        $mime = self::detectMime((string) $file['tmp_name']);
        if (!isset(self::IMAGE_TYPES[$mime]) || @getimagesize((string) $file['tmp_name']) === false) {
            throw new RuntimeException('The image must be a JPG, PNG, GIF or WebP file.');
        }
        return self::store((string) $file['tmp_name'], 'questions', self::IMAGE_TYPES[$mime]);
    }

    /**
     * Saves an uploaded PDF.
     *
     * @param array<string,mixed> $file
     * @return array{stored_name:string,original_name:string,mime:string,size:int}
     */
    public static function savePdf(array $file): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            throw new RuntimeException('Choose a PDF file to upload.');
        }
        self::assertUploaded($file, self::MAX_PDF_BYTES);
        if (self::detectMime((string) $file['tmp_name']) !== 'application/pdf') {
            throw new RuntimeException('Only PDF files are allowed.');
        }
        $relative = self::store((string) $file['tmp_name'], 'documents', 'pdf');
        return [
            'stored_name' => basename($relative),
            'original_name' => mb_substr(basename((string) $file['name']), 0, 200),
            'mime' => 'application/pdf',
            'size' => (int) $file['size'],
        ];
    }

    /** Copies a local file into the upload dir (used by the demo seeder). */
    public static function importFile(string $source, string $folder, string $ext): string
    {
        $relative = self::allocate($folder, $ext);
        if (!copy($source, (string) self::path($relative))) {
            throw new RuntimeException('Could not copy ' . $source);
        }
        return $relative;
    }

    public static function delete(string $relative): void
    {
        $path = self::path($relative);
        if ($path !== null && is_file($path)) {
            @unlink($path);
        }
    }

    /** @param array<string,mixed> $file */
    private static function assertUploaded(array $file, int $maxBytes): void
    {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            throw new RuntimeException('That file is too large.');
        }
        if ($error !== UPLOAD_ERR_OK || !is_uploaded_file((string) ($file['tmp_name'] ?? ''))) {
            throw new RuntimeException('The upload failed. Please try again.');
        }
        if ((int) $file['size'] > $maxBytes) {
            throw new RuntimeException('That file is too large (limit ' . format_bytes($maxBytes) . ').');
        }
    }

    private static function detectMime(string $path): string
    {
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        return (string) $finfo->file($path);
    }

    private static function store(string $tmpPath, string $folder, string $ext): string
    {
        $relative = self::allocate($folder, $ext);
        if (!move_uploaded_file($tmpPath, (string) self::path($relative))) {
            throw new RuntimeException('Could not save the uploaded file.');
        }
        return $relative;
    }

    private static function allocate(string $folder, string $ext): string
    {
        $dir = self::baseDir() . '/' . $folder;
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException('Upload folder is not writable: ' . $dir);
        }
        return $folder . '/' . bin2hex(random_bytes(12)) . '.' . $ext;
    }
}
