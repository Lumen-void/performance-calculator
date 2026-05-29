<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/tasks_lib.php';

require_login();

$taskId = (string)($_GET['task'] ?? '');
$fileId = (string)($_GET['file'] ?? '');

if ($taskId === '' || $fileId === '') {
    http_response_code(400);
    echo 'Invalid request.';
    exit;
}

$user = current_user();
$isOwner = ($user['role'] ?? '') === 'owner';

$tasks = load_tasks();
$task = null;
foreach ($tasks as $entry) {
    if (($entry['id'] ?? '') === $taskId) {
        $task = $entry;
        break;
    }
}

if ($task === null) {
    http_response_code(404);
    echo 'Task not found.';
    exit;
}

if (!$isOwner && ($task['assigned_to'] ?? '') !== ($user['username'] ?? '')) {
    http_response_code(403);
    echo 'Access denied.';
    exit;
}

$fileMeta = null;
foreach (['task_files', 'submission_files'] as $listKey) {
    foreach (($task[$listKey] ?? []) as $file) {
        if (($file['id'] ?? '') === $fileId) {
            $fileMeta = $file;
            break 2;
        }
    }
}

if ($fileMeta === null) {
    http_response_code(404);
    echo 'File not found.';
    exit;
}

$kind = (string)($fileMeta['kind'] ?? 'tasks');
$stored = (string)($fileMeta['stored'] ?? '');
if ($stored === '') {
    http_response_code(404);
    echo 'File not found.';
    exit;
}

if (!in_array($kind, ['tasks', 'submissions'], true)) {
    http_response_code(400);
    echo 'Invalid file reference.';
    exit;
}

$path = __DIR__ . '/uploads/' . $kind . '/' . $stored;
if (!is_file($path)) {
    http_response_code(404);
    echo 'File not found.';
    exit;
}

$mime = (string)($fileMeta['mime'] ?? 'application/octet-stream');
$name = (string)($fileMeta['name'] ?? 'download');
$inline = isset($_GET['inline']) && $_GET['inline'] === '1';

header('Content-Type: ' . $mime);
header('X-Content-Type-Options: nosniff');
header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . basename($name) . '"');
header('Content-Length: ' . filesize($path));

readfile($path);
exit;
