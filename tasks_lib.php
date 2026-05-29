<?php
declare(strict_types=1);

function tasks_file(): string
{
    return __DIR__ . '/data/tasks.json';
}

function audit_file(): string
{
    return __DIR__ . '/data/audit.json';
}

function notifications_file(): string
{
    return __DIR__ . '/data/notifications.json';
}

function ensure_tasks_store(): void
{
    $dir = __DIR__ . '/data';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }

    $path = tasks_file();
    if (!is_file($path)) {
        file_put_contents($path, json_encode([], JSON_UNESCAPED_SLASHES));
    }

    $audit = audit_file();
    if (!is_file($audit)) {
        file_put_contents($audit, json_encode([], JSON_UNESCAPED_SLASHES));
    }
}

function load_tasks(): array
{
    ensure_tasks_store();
    $data = json_decode((string)file_get_contents(tasks_file()), true);
    if (!is_array($data)) {
        return [];
    }
    return $data;
}

function save_tasks(array $tasks): bool
{
    ensure_tasks_store();
    return file_put_contents(tasks_file(), json_encode($tasks, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)) !== false;
}

function load_audit(): array
{
    ensure_tasks_store();
    $data = json_decode((string)file_get_contents(audit_file()), true);
    if (!is_array($data)) {
        return [];
    }
    return $data;
}

function save_audit(array $entries): bool
{
    ensure_tasks_store();
    return file_put_contents(audit_file(), json_encode($entries, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)) !== false;
}

function log_audit(string $action, string $taskId, array $actor, array $meta = []): void
{
    $entries = load_audit();
    $entries[] = [
        'id' => bin2hex(random_bytes(6)),
        'timestamp' => date('c'),
        'action' => $action,
        'task_id' => $taskId,
        'actor' => [
            'username' => $actor['username'] ?? 'system',
            'display_name' => $actor['display_name'] ?? ($actor['username'] ?? 'system'),
            'role' => $actor['role'] ?? 'system',
        ],
        'meta' => $meta,
    ];

    $entries = array_slice($entries, -500);
    save_audit($entries);
}

