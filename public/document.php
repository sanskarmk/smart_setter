<?php

declare(strict_types=1);

require dirname(__DIR__) . '/src/web.php';

use SmartSetter\Auth;
use SmartSetter\Documents;
use SmartSetter\Uploads;

Auth::requireLogin();

$doc = Documents::find((int) input('id'));
$path = $doc ? Uploads::path('documents/' . $doc['stored_name']) : null;
if (!$doc || $path === null || !is_file($path)) {
    http_response_code(404);
    exit('Not found.');
}
Auth::requireCourse((string) $doc['course_code']);

$disposition = input('download') === '1' ? 'attachment' : 'inline';
$filename = preg_replace('/[^A-Za-z0-9._ -]/', '_', (string) $doc['original_name']) ?: 'document.pdf';

header('Content-Type: application/pdf');
header('Content-Length: ' . filesize($path));
header("Content-Disposition: {$disposition}; filename=\"{$filename}\"");
header('Cache-Control: private, max-age=3600');
readfile($path);
