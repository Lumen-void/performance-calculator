<?php
declare(strict_types=1);

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function fmt_date(?string $value): string
{
    if ($value === null || $value === '') {
        return '-';
    }
    $timestamp = strtotime($value);
    if ($timestamp === false) {
        return $value;
    }
    return date('Y-m-d', $timestamp);
}

function fmt_datetime(?string $value): string
{
    if ($value === null || $value === '') {
        return '-';
    }
    $timestamp = strtotime($value);
    if ($timestamp === false) {
        return $value;
    }
    return date('Y-m-d H:i', $timestamp);
}

function read_flash(): array
{
    $message = '';
    $messageType = 'success';
    if (isset($_GET['msg'])) {
        $message = trim((string)$_GET['msg']);
        $typeParam = trim((string)($_GET['type'] ?? 'success'));
        $messageType = $typeParam === 'error' ? 'error' : 'success';
    }
    return [$message, $messageType];
}

function display_name(string $username, array $userMap): string
{
    if (isset($userMap[$username])) {
        return (string)($userMap[$username]['display_name'] ?? $username);
    }
    return $username;
}

function display_name_with_position(string $username, array $userMap): string
{
    $name = display_name($username, $userMap);
    if (isset($userMap[$username])) {
        $position = trim((string)($userMap[$username]['position'] ?? ''));
        if ($position !== '') {
            return $name . ' (' . $position . ')';
        }
    }
    return $name;
}

function fmt_currency_inr($value): string
{
    if ($value === null || $value === '') {
        return '-';
    }
    $amount = (float)$value;
    if ($amount <= 0) {
        return '-';
    }
    return 'INR ' . number_format($amount, 2, '.', ',');
}

function project_label(?array $project, array $task): string
{
    $clientName = '';
    $projectName = '';
    if ($project) {
        $clientName = (string)($project['client_name'] ?? '');
        $projectName = (string)($project['project_name'] ?? '');
    } else {
        $clientName = (string)($task['client_name'] ?? '');
        $projectName = (string)($task['project_name'] ?? '');
    }

    $parts = array_values(array_filter([$clientName, $projectName], static function ($value) {
        return $value !== '';
    }));
    if (count($parts) === 0) {
        return 'No client project';
    }
    return implode(' - ', $parts);
}

function overall_status(array $task): string
{
    $assignees = task_assignees($task);
    if (count($assignees) === 0) {
        return 'Assigned';
    }
    $allCompleted = true;
    $anySubmitted = false;
    foreach ($assignees as $assignee) {
        $status = task_status_for($task, $assignee);
        if ($status !== 'Completed') {
            $allCompleted = false;
        }
        if ($status === 'Submitted') {
            $anySubmitted = true;
        }
    }
    if ($allCompleted) {
        return 'Completed';
    }
    if ($anySubmitted) {
        return 'Submitted';
    }
    return 'Assigned';
}

function task_is_overdue(array $task, ?string $assignee = null): bool
{
    if (!is_overdue($task)) {
        return false;
    }
    if ($assignee === null) {
        return overall_status($task) !== 'Completed';
    }
    return task_status_for($task, $assignee) !== 'Completed';
}