function load_notifications(): array
{
    ensure_tasks_store();
    $path = notifications_file();
    if (!is_file($path)) {
        $defaults = [
            'enabled' => false,
            'remind_before_days' => 1,
            'send_overdue_daily' => true,
            'email_from' => '',
            'cron_token' => bin2hex(random_bytes(12)),
        ];
        file_put_contents($path, json_encode($defaults, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
        return $defaults;
    }
    $data = json_decode((string)file_get_contents($path), true);
    if (!is_array($data)) {
        return [];
    }
    if (empty($data['cron_token'])) {
        $data['cron_token'] = bin2hex(random_bytes(12));
        save_notifications($data);
    }
    return $data;
}

function save_notifications(array $settings): bool
{
    ensure_tasks_store();
    return file_put_contents(notifications_file(), json_encode($settings, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)) !== false;
}

function generate_task_id(): string
{
    return 'T-' . date('YmdHis') . '-' . bin2hex(random_bytes(3));
}

function normalize_uploads(array $files): array
{
    $normalized = [];
    if (!isset($files['name']) || !is_array($files['name'])) {
        return $normalized;
    }

    $count = count($files['name']);
    for ($i = 0; $i < $count; $i++) {
        if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $normalized[] = [
            'name' => $files['name'][$i] ?? '',
            'type' => $files['type'][$i] ?? '',
            'tmp_name' => $files['tmp_name'][$i] ?? '',
            'error' => $files['error'][$i] ?? UPLOAD_ERR_NO_FILE,
            'size' => $files['size'][$i] ?? 0,
        ];
    }

    return $normalized;
}

function ensure_upload_dir(string $subdir): string
{
    $dir = __DIR__ . '/uploads/' . $subdir;
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    return $dir;
}

function store_uploads(?array $files, string $subdir, int $maxCount = 5, int $maxSize = 20971520): array
{
    if ($files === null) {
        return ['files' => []];
    }

    $items = normalize_uploads($files);
    if (count($items) > $maxCount) {
        return ['error' => 'Too many files uploaded. Maximum is ' . $maxCount . '.'];
    }

    $stored = [];
    $dir = ensure_upload_dir($subdir);

    foreach ($items as $item) {
        if (($item['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['error' => 'File upload failed.'];
        }
        if (($item['size'] ?? 0) > $maxSize) {
            return ['error' => 'File exceeds size limit (20MB).'];
        }

        $original = (string)($item['name'] ?? 'file');
        $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
        $safeExt = $ext !== '' ? ('.' . preg_replace('/[^a-z0-9]/', '', $ext)) : '';
        $storedName = date('YmdHis') . '-' . bin2hex(random_bytes(5)) . $safeExt;
        $target = $dir . '/' . $storedName;

        if (!move_uploaded_file((string)($item['tmp_name'] ?? ''), $target)) {
            return ['error' => 'Unable to store uploaded file.'];
        }

        $stored[] = [
            'id' => bin2hex(random_bytes(8)),
            'name' => $original,
            'stored' => $storedName,
            'mime' => (string)($item['type'] ?? 'application/octet-stream'),
            'size' => (int)($item['size'] ?? 0),
            'uploaded_at' => date('c'),
            'kind' => $subdir,
        ];
    }

    return ['files' => $stored];
}

function find_task_index(array $tasks, string $taskId): ?int
{
    foreach ($tasks as $index => $task) {
        if (($task['id'] ?? '') === $taskId) {
            return $index;
        }
    }
    return null;
}

function task_assignees(array $task): array
{
    if (isset($task['assignees']) && is_array($task['assignees'])) {
        return array_values(array_filter($task['assignees'], static function ($value) {
            return $value !== null && $value !== '';
        }));
    }
    if (!empty($task['assigned_to'])) {
        return [(string)$task['assigned_to']];
    }
    return [];
}

function task_submission(array $task, string $username): ?array
{
    $submissions = $task['submissions'] ?? [];
    if (isset($submissions[$username]) && is_array($submissions[$username])) {
        return $submissions[$username];
    }
    if (!empty($task['assigned_to']) && $task['assigned_to'] === $username) {
        $legacyFiles = $task['submission_files'] ?? [];
        if (!is_array($legacyFiles)) {
            $legacyFiles = [];
        }
        $legacy = [
            'actual_time' => $task['actual_time'] ?? 0,
            'submitted_at' => $task['submitted_at'] ?? null,
            'details' => $task['submission_details'] ?? '',
            'files' => $legacyFiles,
            'history' => [],
            'quality_score' => $task['quality_score'] ?? null,
            'reviewer' => $task['reviewer'] ?? null,
            'review_date' => $task['review_date'] ?? null,
        ];
        if (!empty($legacy['submitted_at']) || !empty($legacy['details']) || !empty($legacyFiles)) {
            return $legacy;
        }
    }
    return null;
}

function task_status_for(array $task, string $username): string
{
    $submission = task_submission($task, $username);
    if (!$submission) {
        $legacyStatus = (string)($task['status'] ?? '');
        if ($legacyStatus === 'Completed') {
            return 'Completed';
        }
        if ($legacyStatus === 'Submitted') {
            return 'Submitted';
        }
        return 'Assigned';
    }
    if (!empty($submission['review_date'])) {
        return 'Completed';
    }
    return 'Submitted';
}

function task_due_date(array $task): ?string
{
    $due = $task['due_date'] ?? null;
    if (!is_string($due) || trim($due) === '') {
        return null;
    }
    return $due;
}

function is_overdue(array $task): bool
{
    $due = task_due_date($task);
    if (!$due) {
        return false;
    }
    $timestamp = strtotime($due);
    if ($timestamp === false) {
        return false;
    }
    $endOfDay = strtotime(date('Y-m-d 23:59:59', $timestamp));
    return time() > $endOfDay;
}

function normalize_tags(string $value): array
{
    $parts = array_filter(array_map('trim', explode(',', $value)), static function ($item) {
        return $item !== '';
    });
    $unique = [];
    foreach ($parts as $part) {
        $lower = strtolower($part);
        if (!isset($unique[$lower])) {
            $unique[$lower] = $part;
        }
    }
    return array_values($unique);
}

function normalize_subtasks(string $value): array
{
    $lines = preg_split('/\r?\n/', $value);
    $tasks = [];
    foreach ($lines as $line) {
        $text = trim($line);
        if ($text === '') {
            continue;
        }
        $tasks[] = [
            'id' => bin2hex(random_bytes(4)),
            'text' => $text,
            'completed_by' => [],
        ];
    }
    return $tasks;
}

function mentions_from(string $text): array
{
    preg_match_all('/@([a-z0-9._-]+)/i', $text, $matches);
    if (!isset($matches[1])) {
        return [];
    }
    $unique = [];
    foreach ($matches[1] as $mention) {
        $key = strtolower($mention);
        $unique[$key] = $mention;
    }
    return array_values($unique);
}

function is_previewable(string $filename): bool
{
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    return in_array($ext, ['png', 'jpg', 'jpeg', 'gif', 'webp', 'pdf'], true);
}

function file_preview_type(string $filename): string
{
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    if (in_array($ext, ['png', 'jpg', 'jpeg', 'gif', 'webp'], true)) {
        return 'image';
    }
    if ($ext === 'pdf') {
        return 'pdf';
    }
    return 'none';
}
