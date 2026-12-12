<?php

declare(strict_types=1);

require dirname(__DIR__) . '/src/web.php';

use SmartSetter\Auth;
use SmartSetter\Questions;
use SmartSetter\Uploads;

Auth::requireLogin();

$question = Questions::find((int) input('id'));
$path = $question && $question['image_path'] ? Uploads::path((string) $question['image_path']) : null;
if (!$question || $path === null || !is_file($path)) {
    http_response_code(404);
    exit('Not found.');
}
Auth::requireCourse((string) $question['course_code']);

$mime = (new finfo(FILEINFO_MIME_TYPE))->file($path) ?: 'application/octet-stream';
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('Cache-Control: private, max-age=3600');
readfile($path);
