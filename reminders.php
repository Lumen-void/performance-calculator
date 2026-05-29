<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/tasks_lib.php';

$settings = load_notifications();
if (empty($settings) || empty($settings['enabled'])) {
    echo "Reminders disabled.\n";
    exit;
}

if (PHP_SAPI !== 'cli') {
    $token = (string)($_GET['token'] ?? '');
    if ($token === '' || $token !== ($settings['cron_token'] ?? '')) {
        http_response_code(403);
        echo 'Invalid token.';
        exit;
    }
}

$users = load_users();
$userMap = [];
foreach ($users as $user) {
    if (!empty($user['username'])) {
        $userMap[$user['username']] = $user;
    }
}

function send_email(string $to, string $subject, string $body, string $from): bool
{
    $headers = [];
    if ($from !== '') {
        $headers[] = 'From: ' . $from;
    }
    $headers[] = 'Content-Type: text/plain; charset=utf-8';
    return mail($to, $subject, $body, implode("\r\n", $headers));
}

$tasks = load_tasks();
$updated = false;
$today = date('Y-m-d');
$todayTs = strtotime($today);
$remindBefore = (int)($settings['remind_before_days'] ?? 1);
$sendOverdueDaily = !empty($settings['send_overdue_daily']);

foreach ($tasks as &$task) {
    $due = task_due_date($task);
    if (!$due) {
        continue;
    }
    $dueTs = strtotime($due);
    if ($dueTs === false) {
        continue;
    }

    $assignees = task_assignees($task);
    foreach ($assignees as $assignee) {
        $status = task_status_for($task, $assignee);
        if ($status === 'Completed') {
            continue;
        }

        $daysUntil = (int)floor(($dueTs - $todayTs) / 86400);
        $type = null;
        if ($daysUntil >= 0 && $daysUntil <= $remindBefore) {
            $type = 'due';
        }
        if ($daysUntil < 0) {
            $type = 'overdue';
        }
        if ($type === null) {
            continue;
        }

        $reminderLog = $task['reminder_log'][$assignee] ?? [];
        $lastSent = $reminderLog[$type] ?? null;
        if ($type === 'overdue' && !$sendOverdueDaily && $lastSent) {
            continue;
        }
        if ($lastSent === $today) {
            continue;
        }

        $assigneeInfo = $userMap[$assignee] ?? [];
        $title = (string)($task['title'] ?? 'Task');
        $message = ($type === 'overdue')
            ? "Overdue: {$title} (due {$due})"
            : "Reminder: {$title} is due on {$due}";
        $message .= "\nPriority: " . ($task['priority'] ?? 'Medium');

        $sent = false;
        if (!empty($assigneeInfo['email']) && !empty($settings['email_from'])) {
            $sent = send_email((string)$assigneeInfo['email'], 'Task Reminder', $message, (string)$settings['email_from']) || $sent;
        }
        // Email-only reminders.

        $task['reminder_log'][$assignee][$type] = $today;
        $updated = true;

        log_audit('reminder_sent', (string)($task['id'] ?? ''), ['username' => 'system', 'display_name' => 'System', 'role' => 'system'], [
            'assignee' => $assignee,
            'type' => $type,
            'sent' => $sent,
        ]);
    }
}
unset($task);

if ($updated) {
    save_tasks($tasks);
}

echo "Reminders processed.\n";
